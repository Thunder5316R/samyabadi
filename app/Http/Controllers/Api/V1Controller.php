<?php

namespace App\Http\Controllers\Api;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Place;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Support\Html;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Automation API. Tokens can create drafts only; publishing always stays with an editor. */
class V1Controller extends Controller
{
    public function categories()
    {
        return Category::top()->with('children:id,parent_id,name,slug')->get(['id', 'name', 'slug']);
    }

    public function places(Request $request)
    {
        return Place::where('parent_id', $request->integer('parent') ?: null)->orderBy('id')->get(['id', 'parent_id', 'level', 'name']);
    }

    public function show(int $id)
    {
        $p = Post::live()->with('category')->findOrFail($id);

        return ['id' => $p->id, 'title' => $p->title, 'summary' => $p->summary, 'url' => $p->url(), 'category' => $p->category->slug, 'published_at' => $p->published_at->toIso8601String()];
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->is_active, 403);
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'kicker' => 'nullable|string|max:40',
            'summary' => 'nullable|string|max:300',
            'body' => 'nullable|string|max:100000',
            'byline' => 'nullable|string|max:120',
            'category_id' => ['required', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'place_id' => 'nullable|exists:places,id',
        ]);
        $post = new Post(collect($data)->except('body')->all());
        $post->body = Html::clean($data['body'] ?? '');
        $post->author_id = $request->user()->id;
        $post->status = PostStatus::Draft;
        $post->save();
        $post->snapshot($request->user(), 'API দিয়ে খসড়া');
        SecurityLog::record('api.draft_created', $request->user(), ['post_id' => $post->id, 'token' => $request->user()->currentAccessToken()?->name]);

        return response()->json(['id' => $post->id, 'status' => 'draft', 'edit_url' => route('admin.posts.edit', $post)], 201);
    }
}
