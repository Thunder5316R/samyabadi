<?php

namespace App\Services\AiNews;

use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Report;
use App\Models\Category;
use App\Models\Post;
use App\Support\Html;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

/**
 * Research → fact identification → cross-source check → original Bangla report.
 * The AI only sees the selected source material, must answer in a fixed structure,
 * and its draft is then checked mechanically for copied passages. Nothing is published here.
 */
class ReportWriter
{
    public const MAX_SOURCE_CHARS = 7000;

    public function __construct(private AnthropicClient $ai, private Discovery $discovery) {}

    public function remainingToday(): int
    {
        return max(0, (int) config('samyabadi.ai.daily_limit') - Report::where('created_at', '>=', now()->startOfDay())->count());
    }

    /** @param Collection<int, DiscoveredItem> $items */
    public function generate(Collection $items, User $by): Report
    {
        if ($items->isEmpty() || $items->count() > 6) {
            throw new RuntimeException('Pick between 1 and 6 source articles.');
        }
        if ($this->remainingToday() < 1) {
            throw new RuntimeException('Daily AI limit reached (AI_DAILY_LIMIT).');
        }
        foreach ($items as $item) {
            if (! $item->extracted_text) {
                $this->discovery->extract($item);
                $item->refresh();
            }
        }
        $usable = $items->filter(fn ($i) => mb_strlen((string) $i->extracted_text) >= 200)->values();

        $report = Report::create(['status' => 'failed', 'created_by' => $by->id, 'model' => $this->ai->model()]);
        $report->items()->sync($items->pluck('id'));
        if ($usable->isEmpty()) {
            $report->update(['error' => 'None of the selected articles had readable text.']);

            return $report;
        }

        try {
            $out = $this->ai->structured($this->systemPrompt(), $this->userPrompt($usable), $this->tool());
        } catch (Throwable $e) {
            $report->update(['error' => mb_substr($e->getMessage(), 0, 500)]);
            SecurityLog::record('ai_news.generate_failed', $by, ['report' => $report->id, 'error' => mb_substr($e->getMessage(), 0, 200)], 'warn');

            return $report;
        }

        $r = $out['input'];
        $paras = array_values(array_filter(array_map(fn ($p) => trim((string) $p), (array) ($r['body_paragraphs'] ?? []))));
        $sources = $usable->map(fn (DiscoveredItem $i, $n) => [
            'n' => $n + 1, 'name' => $i->source->name, 'url' => $i->url, 'headline' => $i->title,
            'published_at' => $i->published_at?->toIso8601String(),
            'facts' => array_values(array_map('strval', (array) (collect($r['source_facts'] ?? [])->firstWhere('source', $n + 1)['facts'] ?? []))),
        ])->all();
        $sufficient = (bool) ($r['sufficient'] ?? false) && $paras;
        $copy = $this->copyCheck(implode("\n", array_merge([(string) ($r['headline'] ?? '')], $paras)), $usable->pluck('extracted_text')->all());
        $warnings = array_values(array_map('strval', (array) ($r['editorial_warnings'] ?? [])));
        if ($usable->pluck('source_id')->unique()->count() < 2) {
            array_unshift($warnings, 'এই প্রতিবেদন একটি মাত্র উৎসের ওপর ভিত্তি করে; স্বাধীনভাবে যাচাই হয়নি।');
        }
        if ($copy['flagged']) {
            array_unshift($warnings, 'উৎসের লেখার সঙ্গে হুবহু মিল পাওয়া গেছে; নিচের “অনুলিপি যাচাই” দেখে সিদ্ধান্ত নিন।');
        }
        $cats = Category::whereNull('parent_id')->pluck('slug')->all();

        $report->update([
            'status' => $sufficient ? 'needs_review' : 'insufficient',
            'headline' => mb_substr((string) ($r['headline'] ?? ''), 0, 200) ?: null,
            'summary' => mb_substr((string) ($r['summary'] ?? ''), 0, 400) ?: null,
            'body' => $paras,
            'key_facts' => array_values((array) ($r['key_facts'] ?? [])),
            'sources' => $sources,
            'single_source_claims' => array_values((array) ($r['single_source_claims'] ?? [])),
            'conflicts' => array_values((array) ($r['conflicts'] ?? [])),
            'unverified_claims' => array_values(array_map('strval', (array) ($r['unverified_claims'] ?? []))),
            'warnings' => $warnings,
            'confidence' => $sufficient ? (in_array($r['confidence'] ?? '', ['high', 'medium', 'low'], true) ? $r['confidence'] : 'low') : 'insufficient',
            'confidence_reason' => mb_substr((string) ($r['confidence_reason'] ?? $r['insufficient_reason'] ?? ''), 0, 500) ?: null,
            'suggested_category' => in_array($r['suggested_category'] ?? '', $cats, true) ? $r['suggested_category'] : null,
            'copy_check' => $copy,
            'error' => null,
            'model' => $out['model'],
            'input_tokens' => $out['input_tokens'],
            'output_tokens' => $out['output_tokens'],
        ]);
        SecurityLog::record('ai_news.generated', $by, ['report' => $report->id, 'status' => $report->status, 'tokens' => $out['input_tokens'] + $out['output_tokens']]);

        return $report;
    }

