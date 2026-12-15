<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Report;
use App\Models\AiNews\Source;
use App\Models\Category;
use App\Models\Post;
use App\Services\AiNews\AnthropicClient;
use App\Services\AiNews\ReportWriter;
use App\Support\Html;
use Illuminate\Support\Collection;
use App\Models\SecurityLog;
use App\Models\Setting;
use App\Services\AiNews\ArticleExtractor;
use App\Services\AiNews\Discovery;
use App\Services\AiNews\Fetcher;
use App\Services\AiNews\RobotsTxt;
use App\Services\AiNews\SourceTester;
use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * AI News module (admin only): sources, testing lab, discovered news, AI reports with mandatory human review.
 * Nothing here publishes: an approved report becomes a draft post in the normal newsroom flow.
 */
class AiNewsController extends Controller
{
    public function dashboard()
    {
        return view('admin.ai-news.dashboard', [
            'sources' => Source::withCount(['items', 'items as today_count' => fn ($q) => $q->where('created_at', '>=', now()->startOfDay())])->orderBy('id')->get(),
            'total' => DiscoveredItem::count(),
            'withText' => DiscoveredItem::whereNotNull('extracted_text')->count(),
            'today' => DiscoveredItem::where('created_at', '>=', now()->startOfDay())->count(),
            'aiConfigured' => app(AnthropicClient::class)->configured(),
            'aiCheck' => session('ai_check'),
            'remaining' => app(ReportWriter::class)->remainingToday(),
            'pending' => Report::where('status', 'needs_review')->count(),
            'pilotLast' => json_decode((string) Setting::get('ai_news_autopilot_last', ''), true),
            'pilotDrafts' => Report::where('status', 'drafted')->where('created_at', '>=', now()->startOfDay())->count(),
        ]);
    }

    public function runAutopilot(Request $request, \App\Services\AiNews\Autopilot $pilot)
    {
        @set_time_limit(600);
        Setting::put('ai_news_autopilot_user', (string) $request->user()->id);
        $r = $pilot->run(2); // small batch from the browser; the scheduler handles the rest

        return back()->with($r['failed'] || ! $r['ran'] ? 'error' : 'ok', t(
            "নতুন শিরোনাম {$r['discovered']}, বাছাইযোগ্য খবর {$r['stories']}, খসড়া তৈরি {$r['drafts']}, তথ্য অপর্যাপ্ত {$r['insufficient']}".($r['note'] ? ' · '.$r['note'] : ''),
            "New headlines {$r['discovered']}, eligible stories {$r['stories']}, drafts {$r['drafts']}, insufficient {$r['insufficient']}".($r['note'] ? ' · '.$r['note'] : '')));
    }

