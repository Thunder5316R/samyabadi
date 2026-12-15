<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_posts_from_manifest_once(): void
    {
        Storage::fake('public');
        User::factory()->create(['role' => 'admin']);
        $eco = Category::create(['name' => 'অর্থনীতি', 'slug' => 'economy', 'position' => 1]);
        Category::create(['name' => 'বাজার', 'slug' => 'economy-1', 'parent_id' => $eco->id, 'position' => 1]);

        $dir = sys_get_temp_dir().'/imp'.uniqid();
        mkdir($dir);
        $img = imagecreatetruecolor(40, 50);
        imagepng($img, $dir.'/card.png');
        file_put_contents($dir.'/m.json', json_encode([
            ['title' => 'স্বর্ণের দাম কমল', 'category' => 'economy', 'subcategory' => 'economy-1', 'summary' => 'সংক্ষেপ', 'body' => ['প্রথম <b>অনুচ্ছেদ</b>'], 'image' => 'card.png', 'published_at' => '2026-11-22 10:00'],
            ['title' => 'অজানা বিভাগ', 'category' => 'nope'],
        ]));

        $this->artisan('posts:import', ['manifest' => $dir.'/m.json'])->assertSuccessful();
        $this->artisan('posts:import', ['manifest' => $dir.'/m.json'])->assertSuccessful();

        $this->assertSame(1, Post::count());
        $p = Post::first();
        $this->assertSame('published', $p->status->value ?? $p->status);
        $this->assertSame('economy-1', $p->subcategory->slug ?? Category::find($p->subcategory_id)->slug);
        $this->assertStringEndsWith('.webp', $p->image_path);
        Storage::disk('public')->assertExists($p->image_path);
        $this->assertStringContainsString('&lt;b&gt;', $p->body); // text is escaped, not trusted HTML
        $this->assertSame('2026-11-22 04:00:00', $p->published_at->utc()->format('Y-m-d H:i:s'));
    }
}
