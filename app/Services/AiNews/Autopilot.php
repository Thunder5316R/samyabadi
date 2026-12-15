<?php

namespace App\Services\AiNews;

use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Report;
use App\Models\AiNews\Source;
use App\Models\Category;
use App\Models\SecurityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Hands-off pipeline: collect headlines → pick stories covered by several outlets → AI report → newsroom draft.
 * It never publishes. Robots.txt, the terms switch on each source, the daily AI limit and the safe fetcher still apply;
 * what it skips is the manual review step inside AI News, because the editor reviews the draft itself.
 */
class Autopilot
{
    private const STOP = ['এবং', 'থেকে', 'করে', 'করা', 'হয়ে', 'হয়েছে', 'নিয়ে', 'জন্য', 'সঙ্গে', 'তার', 'এই', 'যে', 'না', 'কি', 'আর', 'পর', 'মধ্যে', 'বলে', 'কথা', 'নতুন', 'আরও', 'আজ'];

    public function __construct(private Discovery $discovery, private ReportWriter $writer) {}

    public static function enabled(): bool
    {
        return Setting::get('ai_news_autopilot') === '1';
    }

    /** @return array{ran: bool, discovered: int, stories: int, drafts: int, insufficient: int, failed: int, note: ?string, log: string[]} */
    public function run(?int $max = null, bool $dryRun = false): array
    {
        $out = ['ran' => false, 'discovered' => 0, 'stories' => 0, 'drafts' => 0, 'insufficient' => 0, 'failed' => 0, 'note' => null, 'log' => []];
        $lock = Cache::lock('ai-news:autopilot', 1200);
        if (! $lock->get()) {
            $out['note'] = 'Another autopilot run is still in progress.';

            return $out;
        }
        try {
            $out['ran'] = true;
            $author = $this->author();
            if (! $author) {
                $out['note'] = 'No active admin account to file drafts under.';

                return $out;
            }

            // 1. "Discover now" for every source that is switched on (headlines only; text is read when a story is picked).
            if (! $dryRun) {
                foreach (Source::where('is_active', true)->get() as $source) {
                    if ($source->canDiscover()) {
                        $r = $this->discovery->discover($source, 0, 0);
                        $out['discovered'] += $r['new'];
                        $out['log'][] = $source->name.': '.($r['error'] ?? "new {$r['new']}");
                    }
                }
            }

            // 2. Choose stories.
            $stories = $this->pick();
            $out['stories'] = $stories->count();
            $max = min($max ?? max(1, (int) Setting::get('ai_news_autopilot_per_run', '3')), $this->writer->remainingToday());
            if ($max < 1) {
                $out['note'] = 'Daily AI limit reached (AI_DAILY_LIMIT).';
            }

            // 3. Write and file as drafts.
            foreach ($stories->take(max(0, $max)) as $items) {
                $label = $items->first()->title.' ['.$items->map(fn ($i) => $i->source->name)->unique()->implode(' + ').']';
                if ($dryRun) {
                    $out['log'][] = 'would write: '.$label;

                    continue;
                }
                try {
                    $report = $this->writer->generate($items, $author);
                } catch (Throwable $e) {
                    $out['failed']++;
                    $out['note'] = mb_substr($e->getMessage(), 0, 200);
                    break;
                }
                if ($report->status === 'failed') {
                    // Usually an API or network problem: stop instead of burning the daily limit, and retry next run.
                    $out['failed']++;
                    $out['note'] = $report->error;
                    $out['log'][] = 'failed: '.$label;
                    break;
                }
                DiscoveredItem::whereIn('id', $items->pluck('id'))->update(['status' => 'used']);
                if ($report->status !== 'needs_review') {
                    $out['insufficient']++;
                    $out['log'][] = 'not enough evidence: '.$label;

                    continue;
                }
                if (($report->copy_check['flagged'] ?? false) && $this->writer->remainingToday() > 0) {
                    try {
                        $this->writer->revise($report->load('items'), $author); // one automatic rewrite of copied wording
                    } catch (Throwable) {
                        // keep the first version; the warning stays on the draft
                    }
                }
                $cat = Category::where('slug', $report->suggested_category ?: 'national')->whereNull('parent_id')->first() ?? Category::whereNull('parent_id')->orderBy('position')->firstOrFail();
                $post = $this->writer->toDraft($report->fresh(), $cat, $author, null);
                $out['drafts']++;
                $out['log'][] = "draft #{$post->id}: {$post->title}";
            }

            if (! $dryRun) {
                Discovery::purge();
                Setting::put('ai_news_autopilot_last', json_encode(['at' => now()->toIso8601String()] + array_diff_key($out, ['log' => 1]), JSON_UNESCAPED_UNICODE));
                SecurityLog::record('ai_news.autopilot', $author, array_diff_key($out, ['log' => 1, 'ran' => 1]));
            }

            return $out;
        } finally {
            $lock->release();
        }
    }