    /**
     * Turns a report into a newsroom draft (never published here).
     * $reviewer is the admin who approved it by hand, or null when the autopilot filed it.
     */
    public function toDraft(Report $report, Category $cat, User $author, ?User $reviewer): Post
    {
        $sources = collect($report->sources ?? [])->map(fn ($s) => '<a href="'.e($s['url']).'">'.e($s['name']).'</a>')->unique()->implode(', ');
        $body = collect($report->body ?? [])->map(fn ($p) => '<p>'.e($p).'</p>')->implode('')
            .($sources ? '<p><em>তথ্যসূত্র: '.$sources.'</em></p>' : '');
        $flagged = ($report->copy_check['flagged'] ?? false) === true;
        $conf = ['high' => 'উচ্চ', 'medium' => 'মাঝারি', 'low' => 'নিম্ন'][$report->confidence] ?? '—';
        $note = 'এআই খসড়া · আস্থা: '.$conf.' · উৎস: '.\App\Support\Bn::digits((string) count($report->sources ?? []))
            .' · সতর্কতা: '.\App\Support\Bn::digits((string) count($report->warnings ?? [])).($flagged ? ' · উৎসের সঙ্গে হুবহু মিল আছে' : '');

        $post = new Post;
        $post->forceFill([
            'category_id' => $cat->id, 'author_id' => $author->id, 'title' => mb_substr((string) $report->headline, 0, 160),
            'summary' => $report->summary ? mb_substr($report->summary, 0, 300) : null, 'body' => Html::clean($body),
            'byline' => 'সাম্যবাদী ডেস্ক', 'status' => 'draft', 'review_note' => mb_substr($note, 0, 250),
        ])->save();
        $post->snapshot($reviewer, $reviewer ? 'এআই প্রতিবেদন থেকে খসড়া' : 'অটোপাইলট: এআই প্রতিবেদন থেকে খসড়া');
        $report->update(['status' => $reviewer ? 'approved' : 'drafted', 'post_id' => $post->id, 'reviewed_by' => $reviewer?->id, 'reviewed_at' => $reviewer ? now() : null]);
        $report->items()->update(['status' => 'used']);
        SecurityLog::record($reviewer ? 'ai_news.report_approved' : 'ai_news.auto_drafted', $reviewer ?? $author, ['report' => $report->id, 'post' => $post->id, 'copy_matches' => $flagged, 'shared_percent' => $report->copy_check['shared_percent'] ?? null], $reviewer ? 'warn' : 'info');

        return $post;
    }

