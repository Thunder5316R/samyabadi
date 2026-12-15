<?php

namespace Tests\Feature;

use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Source;
use App\Models\Setting;
use App\Services\AiNews\Discovery;
use App\Services\AiNews\Fetcher;
use App\Support\SafeUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiNewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SafeUrl::$resolver = fn (string $h) => $h === 'internal.test' ? ['10.0.0.5'] : ['93.184.216.34'];
    }

    protected function tearDown(): void
    {
        SafeUrl::$resolver = null;
        parent::tearDown();
    }

    private function fakeSite(string $robots = "User-agent: *\nDisallow: /search\n"): void
    {
        $ld = json_encode(['@type' => 'NewsArticle', 'headline' => 'নদীতে নৌকাডুবি', 'datePublished' => now()->subHour()->toIso8601String(), 'articleBody' => str_repeat('উদ্ধারকর্মীরা সকাল থেকে কাজ করছেন বলে জানিয়েছে ফায়ার সার্ভিস। ', 10)], JSON_UNESCAPED_UNICODE);
        $date = now()->subHour()->toRfc2822String();
        Http::fake([
            'news.test/robots.txt' => Http::response($robots),
            'news.test/feed.xml' => Http::response('<?xml version="1.0"?><rss version="2.0"><channel><item><title>নদীতে নৌকাডুবি</title><link>https://news.test/bd/1</link><pubDate>'.$date.'</pubDate><description>সংক্ষেপ</description></item><item><title>অনুসন্ধান পাতা</title><link>https://news.test/search/x</link><pubDate>'.$date.'</pubDate></item></channel></rss>', 200, ['Content-Type' => 'application/rss+xml']),
            'news.test/bd/1' => Http::response('<html><head><script type="application/ld+json">'.$ld.'</script></head><body></body></html>'),
            'news.test/search/*' => Http::response('should never be fetched', 500),
            'news.test' => Http::response('<html><head><link rel="alternate" type="application/rss+xml" href="/feed.xml"></head><body>home</body></html>'),
            '*' => Http::response('', 404),
        ]);
    }

    private function source(array $attrs = []): Source
    {
        $s = Source::create(['name' => 'টেস্ট নিউজ', 'homepage_url' => 'https://news.test'] + $attrs);
        $s->forceFill($attrs)->save();

        return $s;
    }

    public function test_screens_render_for_admin_and_initial_sources_exist(): void
    {
        $this->admin('admin');
        $this->assertSame(['প্রথম আলো', 'যমুনা টিভি', 'ইনডিপেনডেন্ট টেলিভিশন'], Source::orderBy('id')->pluck('name')->all());
        $item = DiscoveredItem::create(['source_id' => 1, 'url_hash' => 'h', 'url' => 'https://news.test/a', 'title' => 'শিরোনাম', 'extracted_text' => '<script>x</script>লেখা']);
        foreach (['/admin/ai-news', '/admin/ai-news/sources', '/admin/ai-news/testing', '/admin/ai-news/discovered', "/admin/ai-news/discovered/{$item->id}"] as $u) {
            $this->get($u)->assertOk();
        }
        $this->get("/admin/ai-news/discovered/{$item->id}")->assertDontSee('<script>x</script>', false);
        $this->get('/admin')->assertSee('এআই নিউজ');
    }

    public function test_only_admins_can_reach_the_module(): void
    {
        $this->get('/admin/ai-news')->assertRedirect();
        $this->admin('editor');
        $this->get('/admin/ai-news')->assertForbidden();
        $this->post('/admin/ai-news/sources', ['name' => 'x', 'homepage_url' => 'https://news.test'])->assertForbidden();
        $this->get('/admin')->assertDontSee('এআই নিউজ');
    }

    public function test_testing_lab_runs_real_steps_and_suggests_the_feed(): void
    {
        $this->fakeSite();
        $this->admin('admin');
        $s = $this->source();
        $this->post("/admin/ai-news/testing/{$s->id}")->assertRedirect();
        $s->refresh();
        $this->assertSame('pass', $s->last_test_status, json_encode($s->last_test_report, JSON_UNESCAPED_UNICODE));
        $steps = collect($s->last_test_report['steps'])->keyBy('key');
        $this->assertSame('https://news.test/feed.xml', $steps['feed']['data']['suggested']);
        $this->assertSame('json-ld', $steps['article']['data']['method']);
        $this->assertSame('নদীতে নৌকাডুবি', $steps['article']['data']['title']);
        Http::assertSent(fn ($r) => str_starts_with($r->header('User-Agent')[0] ?? '', 'SamyabadiNewsBot/1.0'));

        $this->post("/admin/ai-news/testing/{$s->id}/feed", ['feed_url' => 'https://news.test/feed.xml'])->assertRedirect();
        $this->assertSame('https://news.test/feed.xml', $s->fresh()->feed_url);
        $this->get("/admin/ai-news/testing?source={$s->id}")->assertOk()->assertSee('নদীতে নৌকাডুবি');
    }

    public function test_robots_disallow_all_stops_everything(): void
    {
        $this->fakeSite("User-agent: *\nDisallow: /\n");
        $this->admin('admin');
        $s = $this->source();
        $this->post("/admin/ai-news/testing/{$s->id}");
        $this->assertSame('fail', $s->fresh()->last_test_status);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'feed.xml') || str_contains($r->url(), '/bd/1'));
    }

    public function test_source_needs_terms_review_before_it_can_run(): void
    {
        $this->fakeSite();
        $a = $this->admin('admin');
        $s = $this->source(['feed_url' => 'https://news.test/feed.xml']);
        $this->put("/admin/ai-news/sources/{$s->id}", ['name' => 'x', 'homepage_url' => 'https://news.test', 'feed_url' => 'https://news.test/feed.xml', 'is_active' => 1])->assertSessionHasErrors('is_active');
        $this->post("/admin/ai-news/discovered/run/{$s->id}")->assertSessionHas('error');
        $this->assertSame(0, DiscoveredItem::count());

        $this->post("/admin/ai-news/sources/{$s->id}/terms", ['confirm' => 1, 'terms_note' => 'Checked /terms on 24 Nov'])->assertRedirect();
        $this->put("/admin/ai-news/sources/{$s->id}", ['name' => 'x', 'homepage_url' => 'https://news.test', 'feed_url' => 'https://news.test/feed.xml', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($s->fresh()->canDiscover());
        $this->assertDatabaseHas('security_logs', ['event' => 'ai_news.terms_confirmed', 'user_id' => $a->id]);
    }

    public function test_discovery_stores_headlines_once_respects_robots_and_purges_text(): void
    {
        $this->fakeSite();
        $s = $this->source(['feed_url' => 'https://news.test/feed.xml', 'is_active' => true, 'terms_confirmed_at' => now()]);
        $d = app(Discovery::class);
        $r = $d->discover($s, 5, 0);
        $this->assertSame(['found' => 1, 'new' => 1, 'extracted' => 1, 'error' => null], $r); // /search/x skipped by robots
        $item = DiscoveredItem::first();
        $this->assertSame('নদীতে নৌকাডুবি', $item->title);
        $this->assertStringContainsString('উদ্ধারকর্মীরা', $item->extracted_text);
        $this->assertSame(['found' => 1, 'new' => 0, 'extracted' => 0, 'error' => null], $d->discover($s, 5, 0));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/search/'));

        Setting::put('ai_news_retention_days', '7');
        $item->forceFill(['extracted_at' => now()->subDays(8)])->save();
        $this->assertSame(1, Discovery::purge());
        $this->assertNull($item->fresh()->extracted_text);
        $this->assertSame('নদীতে নৌকাডুবি', $item->fresh()->title);
    }

    public function test_private_addresses_and_redirects_to_them_are_blocked(): void
    {
        $this->admin('admin');
        $this->post('/admin/ai-news/sources', ['name' => 'x', 'homepage_url' => 'https://internal.test'])->assertSessionHasErrors('homepage_url');
        $this->post('/admin/ai-news/sources', ['name' => 'x', 'homepage_url' => 'http://news.test'])->assertSessionHasErrors('homepage_url');

        Http::fake(['news.test/*' => Http::response('', 302, ['Location' => 'https://internal.test/secret']), 'internal.test/*' => Http::response('secret')]);
        $r = app(Fetcher::class)->get('https://news.test/go');
        $this->assertFalse($r['ok']);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'internal.test'));
    }

    public function test_cron_triggers_discovery_only_when_switched_on(): void
    {
        config(['samyabadi.cron_token' => str_repeat('k', 40)]);
        $this->get('/cron/'.str_repeat('k', 40))->assertJson(['ai_news_discovery' => false]);
        Setting::put('ai_news_auto_discover', '1');
        $this->get('/cron/'.str_repeat('k', 40))->assertJson(['ai_news_discovery' => true]);
        $this->get('/cron/'.str_repeat('k', 40))->assertJson(['ai_news_discovery' => false]); // throttled to every 15 min
    }
}
