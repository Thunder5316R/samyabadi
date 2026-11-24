<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Place;
use App\Models\Post;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    private function base()
    {
        return Post::live()->with(['category', 'place.parent.parent']);
    }

    public function home()
    {
        $pinned = $this->base()->whereNotNull('pin_slot')->where('pinned_until', '>', now())->orderBy('pin_slot')->get()->keyBy('pin_slot');
        $latest = $this->base()->latest('published_at')->limit(40)->get();
        // Pinned slots first; empty slots fill with the newest stories not already used.
        $used = $pinned->pluck('id')->all();
        $fill = $latest->reject(fn ($p) => in_array($p->id, $used))->values();
        $slots = [];
        for ($i = 0; $i < 4; $i++) {
            $slots[$i] = $pinned[$i] ?? $fill->shift();
        }
        $slots = array_filter($slots);
        $usedIds = collect($slots)->pluck('id')->all();

        $sections = Category::top()->where('show_on_home', true)->get()->map(fn ($c) => [
            'category' => $c,
            'posts' => $this->base()->where('category_id', $c->id)->whereNotIn('id', $usedIds)->latest('published_at')->limit(4)->get(),
        ])->filter(fn ($s) => $s['posts']->isNotEmpty());

        return view('site.home', [
            'slots' => array_values($slots),
            'latest' => $latest->take(9),
            'mostRead' => $this->base()->where('published_at', '>=', now()->subDays(2))->orderByDesc('views')->limit(6)->get(),
            'breaking' => $this->base()->where('is_breaking', true)->where('breaking_until', '>', now())->latest('published_at')->get(),
            'sections' => $sections,
        ]);
    }

    public function section(Request $request, Category $category)
    {
        abort_if($category->parent_id, 404);
        $sub = $request->query('sub') ? $category->children()->where('slug', $request->query('sub'))->first() : null;
        $posts = $this->base()->where('category_id', $category->id)
            ->when($sub, fn ($q) => $q->where('subcategory_id', $sub->id))
            ->latest('published_at')->paginate(20)->withQueryString();

        return view('site.section', ['category' => $category, 'sub' => $sub, 'posts' => $posts, 'mostRead' => $this->mostRead()]);
    }

    public function latest()
    {
        return view('site.latest', ['posts' => $this->base()->latest('published_at')->paginate(30)]);
    }

    public function article(string $category, int $post)
    {
        $p = Post::with(['category', 'subcategory', 'place.parent.parent'])->find($post);
        abort_unless($p && $p->isLive(), 404);
        if ($p->category->slug !== $category) {
            return redirect($p->url(), 301);
        }
        Post::whereKey($p->id)->increment('views'); // anonymous count, no personal data stored

        return view('site.article', [
            'post' => $p,
            'related' => $this->base()->where('category_id', $p->category_id)->whereKeyNot($p->id)->latest('published_at')->limit(3)->get(),
            'latest' => $this->base()->whereKeyNot($p->id)->latest('published_at')->limit(6)->get(),
            'mostRead' => $this->mostRead(),
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, 80);
        if (class_exists(\Normalizer::class)) {
            $q = \Normalizer::normalize($q, \Normalizer::FORM_C) ?: $q; // same Bangla bytes however the keyboard composed them
        }
        // INSTR is plain substring matching in both MySQL and SQLite: no LIKE wildcards to escape,
        // and no dependence on how a SQLite build handles non-ASCII LIKE.
        $posts = $q === '' ? collect() : $this->base()
            ->where(fn ($w) => $w->whereRaw('INSTR(title, ?) > 0', [$q])->orWhereRaw('INSTR(summary, ?) > 0', [$q]))
            ->latest('published_at')->limit(50)->get();

        return view('site.search', ['q' => $q, 'posts' => $posts]);
    }

    public function location(Request $request)
    {
        $place = $request->integer('place') ? Place::find($request->integer('place')) : null;
        $posts = $place ? $this->base()->whereIn('place_id', $place->descendantIds())->latest('published_at')->paginate(20)->withQueryString() : null;

        return view('site.location', [
            'place' => $place,
            'posts' => $posts,
            'tree' => Place::where('level', 'division')->with('children.children')->orderBy('id')->get(),
        ]);
    }

    private function mostRead()
    {
        return $this->base()->where('published_at', '>=', now()->subDays(2))->orderByDesc('views')->limit(5)->get();
    }
}
