<?php

namespace Tests\Feature;

use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Report;
use App\Models\AiNews\Source;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Services\AiNews\Autopilot;
use App\Support\SafeUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAutopilotTest extends TestCase
{
    use RefreshDatabase;

    private int $aiCalls = 0;

    private array $answers = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['samyabadi.ai' => ['provider' => 'anthropic', 'anthropic_key' => str_repeat('k', 40), 'model' => 'claude-sonnet-5-5', 'daily_limit' => 40]]);
        Category::create(['name' => 'জাতীয়', 'slug' => 'national', 'position' => 1]);
        Category::create(['name' => 'অর্থনীতি', 'slug' => 'economy', 'position' => 2]);
        SafeUrl::$resolver = fn () => ['93.184.216.34'];
        Source::query()->update(['is_active' => true, 'terms_confirmed_at' => now(), 'feed_url' => null]); // no feeds: discovery is skipped, items are seeded below
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'api.anthropic.com')) {
                $this->aiCalls++;

                return array_shift($this->answers) ?? Http::response(['error' => ['message' => 'no answer queued']], 500);
            }

            return Http::response('', 404);
        });
    }

    protected function tearDown(): void
    {
        SafeUrl::$resolver = null;
        parent::tearDown();
    }

    private function item(int $source, string $title, int $minutesAgo = 30, string $text = null): DiscoveredItem
    {
        static $n = 0;
        $n++;

        return DiscoveredItem::create(['source_id' => $source, 'url_hash' => 'h'.$n, 'url' => "https://news.test/{$n}", 'title' => $title, 'published_at' => now()->subMinutes($minutesAgo),
            'extracted_text' => $text ?? str_repeat("উৎস {$n} এর নিজস্ব বাক্য যা খবরের বিবরণ দেয় এবং যথেষ্ট দীর্ঘ। ", 8), 'extracted_at' => now()]);
    }

    private function answer(array $over = []): \GuzzleHttp\Promise\PromiseInterface
    {
        $input = $over + ['sufficient' => true, 'headline' => 'মজুরি বোর্ডের সিদ্ধান্ত: ন্যূনতম ১৭ হাজার টাকা', 'summary' => 'সংক্ষেপ', 'body_paragraphs' => ['মজুরি বোর্ড পোশাক খাতে সর্বনিম্ন মজুরি ঠিক করেছে।', 'প্রথম আলো ও ইনডিপেনডেন্ট টেলিভিশন এ তথ্য জানিয়েছে।'],
            'key_facts' => [['fact' => '১৭ হাজার টাকা', 'sources' => [1, 2]]], 'source_facts' => [], 'single_source_claims' => [], 'conflicts' => [], 'unverified_claims' => [], 'editorial_warnings' => ['মালিকপক্ষের বক্তব্য নেই'],
            'confidence' => 'high', 'confidence_reason' => 'দুই উৎস', 'suggested_category' => 'economy'];

        return Http::response(['model' => 'claude-sonnet-5-5', 'usage' => ['input_tokens' => 100, 'output_tokens' => 50], 'content' => [['type' => 'tool_use', 'name' => 'submit_report', 'input' => $input]]]);
    }

    public function test_picks_stories_carried_by_several_sources_and_ranks_them(): void
    {
        $a1 = $this->item(1, 'পোশাকশ্রমিকদের ন্যূনতম মজুরি ১৭ হাজার টাকা নির্ধারণ', 20);
        $a3 = $this->item(3, 'পোশাক শ্রমিকদের ন্যূনতম মজুরি ১৭ হাজার টাকা নির্ধারণ', 200);
        $this->item(2, 'ন্যূনতম মজুরি: মালিকদের প্রস্তাব ১৫,৭০০ টাকা, পোশাক শ্রমিকরা চায় ২২,০০০', 60 * 20); // too old
        $b1 = $this->item(1, 'আট জেলায় ১০৮ প্লাটুন বিজিবি মোতায়েন, অর্ধেকের বেশি গোপালগঞ্জে', 40);
        $b2 = $this->item(2, 'আইনশৃঙ্খলা পরিস্থিতি নিয়ন্ত্রণে আট জেলায় ১০৮ প্লাটুন বিজিবি মোতায়েন', 70);
        $b3 = $this->item(3, '৮ জেলায় বিজিবি মোতায়েন: ১০৮ প্লাটুন নামল মাঠে, জেলায় জেলায় টহল', 90);
        $this->item(1, '‘ওরে কত কথা বলে রে’—যে সংলাপে পরিচিতি বদলে গেল সোহেল খানের', 10); // only one outlet
        $this->item(2, 'চাঁদপুরে অগ্নিকাণ্ডে ভাইয়ের পর বোনের মৃত্যু', 15);

        $stories = app(Autopilot::class)->pick();
        $this->assertCount(2, $stories);
        $this->assertEqualsCanonicalizing([$b1->id, $b2->id, $b3->id], $stories[0]->pluck('id')->all()); // three outlets first
        $this->assertEqualsCanonicalizing([$a1->id, $a3->id], $stories[1]->pluck('id')->all());

        Setting::put('ai_news_autopilot_min_sources', '1');
        $this->assertCount(4, app(Autopilot::class)->pick());
    }

    public function test_run_files_drafts_without_publishing_and_does_not_repeat_a_story(): void
    {
        $admin = $this->admin('admin');
        $this->item(1, 'পোশাকশ্রমিকদের ন্যূনতম মজুরি ১৭ হাজার টাকা নির্ধারণ');
        $this->item(3, 'পোশাক শ্রমিকদের ন্যূনতম মজুরি ১৭ হাজার টাকা নির্ধারণ');
        $this->answers = [$this->answer()];

        $r = app(Autopilot::class)->run();
        $this->assertSame(1, $r['drafts'], json_encode($r, JSON_UNESCAPED_UNICODE));
        $post = Post::firstOrFail();
        $this->assertSame('draft', $post->status->value);
        $this->assertNull($post->published_at);
        $this->assertSame('economy', $post->category->slug);
        $this->assertSame($admin->id, $post->author_id);
        $this->assertStringStartsWith('এআই খসড়া · আস্থা: উচ্চ', $post->review_note);
        $this->assertStringContainsString('তথ্যসূত্র', $post->body);
        $report = Report::firstOrFail();
        $this->assertSame('drafted', $report->status);
        $this->assertNull($report->reviewed_by);
        $this->assertDatabaseHas('security_logs', ['event' => 'ai_news.auto_drafted']);

        // A later article on the same story is not written again.
        $this->item(2, 'পোশাক খাতে ন্যূনতম মজুরি ১৭ হাজার টাকা নির্ধারণ করল বোর্ড', 5);
        $this->item(1, 'ন্যূনতম মজুরি ১৭ হাজার টাকা নির্ধারণ: পোশাক শ্রমিকদের প্রতিক্রিয়া', 4);
        $r2 = app(Autopilot::class)->run();
        $this->assertSame(0, $r2['stories']);
        $this->assertSame(1, $this->aiCalls);

        $this->get('/admin')->assertOk()->assertSee('এআই খসড়া: দেখে প্রকাশ করুন বা মুছুন')->assertSee($post->title);
        $this->get('/admin/ai-news')->assertOk()->assertSee('অটোপাইলট');
        $this->get('/admin/ai-news/archive')->assertSee('অটোপাইলট খসড়া');
        $this->delete("/admin/posts/{$post->id}")->assertRedirect();
        $this->assertSoftDeleted($post);
    }

    public function test_copied_wording_gets_one_automatic_rewrite_and_insufficient_stories_make_no_draft(): void
    {
        $this->admin('admin');
        $copied = 'শিল্প পুলিশ বলেছে সত্তরটি কারখানায় ছুটি ঘোষণা করা হয়েছে এবং বিকেলে মালিকপক্ষের সঙ্গে বৈঠক হবে বলে জানা গেছে।';
        $this->item(1, 'গাজীপুরে সত্তরটি কারখানায় ছুটি ঘোষণা শিল্প পুলিশের', 10, str_repeat($copied.' ', 3));
        $this->item(2, 'গাজীপুরে সত্তরটি কারখানায় ছুটি ঘোষণা, শ্রমিক বিক্ষোভ', 12);
        $this->item(1, 'সিলেটে হোটেল থেকে সাবেক এমপির ছেলে আটক চারজন', 100);
        $this->item(3, 'সিলেটের হোটেল থেকে সাবেক এমপির ছেলেসহ আটক ৪', 110);
        $this->answers = [
            $this->answer(['body_paragraphs' => [$copied]]),
            Http::response(['model' => 'claude-sonnet-5-5', 'usage' => ['input_tokens' => 10, 'output_tokens' => 10], 'content' => [['type' => 'tool_use', 'name' => 'submit_revision', 'input' => ['headline' => 'গাজীপুরে ৭০ কারখানা বন্ধ', 'body_paragraphs' => ['শিল্প পুলিশের হিসাবে ৭০টি কারখানা আজ বন্ধ।']]]]]),
            $this->answer(['sufficient' => false, 'insufficient_reason' => 'তথ্য কম', 'headline' => '', 'body_paragraphs' => []]),
        ];
        $r = app(Autopilot::class)->run(5);
        $this->assertSame(1, $r['drafts']);
        $this->assertSame(1, $r['insufficient']);
        $this->assertSame(3, $this->aiCalls);
        $this->assertSame(1, Post::count());
        $this->assertFalse(Report::where('status', 'drafted')->firstOrFail()->copy_check['flagged']);
        $this->assertSame(0, DiscoveredItem::where('status', 'new')->count());
    }

    public function test_api_failure_stops_the_run_and_limits_and_switch_are_respected(): void
    {
        $this->admin('admin');
        $this->item(1, 'আট জেলায় ১০৮ প্লাটুন বিজিবি মোতায়েন, অর্ধেকের বেশি গোপালগঞ্জে');
        $this->item(2, 'আইনশৃঙ্খলা পরিস্থিতি নিয়ন্ত্রণে আট জেলায় ১০৮ প্লাটুন বিজিবি মোতায়েন');
        $this->item(1, 'সিলেটে হোটেল থেকে সাবেক এমপির ছেলে আটক চারজন');
        $this->item(3, 'সিলেটের হোটেল থেকে সাবেক এমপির ছেলেসহ আটক ৪');

        $this->artisan('ai-news:autopilot')->expectsOutput('Autopilot is off.')->assertSuccessful();
        $this->artisan('ai-news:autopilot', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, $this->aiCalls);

        $r = app(Autopilot::class)->run(5); // no answers queued → HTTP 500
        $this->assertSame(1, $r['failed']);
        $this->assertSame(1, $this->aiCalls); // stopped after the first failure
        $this->assertSame(0, Post::count());
        $this->assertSame(4, DiscoveredItem::where('status', 'new')->count()); // will be retried

        config(['samyabadi.ai.daily_limit' => 1]);
        $r = app(Autopilot::class)->run(5);
        $this->assertSame(1, $this->aiCalls);
        $this->assertStringContainsString('Daily AI limit', $r['note']);
    }

    public function test_settings_and_run_button_are_admin_only_and_cron_triggers_when_on(): void
    {
        config(['samyabadi.cron_token' => str_repeat('c', 40)]);
        $this->get('/cron/'.str_repeat('c', 40))->assertJson(['ai_news_autopilot' => false]);
        $this->admin('editor');
        $this->post('/admin/ai-news/autopilot')->assertForbidden();
        $admin = $this->admin('admin');
        $this->put('/admin/ai-news/settings', ['retention_days' => 7, 'auto_discover' => 0, 'autopilot' => 1, 'per_run' => 4, 'min_sources' => 2, 'max_age' => 12])->assertSessionHasNoErrors();
        $this->assertTrue(Autopilot::enabled());
        $this->assertSame((string) $admin->id, Setting::get('ai_news_autopilot_user'));
        $this->assertSame('4', Setting::get('ai_news_autopilot_per_run'));
        $this->post('/admin/ai-news/autopilot')->assertSessionHas('ok');
        $this->get('/cron/'.str_repeat('c', 40))->assertJson(['ai_news_autopilot' => true]);
    }
}
