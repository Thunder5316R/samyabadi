<?php

namespace App\Services\AiNews;

use App\Models\AiNews\DiscoveredItem;
use App\Models\AiNews\Source;
use App\Models\Setting;

/** Reads each approved source's feed, stores new headlines, and collects research text for the newest ones. */
class Discovery
{
    public function __construct(private Fetcher $fetcher, private RobotsTxt $robots, private FeedParser $feeds, private ArticleExtractor $extractor) {}

    /** @return array{found: int, new: int, extracted: int, error: ?string} */
    public function discover(Source $source, int $extractLimit = 5, int $pauseMs = 1000): array
    {
        $result = ['found' => 0, 'new' => 0, 'extracted' => 0, 'error' => null];
        if (! $source->canDiscover()) {
            $result['error'] = 'Source is off, has no feed, or its terms are not confirmed';

            return $this->finish($source, $result);
        }
        if (! $this->robots->allows($source->feed_url)) {
            $result['error'] = 'robots.txt disallows the feed';

            return $this->finish($source, $result);
        }
        $f = $this->fetcher->get($source->feed_url);
        $p = $f['ok'] ? $this->feeds->parse($f['body']) : null;
        if ($p && $p['type'] === 'sitemapindex' && $p['children'] && $this->robots->allows($p['children'][0])) {
            $f = $this->fetcher->get($p['children'][0]);
            $p = $f['ok'] ? $this->feeds->parse($f['body']) : null;
        }
        if (! $p || ! $p['items']) {
            $result['error'] = $f['ok'] ? 'Feed had no readable items' : (string) $f['error'];

            return $this->finish($source, $result);
        }

        $items = $p['items'];
        usort($items, fn ($a, $b) => ($b['published_at']?->timestamp ?? 0) <=> ($a['published_at']?->timestamp ?? 0));
        foreach (array_slice($items, 0, 60) as $it) {
            if (! $this->robots->allows($it['url'])) {
                continue;
            }
            $result['found']++;
            $hash = DiscoveredItem::hashUrl($it['url']);
            if (DiscoveredItem::where('url_hash', $hash)->exists()) {
                continue;
            }
            DiscoveredItem::create([
                'source_id' => $source->id, 'url_hash' => $hash, 'url' => mb_substr($it['url'], 0, 1000),
                'title' => $it['title'] !== '' ? $it['title'] : $this->titleFromUrl($it['url']),
                'summary' => $it['summary'], 'published_at' => $it['published_at'], 'author' => $it['author'], 'image_url' => $it['image_url'],
            ]);
            $result['new']++;
        }

        $pending = DiscoveredItem::where('source_id', $source->id)->whereNull('extracted_at')->where('status', 'new')
            ->orderByDesc('published_at')->limit($extractLimit)->get();
        foreach ($pending as $i => $item) {
            if ($i > 0 && $pauseMs > 0) {
                usleep($pauseMs * 1000); // be polite to the publisher's server
            }
            if ($this->extract($item)) {
                $result['extracted']++;
            }
        }

        return $this->finish($source, $result);
    }

    public function extract(DiscoveredItem $item): bool
    {
        if (! $this->robots->allows($item->url)) {
            $item->forceFill(['extracted_at' => now(), 'extract_method' => 'blocked'])->save();

            return false;
        }
        $a = $this->fetcher->get($item->url);
        if (! $a['ok']) {
            $item->forceFill(['extracted_at' => now(), 'extract_method' => 'error'])->save();

            return false;
        }
        $x = $this->extractor->extract($a['body']);
        $item->forceFill([
            'extracted_text' => $x['text'] !== '' ? $x['text'] : null,
            'extract_method' => $x['method'],
            'extracted_at' => now(),
            'title' => $item->title === $this->titleFromUrl($item->url) && $x['title'] ? $x['title'] : $item->title,
            'published_at' => $item->published_at ?? $x['published_at'],
            'author' => $item->author ?? $x['author'],
            'image_url' => $item->image_url ?? $x['image_url'],
            'summary' => $item->summary ?? ($x['description'] ? mb_substr($x['description'], 0, 600) : null),
        ])->save();

        return $x['text'] !== '';
    }

    /** Research text is kept only for a short time; headlines and links stay for the archive. */
    public static function purge(): int
    {
        $days = max(1, (int) Setting::get('ai_news_retention_days', '7'));
        $n = DiscoveredItem::whereNotNull('extracted_text')->where('extracted_at', '<', now()->subDays($days))->update(['extracted_text' => null]);
        DiscoveredItem::where('status', '!=', 'used')->where('created_at', '<', now()->subDays(60))->delete();

        return $n;
    }

    private function titleFromUrl(string $url): string
    {
        $seg = urldecode((string) basename((string) parse_url($url, PHP_URL_PATH)));

        return mb_substr(trim(str_replace(['-', '_'], ' ', preg_replace('/\.\w+$/', '', $seg))) ?: $url, 0, 300);
    }

    private function finish(Source $source, array $result): array
    {
        $source->forceFill(['last_discovered_at' => now(), 'last_discover_status' => mb_substr($result['error'] ?? "found {$result['found']}, new {$result['new']}, extracted {$result['extracted']}", 0, 255)])->save();

        return $result;
    }
}