    public function aiCheck(Request $request, AnthropicClient $ai)
    {
        $r = $ai->check();
        SecurityLog::record('ai_news.ai_checked', $request->user(), ['ok' => $r['ok']]);

        return back()->with('ai_check', $r);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'retention_days' => ['required', 'integer', 'min:1', 'max:30'], 'auto_discover' => ['nullable', 'in:0,1'],
            'autopilot' => ['nullable', 'in:0,1'], 'per_run' => ['required', 'integer', 'min:1', 'max:10'],
            'min_sources' => ['required', 'integer', 'min:1', 'max:3'], 'max_age' => ['required', 'integer', 'min:1', 'max:48'],
        ]);
        Setting::put('ai_news_retention_days', (string) $data['retention_days']);
        Setting::put('ai_news_auto_discover', (string) ($data['auto_discover'] ?? '0'));
        Setting::put('ai_news_autopilot', (string) ($data['autopilot'] ?? '0'));
        Setting::put('ai_news_autopilot_per_run', (string) $data['per_run']);
        Setting::put('ai_news_autopilot_min_sources', (string) $data['min_sources']);
        Setting::put('ai_news_autopilot_max_age', (string) $data['max_age']);
        if ((string) ($data['autopilot'] ?? '0') === '1') {
            Setting::put('ai_news_autopilot_user', (string) $request->user()->id); // drafts are filed under the admin who switched it on
        }
        SecurityLog::record('ai_news.settings', $request->user(), $data);

        return back()->with('ok', t('সংরক্ষিত হয়েছে।', 'Saved.'));
    }

    /* ---------- Source manager ---------- */
    public function sources()
    {
        return view('admin.ai-news.sources', ['sources' => Source::withCount('items')->orderBy('id')->get()]);
    }

    public function storeSource(Request $request)
    {
        $source = Source::create(['is_active' => false] + $this->validated($request));
        $source->forceFill(['is_active' => false])->save();
        SecurityLog::record('ai_news.source_created', $request->user(), ['source' => $source->id, 'url' => $source->homepage_url]);

        return redirect()->route('admin.ai-news.testing', ['source' => $source->id])->with('ok', t('উৎস যোগ হয়েছে। এবার পরীক্ষা চালান।', 'Source added. Now run a test.'));
    }

    public function updateSource(Request $request, Source $source)
    {
        $data = $this->validated($request, $source);
        if (! empty($data['is_active']) && ! $source->terms_confirmed_at) {
            throw ValidationException::withMessages(['is_active' => t('চালু করার আগে সাইটের শর্তাবলি যাচাই নিশ্চিত করুন।', 'Confirm the site\'s terms before switching it on.')]);
        }
        $source->update($data);
        SecurityLog::record('ai_news.source_updated', $request->user(), ['source' => $source->id]);

        return back()->with('ok', t('হালনাগাদ হয়েছে।', 'Updated.'));
    }

    public function confirmTerms(Request $request, Source $source)
    {
        $data = $request->validate(['confirm' => ['accepted'], 'terms_note' => ['required', 'string', 'min:10', 'max:500']]);
        $source->forceFill(['terms_confirmed_at' => now(), 'terms_confirmed_by' => $request->user()->id, 'terms_note' => $data['terms_note']])->save();
        SecurityLog::record('ai_news.terms_confirmed', $request->user(), ['source' => $source->id, 'note' => $data['terms_note']], 'warn');

        return back()->with('ok', t('শর্তাবলি যাচাই নথিভুক্ত হয়েছে।', 'Terms review recorded.'));
    }

    public function revokeTerms(Request $request, Source $source)
    {
        $source->forceFill(['terms_confirmed_at' => null, 'terms_confirmed_by' => null, 'is_active' => false])->save();
        SecurityLog::record('ai_news.terms_revoked', $request->user(), ['source' => $source->id], 'warn');

        return back()->with('ok', t('উৎসটি বন্ধ করা হয়েছে।', 'Source switched off.'));
    }

    public function destroySource(Request $request, Source $source)
    {
        SecurityLog::record('ai_news.source_deleted', $request->user(), ['source' => $source->id, 'name' => $source->name], 'warn');
        $source->delete();

        return redirect()->route('admin.ai-news.sources')->with('ok', t('উৎস মুছে ফেলা হয়েছে।', 'Source deleted.'));
    }

    /* ---------- Testing lab ---------- */
    public function testing(Request $request)
    {
        $sources = Source::orderBy('id')->get();
        $current = $sources->firstWhere('id', (int) $request->query('source')) ?? $sources->first();

        return view('admin.ai-news.testing', ['sources' => $sources, 'current' => $current, 'urlResult' => session('url_result')]);
    }

    public function runTest(Request $request, Source $source, SourceTester $tester)
    {
        @set_time_limit(150);
        $report = $tester->run($source);
        SecurityLog::record('ai_news.source_tested', $request->user(), ['source' => $source->id, 'overall' => $report['overall']]);

        return redirect()->route('admin.ai-news.testing', ['source' => $source->id]);
    }

    public function useFeed(Request $request, Source $source)
    {
        $url = (string) $request->validate(['feed_url' => ['required', 'url', 'max:500']])['feed_url'];
        abort_unless(SafeUrl::check($url), 422);
        $source->update(['feed_url' => $url]);

        return back()->with('ok', t('ফিড সংরক্ষিত হয়েছে।', 'Feed saved.'));
    }

    public function testUrl(Request $request, Fetcher $fetcher, RobotsTxt $robots, ArticleExtractor $extractor)
    {
        $url = (string) $request->validate(['url' => ['required', 'url', 'max:1000']])['url'];
        $result = ['url' => $url];
        if (! SafeUrl::check($url)) {
            $result['error'] = t('শুধু সর্বজনীন https লিংক চলবে।', 'Only public https links are allowed.');
        } elseif (! $robots->allows($url)) {
            $result['error'] = t('সাইটের robots.txt আমাদের এই পাতা পড়তে দেয় না।', 'The site\'s robots.txt does not allow us to read this page.');
        } else {
            $a = $fetcher->get($url);
            if (! $a['ok']) {
                $result['error'] = $a['error'];
            } else {
                $x = $extractor->extract($a['body']);
                $result += ['title' => $x['title'], 'published_at' => $x['published_at']?->toIso8601String(), 'author' => $x['author'], 'method' => $x['method'], 'chars' => mb_strlen($x['text']), 'preview' => mb_substr($x['text'], 0, 220)];
            }
        }

        return back()->with('url_result', $result);
    }

    /* ---------- Discovered news ---------- */
    public function discovered(Request $request)
    {
        $q = DiscoveredItem::with('source')->orderByDesc('published_at')->orderByDesc('id');
        if ($s = (int) $request->query('source')) {
            $q->where('source_id', $s);
        }
        $status = $request->query('status', 'new');
        if (in_array($status, ['new', 'ignored', 'used'], true)) {
            $q->where('status', $status);
        }

        return view('admin.ai-news.discovered', ['items' => $q->paginate(40)->withQueryString(), 'sources' => Source::orderBy('id')->get(), 'status' => $status]);
    }

    public function discoverNow(Request $request, Source $source, Discovery $discovery)
    {
        @set_time_limit(150);
        $r = $discovery->discover($source, 3, 500);
        SecurityLog::record('ai_news.discovered', $request->user(), ['source' => $source->id] + $r);

        return back()->with($r['error'] ? 'error' : 'ok', $r['error'] ?? t("পাওয়া গেছে {$r['found']}, নতুন {$r['new']}, পাঠ্য সংগ্রহ {$r['extracted']}", "Found {$r['found']}, new {$r['new']}, text collected {$r['extracted']}"));
    }

    public function item(DiscoveredItem $item)
    {
        return view('admin.ai-news.item', ['item' => $item->load('source'), 'related' => $this->related($item), 'reports' => Report::whereHas('items', fn ($q) => $q->whereKey($item->id))->latest()->get()]);
    }

    public function extractItem(DiscoveredItem $item, Discovery $discovery)
    {
        $ok = $discovery->extract($item);

        return back()->with($ok ? 'ok' : 'error', $ok ? t('পাঠ্য সংগ্রহ হয়েছে।', 'Text collected.') : t('পাঠ্য সংগ্রহ করা যায়নি।', 'Could not collect text.'));
    }

    public function setItemStatus(Request $request, DiscoveredItem $item)
    {
        $item->update(['status' => $request->validate(['status' => ['required', 'in:new,ignored']])['status']]);

        return back();
    }

    private function validated(Request $request, ?Source $source = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'homepage_url' => ['required', 'url', 'starts_with:https://', 'max:255'],
            'feed_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        foreach (['homepage_url', 'feed_url'] as $k) {
            if (! empty($data[$k]) && ! SafeUrl::check($data[$k])) {
                throw ValidationException::withMessages([$k => t('শুধু সর্বজনীন https ঠিকানা চলবে।', 'Only public https addresses are allowed.')]);
            }
        }
        $data['homepage_url'] = rtrim($data['homepage_url'], '/');
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }

    /* ---------- AI reports ---------- */
    public function generate(Request $request, ReportWriter $writer)
    {
        $ids = $request->validate(['items' => ['required', 'array', 'min:1', 'max:6'], 'items.*' => ['integer']])['items'];
        $items = DiscoveredItem::with('source')->whereIn('id', $ids)->get();
        abort_if($items->isEmpty(), 422);
        @set_time_limit(240);
        try {
            $report = $writer->generate($items, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ai-news.report', $report);
    }

    public function reports(Request $request, string $view = 'generated')
    {
        $statuses = $view === 'archive' ? ['approved', 'drafted', 'rejected'] : ['needs_review', 'insufficient', 'failed'];

        return view('admin.ai-news.reports', ['view' => $view, 'reports' => Report::with(['items.source', 'creator', 'post'])->whereIn('status', $statuses)->latest()->paginate(30)]);
    }

    public function archive(Request $request)
    {
        return $this->reports($request, 'archive');
    }

    public function report(Report $report)
    {
        return view('admin.ai-news.report', ['report' => $report->load(['items.source', 'creator', 'reviewer', 'post']), 'categories' => Category::whereNull('parent_id')->orderBy('position')->get()]);
    }

    public function updateReport(Request $request, Report $report, ReportWriter $writer)
    {
        abort_unless($report->status === 'needs_review', 409);
        $data = $request->validate(['headline' => ['required', 'string', 'max:160'], 'summary' => ['nullable', 'string', 'max:300'], 'body' => ['required', 'string', 'max:20000']]);
        $paras = array_values(array_filter(array_map('trim', preg_split("/\R\s*\R/u", $data['body']))));
        $texts = $report->items->pluck('extracted_text')->filter()->all();
        $update = ['headline' => $data['headline'], 'summary' => $data['summary'], 'body' => $paras];
        if ($texts) {
            $update['copy_check'] = $writer->copyCheck($data['headline']."\n".implode("\n", $paras), $texts);
        }
        $report->update($update);
        SecurityLog::record('ai_news.report_edited', $request->user(), ['report' => $report->id]);

        return back()->with('ok', t('সংরক্ষিত হয়েছে, অনুলিপি যাচাই আবার চালানো হয়েছে।', 'Saved; the copy check ran again.'));
    }

    public function reviseReport(Request $request, Report $report, ReportWriter $writer)
    {
        abort_unless($report->status === 'needs_review', 409);
        @set_time_limit(240);
        try {
            $writer->revise($report->load('items'), $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', mb_substr($e->getMessage(), 0, 300));
        }

        return back()->with($report->fresh()->copy_check['flagged'] ? 'error' : 'ok', $report->fresh()->copy_check['flagged']
            ? t('পুনর্লিখন হয়েছে, তবে কিছু অংশ এখনো মিলে আছে; সেগুলো নিজে সম্পাদনা করুন।', 'Rewritten, but some parts still match; edit them by hand.')
            : t('পুনর্লিখন হয়েছে; অনুলিপি যাচাই এখন পরিষ্কার।', 'Rewritten; the copy check is now clean.'));
    }

    public function approveReport(Request $request, Report $report)
    {
        abort_unless($report->status === 'needs_review', 409);
        $data = $request->validate(['category' => ['required', 'exists:categories,slug'], 'reviewed' => ['accepted']]);
        // The copy check advises; the editor decides. Approving with matches is allowed and recorded in the security log.
        $cat = Category::where('slug', $data['category'])->whereNull('parent_id')->firstOrFail();
        $post = app(ReportWriter::class)->toDraft($report, $cat, $request->user(), $request->user());

        return redirect()->route('admin.posts.edit', $post)->with('ok', t('খসড়া তৈরি হয়েছে। ছবি যোগ করে, পড়ে নিয়ে প্রকাশ করুন।', 'Draft created. Add a photo, read it through, then publish.'));
    }

    public function rejectReport(Request $request, Report $report)
    {
        abort_if(in_array($report->status, ['approved', 'drafted'], true), 409);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        $report->update(['status' => 'rejected', 'review_note' => $note, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        SecurityLog::record('ai_news.report_rejected', $request->user(), ['report' => $report->id]);

        return redirect()->route('admin.ai-news.generated')->with('ok', t('বাতিল করা হয়েছে।', 'Rejected.'));
    }

    /** Same story from other sources: shared title words within two days. */
    private function related(DiscoveredItem $item): Collection
    {
        $tok = fn (string $t) => array_unique(array_filter(preg_split('/[\s\p{P}।]+/u', mb_strtolower($t)), fn ($w) => mb_strlen($w) >= 3));
        $mine = $tok($item->title);
        if (! $mine) {
            return collect();
        }
        $at = $item->published_at ?? $item->created_at;

        return DiscoveredItem::with('source')->where('id', '!=', $item->id)
            ->whereBetween('published_at', [$at->copy()->subDays(2), $at->copy()->addDays(2)])
            ->latest('published_at')->limit(400)->get()
            ->map(function ($o) use ($tok, $mine) {
                $theirs = $tok($o->title);
                $o->score = $theirs ? count(array_intersect($mine, $theirs)) / count(array_unique(array_merge($mine, $theirs))) : 0;

                return $o;
            })->filter(fn ($o) => $o->score >= 0.18)->sortByDesc('score')->take(8)->values();
    }
}
