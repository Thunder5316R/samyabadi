<?php

namespace App\Services\AiNews;

use App\Support\SafeUrl;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The only way the AI News module reaches other websites.
 * Every hop (including redirects) passes the SSRF guard, responses are size-capped,
 * and requests identify the bot honestly so site owners can see and block it.
 */
class Fetcher
{
    public const MAX_BYTES = 10_000_000; // big news homepages can exceed 3 MB

    public const MAX_REDIRECTS = 3;

    public static function userAgent(): string
    {
        return 'SamyabadiNewsBot/1.0 (+'.rtrim((string) config('app.url'), '/').'/robots.txt)';
    }

    /** @return array{ok: bool, status: int, url: string, type: string, body: string, error: ?string} */
    public function get(string $url, int $timeout = 15): array
    {
        $current = $url;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            if (! SafeUrl::check($current)) {
                return $this->fail($current, 'URL is not allowed (must be public https)');
            }
            try {
                $res = Http::timeout($timeout)->connectTimeout(8)->withoutRedirecting()
                    ->withHeaders(['User-Agent' => self::userAgent(), 'Accept' => 'text/html,application/xhtml+xml,application/xml,application/rss+xml,application/atom+xml;q=0.9,*/*;q=0.5', 'Accept-Language' => 'bn,en;q=0.8'])
                    ->get($current);
            } catch (Throwable $e) {
                return $this->fail($current, 'Connection failed: '.mb_substr($e->getMessage(), 0, 160));
            }
            if ($res->redirect()) {
                $loc = (string) $res->header('Location');
                if ($loc === '') {
                    return $this->fail($current, 'Redirect without a location');
                }
                $current = $this->absolute($loc, $current);

                continue;
            }
            $body = (string) $res->body();
            if (strlen($body) > self::MAX_BYTES) {
                return $this->fail($current, 'Response too large', $res->status());
            }

            return ['ok' => $res->successful(), 'status' => $res->status(), 'url' => $current, 'type' => strtolower((string) $res->header('Content-Type')), 'body' => $body, 'error' => $res->successful() ? null : 'HTTP '.$res->status()];
        }

        return $this->fail($current, 'Too many redirects');
    }

    public function absolute(string $href, string $base): string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5));
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https').'://'.($b['host'] ?? '');
        if (str_starts_with($href, '//')) {
            return ($b['scheme'] ?? 'https').':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }
        $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/');

        return $origin.$dir.$href;
    }

    private function fail(string $url, string $error, int $status = 0): array
    {
        return ['ok' => false, 'status' => $status, 'url' => $url, 'type' => '', 'body' => '', 'error' => $error];
    }
}
