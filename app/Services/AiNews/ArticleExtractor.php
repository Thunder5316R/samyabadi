<?php

namespace App\Services\AiNews;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Pulls the facts-bearing parts of a news page for research: headline, date, author and body text.
 * Prefers the publisher's own structured data (JSON-LD), then Open Graph tags, then article paragraphs.
 */
class ArticleExtractor
{
    /** @return array{title: ?string, published_at: ?Carbon, author: ?string, image_url: ?string, description: ?string, text: string, method: string} */
    public function extract(string $html): array
    {
        $out = ['title' => null, 'published_at' => null, 'author' => null, 'image_url' => null, 'description' => null, 'text' => '', 'method' => 'none'];
        if (trim($html) === '') {
            return $out;
        }
        $dom = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new DOMXPath($dom);

        // 1. JSON-LD NewsArticle
        foreach ($xp->query('//script[@type="application/ld+json"]') as $node) {
            foreach ($this->articlesIn(json_decode(trim($node->textContent), true)) as $a) {
                $out['title'] ??= FeedParser::clean((string) ($a['headline'] ?? ''), 300) ?: null;
                $out['published_at'] ??= $this->date($a['datePublished'] ?? null);
                $out['author'] ??= $this->author($a['author'] ?? null);
                $out['image_url'] ??= $this->image($a['image'] ?? null);
                $out['description'] ??= FeedParser::clean((string) ($a['description'] ?? ''), 500) ?: null;
                if ($out['text'] === '' && ! empty($a['articleBody']) && is_string($a['articleBody'])) {
                    $out['text'] = $this->tidy($a['articleBody']);
                    $out['method'] = 'json-ld';
                }
            }
        }

        // 2. Meta tags
        $meta = fn (string $q) => ($n = $xp->query($q)->item(0)) ? trim($n->getAttribute('content')) : '';
        $out['title'] ??= FeedParser::clean($meta('//meta[@property="og:title"]') ?: (string) ($xp->query('//title')->item(0)?->textContent ?? ''), 300) ?: null;
        $out['published_at'] ??= $this->date($meta('//meta[@property="article:published_time"]') ?: $meta('//meta[@name="pubdate"]') ?: null);
        $out['image_url'] ??= $this->image($meta('//meta[@property="og:image"]') ?: null);
        $out['description'] ??= FeedParser::clean($meta('//meta[@property="og:description"]') ?: $meta('//meta[@name="description"]'), 500) ?: null;

        // 3. Paragraphs inside the main article container
        if (mb_strlen($out['text']) < 200) {
            $best = '';
            foreach (['//article', '//*[@itemprop="articleBody"]', '//main', '//body'] as $q) {
                foreach ($xp->query($q) as $container) {
                    $paras = [];
                    foreach ($xp->query('.//p', $container) as $p) {
                        $t = FeedParser::clean($p->textContent, 5000);
                        if (mb_strlen($t) >= 40) {
                            $paras[] = $t;
                        }
                    }
                    $text = implode("\n\n", array_unique($paras));
                    if (mb_strlen($text) > mb_strlen($best)) {
                        $best = $text;
                    }
                }
                if (mb_strlen($best) >= 400) {
                    break;
                }
            }
            if (mb_strlen($best) > mb_strlen($out['text'])) {
                $out['text'] = $best;
                $out['method'] = 'paragraphs';
            }
        }
        if ($out['text'] === '' && $out['description']) {
            $out['text'] = $out['description'];
            $out['method'] = 'description';
        }

        return $out;
    }

    private function articlesIn($data): array
    {
        if (! is_array($data)) {
            return [];
        }
        $found = [];
        $type = $data['@type'] ?? null;
        $types = array_map('strtolower', (array) $type);
        if (array_intersect($types, ['newsarticle', 'article', 'reportagenewsarticle', 'analysisnewsarticle', 'blogposting'])) {
            $found[] = $data;
        }
        foreach ($data as $v) {
            if (is_array($v)) {
                $found = array_merge($found, $this->articlesIn($v));
            }
        }

        return $found;
    }

    private function date($v): ?Carbon
    {
        try {
            return is_string($v) && $v !== '' ? Carbon::parse($v)->utc() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function author($a): ?string
    {
        if (is_string($a)) {
            return FeedParser::clean($a, 160) ?: null;
        }
        if (is_array($a)) {
            $names = isset($a['name']) ? [$a['name']] : array_filter(array_map(fn ($x) => is_array($x) ? ($x['name'] ?? null) : $x, $a));

            return FeedParser::clean(implode(', ', array_filter($names, 'is_string')), 160) ?: null;
        }

        return null;
    }

    private function image($i): ?string
    {
        $u = is_string($i) ? $i : (is_array($i) ? ($i['url'] ?? ($i[0]['url'] ?? ($i[0] ?? null))) : null);

        return is_string($u) && preg_match('#^https://#i', $u) ? $u : null;
    }

    private function tidy(string $s): string
    {
        // Some publishers put entity-encoded HTML (&lt;p&gt;) inside JSON-LD, so decode before removing tags.
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = preg_replace(['#</p\s*>#i', '#<br\s*/?>#i'], ["\n\n", "\n"], $s);
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = preg_replace("/[ \t]+/u", ' ', $s);
        $s = preg_replace("/\n\s*\n+/u", "\n\n", $s);

        return trim(\Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s);
    }
}