    /**
     * Groups fresh headlines that describe the same story across different outlets.
     * Stories carried by more outlets come first, then the newest.
     *
     * @return Collection<int, Collection<int, DiscoveredItem>>
     */
    public function pick(): Collection
    {
        $hours = max(1, (int) Setting::get('ai_news_autopilot_max_age', '12'));
        $minSources = max(1, (int) Setting::get('ai_news_autopilot_min_sources', '2'));
        $active = Source::where('is_active', true)->whereNotNull('terms_confirmed_at')->pluck('id');
        $items = DiscoveredItem::with('source')->where('status', 'new')->whereIn('source_id', $active)
            ->where('published_at', '>=', now()->subHours($hours))->orderByDesc('published_at')->limit(800)->get();
        $keys = $items->mapWithKeys(fn ($i) => [$i->id => self::keys($i->title)]);
        // Stories already written in the last two days are not written again.
        $done = DiscoveredItem::where('status', 'used')->where('updated_at', '>=', now()->subDays(2))->pluck('title')->map(fn ($t) => self::keys($t));

        $taken = [];
        $stories = collect();
        foreach ($items as $seed) {
            if (isset($taken[$seed->id]) || count($keys[$seed->id]) < 3 || $done->contains(fn ($k) => self::same($keys[$seed->id], $k))) {
                continue;
            }
            $best = [];
            foreach ($items as $o) {
                if (isset($taken[$o->id]) || $o->source_id === $seed->source_id || abs($o->published_at->diffInHours($seed->published_at)) > 12) {
                    continue;
                }
                $score = self::score($keys[$seed->id], $keys[$o->id]);
                if ($score >= 0.5 && self::shared($keys[$seed->id], $keys[$o->id]) >= 3 && $score > ($best[$o->source_id][0] ?? 0)) {
                    $best[$o->source_id] = [$score, $o];
                }
            }
            $group = collect([$seed])->merge(collect($best)->map(fn ($b) => $b[1])->values());
            if ($group->count() < $minSources) {
                continue;
            }
            foreach ($group as $g) {
                $taken[$g->id] = true;
            }
            $stories->push($group->take(4)->values());
        }

        return $stories->sortByDesc(fn ($g) => $g->count() * 1_000_000_000_000 + $g->first()->published_at->timestamp)->values();
    }

    /** Headline keywords: short prefixes so that inflected forms (গাজীপুরে / গাজীপুরের) still match. */
    public static function keys(string $title): array
    {
        $words = preg_split('/[\s\p{P}।|]+/u', mb_strtolower($title), -1, PREG_SPLIT_NO_EMPTY);
        $keys = [];
        foreach ($words as $w) {
            if (mb_strlen($w) >= 3 && ! in_array($w, self::STOP, true)) {
                $keys[mb_substr($w, 0, 5)] = true;
            }
        }

        return array_keys($keys);
    }

    private static function shared(array $a, array $b): int
    {
        return count(array_intersect($a, $b));
    }

    private static function score(array $a, array $b): float
    {
        $min = min(count($a), count($b));

        return $min ? self::shared($a, $b) / $min : 0.0;
    }

    private static function same(array $a, array $b): bool
    {
        return self::shared($a, $b) >= 3 && self::score($a, $b) >= 0.6;
    }

    private function author(): ?User
    {
        $id = (int) Setting::get('ai_news_autopilot_user', '0');

        return User::where('is_active', true)->where('role', 'admin')->orderByRaw('id = ? desc', [$id])->orderBy('id')->first();
    }
}
