<?php

namespace Tests\Feature;

use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Report;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiReportTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'sk-ant-test-0123456789abcdefghijklmnopqrstuvwxyz';

    private const SRC1 = 'গাজীপুরে মজুরি বৃদ্ধির দাবিতে আজ সকাল থেকে কয়েকটি কারখানার শ্রমিকেরা ঢাকা টাঙ্গাইল মহাসড়কে অবস্থান নেন এবং পুলিশ জানায় যে পরিস্থিতি এখন নিয়ন্ত্রণে আছে। শিল্প পুলিশ বলেছে সত্তরটি কারখানায় ছুটি ঘোষণা করা হয়েছে। বিকেলে মালিকপক্ষের সঙ্গে বৈঠক হবে।';

    private const SRC2 = 'শ্রমিক বিক্ষোভের কারণে গাজীপুরের সত্তরটি কারখানা বন্ধ রাখা হয়েছে বলে শিল্প পুলিশ নিশ্চিত করেছে। মহাসড়কে কয়েক ঘণ্টা যান চলাচল বন্ধ ছিল। শ্রমিকনেতারা বলছেন তাঁদের দাবি না মানা পর্যন্ত আন্দোলন চলবে বলে জানান।';

    /** @var callable */
    private $respond;

    protected function setUp(): void
    {
        parent::setUp();
        // One callback-based fake, so a test can switch responses (stacked Http::fake stubs would keep the first match).
        $this->respond = fn () => Http::response('', 404);
        Http::fake(fn ($request) => ($this->respond)($request));
        config(['samyabadi.ai' => ['provider' => 'anthropic', 'anthropic_key' => self::KEY, 'model' => 'claude-sonnet-5-5', 'daily_limit' => 40]]);
        Category::create(['name' => 'সারাদেশ', 'slug' => 'countrywide', 'position' => 1]);
        Category::create(['name' => 'জাতীয়', 'slug' => 'national', 'position' => 2]);
    }

    private function items(): array
    {
        return [
            DiscoveredItem::create(['source_id' => 1, 'url_hash' => 'a', 'url' => 'https://www.prothomalo.com/bangladesh/x1', 'title' => 'গাজীপুরে শ্রমিক বিক্ষোভ', 'published_at' => now()->subHour(), 'extracted_text' => self::SRC1, 'extracted_at' => now()]),
            DiscoveredItem::create(['source_id' => 2, 'url_hash' => 'b', 'url' => 'https://www.jamuna.tv/news/x2', 'title' => 'গাজীপুরে ৭০ কারখানা বন্ধ', 'published_at' => now()->subHour(), 'extracted_text' => self::SRC2, 'extracted_at' => now()]),
        ];
    }

    private function fakeAi(array $input): void
    {
        $this->respond = fn () => Http::response(['model' => 'claude-sonnet-5-5', 'stop_reason' => 'tool_use', 'usage' => ['input_tokens' => 2100, 'output_tokens' => 900], 'content' => [['type' => 'tool_use', 'id' => 't1', 'name' => 'submit_report', 'input' => $input]]]);
    }

    private function good(array $body = ['শিল্প পুলিশের তথ্যমতে, গাজীপুরে শ্রমিক অসন্তোষের জেরে মঙ্গলবার ৭০টি কারখানায় ছুটি দেওয়া হয়েছে।', 'প্রথম আলো ও যমুনা টিভি জানিয়েছে, মজুরি বাড়ানোর দাবিতে শ্রমিকেরা মহাসড়কে অবস্থান নেন।']): array
    {
        return ['sufficient' => true, 'headline' => 'শ্রমিক অসন্তোষে গাজীপুরের ৭০ কারখানায় ছুটি', 'summary' => 'মজুরির দাবিতে বিক্ষোভ।', 'body_paragraphs' => $body,
            'key_facts' => [['fact' => '৭০টি কারখানায় ছুটি', 'sources' => [1, 2]]], 'source_facts' => [['source' => 1, 'facts' => ['মহাসড়কে অবস্থান']], ['source' => 2, 'facts' => ['৭০ কারখানা বন্ধ']]],
            'single_source_claims' => [['claim' => 'বিকেলে মালিকপক্ষের সঙ্গে বৈঠক', 'source' => 1]], 'conflicts' => [], 'unverified_claims' => [], 'editorial_warnings' => ['সরকারি বক্তব্য নেই'],
            'confidence' => 'medium', 'confidence_reason' => 'দুই উৎসে মূল তথ্য মিলেছে', 'suggested_category' => 'countrywide'];
    }

    public function test_connection_check_is_free_and_never_shows_the_key(): void
    {
        $this->admin('admin');
        $this->respond = fn () => Http::response(['data' => [['id' => 'claude-sonnet-5-5'], ['id' => 'claude-haiku-5-5']]]);
        $this->post('/admin/ai-news/ai-check')->assertRedirect();
        $page = $this->get('/admin/ai-news')->assertOk()->assertSee('claude-sonnet-5-5 is available');
        $this->assertStringNotContainsString(self::KEY, $page->getContent());
        Http::assertSent(fn ($r) => $r->hasHeader('x-api-key', self::KEY) && $r->method() === 'GET');

        $this->respond = fn () => Http::response(['error' => ['message' => 'invalid x-api-key']], 401);
        $this->post('/admin/ai-news/ai-check');
        $this->get('/admin/ai-news')->assertSee('HTTP 401: invalid x-api-key');
    }

    public function test_full_flow_generate_review_approve_creates_a_draft_not_a_published_post(): void
    {
        $a = $this->admin('admin');
        [$i1, $i2] = $this->items();
        $this->fakeAi($this->good());
        $res = $this->post('/admin/ai-news/generate', ['items' => [$i1->id, $i2->id]]);
        $report = Report::firstOrFail();
        $res->assertRedirect("/admin/ai-news/reports/{$report->id}");

        $this->assertSame('needs_review', $report->status);
        $this->assertFalse($report->copy_check['flagged']);
        $this->assertSame('প্রথম আলো', $report->sources[0]['name']);
        $this->assertSame(['মহাসড়কে অবস্থান'], $report->sources[0]['facts']);
        $this->assertSame(3000, $report->input_tokens + $report->output_tokens);
        Http::assertSent(function ($r) {
            $b = $r->data();

            return $b['tool_choice'] === ['type' => 'auto'] && $b['tools'][0]['name'] === 'submit_report' && str_contains($b['system'], 'never copy 8 or more consecutive words')
                && str_contains($b['messages'][0]['content'], 'outlet="যমুনা টিভি"') && str_contains($b['messages'][0]['content'], self::SRC2);
        });

        $this->get("/admin/ai-news/reports/{$report->id}")->assertOk()->assertSee('শুধু একটি উৎসে পাওয়া তথ্য')->assertSee('সরকারি বক্তব্য নেই');
        $this->post("/admin/ai-news/reports/{$report->id}/approve", ['category' => 'countrywide'])->assertSessionHasErrors('reviewed');
        $this->post("/admin/ai-news/reports/{$report->id}/approve", ['category' => 'countrywide', 'reviewed' => 1])->assertRedirect();

        $post = Post::firstOrFail();
        $this->assertSame('draft', $post->status->value);
        $this->assertSame('countrywide', $post->category->slug);
        $this->assertStringContainsString('তথ্যসূত্র', $post->body);
        $this->assertStringContainsString('https://www.prothomalo.com/bangladesh/x1', $post->body);
        $this->assertSame('approved', $report->fresh()->status);
        $this->assertSame($a->id, $report->fresh()->reviewed_by);
        $this->assertSame(['used', 'used'], DiscoveredItem::orderBy('id')->pluck('status')->all());
        $this->get('/admin/ai-news/archive')->assertOk()->assertSee('শ্রমিক অসন্তোষে');
    }

    public function test_copied_passages_are_flagged_but_the_editor_decides(): void
    {
        $this->admin('admin');
        [$i1, $i2] = $this->items();
        $copied = 'শিল্প পুলিশ বলেছে সত্তরটি কারখানায় ছুটি ঘোষণা করা হয়েছে। বিকেলে মালিকপক্ষের সঙ্গে বৈঠক হবে।';
        $this->fakeAi($this->good([$copied]));
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id, $i2->id]]);
        $report = Report::firstOrFail();
        $this->assertTrue($report->copy_check['flagged']);
        $this->assertStringContainsString('উৎসের লেখার সঙ্গে হুবহু মিল', $report->warnings[0]);

        $this->get("/admin/ai-news/reports/{$report->id}")->assertSee('সিদ্ধান্ত সম্পাদকের');

        $this->put("/admin/ai-news/reports/{$report->id}", ['headline' => 'নতুন শিরোনাম', 'summary' => '', 'body' => "শিল্প পুলিশের হিসাবে ৭০টি কারখানা বন্ধ।\n\nমালিকদের সঙ্গে আলোচনার কথা রয়েছে।"])->assertRedirect();
        $this->assertFalse($report->fresh()->copy_check['flagged']);
        $this->assertSame(['শিল্প পুলিশের হিসাবে ৭০টি কারখানা বন্ধ।', 'মালিকদের সঙ্গে আলোচনার কথা রয়েছে।'], $report->fresh()->body);
        $this->post("/admin/ai-news/reports/{$report->id}/approve", ['category' => 'countrywide', 'reviewed' => 1])->assertRedirect();
        $this->assertSame(1, Post::count());
    }

    public function test_insufficient_evidence_single_source_warning_failure_and_limits(): void
    {
        $this->admin('admin');
        [$i1] = $this->items();
        $this->fakeAi(['sufficient' => false, 'insufficient_reason' => 'উৎসে পর্যাপ্ত তথ্য নেই', 'key_facts' => [], 'source_facts' => [], 'single_source_claims' => [], 'conflicts' => [], 'unverified_claims' => [], 'editorial_warnings' => [], 'confidence' => 'low', 'confidence_reason' => 'উৎসে পর্যাপ্ত তথ্য নেই']);
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id]]);
        $r = Report::latest('id')->first();
        $this->assertSame('insufficient', $r->status);
        $this->assertSame('insufficient', $r->confidence);
        $this->assertStringContainsString('একটি মাত্র উৎসের', $r->warnings[0]);
        $this->post("/admin/ai-news/reports/{$r->id}/approve", ['category' => 'national', 'reviewed' => 1])->assertStatus(409);

        $this->respond = fn () => Http::response(['error' => ['message' => 'overloaded']], 529);
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id]]);
        $f = Report::latest('id')->first();
        $this->assertSame('failed', $f->status);
        $this->assertStringContainsString('529', $f->error);
        $this->assertStringNotContainsString(self::KEY, (string) $f->error);

        config(['samyabadi.ai.daily_limit' => 2]);
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id]])->assertSessionHas('error');
        $this->assertSame(2, Report::count());
    }

    public function test_only_admins_can_generate_or_approve(): void
    {
        [$i1] = $this->items();
        $this->admin('editor');
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id]])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_plain_json_text_answer_is_accepted(): void
    {
        $this->admin('admin');
        [$i1, $i2] = $this->items();
        $json = json_encode($this->good(), JSON_UNESCAPED_UNICODE);
        $this->respond = fn () => Http::response(['model' => 'claude-sonnet-5-5', 'usage' => ['input_tokens' => 10, 'output_tokens' => 5], 'content' => [['type' => 'text', 'text' => "Here it is:\n```json\n{$json}\n```"]]]);
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id, $i2->id]]);
        $this->assertSame('needs_review', Report::firstOrFail()->status);
    }

    public function test_ai_rewrite_clears_flagged_passages(): void
    {
        $this->admin('admin');
        [$i1, $i2] = $this->items();
        $this->fakeAi($this->good(['শিল্প পুলিশ বলেছে সত্তরটি কারখানায় ছুটি ঘোষণা করা হয়েছে। বিকেলে মালিকপক্ষের সঙ্গে বৈঠক হবে।']));
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id, $i2->id]]);
        $report = Report::firstOrFail();
        $this->get("/admin/ai-news/reports/{$report->id}")->assertSee('এআই দিয়ে মিল থাকা অংশ পুনর্লিখন');

        $this->respond = fn () => Http::response(['model' => 'claude-sonnet-5-5', 'usage' => ['input_tokens' => 500, 'output_tokens' => 200], 'content' => [['type' => 'tool_use', 'name' => 'submit_revision', 'input' => ['headline' => 'গাজীপুরে ৭০ কারখানায় ছুটি', 'body_paragraphs' => ['শিল্প পুলিশের হিসাবে ৭০টি কারখানা বন্ধ রয়েছে।', 'মালিকদের সঙ্গে আলোচনার কথা রয়েছে বলে প্রথম আলো জানিয়েছে।']]]]]);
        $this->post("/admin/ai-news/reports/{$report->id}/revise")->assertSessionHas('ok');
        $report->refresh();
        $this->assertFalse($report->copy_check['flagged']);
        $this->assertSame(3700, $report->input_tokens + $report->output_tokens);
        $this->assertEmpty(array_filter($report->warnings, fn ($w) => str_contains($w, 'হুবহু মিল')));
        $this->post("/admin/ai-news/reports/{$report->id}/approve", ['category' => 'countrywide', 'reviewed' => 1])->assertRedirect();
        $this->assertSame(1, Post::count());
    }

    public function test_editor_can_approve_despite_matches_and_it_is_logged(): void
    {
        $a = $this->admin('admin');
        [$i1, $i2] = $this->items();
        $this->fakeAi($this->good(['শিল্প পুলিশ বলেছে সত্তরটি কারখানায় ছুটি ঘোষণা করা হয়েছে। বিকেলে মালিকপক্ষের সঙ্গে বৈঠক হবে।']));
        $this->post('/admin/ai-news/generate', ['items' => [$i1->id, $i2->id]]);
        $report = Report::firstOrFail();
        $this->assertTrue($report->copy_check['flagged']);
        $this->post("/admin/ai-news/reports/{$report->id}/approve", ['category' => 'countrywide', 'reviewed' => 1])->assertRedirect();
        $this->assertSame(1, Post::count());
        $log = \App\Models\SecurityLog::where('event', 'ai_news.report_approved')->firstOrFail();
        $this->assertTrue($log->meta['copy_matches']);
        $this->assertSame($a->id, $log->user_id);
    }
}