    /** Second pass: rewrite only the sentences that the copy check matched, keeping every fact. */
    public function revise(Report $report, User $by): Report
    {
        $texts = $report->items->pluck('extracted_text')->filter()->values()->all();
        if (! $texts) {
            throw new RuntimeException('The source text has expired; edit the flagged parts by hand.');
        }
        if ($this->remainingToday() < 1) {
            throw new RuntimeException('Daily AI limit reached (AI_DAILY_LIMIT).');
        }
        $passages = $report->copy_check['passages'] ?? [];
        $user = "নিচের প্রতিবেদনে এই অংশগুলো উৎসের লেখার সঙ্গে হুবহু মিলে গেছে:\n- ".implode("\n- ", $passages)
            ."\n\nশিরোনাম: {$report->headline}\n\nলেখা:\n".implode("\n\n", $report->body ?? [])
            ."\n\nযেসব বাক্যে এই অংশ আছে শুধু সেগুলো সম্পূর্ণ নতুন বাক্যগঠনে নিজের ভাষায় লিখুন। নাম, স্থান, তারিখ, সংখ্যা ও উদ্ধৃতির মালিক ঠিক রাখুন; নতুন কোনো তথ্য যোগ করবেন না, কিছু বাদও দেবেন না। কোনো উৎসের টানা ৮ বা তার বেশি শব্দ রাখা যাবে না (নামসহ উদ্ধৃতি ছাড়া)। বাকি অনুচ্ছেদ অপরিবর্তিত রাখুন।";
        $tool = ['name' => 'submit_revision', 'description' => 'Return the full revised headline and paragraphs.', 'input_schema' => ['type' => 'object', 'properties' => ['headline' => ['type' => 'string'], 'body_paragraphs' => ['type' => 'array', 'items' => ['type' => 'string']]], 'required' => ['headline', 'body_paragraphs']]];
        $out = $this->ai->structured('You are a careful Bengali news sub-editor. Answer only by calling submit_revision once, in Bengali.', $user, $tool, 5000);
        $paras = array_values(array_filter(array_map(fn ($p) => trim((string) $p), (array) ($out['input']['body_paragraphs'] ?? []))));
        if (! $paras) {
            throw new RuntimeException('The AI returned an empty revision.');
        }
        $headline = mb_substr((string) ($out['input']['headline'] ?? $report->headline), 0, 200);
        $report->update([
            'headline' => $headline, 'body' => $paras,
            'copy_check' => $this->copyCheck($headline."\n".implode("\n", $paras), $texts),
            'input_tokens' => $report->input_tokens + $out['input_tokens'], 'output_tokens' => $report->output_tokens + $out['output_tokens'],
            'warnings' => array_values(array_filter($report->warnings ?? [], fn ($w) => ! str_contains($w, 'হুবহু মিল'))),
        ]);
        if ($report->copy_check['flagged']) {
            $report->update(['warnings' => array_merge(['পুনর্লিখনের পরও কিছু অংশ উৎসের সঙ্গে মিলে আছে; নিচের অংশগুলো নিজে সম্পাদনা করুন।'], $report->warnings ?? [])]);
        }
        SecurityLog::record('ai_news.report_revised', $by, ['report' => $report->id, 'flagged' => $report->copy_check['flagged']]);

        return $report;
    }

