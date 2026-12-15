<?php

namespace App\Services\AiNews;

use Illuminate\Support\Carbon;
use SimpleXMLElement;
use Throwable;

/**
 * Turns RSS 2.0, Atom, RDF and (news) sitemaps into plain items.
 * Only headline-level data is kept: title, link, date, a short teaser and image link.
 */
class FeedParser
{
    /** @return array{type: string, items: array<int, array>, children: string[]} */
    public function parse(string $xml): array
    {
        $doc = $this->load($xml);
        if (! $doc) {
            return ['type' => 'invalid', 'items' => [], 'children' => []];
        }
        $root = strtolower($doc->getName());

        return match (true) {
            $root === 'rss' => ['type' => 'rss', 'items' => $this->rss($doc->channel->item ?? []), 'children' => []],
            $root === 'rdf' => ['type' => 'rss', 'items' => $this->rss($doc->item ?? []), 'children' => []],
            $root === 'feed' => ['type' => 'atom', 'items' => $this->atom($doc), 'children' => []],
            $root === 'urlset' => ['type' => 'sitemap', 'items' => $this->sitemap($doc), 'children' => []],
            $root === 'sitemapindex' => ['type' => 'sitemapindex', 'items' => [], 'children' => $this->index($doc)],
            default => ['type' => 'unknown', 'items' => [], 'children' => []],
        };
    }

    private function load(string $xml): ?SimpleXMLElement
    {
        $xml = ltrim($xml, "\xEF\xBB\xBF \t\r\n");
        if ($xml === '' || $xml[0] !== '<' || stripos(substr($xml, 0, 500), '<!DOCTYPE html') !== false) {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        try {
            // LIBXML_NONET: never fetch external entities/DTDs referenced inside a feed.
            $doc = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
        } catch (Throwable) {
            $doc = false;
        }
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $doc ?: null;
    }

    private function rss(iterable $items): array
    {
        $out = [];
        foreach ($items as $it) {
            $ns = $it->getNamespaces(true);
            $img = null;
            if (isset($it->enclosure) && str_starts_with((string) $it->enclosure['type'], 'image')) {
                $img = (string) $it->enclosure['url'];
            }
            if (! $img && isset($ns['media'])) {
                $m = $it->children($ns['media']);
                $img = (string) ($m->content?->attributes()->url ?? $m->thumbnail?->attributes()->url ?? '') ?: null;
            }
            $date = (string) ($it->pubDate ?? '');
            if ($date === '' && isset($ns['dc'])) {
                $date = (string) $it->children($ns['dc'])->date;
            }
            $author = isset($ns['dc']) ? (string) $it->children($ns['dc'])->creator : (string) ($it->author ?? '');
            $out[] = $this->item((string) $it->link ?: (string) $it->guid, (string) $it->title, (string) $it->description, $date, $author, $img);
        }

        return array_values(array_filter($out));
    }

    private function atom(SimpleXMLElement $doc): array
    {
        $out = [];
        foreach ($doc->entry as $e) {
            $link = '';
            foreach ($e->link as $l) {
                if (in_array((string) ($l['rel'] ?? 'alternate'), ['', 'alternate'], true)) {
                    $link = (string) $l['href'];
                    break;
                }
            }
            $out[] = $this->item($link, (string) $e->title, (string) ($e->summary ?: $e->content), (string) ($e->published ?: $e->updated), (string) ($e->author->name ?? ''), null);
        }

        return array_values(array_filter($out));
    }

    private function sitemap(SimpleXMLElement $doc): array
    {
        $out = [];
        foreach ($doc->url as $u) {
            $ns = $u->getNamespaces(true);
            $title = $date = '';
            if (isset($ns['news'])) {
                $n = $u->children($ns['news'])->news;
                $title = (string) ($n->title ?? '');
                $date = (string) ($n->publication_date ?? '');
            }
            $date = $date ?: (string) ($u->lastmod ?? '');
            $img = isset($ns['image']) ? ((string) ($u->children($ns['image'])->image->loc ?? '') ?: null) : null;
            // Sitemaps without news titles still list article links; the title is filled in when the article is read.
            $out[] = $this->item((string) $u->loc, $title, '', $date, '', $img, allowEmptyTitle: true);
        }

        return array_values(array_filter($out));
    }

    private function index(SimpleXMLElement $doc): array
    {
        $out = [];
        foreach ($doc->sitemap as $s) {
            $out[] = ['loc' => trim((string) $s->loc), 'lastmod' => (string) ($s->lastmod ?? '')];
        }
        usort($out, fn ($a, $b) => strcmp($b['lastmod'], $a['lastmod']));

        return array_column($out, 'loc');
    }

    private function item(string $url, string $title, string $summary, string $date, string $author, ?string $img, bool $allowEmptyTitle = false): ?array
    {
        $url = trim($url);
        $title = self::clean($title, 300);
        if (! preg_match('#^https://#i', $url) || ($title === '' && ! $allowEmptyTitle)) {
            return null;
        }
        try {
            $published = $date !== '' ? Carbon::parse($date)->utc() : null;
        } catch (Throwable) {
            $published = null;
        }

        return ['url' => $url, 'title' => $title, 'summary' => self::clean($summary, 500) ?: null, 'published_at' => $published, 'author' => self::clean($author, 160) ?: null, 'image_url' => $img && preg_match('#^https://#i', $img) ? $img : null];
    }

    public static function clean(string $s, int $max): string
    {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = trim(preg_replace('/\s+/u', ' ', $s));

        return mb_substr(\Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s, 0, $max);
    }
}
