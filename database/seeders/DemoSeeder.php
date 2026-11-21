<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Place;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample stories for local testing only. Never run in production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoSeeder is disabled in production.');

            return;
        }
        $author = User::firstOrCreate(['email' => 'reporter@example.test'], ['name' => 'নমুনা প্রতিবেদক', 'password' => str()->random(32), 'role' => 'reporter']);
        foreach (json_decode(file_get_contents(__DIR__.'/demo.json'), true) as $i => $s) {
            $cat = Category::where('slug', $s['sec'])->whereNull('parent_id')->first();
            if (! $cat) {
                continue;
            }
            $sub = $cat->children()->where('name', $s['sub'])->first();
            $place = null;
            if ($s['place']) {
                $place = Place::where('name', $s['place'][2] ?? $s['place'][1])->whereIn('level', ['district', 'upazila'])->first();
            }
            $p = Post::create([
                'category_id' => $cat->id, 'subcategory_id' => $sub?->id, 'place_id' => $place?->id, 'author_id' => $author->id,
                'kicker' => $s['kicker'], 'title' => $s['title'], 'summary' => $s['summary'], 'byline' => $s['byline'],
                'body' => '<p>'.e($s['summary']).'</p><p>নমুনা লেখা। প্রকৃত প্রতিবেদন এখানে থাকবে।</p>',
                'is_breaking' => $i === 0, 'breaking_until' => $i === 0 ? now()->addHours(2) : null,
                'pin_slot' => $i === 0 ? 0 : null, 'pinned_until' => $i === 0 ? now()->addHours(6) : null,
            ]);
            $p->forceFill(['status' => 'published', 'published_at' => now()->subMinutes($s['mins']), 'views' => random_int(50, 6000)])->save();
        }
    }
}
