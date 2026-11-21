<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $slug = 'sec-'.fake()->unique()->numberBetween(1, 99999);

        return ['name' => 'বিভাগ '.$slug, 'slug' => $slug, 'position' => 1];
    }
}
