<?php

namespace Database\Factories;

use App\Models\AuthorProfile;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Book> */
class BookFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'author_id' => AuthorProfile::factory(),
            'title' => Str::title($title),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'synopsis' => fake()->paragraph(),
            'price' => 25000,
            'status' => 'published',
            'license_type' => 'own_work',
            'published_at' => now(),
        ];
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => ['price' => 0]);
    }

    public function priced(int $price): static
    {
        return $this->state(fn (array $attributes) => ['price' => $price]);
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
