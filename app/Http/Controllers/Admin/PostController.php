<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Place;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\SecurityLog;
use App\Services\PostWorkflow;
use App\Support\Html;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function __construct(private PostWorkflow $flow) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Post::class);
        $user = $request->user();
        $status = $request->query('status');
        $posts = Post::with(['category', 'author'])
            ->when(! $user->canEdit(), fn ($q) => $q->where('author_id', $user->id))
            ->when($status && PostStatus::tryFrom($status), fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $request->query('q')).'%'))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', (int) $request->query('category')))
            ->latest('updated_at')->paginate(25)->withQueryString();

        return view('admin.posts.index', ['posts' => $posts, 'status' => $status, 'review' => false]);
    }

    public function review(Request $request)
    {
        abort_unless($request->user()->canEdit(), 403);
        $posts = Post::with(['category', 'author'])->where('status', PostStatus::Review)->oldest('updated_at')->paginate(25);

        return view('admin.posts.index', ['posts' => $posts, 'status' => 'review', 'review' => true]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', Post::class);

        return view('admin.posts.edit', $this->formData(new Post(['byline' => $request->user()->default_byline])));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Post::class);
        $post = new Post;
        $post->author_id = $request->user()->id;
        $post->status = PostStatus::Draft;
        $this->fill($post, $request);
        $post->save();
        $post->snapshot($request->user(), 'খসড়া তৈরি');

        return redirect()->route('admin.posts.edit', $post)->with('ok', 'খসড়া সংরক্ষিত হয়েছে।');
    }

    public function edit(Post $post)
    {
        $this->authorize('view', $post);

        return view('admin.posts.edit', $this->formData($post));
    }

    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);
        $this->fill($post, $request);
        $post->save();
        $post->snapshot($request->user(), 'সম্পাদনা');

        return back()->with('ok', 'সংরক্ষিত হয়েছে।');
    }

    public function submit(Request $request, Post $post)
    {
        $this->authorize('submit', $post);
        $this->flow->submit($post, $request->user());

        return redirect()->route('admin.posts.index')->with('ok', 'পর্যালোচনায় পাঠানো হয়েছে।');
    }

    public function publish(Request $request, Post $post)
    {
        $this->authorize('publish', $post);
        if ($request->hasFile('card')) { // the editor's browser draws the card just before publishing
            $this->storeCard($request, $post);
        }
        $this->flow->publish($post, $request->user());

        return back()->with('ok', 'প্রকাশিত হয়েছে।');
    }

    public function schedule(Request $request, Post $post)
    {
        $this->authorize('publish', $post);
        $data = $request->validate(['scheduled_at' => 'required|date']);
        // Editors type Bangladesh time; compare in UTC only after converting.
        $at = Carbon::parse($data['scheduled_at'], 'Asia/Dhaka')->utc();
        if ($at->lte(now()->addMinute())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['scheduled_at' => 'ভবিষ্যতের সময় দিন।']);
        }
        $this->flow->schedule($post, $request->user(), $at);

        return back()->with('ok', 'নির্ধারিত সময়ে প্রকাশ হবে।');
    }

    public function sendBack(Request $request, Post $post)
    {
        $this->authorize('publish', $post);
        $data = $request->validate(['note' => 'required|string|max:500']);
        $this->flow->returnToAuthor($post, $request->user(), $data['note']);

        return redirect()->route('admin.review')->with('ok', 'প্রতিবেদকের কাছে ফেরত পাঠানো হয়েছে।');
    }

    public function restore(Request $request, Post $post, PostRevision $revision)
    {
        $this->authorize('restoreRevision', $post);
        abort_unless($revision->post_id === $post->id, 404);
        $post->snapshot($request->user(), 'ফেরানোর আগের অবস্থা');
        $post->forceFill(array_intersect_key($revision->snapshot, array_flip(Post::VERSIONED)))->save();
        $post->snapshot($request->user(), 'সংস্করণ ফেরানো');

        return back()->with('ok', 'আগের সংস্করণ ফিরিয়ে আনা হয়েছে।');
    }

    public function destroy(Request $request, Post $post)
    {
        $this->authorize('delete', $post);
        $post->delete();
        SecurityLog::record('post.deleted', $request->user(), ['post_id' => $post->id, 'title' => $post->title]);

        return redirect()->route('admin.posts.index')->with('ok', 'খবরটি ট্র্যাশে সরানো হয়েছে।');
    }

    /** Saves a 1080×1350 photocard drawn by the editor's browser (browsers shape Bangla correctly; PHP GD does not). */
    public function photocard(Request $request, Post $post)
    {
        $this->authorize('update', $post);
        $this->storeCard($request, $post);

        return back()->with('ok', 'ফটোকার্ড তৈরি হয়েছে।');
    }

    private function storeCard(Request $request, Post $post): void
    {
        $request->validate(['card' => 'required|file|mimes:png|max:6144|dimensions:width=1080,height=1350']);
        $src = @imagecreatefrompng($request->file('card')->getRealPath());
        abort_unless($src, 422);
        ob_start();
        imagejpeg($src, null, 90); // re-encode: strips anything that is not pixels
        $bytes = ob_get_clean();
        imagedestroy($src);
        $path = 'cards/'.now()->format('Y/m').'/'.$post->id.'-'.\Illuminate\Support\Str::random(12).'.jpg';
        \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk', 'public'))->put($path, $bytes, 'public');
        $post->forceFill(['photocard_path' => $path])->save();
    }

    private function fill(Post $post, Request $request): void
    {
        $data = $request->validate([
            'kicker' => 'nullable|string|max:40',
            'title' => 'required|string|max:160',
            'summary' => 'nullable|string|max:300',
            'body' => 'nullable|string|max:100000',
            'byline' => 'nullable|string|max:120',
            'category_id' => ['required', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'subcategory_id' => ['nullable', Rule::exists('categories', 'id')->where('parent_id', $request->input('category_id'))],
            'place_id' => 'nullable|exists:places,id',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192|dimensions:min_width=400',
            'image_caption' => 'nullable|string|max:200',
            'image_credit' => 'nullable|string|max:100',
            'meta_title' => 'nullable|string|max:160',
            'is_breaking' => 'boolean',
            'pin_slot' => 'nullable|integer|between:0,3',
        ]);
        $editor = $request->user()->canEdit();
        $post->fill(collect($data)->except(['image', 'is_breaking', 'pin_slot', 'body'])->all());
        $post->body = Html::clean($data['body'] ?? '');
        if ($editor) { // homepage placement and breaking are editorial decisions
            $post->is_breaking = $request->boolean('is_breaking');
            $post->breaking_until = $post->is_breaking ? now()->addHours(2) : null;
            $post->pin_slot = $data['pin_slot'] ?? null;
            $post->pinned_until = $post->pin_slot !== null ? now()->addHours(6) : null;
        }
        if ($request->hasFile('image')) {
            $post->image_path = ImageStore::store($request->file('image'));
        }
    }

    private function formData(Post $post): array
    {
        return [
            'post' => $post,
            'categories' => Category::top()->with('children')->get(),
            'divisions' => Place::where('level', 'division')->with('children.children')->orderBy('id')->get(),
        ];
    }
}
