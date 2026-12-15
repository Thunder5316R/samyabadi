<?php

namespace App\Services;

use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Posts a published story to the Samyabadi Facebook page via the Graph API. */
class FacebookPublisher
{
    public function enabled(): bool
    {
        return Setting::has('facebook_page_id') && Setting::has('facebook_page_token') && Setting::get('facebook_autopost') === '1';
    }

    public function publish(Post $post): ?string
    {
        if (! $this->enabled() || $post->facebook_post_id) {
            return null;
        }
        $v = Setting::get('facebook_graph_version', 'v21.0');
        $base = "https://graph.facebook.com/{$v}/".Setting::get('facebook_page_id');
        $token = Setting::get('facebook_page_token');
        $text = $post->title."\n\n".$post->url();
        try {
            $res = $post->photocard_path
                ? Http::asForm()->timeout(15)->post("$base/photos", ['url' => url(Storage::disk(config('filesystems.media_disk', 'public'))->url($post->photocard_path)), 'caption' => $text, 'access_token' => $token])
                : Http::asForm()->timeout(15)->post("$base/feed", ['message' => $post->title, 'link' => $post->url(), 'access_token' => $token]);
        } catch (Throwable $e) {
            SecurityLog::record('facebook.failed', null, ['post_id' => $post->id, 'error' => 'connection'], 'warn');

            return null;
        }
        if (! $res->successful()) {
            SecurityLog::record('facebook.failed', null, ['post_id' => $post->id, 'status' => $res->status()], 'warn');

            return null;
        }
        $id = (string) ($res->json('post_id') ?? $res->json('id'));
        $post->forceFill(['facebook_post_id' => $id])->saveQuietly();

        return $id;
    }
}
