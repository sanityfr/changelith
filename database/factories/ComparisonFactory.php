<?php

namespace Database\Factories;

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comparison>
 */
class ComparisonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->slug(2);

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'identifier_column' => 'id',
            'status' => ComparisonStatus::Completed,
            'comparison_options' => [],
            'old_file_name' => "{$name}-old.csv",
            'old_file_path' => 'comparisons/'.fake()->uuid().'-old.csv',
            'new_file_name' => "{$name}-new.csv",
            'new_file_path' => 'comparisons/'.fake()->uuid().'-new.csv',
            'total_added' => 0,
            'total_removed' => 0,
            'total_modified' => 0,
            'total_unchanged' => 0,
        ];
    }

    /**
     * Give the comparison a public share link (G6) with a known token, so a
     * test can build the share URL without a round trip through the share action.
     */
    public function shared(string $token = 'share-token'): static
    {
        return $this->state(fn (): array => ['share_token' => $token]);
    }
}
