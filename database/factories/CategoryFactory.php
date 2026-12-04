<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name_bn' => 'বিভাগ '.$name,
            'name_en' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::random(4),
            'is_active' => true,
            'show_in_menu' => true,
            'show_on_homepage' => true,
            'order' => 0,
        ];
    }
}
