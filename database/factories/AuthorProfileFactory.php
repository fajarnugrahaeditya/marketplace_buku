<?php

namespace Database\Factories;

use App\Models\AuthorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuthorProfile> */
class AuthorProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            // pengguna berperan penulis; kunci utama tabel ini adalah user_id
            'user_id' => User::factory()->author(),
            'pen_name' => fake()->name(),
            'bio' => fake()->sentence(),
            'rights_agreed_at' => now(),
        ];
    }
}
