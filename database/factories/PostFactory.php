<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title_bn' => 'শিক্ষা সংবাদ '.fake()->unique()->numberBetween(1000, 999999),
            'title_en' => null,
            'shoulder_bn' => null,
            'excerpt_bn' => 'এটি একটি পরীক্ষামূলক সংবাদের সারসংক্ষেপ।',
            'body_bn' => '<p>প্রথম অনুচ্ছেদ। শিক্ষা মন্ত্রণালয় নতুন নির্দেশনা দিয়েছে।</p><p>দ্বিতীয় অনুচ্ছেদ।</p><p>তৃতীয় অনুচ্ছেদ।</p><p>চতুর্থ অনুচ্ছেদ।</p>',
            'primary_category_id' => Category::factory(),
            'status' => Post::STATUS_DRAFT,
            'allow_comments' => true,
            'location' => 'ঢাকা',
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => Post::STATUS_PUBLISHED, 'published_at' => now()->subHour()]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Post $post) {
            if ($post->primary_category_id) {
                $post->categories()->syncWithoutDetaching([$post->primary_category_id]);
            }
        });
    }
}
