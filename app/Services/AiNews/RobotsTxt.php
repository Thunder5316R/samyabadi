<?php

namespace App\Services\AiNews;

use Illuminate\Support\Facades\Cache;

/** Reads a site's robots.txt and answers whether our bot may fetch a path (longest-match rule, Allow wins ties). */
class RobotsTxt
{
    public const BOT = 'samyabadinewsbot';

    public function __construct(private Fetcher $fetcher) {}

    /** @return array{found: bool, status: int, rules: array<int, array{0: string, 1: string}>, sitemaps: string[], error: ?string} */
    public function load(string $anyUrl): array
    {
        $p = parse_url($anyUrl);
        $origin = 'https://'.($p['host'] ?? '');

        return Cache::remember('ai-robots:'.$origin, now()->addHours(6), function () use ($origin) {
            $r = $this->fetcher->get($origin.'/robots.txt', 10);
            if ($r['status'] === 404 || $r['status'] === 410) {
                return ['found' => false, 'status' => $r['status'], 'rules' => [], 'sitemaps' => [], 'error' => null];
            }
            if (! $r['ok']) {
                // Cannot read robots.txt (server error, blocked): be conservative and treat the whole site as disallowed.
                return ['found' => false, 'status' => $r['status'], 'rules' => [['disallow', '/']], 'sitemaps' => [], 'error' => $r['error']];
            }

            return ['found' => true, 'status' => $r['status'], 'error' => null] + self::parse($r['body']);
        });
    }

    public function allows(string $url): bool
    {
        return self::match($this->load($url)['rules'], parse_url($url, PHP_URL_PATH) ?: '/', (string) parse_url($url, PHP_URL_QUERY));
    }

    /** @return array{rules: array<int, array{0: string, 1: string}>, sitemaps: string[]} */
    public static function parse(string $txt): array
    {
        $groups = [];
        $agents = [];
        $inRules = false;
        $sitemaps = [];
        foreach (preg_split('/\R/', $txt) as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            $k = strtolower($k);
            if ($k === 'sitemap') {
                $sitemaps[] = $v;
            } elseif ($k === 'user-agent') {
                if ($inRules) {
                    $agents = [];
                    $inRules = false;
                }
                $agents[] = strtolower($v);
            } elseif ($k === 'allow' || $k === 'disallow') {
                $inRules = true;
                foreach ($agents as $a) {
                    if ($v !== '' || $k === 'allow') {
                        $groups[$a][] = [$k, $v];
                    } else {
                        $groups[$a] ??= []; // "Disallow:" (empty) means allow everything
                    }
                }
            }
        }
        $rules = $groups[self::BOT] ?? null;
        if ($rules === null) {
            foreach ($groups as $agent => $r) {
                if ($agent !== '*' && str_contains(self::BOT, $agent)) {
                    $rules = $r;
                    break;
                }
            }
        }

        return ['rules' => $rules ?? $groups['*'] ?? [], 'sitemaps' => array_values(array_unique($sitemaps))];
    }

    public static function match(array $rules, string $path, string $query = ''): bool
    {
        $target = $path.($query !== '' ? '?'.$query : '');
        $best = null;
        $bestLen = -1;
        foreach ($rules as [$type, $pattern]) {
            if ($pattern === '') {
                continue;
            }
            $re = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($pattern, '#')).'#';
            if (preg_match($re, $target) && (strlen($pattern) > $bestLen || (strlen($pattern) === $bestLen && $type === 'allow'))) {
                $best = $type;
                $bestLen = strlen($pattern);
            }
        }

        return $best !== 'disallow';
    }
}
