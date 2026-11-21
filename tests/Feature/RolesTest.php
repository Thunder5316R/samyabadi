<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_cannot_publish_even_by_calling_the_url(): void
    {
        $r = $this->admin('reporter');
        $post = Post::factory()->create(['author_id' => $r->id]);
        $this->post("/admin/posts/{$post->id}/publish")->assertForbidden();
        $this->post("/admin/posts/{$post->id}/schedule", ['scheduled_at' => now()->addDay()->toDateTimeString()])->assertForbidden();
        $this->assertSame('draft', $post->fresh()->status->value);
    }

    public function test_reporter_cannot_edit_or_see_others_posts(): void
    {
        $this->admin('reporter');
        $other = Post::factory()->create();
        $this->get("/admin/posts/{$other->id}/edit")->assertForbidden();
        $this->put("/admin/posts/{$other->id}", ['title' => 'হ্যাক', 'category_id' => $other->category_id])->assertForbidden();
        $this->get('/admin/posts')->assertOk()->assertDontSee($other->title);
    }

    public function test_reporter_cannot_edit_own_post_once_submitted(): void
    {
        $r = $this->admin('reporter');
        $post = Post::factory()->status('review')->create(['author_id' => $r->id]);
        $this->put("/admin/posts/{$post->id}", ['title' => 'বদল', 'category_id' => $post->category_id])->assertForbidden();
    }

    public function test_reporter_and_editor_are_kept_out_of_admin_only_pages(): void
    {
        foreach (['reporter', 'editor'] as $role) {
            $this->admin($role);
            foreach (['/admin/users', '/admin/log', '/admin/categories'] as $url) {
                $this->get($url)->assertForbidden();
            }
            $this->post('/admin/users', ['name' => 'x', 'email' => 'x@x.com', 'role' => 'admin'])->assertForbidden();
        }
        $this->assertDatabaseMissing('users', ['email' => 'x@x.com']);
    }

    public function test_reporter_cannot_reach_the_review_queue(): void
    {
        $this->admin('reporter');
        $this->get('/admin/review')->assertForbidden();
    }

    public function test_reporter_cannot_pin_or_mark_breaking(): void
    {
        $r = $this->admin('reporter');
        $c = Category::factory()->create();
        $this->post('/admin/posts', ['title' => 'শিরোনাম', 'category_id' => $c->id, 'pin_slot' => 0, 'is_breaking' => 1]);
        $p = Post::first();
        $this->assertNull($p->pin_slot);
        $this->assertFalse($p->is_breaking);
    }

    public function test_admin_creates_user_and_cannot_demote_self(): void
    {
        $a = $this->admin('admin');
        $this->post('/admin/users', ['name' => 'নতুন', 'email' => 'new@example.com', 'role' => 'reporter'])->assertSessionHas('temp_password');
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'reporter']);
        $this->put("/admin/users/{$a->id}", ['role' => 'reporter', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->assertTrue($a->fresh()->isAdmin());
    }

    public function test_admin_role_change_is_logged(): void
    {
        $this->admin('admin');
        $u = User::factory()->create();
        $this->put("/admin/users/{$u->id}", ['role' => 'editor', 'is_active' => 1]);
        $this->assertSame('editor', $u->fresh()->role->value);
        $this->assertDatabaseHas('security_logs', ['event' => 'user.updated']);
    }
}
