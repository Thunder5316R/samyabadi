<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_screen_renders_for_an_admin_in_both_languages(): void
    {
        $this->seed();
        $a = $this->admin('admin');
        $p = Post::factory()->status('review')->create();
        $urls = ['/admin', '/admin/posts', '/admin/posts/create', "/admin/posts/{$p->id}/edit", '/admin/review', '/admin/categories', '/admin/users', '/admin/log', '/admin/security'];
        foreach (['bn', 'en'] as $lang) {
            $a->forceFill(['locale' => $lang])->save();
            foreach ($urls as $u) {
                $this->get($u)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            }
        }
        $this->get('/admin')->assertSee('Dashboard');
    }

    public function test_reporter_screens_render_and_show_submit_not_publish(): void
    {
        $r = $this->admin('reporter');
        $p = Post::factory()->create(['author_id' => $r->id]);
        $this->get("/admin/posts/{$p->id}/edit")->assertOk()->assertSee('পর্যালোচনায় পাঠান')->assertDontSee('এখনই প্রকাশ করুন');
        $this->get('/admin/posts/create')->assertOk();
    }

    public function test_public_pages_render_with_seeded_structure(): void
    {
        $this->seed();
        $this->get('/area')->assertOk()->assertSee('নোয়াখালী');
        $this->get('/search')->assertOk();
        $this->get('/latest')->assertOk();
    }
}
