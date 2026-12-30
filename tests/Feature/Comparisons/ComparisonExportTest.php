<?php

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;

test('guests are sent to the login screen', function () {
    $comparison = Comparison::factory()->create();

    $this->get(route('comparisons.export', $comparison))
        ->assertRedirect(route('login'));
});

test('the owner downloads the results as a CSV attachment', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'name' => 'Users v1 vs v2',
        'identifier_column' => 'id',
        'total_modified' => 1,
    ]);

    ComparisonResult::factory()->for($comparison)->create([
        'record_key' => '1',
        'change_type' => 'modified',
        'old_values' => ['name' => 'Alice'],
        'new_values' => ['name' => 'Alicia'],
        'changed_fields' => ['name'],
    ]);

    $response = $this->actingAs($user)
        ->get(route('comparisons.export', $comparison));

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader(
            'Content-Disposition',
            'attachment; filename="users-v1-vs-v2-comparison.csv"',
        );

    $lines = preg_split('/\r\n/', trim((string) $response->getContent()));

    expect($lines)->toHaveCount(2)
        ->and(str_getcsv($lines[0], ',', '"', ''))
        ->toBe(['id', 'change_type', 'changed_fields', 'name (old)', 'name (new)'])
        ->and(str_getcsv($lines[1], ',', '"', ''))
        ->toBe(['1', 'Modified', 'name', 'Alice', 'Alicia']);
});

test('another user cannot export the results', function () {
    $comparison = Comparison::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('comparisons.export', $comparison))
        ->assertForbidden();
});

test('a comparison that has not finished cannot be exported', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Pending,
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.export', $comparison))
        ->assertStatus(409);
});

test('a failed comparison cannot be exported', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Failed,
        'failure_reason' => 'The old file could not be read.',
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.export', $comparison))
        ->assertStatus(409);
});
