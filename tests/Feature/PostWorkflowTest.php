<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_writes_draft_and_submits_for_review(): void
    {
        $r = $this->admin('reporter');
        $c = Category::factory()->create();
        $this->post('/admin/posts', ['title' => 'নতুন খবর', 'summary' => 'সার', 'body' => '<p>লেখা</p>', 'category_id' => $c->id])->assertRedirect();
        $p = Post::first();
        $this->assertSame('draft', $p->status->value);
        $this->assertSame($r->id, $p->author_id);
        $this->post("/admin/posts/{$p->id}/submit")->assertRedirect();
        $this->assertSame('review', $p->fresh()->status->value);
        $this->assertSame(2, $p->revisions()->count());
    }

    public function test_editor_publishes_returns_and_schedules(): void
    {
        $this->admin('editor');
        $p = Post::factory()->status('review')->create();
        $this->post("/admin/posts/{$p->id}/return", ['note' => 'সূত্র যোগ করুন'])->assertRedirect();
        $this->assertSame('returned', $p->fresh()->status->value);
        $this->assertSame('সূত্র যোগ করুন', $p->fresh()->review_note);

        $this->post("/admin/posts/{$p->id}/publish")->assertRedirect();
        $this->assertSame('published', $p->fresh()->status->value);
        $this->assertNotNull($p->fresh()->published_at);
        $this->assertDatabaseHas('security_logs', ['event' => 'post.published']);

        $q = Post::factory()->status('review')->create();
        $this->post("/admin/posts/{$q->id}/schedule", ['scheduled_at' => now('Asia/Dhaka')->subHour()->format('Y-m-d H:i')])->assertSessionHasErrors('scheduled_at');
        $this->post("/admin/posts/{$q->id}/schedule", ['scheduled_at' => now('Asia/Dhaka')->addHour()->format('Y-m-d H:i')])->assertSessionHasNoErrors();
        $this->assertSame('scheduled', $q->fresh()->status->value);
    }

    public function test_scheduled_posts_publish_when_due(): void
    {
        $due = Post::factory()->status('scheduled')->create(['category_id' => Category::factory()]);
        $due->forceFill(['scheduled_at' => now()->subMinute()])->save();
        $later = Post::factory()->status('scheduled')->create();
        $later->forceFill(['scheduled_at' => now()->addHour()])->save();
        $this->artisan('posts:publish-due')->assertSuccessful();
        $this->assertSame('published', $due->fresh()->status->value);
        $this->assertSame('scheduled', $later->fresh()->status->value);
    }

    public function test_cron_url_needs_the_secret(): void
    {
        config(['samyabadi.cron_token' => str_repeat('k', 40)]);
        $this->get('/cron/wrong')->assertNotFound();
        $this->get('/cron/'.str_repeat('k', 40))->assertOk()->assertJson(['published' => 0]);
        config(['samyabadi.cron_token' => 'short']);
        $this->get('/cron/short')->assertNotFound(); // weak tokens are refused outright
    }

    public function test_article_html_is_cleaned_on_the_server(): void
    {
        $this->admin('editor');
        $c = Category::factory()->create();
        $this->post('/admin/posts', ['title' => 'নিরাপত্তা', 'category_id' => $c->id,
            'body' => '<p onclick="steal()">ভালো</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src=x onerror=alert(1)><h2>উপশিরোনাম</h2>']);
        $body = Post::first()->body;
        $this->assertStringContainsString('<p>ভালো</p>', $body);
        $this->assertStringContainsString('<h2>উপশিরোনাম</h2>', $body);
        foreach (['<script', 'onclick', 'javascript:', 'onerror', '<img'] as $bad) {
            $this->assertStringNotContainsString($bad, $body);
        }
    }

    public function test_editing_creates_revisions_and_old_version_can_be_restored(): void
    {
        $this->admin('editor');
        $p = Post::factory()->create(['title' => 'প্রথম শিরোনাম']);
        $p->snapshot(null, 'শুরু');
        $this->put("/admin/posts/{$p->id}", ['title' => 'দ্বিতীয় শিরোনাম', 'category_id' => $p->category_id]);
        $first = $p->revisions()->reorder('id')->first();
        $this->post("/admin/posts/{$p->id}/revisions/{$first->id}")->assertRedirect();
        $this->assertSame('প্রথম শিরোনাম', $p->fresh()->title);
    }

    public function test_upload_is_reencoded_to_webp_and_non_images_are_rejected(): void
    {
        Storage::fake('public');
        $this->admin('editor');
        $c = Category::factory()->create();
        $this->post('/admin/posts', ['title' => 'ছবি', 'category_id' => $c->id, 'image' => UploadedFile::fake()->image('a.jpg', 1200, 800)])->assertSessionHasNoErrors();
        $path = Post::first()->image_path;
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);

        $this->post('/admin/posts', ['title' => 'খারাপ', 'category_id' => $c->id, 'image' => UploadedFile::fake()->create('shell.php.jpg', 10, 'application/x-php')])
            ->assertSessionHasErrors('image');
    }

    public function test_subcategory_must_belong_to_the_chosen_section(): void
    {
        $this->admin('editor');
        $a = Category::factory()->create();
        $b = Category::factory()->create();
        $subOfB = Category::factory()->create(['parent_id' => $b->id]);
        $this->post('/admin/posts', ['title' => 'x', 'category_id' => $a->id, 'subcategory_id' => $subOfB->id])->assertSessionHasErrors('subcategory_id');
    }
}
