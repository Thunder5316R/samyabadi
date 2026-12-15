<?php

namespace App\Services\AiNews;

use App\Models\AiNews\Source;

/**
 * News Source Testing Lab: checks, with real requests, whether a source can be read politely and usefully.
 * Every step reports what was actually observed; nothing is assumed.
 */
class SourceTester
{
    public const COMMON_FEEDS = ['/feed', '/feed/', '/rss', '/rss.xml', '/feed.xml', '/feeds/rss', '/sitemap-news.xml', '/news-sitemap.xml', '/sitemap/news.xml'];

    public function __construct(private Fetcher $fetcher, private RobotsTxt $robots, private FeedParser $feeds, private ArticleExtractor $extractor) {}

    public function run(Source $source): array
    {
        $steps = [];
        $home = rtrim($source->homepage_url, '/');

        // 1. Homepage
        $h = $this->fetcher->get($home);
        $steps[] = $this->step('homepage', $h['ok'] ? 'pass' : 'fail', $h['ok'] ? "HTTP {$h['status']} · ".number_format(strlen($h['body']) / 1024, 0).' KB' : (string) $h['error'], ['final_url' => $h['url']]);

        // 2. robots.txt
        $rb = $this->robots->load($home);
        $homeAllowed = $this->robots->allows($home.'/');
        $steps[] = $this->step('robots', $rb['error'] ? 'fail' : ($homeAllowed ? 'pass' : 'warn'),
            ($rb['found'] ? 'robots.txt found' : ($rb['error'] ? 'robots.txt unreadable ('.$rb['error'].') — treating site as disallowed' : 'No robots.txt (HTTP '.$rb['status'].')'))
            .' · '.count($rb['rules']).' rules apply to us · homepage '.($homeAllowed ? 'allowed' : 'DISALLOWED'),
            ['sitemaps' => array_slice($rb['sitemaps'], 0, 10), 'rules' => array_slice($rb['rules'], 0, 25)]);

        // 3. Feeds and sitemaps
        $candidates = $source->feed_url ? [$source->feed_url] : $this->candidates($home, $h['ok'] ? $h['body'] : '', $rb['sitemaps']);
        $tried = [];
        $best = null;
        foreach (array_slice($candidates, 0, 10) as $url) {
            $res = $this->tryFeed($url);
            $tried[] = $res;
            if ($res['usable'] && (! $best || $res['score'] > $best['score'])) {
                $best = $res;
            }
            if ($best && $best['score'] >= 100) {
                break; // a fresh, working feed is enough; don't make needless requests to the publisher
            }
        }
        $steps[] = $this->step('feed', $best ? 'pass' : 'fail',
            $best ? "{$best['type']} · {$best['count']} items · newest: ".($best['newest'] ?? 'no date') : 'No readable feed or news sitemap found ('.count($tried).' tried)',
            ['tried' => $tried, 'suggested' => $best['url'] ?? null]);

        // 4. Sample article
        $sample = null;
        if ($best && $best['first']) {
            $art = $best['first'];
            if (! $this->robots->allows($art)) {
                $steps[] = $this->step('article', 'fail', 'robots.txt disallows article pages for our bot', ['url' => $art]);
            } else {
                $a = $this->fetcher->get($art);
                $x = $a['ok'] ? $this->extractor->extract($a['body']) : null;
                $len = $x ? mb_strlen($x['text']) : 0;
                $status = ! $a['ok'] ? 'fail' : ($len >= 300 && $x['title'] ? 'pass' : 'warn');
                $sample = ['url' => $a['url'], 'title' => $x['title'] ?? null, 'published_at' => $x['published_at']?->toIso8601String(), 'author' => $x['author'] ?? null, 'method' => $x['method'] ?? null, 'chars' => $len, 'words' => $x ? count(preg_split('/\s+/u', trim($x['text']), -1, PREG_SPLIT_NO_EMPTY)) : 0, 'preview' => $x ? mb_substr($x['text'], 0, 220) : null];
                $steps[] = $this->step('article', $status, $a['ok'] ? "Extracted {$len} characters via ".($x['method'] ?? '?') : (string) $a['error'], $sample);
            }
        } else {
            $steps[] = $this->step('article', 'fail', 'Skipped: no article link to test', []);
        }

        $statuses = array_column($steps, 'status');
        $overall = in_array('fail', $statuses, true) ? 'fail' : (in_array('warn', $statuses, true) ? 'warn' : 'pass');
        $report = ['ran_at' => now()->toIso8601String(), 'user_agent' => Fetcher::userAgent(), 'overall' => $overall, 'steps' => $steps];
        $source->forceFill(['last_test_at' => now(), 'last_test_status' => $overall, 'last_test_report' => $report])->save();

        return $report;
    }

    /** Fetch one feed URL (following one sitemap-index level) and summarise what it holds. */
    public function tryFeed(string $url): array
    {
        $r = ['url' => $url, 'usable' => false, 'type' => null, 'count' => 0, 'titled' => 0, 'newest' => null, 'first' => null, 'note' => null, 'score' => 0];
        if (! $this->robots->allows($url)) {
            return ['note' => 'disallowed by robots.txt'] + $r;
        }
        $f = $this->fetcher->get($url);
        if (! $f['ok']) {
            return ['note' => (string) $f['error']] + $r;
        }
        $p = $this->feeds->parse($f['body']);
        if ($p['type'] === 'sitemapindex' && $p['children']) {
            $child = $p['children'][0];
            $r['note'] = 'index → '.$child;
            if (! $this->robots->allows($child)) {
                return ['note' => 'child sitemap disallowed by robots.txt'] + $r;
            }
            $f = $this->fetcher->get($child);
            $p = $f['ok'] ? $this->feeds->parse($f['body']) : ['type' => 'invalid', 'items' => []];
        }
        $items = $p['items'];
        usort($items, fn ($a, $b) => ($b['published_at']?->timestamp ?? 0) <=> ($a['published_at']?->timestamp ?? 0));
        $r['type'] = $p['type'];
        $r['count'] = count($items);
        $r['titled'] = count(array_filter($items, fn ($i) => $i['title'] !== ''));
        $r['newest'] = $items[0]['published_at'] ?? null ? $items[0]['published_at']->toIso8601String() : null;
        $r['first'] = $items[0]['url'] ?? null;
        $r['usable'] = $r['count'] > 0;
        $fresh = $r['newest'] && now()->diffInHours($items[0]['published_at'], true) < 48;
        $r['score'] = $r['count'] + $r['titled'] * 2 + ($fresh ? 100 : 0) + ($p['type'] === 'rss' || $p['type'] === 'atom' ? 20 : 0);

        return $r;
    }

    public function candidates(string $home, string $html, array $sitemaps): array
    {
        $out = [];
        if ($html !== '' && preg_match_all('/<link\b[^>]*>/i', $html, $m)) {
            foreach ($m[0] as $tag) {
                if (preg_match('/type=["\']application\/(rss|atom)\+xml["\']/i', $tag) && preg_match('/href=["\']([^"\']+)["\']/i', $tag, $hm)) {
                    $out[] = $this->fetcher->absolute($hm[1], $home.'/');
                }
            }
        }
        foreach ($sitemaps as $s) {
            if (preg_match('/news/i', $s)) {
                $out[] = $s;
            }
        }
        foreach (self::COMMON_FEEDS as $path) {
            $out[] = $home.$path;
        }

        return array_values(array_unique(array_filter($out, fn ($u) => str_starts_with($u, 'https://'))));
    }

    private function step(string $key, string $status, string $detail, array $data): array
    {
        return compact('key', 'status', 'detail', 'data');
    }
}
