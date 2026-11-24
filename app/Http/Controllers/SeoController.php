<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;

class SeoController extends Controller
{
    public function robots()
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /cron\nDisallow: /api\nDisallow: /search\n\nSitemap: ".route('sitemap')."\nSitemap: ".route('sitemap.news')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $posts = Post::live()->with('category')->latest('published_at')->limit(5000)->get(['id', 'category_id', 'updated_at', 'published_at']);

        return response()->view('seo.sitemap', ['posts' => $posts, 'sections' => Category::top()->get()], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Google News sitemap: only stories from the last 48 hours, max 1000. */
    public function news()
    {
        $posts = Post::live()->with('category')->where('published_at', '>=', now()->subHours(48))->latest('published_at')->limit(1000)->get();

        return response()->view('seo.news', ['posts' => $posts], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
