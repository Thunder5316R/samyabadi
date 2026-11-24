<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** All status changes go through here so every transition is checked, versioned and logged. */
class PostWorkflow
{
    public function submit(Post $post, User $by): void
    {
        $this->move($post, $by, PostStatus::Review, 'পর্যালোচনায় পাঠানো', fn () => $post->review_note = null);
    }

    public function publish(Post $post, User $by): void
    {
        $this->move($post, $by, PostStatus::Published, 'প্রকাশ', function () use ($post, $by) {
            $post->published_at = now();
            $post->scheduled_at = null;
            $post->editor_id = $by->id;
        });
        SecurityLog::record('post.published', $by, ['post_id' => $post->id]);
        $this->afterPublish($post);
    }

    /** Side effects of going live run after the response is sent, so a slow Facebook never delays the editor. */
    public function afterPublish(Post $post): void
    {
        $id = $post->id;
        \Illuminate\Support\defer(function () use ($id) {
            $p = Post::find($id);
            if (! $p || ! $p->isLive()) {
                return;
            }
            app(Webhooks::class)->dispatch('post.published', ['id' => $p->id, 'title' => $p->title, 'url' => $p->url(), 'category' => $p->category->slug, 'published_at' => $p->published_at->toIso8601String()]);
            if ($p->is_breaking) {
                app(Webhooks::class)->dispatch('breaking.created', ['id' => $p->id, 'title' => $p->title, 'url' => $p->url()]);
            }
            app(FacebookPublisher::class)->publish($p);
        });
    }

    public function schedule(Post $post, User $by, CarbonInterface $at): void
    {
        $this->move($post, $by, PostStatus::Scheduled, 'নির্ধারিত', function () use ($post, $by, $at) {
            $post->scheduled_at = $at;
            $post->editor_id = $by->id;
        });
    }

    public function returnToAuthor(Post $post, User $by, string $note): void
    {
        $this->move($post, $by, PostStatus::Returned, 'ফেরত', fn () => $post->review_note = $note);
    }

    /** Called every minute by the scheduler / external cron. */
    public function publishDue(): int
    {
        $count = 0;
        Post::where('status', PostStatus::Scheduled)->where('scheduled_at', '<=', now())->each(function (Post $p) use (&$count) {
            $p->status = PostStatus::Published;
            $p->published_at = $p->scheduled_at;
            $p->scheduled_at = null;
            $p->save();
            $p->snapshot(null, 'নির্ধারিত সময়ে প্রকাশ');
            $this->afterPublish($p);
            $count++;
        });

        return $count;
    }

    private function move(Post $post, User $by, PostStatus $to, string $note, callable $mutate): void
    {
        DB::transaction(function () use ($post, $by, $to, $note, $mutate) {
            $mutate();
            $post->status = $to;
            $post->save();
            $post->snapshot($by, $note);
        });
    }
}