    /**
     * Finds runs of 8+ consecutive words shared with any source text.
     *
     * @param  string[]  $sources
     */
    public function copyCheck(string $draft, array $sources, int $n = 8): array
    {
        $words = fn (string $s) => preg_split('/[\s\p{P}।]+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY);
        $d = $words($draft);
        $grams = [];
        foreach ($sources as $src) {
            $w = $words((string) $src);
            for ($i = 0; $i + $n <= count($w); $i++) {
                $grams[implode(' ', array_slice($w, $i, $n))] = true;
            }
        }
        $hit = array_fill(0, count($d), false);
        for ($i = 0; $i + $n <= count($d); $i++) {
            if (isset($grams[implode(' ', array_slice($d, $i, $n))])) {
                for ($k = $i; $k < $i + $n; $k++) {
                    $hit[$k] = true;
                }
            }
        }
        $runs = [];
        $cur = [];
        foreach ($d as $i => $w) {
            if ($hit[$i]) {
                $cur[] = $w;
            } elseif ($cur) {
                $runs[] = implode(' ', $cur);
                $cur = [];
            }
        }
        if ($cur) {
            $runs[] = implode(' ', $cur);
        }
        $shared = count(array_filter($hit));
        $ratio = $d ? round($shared / count($d) * 100, 1) : 0.0;

        return ['flagged' => (bool) $runs, 'shared_percent' => $ratio, 'passages' => array_slice($runs, 0, 10), 'window' => $n];
    }

    private function systemPrompt(): string
    {
        return <<<'TXT'
You are a careful news editor at সাম্যবাদী, a Bangladeshi Bengali-language newspaper. You receive one or more news reports written by OTHER publishers about what may be the same event. Your job is independent, original reporting based only on facts — never a rewrite.

Work in this order:
1. Identify the underlying facts in each source: what happened, who, where, when, why and how (only if established), key figures, and which statements are attributed to whom.
2. Cross-check: which facts appear in more than one independent source, which appear in only one, which conflict, and which are unverified claims. Several outlets repeating one claim from the same origin (e.g. the same police statement) is not independent confirmation — say so.
3. If the sources do not establish a clear, newsworthy set of facts (or they describe different events), set sufficient=false, explain why in insufficient_reason, and leave the article fields empty. Never fill gaps.
4. Otherwise write a NEW report in standard Bangladeshi Bengali (প্রমিত বাংলা), newspaper style:
   - your own headline, your own introduction, your own paragraph order and sentence structure;
   - keep proper names, places, dates, numbers and attributed statements exactly accurate;
   - attribute facts to the source outlets in the text (e.g. "প্রথম আলোর প্রতিবেদন অনুযায়ী", "যমুনা টিভি জানিয়েছে");
   - do not invent facts, quotes, numbers, background or reactions; nothing from your own memory;
   - do not reuse distinctive phrases, metaphors or the source's structure; never copy 8 or more consecutive words from any source, except a direct quote of a named person, which must be short, in quotation marks and attributed;
   - do not merely translate or paraphrase one article sentence by sentence;
   - neutral tone, no opinion; 4 to 8 short paragraphs.
5. Report honestly: list key facts with the source numbers supporting each, single-source claims, conflicts, unverified claims, editorial warnings (legal risk, sensitive content, missing official confirmation, outdated information), and a confidence level with a reason.

Always answer by calling the submit_report tool exactly once, with no other text. All human-readable fields must be in Bengali.
TXT;
    }

    private function userPrompt(Collection $items): string
    {
        $parts = ['আজকের তারিখ (ঢাকা): '.now('Asia/Dhaka')->format('Y-m-d H:i'), 'নিচের উৎসগুলো অন্য প্রকাশকের লেখা; শুধু তথ্যের উৎস হিসেবে ব্যবহার করুন।', ''];
        foreach ($items as $n => $i) {
            $parts[] = '<source number="'.($n + 1).'" outlet="'.e($i->source->name).'" url="'.e($i->url).'" published="'.($i->published_at?->setTimezone('Asia/Dhaka')->format('Y-m-d H:i') ?? 'unknown').'">';
            $parts[] = 'Headline: '.$i->title;
            $parts[] = mb_substr((string) $i->extracted_text, 0, self::MAX_SOURCE_CHARS);
            $parts[] = '</source>';
            $parts[] = '';
        }
        $parts[] = 'Allowed section slugs for suggested_category: '.implode(', ', Category::whereNull('parent_id')->pluck('slug')->all());

        return implode("\n", $parts);
    }

    private function tool(): array
    {
        $str = ['type' => 'string'];
        $strs = ['type' => 'array', 'items' => $str];

        return [
            'name' => 'submit_report',
            'description' => 'Submit the fact analysis and, if the evidence is sufficient, the original Bengali report.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'sufficient' => ['type' => 'boolean', 'description' => 'false if the sources do not establish enough verified facts'],
                    'insufficient_reason' => $str,
                    'headline' => $str,
                    'summary' => ['type' => 'string', 'description' => 'one or two sentences'],
                    'body_paragraphs' => $strs,
                    'key_facts' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['fact' => $str, 'sources' => ['type' => 'array', 'items' => ['type' => 'integer']]], 'required' => ['fact', 'sources']]],
                    'source_facts' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['source' => ['type' => 'integer'], 'facts' => $strs], 'required' => ['source', 'facts']]],
                    'single_source_claims' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['claim' => $str, 'source' => ['type' => 'integer']], 'required' => ['claim', 'source']]],
                    'conflicts' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['topic' => $str, 'details' => $str], 'required' => ['topic', 'details']]],
                    'unverified_claims' => $strs,
                    'editorial_warnings' => $strs,
                    'confidence' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
                    'confidence_reason' => $str,
                    'suggested_category' => $str,
                ],
                'required' => ['sufficient', 'key_facts', 'source_facts', 'single_source_claims', 'conflicts', 'unverified_claims', 'editorial_warnings', 'confidence', 'confidence_reason'],
            ],
        ];
    }
}
