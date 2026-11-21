<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'author_id' => User::factory(),
            'kicker' => 'নমুনা',
            'title' => 'নমুনা শিরোনাম '.fake()->unique()->numberBetween(1, 99999),
            'summary' => 'নমুনা সারসংক্ষেপ।',
            'body' => '<p>নমুনা লেখা।</p>',
            'byline' => 'নিজস্ব প্রতিবেদক',
        ];
    }

    public function published(): static
    {
        return $this->afterMaking(function ($p) { $p->status = 'published'; $p->published_at = now()->subMinutes(5); })
            ->afterCreating(fn ($p) => $p->save());
    }

    public function status(string $s): static
    {
        return $this->afterMaking(fn ($p) => $p->status = $s);
    }
}
