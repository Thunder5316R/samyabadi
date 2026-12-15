<?php

namespace Tests\Unit;

use App\Models\AiNews\DiscoveredItem;
use App\Services\AiNews\ArticleExtractor;
use App\Services\AiNews\FeedParser;
use App\Services\AiNews\RobotsTxt;
use Tests\TestCase;

class AiNewsParsingTest extends TestCase
{
    public function test_robots_rules_pick_our_group_and_longest_match(): void
    {
        $txt = "User-agent: *\nDisallow: /search\nDisallow: /private/\nAllow: /private/ok\nSitemap: https://x.test/news-sitemap.xml\n\nUser-agent: GPTBot\nDisallow: /";
        $p = RobotsTxt::parse($txt);
        $this->assertSame(['https://x.test/news-sitemap.xml'], $p['sitemaps']);
        $this->assertTrue(RobotsTxt::match($p['rules'], '/bangladesh/abc'));
        $this->assertFalse(RobotsTxt::match($p['rules'], '/search', 'q=1'));
        $this->assertFalse(RobotsTxt::match($p['rules'], '/private/x'));
        $this->assertTrue(RobotsTxt::match($p['rules'], '/private/ok'));

        $ours = RobotsTxt::parse("User-agent: *\nAllow: /\n\nUser-agent: SamyabadiNewsBot\nDisallow: /");
        $this->assertFalse(RobotsTxt::match($ours['rules'], '/anything'));
        $wild = RobotsTxt::parse("User-agent: *\nDisallow: /*.pdf$");
        $this->assertFalse(RobotsTxt::match($wild['rules'], '/files/a.pdf'));
        $this->assertTrue(RobotsTxt::match($wild['rules'], '/files/a.pdf.html'));
        $this->assertTrue(RobotsTxt::match(RobotsTxt::parse("User-agent: *\nDisallow:")['rules'], '/x'));
    }

    public function test_feed_parser_handles_rss_atom_and_sitemaps(): void
    {
        $f = new FeedParser;
        $rss = '<?xml version="1.0"?><rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/"><channel><item><title><![CDATA[ঢাকায় বৃষ্টি]]></title><link>https://x.test/a/1</link><description>&lt;p&gt;সংক্ষেপ&lt;/p&gt;</description><pubDate>Sun, 22 Nov 2026 10:00:00 +0600</pubDate><media:content url="https://x.test/i.jpg"/></item><item><title>http link</title><link>http://x.test/b</link></item></channel></rss>';
        $r = $f->parse($rss);
        $this->assertSame('rss', $r['type']);
        $this->assertCount(1, $r['items']); // non-https link dropped
        $this->assertSame('ঢাকায় বৃষ্টি', $r['items'][0]['title']);
        $this->assertSame('সংক্ষেপ', $r['items'][0]['summary']);
        $this->assertSame('2026-11-22 04:00', $r['items'][0]['published_at']->format('Y-m-d H:i'));
        $this->assertSame('https://x.test/i.jpg', $r['items'][0]['image_url']);

        $atom = '<feed xmlns="http://www.w3.org/2005/Atom"><entry><title>A</title><link rel="alternate" href="https://x.test/a"/><published>2026-11-22T10:00:00Z</published></entry></feed>';
        $this->assertSame('https://x.test/a', $f->parse($atom)['items'][0]['url']);

        $news = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"><url><loc>https://x.test/n/5</loc><news:news><news:publication_date>2026-11-22T09:00:00+06:00</news:publication_date><news:title>খবর</news:title></news:news></url></urlset>';
        $n = $f->parse($news);
        $this->assertSame('sitemap', $n['type']);
        $this->assertSame('খবর', $n['items'][0]['title']);

        $idx = '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://x.test/s1.xml</loc><lastmod>2026-11-01</lastmod></sitemap><sitemap><loc>https://x.test/s2.xml</loc><lastmod>2026-11-22</lastmod></sitemap></sitemapindex>';
        $this->assertSame('https://x.test/s2.xml', $f->parse($idx)['children'][0]);

        $this->assertSame('invalid', $f->parse('<!DOCTYPE html><html><body>not a feed</body></html>')['type']);
        $xxe = '<?xml version="1.0"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss><channel><item><title>&x;</title><link>https://x.test/z</link></item></channel></rss>';
        $out = $f->parse($xxe);
        $this->assertStringNotContainsString('root:', json_encode($out));
    }

    public function test_article_extractor_prefers_json_ld_then_paragraphs(): void
    {
        $x = new ArticleExtractor;
        $ld = json_encode(['@context' => 'https://schema.org', '@graph' => [['@type' => 'NewsArticle', 'headline' => 'শিরোনাম', 'datePublished' => '2026-11-22T10:00:00+06:00', 'author' => [['@type' => 'Person', 'name' => 'নিজস্ব প্রতিবেদক']], 'articleBody' => '<p>প্রথম অনুচ্ছেদ।</p><p>দ্বিতীয় অনুচ্ছেদ।</p>']]], JSON_UNESCAPED_UNICODE);
        $r = $x->extract('<html><head><script type="application/ld+json">'.$ld.'</script></head><body></body></html>');
        $this->assertSame('json-ld', $r['method']);
        $this->assertSame('শিরোনাম', $r['title']);
        $this->assertSame('নিজস্ব প্রতিবেদক', $r['author']);
        $this->assertSame("প্রথম অনুচ্ছেদ।\n\nদ্বিতীয় অনুচ্ছেদ।", $r['text']);
        $this->assertSame('2026-11-22 04:00', $r['published_at']->format('Y-m-d H:i'));

        $para = str_repeat('এটি একটি দীর্ঘ অনুচ্ছেদ যা খবরের মূল অংশে থাকে এবং যথেষ্ট লম্বা। ', 3);
        $html = '<html><head><meta property="og:title" content="OG শিরোনাম"><meta property="article:published_time" content="2026-11-22T08:00:00Z"></head><body><nav><p>মেনু</p></nav><article><p>'.$para.'</p><p>'.$para.'২</p></article><script>alert(1)</script></body></html>';
        $r2 = $x->extract($html);
        $this->assertSame('paragraphs', $r2['method']);
        $this->assertSame('OG শিরোনাম', $r2['title']);
        $this->assertStringNotContainsString('মেনু', $r2['text']);
        $this->assertStringNotContainsString('alert', $r2['text']);
    }

    public function test_url_hash_ignores_fragments_tracking_and_trailing_slash(): void
    {
        $this->assertSame(DiscoveredItem::hashUrl('https://x.test/a/1'), DiscoveredItem::hashUrl('https://x.test/a/1/?utm_source=fb#top'));
        $this->assertNotSame(DiscoveredItem::hashUrl('https://x.test/a?id=1'), DiscoveredItem::hashUrl('https://x.test/a?id=2'));
    }

    public function test_entity_encoded_html_in_json_ld_body_is_cleaned(): void
    {
        $ld = json_encode(['@type' => 'NewsArticle', 'headline' => 'ক', 'articleBody' => '&lt;p&gt;‘তোমারে আমি’—বলেছিলেন।&lt;/p&gt;&lt;p&gt;দ্বিতীয় &amp;amp; শেষ।&lt;/p&gt;'], JSON_UNESCAPED_UNICODE);
        $r = (new ArticleExtractor)->extract('<script type="application/ld+json">'.$ld.'</script>');
        $this->assertSame("‘তোমারে আমি’—বলেছিলেন।\n\nদ্বিতীয় & শেষ।", $r['text']);
    }
}
