<?php

namespace Database\Factories;

use App\Enums\ChangeType;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComparisonResult>
 */
class ComparisonResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'comparison_id' => Comparison::factory(),
            'record_key' => (string) fake()->unique()->numberBetween(1, 100000),
            'change_type' => ChangeType::Modified,
            'old_values' => ['name' => fake()->name()],
            'new_values' => ['name' => fake()->name()],
            'changed_fields' => ['name'],
        ];
    }

    /**
     * A row that only exists in the old file.
     */
    public function removed(): static
    {
        return $this->state(fn (array $attributes) => [
            'change_type' => ChangeType::Removed,
            'new_values' => null,
            'changed_fields' => [],
        ]);
    }

    /**
     * A row that only exists in the new file.
     */
    public function added(): static
    {
        return $this->state(fn (array $attributes) => [
            'change_type' => ChangeType::Added,
            'old_values' => null,
            'changed_fields' => [],
        ]);
    }

    /**
     * A row that is identical in both files.
     */
    public function unchanged(): static
    {
        return $this->state(function (array $attributes) {
            $values = ['name' => fake()->name()];

            return [
                'change_type' => ChangeType::Unchanged,
                'old_values' => $values,
                'new_values' => $values,
                'changed_fields' => [],
            ];
        });
    }
}
