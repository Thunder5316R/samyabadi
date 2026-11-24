<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Place;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_published_news_only(): void
    {
        $live = Post::factory()->published()->create(['title' => 'প্রকাশিত খবর']);
        Post::factory()->create(['title' => 'গোপন খসড়া']);
        $this->get('/')->assertOk()->assertSee('প্রকাশিত খবর')->assertDontSee('গোপন খসড়া')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_pinned_story_takes_the_lead_slot(): void
    {
        Post::factory()->published()->create(['title' => 'নতুনতম খবর']);
        $pinned = Post::factory()->published()->create(['title' => 'পিন করা লিড']);
        $pinned->forceFill(['pin_slot' => 0, 'pinned_until' => now()->addHour(), 'published_at' => now()->subDay()])->save();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'নতুনতম খবর'), strpos($html, 'পিন করা লিড'));
    }

    public function test_article_page_and_404s(): void
    {
        $p = Post::factory()->published()->create(['title' => 'বিস্তারিত খবর']);
        $this->get($p->url())->assertOk()->assertSee('বিস্তারিত খবর')->assertSee('og:title', false);
        $this->assertSame(1, $p->fresh()->views);

        $draft = Post::factory()->create();
        $this->get("/{$draft->category->slug}/{$draft->id}")->assertNotFound();
        $future = Post::factory()->status('scheduled')->create();
        $this->get("/{$future->category->slug}/{$future->id}")->assertNotFound();
    }

    public function test_wrong_section_in_url_redirects_to_canonical(): void
    {
        $p = Post::factory()->published()->create();
        $other = Category::factory()->create();
        $this->get("/{$other->slug}/{$p->id}")->assertRedirect($p->url());
    }

    public function test_article_body_is_rendered_without_scripts(): void
    {
        $p = Post::factory()->published()->create(['body' => '<p>নিরাপদ</p>']);
        $p->forceFill(['body' => '<p>নিরাপদ</p>'])->save();
        $this->get($p->url())->assertSee('<p>নিরাপদ</p>', false);
        $p2 = Post::factory()->published()->create(['title' => '<script>alert(1)</script>']);
        $this->get($p2->url())->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_section_latest_search_and_area_pages(): void
    {
        $c = Category::factory()->create(['slug' => 'national', 'name' => 'জাতীয়']);
        $div = Place::create(['level' => 'division', 'name' => 'চট্টগ্রাম', 'slug' => 'ctg']);
        $dis = Place::create(['level' => 'district', 'name' => 'নোয়াখালী', 'slug' => 'nkh', 'parent_id' => $div->id]);
        $p = Post::factory()->published()->create(['category_id' => $c->id, 'title' => 'বেড়িবাঁধের কাজ শুরু', 'place_id' => $dis->id]);

        $this->get('/national')->assertOk()->assertSee('বেড়িবাঁধের কাজ শুরু');
        $this->get('/latest')->assertOk()->assertSee('বেড়িবাঁধের কাজ শুরু');
        $this->get(route('search', ['q' => 'বেড়িবাঁধ']))->assertOk()->assertSee('বেড়িবাঁধের কাজ শুরু');
        $this->get(route('search', ['q' => '%']))->assertOk()->assertDontSee('বেড়িবাঁধের কাজ শুরু'); // wildcard is literal
        $this->get('/area?place='.$div->id)->assertOk()->assertSee('বেড়িবাঁধের কাজ শুরু'); // district story shows under its division
        $this->get('/no-such-section')->assertNotFound();
    }
}
