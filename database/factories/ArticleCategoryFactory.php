<?php

namespace Database\Factories;

use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ArticleCategory>
 */
class ArticleCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Nama unik di seluruh pemanggilan, jadi slug-nya juga otomatis unik.
        $name = 'Kategori '.fake()->unique()->bothify('???-####');

        return [
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}
