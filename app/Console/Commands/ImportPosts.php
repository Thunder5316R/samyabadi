<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Place;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\User;
use App\Support\Html;
use App\Support\ImageStore;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Bulk-imports news from a JSON manifest, e.g. a day's photocards.
 * Images go through ImageStore (re-encoded to WebP). Posts with an identical title are skipped,
 * so running the same manifest twice is safe. No webhooks or Facebook posts are sent.
 */
class ImportPosts extends Command
{
    protected $signature = 'posts:import {manifest : Path to the JSON file}
        {--images= : Folder holding the image files named in the manifest}
        {--author= : Email of the staff account to file the posts under (default: first admin)}
        {--draft : Save as drafts instead of publishing}';

    protected $description = 'Import news posts (title, summary, body, section, image) from a JSON manifest';

    public function handle(): int
    {
        $manifest = (string) $this->argument('manifest');
        $items = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
        if (! is_array($items)) {
            $this->error('Manifest not found or not valid JSON.');

            return self::FAILURE;
        }
        $dir = rtrim((string) ($this->option('images') ?: dirname($manifest)), '/');
        $author = $this->option('author')
            ? User::where('email', $this->option('author'))->first()
            : User::where('role', 'admin')->orderBy('id')->first();
        if (! $author) {
            $this->error('Author account not found.');

            return self::FAILURE;
        }

        $made = $skipped = 0;
        foreach ($items as $i => $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $cat = Category::where('slug', $row['category'] ?? '')->whereNull('parent_id')->first();
            if ($title === '' || ! $cat) {
                $this->warn('#'.($i + 1).': missing title or unknown section "'.($row['category'] ?? '').'" — skipped');
                $skipped++;

                continue;
            }
            if (Post::withTrashed()->where('title', $title)->exists()) {
                $this->line('#'.($i + 1).': already exists — skipped');
                $skipped++;

                continue;
            }
            $sub = isset($row['subcategory']) ? Category::where('slug', $row['subcategory'])->where('parent_id', $cat->id)->first() : null;
            $place = isset($row['place']) ? Place::where('name', $row['place'])->orderByRaw("level = 'district' desc")->first() : null;

            $image = null;
            if (! empty($row['image'])) {
                $file = $dir.'/'.basename((string) $row['image']);
                if (is_file($file)) {
                    $image = ImageStore::store(new UploadedFile($file, basename($file), null, null, true));
                } else {
                    $this->warn('#'.($i + 1).': image not found: '.$file);
                }
            }

            $body = collect((array) ($row['body'] ?? []))->map(fn ($p) => '<p>'.e($p).'</p>')->implode('');
            $publish = ! $this->option('draft');
            $post = new Post;
            $post->forceFill([
                'category_id' => $cat->id,
                'subcategory_id' => $sub?->id,
                'place_id' => $place?->id,
                'author_id' => $author->id,
                'editor_id' => $publish ? $author->id : null,
                'kicker' => mb_substr((string) ($row['kicker'] ?? ''), 0, 40) ?: null,
                'title' => mb_substr($title, 0, 160),
                'summary' => mb_substr((string) ($row['summary'] ?? ''), 0, 300) ?: null,
                'body' => $body !== '' ? Html::clean($body) : null,
                'byline' => $row['byline'] ?? $author->default_byline ?? 'সাম্যবাদী ডেস্ক',
                'image_path' => $image,
                'image_caption' => $row['image_caption'] ?? null,
                'image_credit' => $image ? ($row['image_credit'] ?? 'সাম্যবাদী') : null,
                'status' => $publish ? PostStatus::Published->value : PostStatus::Draft->value,
                'published_at' => $publish ? (isset($row['published_at']) ? Carbon::parse($row['published_at'], 'Asia/Dhaka')->utc() : now()) : null,
            ])->save();
            $made++;
            $this->line('#'.($i + 1).': '.$title);
        }

        SecurityLog::record('posts.imported', $author, ['count' => $made, 'manifest' => basename($manifest)]);
        $this->info("Imported {$made}, skipped {$skipped}.");

        return self::SUCCESS;
    }
}
