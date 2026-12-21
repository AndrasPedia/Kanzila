<?php

namespace Database\Factories;

use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SellerProfile>
 */
class SellerProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Toko '.fake()->unique()->bothify('???-####');

        return [
            'user_id' => User::factory(),
            'store_name' => $name,
            'slug' => Str::slug($name),
            'description' => 'Menjual berbagai perlengkapan berkualitas dengan harga bersahabat.',
            'phone' => '08'.fake()->numerify('##########'),
            'status' => SellerStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => SellerStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => SellerStatus::Rejected,
            'status_note' => 'Deskripsi toko kurang jelas.',
            'reviewed_at' => now(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => SellerStatus::Suspended,
            'status_note' => 'Melanggar aturan toko.',
            'reviewed_at' => now(),
        ]);
    }
}
