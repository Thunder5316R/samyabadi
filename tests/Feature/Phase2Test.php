<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Category;
use App\Models\Epaper;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Models\Webhook;
use App\Services\Webhooks;
use App\Support\SafeUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SafeUrl::$resolver = fn ($host) => $host === 'hooks.example.com' ? ['93.184.216.34'] : ['10.0.0.5'];
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        SafeUrl::$resolver = null;
        parent::tearDown();
    }

    /* ---------- SEO ---------- */
    public function test_robots_and_sitemaps(): void
    {
        $p = Post::factory()->published()->create(['title' => 'সাইটম্যাপের খবর']);
        Post::factory()->create(['title' => 'খসড়া খবর']);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('news-sitemap.xml');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee($p->url(), false)->assertDontSee('খসড়া খবর');
        $this->get('/news-sitemap.xml')->assertOk()->assertSee('সাইটম্যাপের খবর')->assertSee('<news:language>bn</news:language>', false);
        $p->forceFill(['published_at' => now()->subDays(3)])->save();
        $this->get('/news-sitemap.xml')->assertDontSee('সাইটম্যাপের খবর'); // Google News: last 48 hours only
    }

    /* ---------- E-paper ---------- */
    public function test_editor_uploads_real_pdf_and_fake_pdf_is_rejected(): void
    {
        Storage::fake('public');
        $this->admin('editor');
        $pdf = UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->post('/admin/epaper', ['edition_date' => now('Asia/Dhaka')->toDateString(), 'pdf' => $pdf])->assertSessionHasNoErrors();
        $e = Epaper::first();
        Storage::disk('public')->assertExists($e->pdf_path);
        $this->get('/epaper')->assertOk()->assertSee('ই-পেপার');
        $this->get('/epaper/'.$e->edition_date->toDateString())->assertOk();
        $this->get('/epaper/2001-01-01')->assertNotFound();

        $fake = UploadedFile::fake()->createWithContent('b.pdf', '<?php echo "x"; ?>');
        $this->post('/admin/epaper', ['edition_date' => now()->toDateString(), 'pdf' => $fake])->assertSessionHasErrors('pdf');
    }

    public function test_reporter_cannot_upload_epaper(): void
    {
        $this->admin('reporter');
        $this->get('/admin/epaper')->assertForbidden();
    }

    /* ---------- Ads ---------- */
    public function test_ads_show_only_when_live_and_adsense_opens_csp_only_then(): void
    {
        $this->get('/')->assertOk();
        $csp = fn () => $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('googlesyndication', $csp());

        $this->admin('admin');
        $this->get('/admin/ads')->assertOk();
        $slot = AdSlot::where('key', 'sidebar')->first();
        $this->post("/admin/ads/{$slot->id}", ['type' => 'adsense', 'adsense_client' => 'ca-pub-<script>', 'adsense_slot' => '123', 'is_active' => 1])->assertSessionHasErrors(['adsense_client', 'adsense_slot']);
        $this->post("/admin/ads/{$slot->id}", ['type' => 'adsense', 'adsense_client' => 'ca-pub-1234567890123456', 'adsense_slot' => '1234567890', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($slot->fresh()->isLive());
        $this->assertStringContainsString('googlesyndication', $csp());
        $this->assertStringNotContainsString('googlesyndication', $this->get('/admin/login')->headers->get('Content-Security-Policy')); // never in admin
    }

    public function test_non_admin_cannot_manage_ads_settings_or_api(): void
    {
        $this->admin('editor');
        foreach (['/admin/ads', '/admin/settings', '/admin/api'] as $u) {
            $this->get($u)->assertForbidden();
        }
    }

    /* ---------- Settings ---------- */
    public function test_facebook_token_is_encrypted_at_rest_and_never_shown(): void
    {
        $this->admin('admin');
        $this->put('/admin/settings', ['editor' => 'সম্পাদকের নাম', 'facebook_page_id' => '1234567890', 'facebook_page_token' => 'EAAG-secret-token', 'facebook_autopost' => 1])->assertSessionHasNoErrors();
        $raw = DB::table('settings')->where('key', 'facebook_page_token')->value('value');
        $this->assertNotSame('EAAG-secret-token', $raw);
        $this->assertSame('EAAG-secret-token', Setting::get('facebook_page_token'));
        $this->get('/admin/settings')->assertOk()->assertDontSee('EAAG-secret-token');
        $this->put('/admin/settings', ['editor' => 'নতুন নাম', 'facebook_page_token' => ''])->assertSessionHasNoErrors();
        $this->assertSame('EAAG-secret-token', Setting::get('facebook_page_token')); // empty field keeps token
        $this->get('/')->assertSee('নতুন নাম');
    }

    /* ---------- Publishing side effects ---------- */
    public function test_publish_posts_to_facebook_and_signed_webhook(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => 'p1', 'post_id' => '111_222']), 'hooks.example.com/*' => Http::response('ok', 200)]);
        Setting::put('facebook_page_id', '1234567890');
        Setting::put('facebook_page_token', 'tok');
        Setting::put('facebook_autopost', '1');
        Webhook::create(['url' => 'https://hooks.example.com/in', 'secret' => 'shh', 'events' => ['post.published']]);
        $this->admin('editor');
        $p = Post::factory()->status('review')->create();
        $this->post("/admin/posts/{$p->id}/publish")->assertRedirect();
        app()->terminate(); // run deferred work

        $this->assertSame('111_222', $p->fresh()->facebook_post_id);
        Http::assertSent(function ($req) {
            if (! str_contains($req->url(), 'hooks.example.com')) {
                return false;
            }
            $expected = Webhooks::sign('shh', $req->header('X-Samyabadi-Timestamp')[0], $req->body());

            return $req->header('X-Samyabadi-Signature')[0] === $expected && $req->header('X-Samyabadi-Event')[0] === 'post.published';
        });
        $this->assertSame(200, Webhook::first()->last_status);
    }

    public function test_facebook_is_skipped_when_not_configured(): void
    {
        $this->admin('editor');
        $p = Post::factory()->status('review')->create();
        $this->post("/admin/posts/{$p->id}/publish");
        app()->terminate();
        Http::assertNothingSent();
    }

    public function test_webhooks_refuse_internal_addresses(): void
    {
        $this->admin('admin');
        $this->post('/admin/api/webhooks', ['url' => 'http://hooks.example.com/x', 'events' => ['post.published']])->assertSessionHasErrors('url');
        $this->post('/admin/api/webhooks', ['url' => 'https://internal.example.net/x', 'events' => ['post.published']])->assertSessionHasErrors('url');
        $this->post('/admin/api/webhooks', ['url' => 'https://169.254.169.254/latest', 'events' => ['post.published']])->assertSessionHasErrors('url');
        $this->post('/admin/api/webhooks', ['url' => 'https://hooks.example.com/ok', 'events' => ['post.published']])->assertSessionHas('new_secret');
        $this->assertFalse(SafeUrl::check('https://user:pass@hooks.example.com/'));
        $this->assertFalse(SafeUrl::check('https://localhost/'));
    }

    /* ---------- Photocard ---------- */
    public function test_photocard_must_be_exact_png_and_is_reencoded(): void
    {
        Storage::fake('public');
        $this->admin('editor');
        $p = Post::factory()->create();
        $this->post("/admin/posts/{$p->id}/photocard", ['card' => UploadedFile::fake()->image('c.png', 800, 800)])->assertSessionHasErrors('card');
        $this->post("/admin/posts/{$p->id}/photocard", ['card' => UploadedFile::fake()->image('c.png', 1080, 1350)])->assertSessionHasNoErrors();
        $path = $p->fresh()->photocard_path;
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_reporter_cannot_make_card_for_someone_elses_post(): void
    {
        $this->admin('reporter');
        $p = Post::factory()->create();
        $this->post("/admin/posts/{$p->id}/photocard", ['card' => UploadedFile::fake()->image('c.png', 1080, 1350)])->assertForbidden();
    }

    /* ---------- API ---------- */
    public function test_api_creates_drafts_only_with_the_right_ability(): void
    {
        $u = User::factory()->role('reporter')->create();
        $c = Category::factory()->create();

        $this->postJson('/api/v1/posts', ['title' => 'x', 'category_id' => $c->id])->assertUnauthorized();

        Sanctum::actingAs($u, ['posts:read']);
        $this->postJson('/api/v1/posts', ['title' => 'x', 'category_id' => $c->id])->assertForbidden();

        Sanctum::actingAs($u, ['posts:create-draft']);
        $res = $this->postJson('/api/v1/posts', ['title' => 'এপিআই খসড়া', 'category_id' => $c->id, 'body' => '<p>ভালো</p><script>x()</script>', 'status' => 'published'])->assertCreated();
        $post = Post::find($res->json('id'));
        $this->assertSame('draft', $post->status->value); // cannot publish via API, even if asked
        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertDatabaseHas('security_logs', ['event' => 'api.draft_created']);

        $u->forceFill(['is_active' => false])->save();
        $this->postJson('/api/v1/posts', ['title' => 'y', 'category_id' => $c->id])->assertForbidden();
    }

    public function test_api_read_endpoints_hide_unpublished(): void
    {
        $u = User::factory()->create();
        Sanctum::actingAs($u, ['posts:read', 'taxonomy:read']);
        $live = Post::factory()->published()->create();
        $draft = Post::factory()->create();
        $this->getJson("/api/v1/posts/{$live->id}")->assertOk()->assertJsonPath('id', $live->id);
        $this->getJson("/api/v1/posts/{$draft->id}")->assertNotFound();
        $this->getJson('/api/v1/categories')->assertOk();
    }

    public function test_admin_token_is_shown_once_and_hashed(): void
    {
        $a = $this->admin('admin');
        $this->post('/admin/api/tokens', ['name' => 'n8n', 'user_id' => $a->id, 'abilities' => ['posts:create-draft'], 'days' => 90])->assertSessionHas('new_token');
        $plain = session('new_token');
        $row = DB::table('personal_access_tokens')->first();
        $this->assertNotSame(explode('|', $plain)[1], $row->token);
        $this->assertNotNull($row->expires_at);
        $this->get('/admin/api')->assertOk()->assertSee($plain);                          // shown on the page right after creation
        $this->get('/admin/api')->assertOk()->assertDontSee(explode('|', $plain)[1]);    // never again
    }
}
