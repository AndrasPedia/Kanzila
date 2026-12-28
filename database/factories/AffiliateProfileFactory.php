<?php

namespace Database\Factories;

use App\Enums\AffiliateStatus;
use App\Models\AffiliateProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AffiliateProfile>
 */
class AffiliateProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone' => '08'.fake()->numerify('##########'),
            'promotion_plan' => 'Saya membagikan rekomendasi produk lewat Instagram dan grup WhatsApp.',
            'code' => null,
            'status' => AffiliateStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => AffiliateStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => AffiliateStatus::Rejected,
            'status_note' => 'Rencana promosi kurang jelas.',
            'reviewed_at' => now(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => AffiliateStatus::Suspended,
            'status_note' => 'Melanggar aturan affiliate.',
            'reviewed_at' => now(),
        ]);
    }

    public function withCode(string $code): static
    {
        return $this->state(fn () => ['code' => strtoupper($code)]);
    }
}
