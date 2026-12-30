<?php

use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('guests are sent to the login screen', function () {
    $comparison = Comparison::factory()->create();

    $this->delete(route('comparisons.destroy', $comparison))
        ->assertRedirect(route('login'));
});

test('the owner can delete a comparison and its results', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    ComparisonResult::factory()->for($comparison)->create();

    $this->actingAs($user)
        ->delete(route('comparisons.destroy', $comparison))
        ->assertRedirect(route('comparisons.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('comparisons', ['id' => $comparison->id]);
    $this->assertDatabaseMissing('comparison_results', [
        'comparison_id' => $comparison->id,
    ]);
});

test('deleting a comparison removes its archived files', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    Storage::disk('local')->put("comparisons/{$comparison->id}/old.csv", 'id,name');
    Storage::disk('local')->put("comparisons/{$comparison->id}/new.csv", 'id,name');

    Storage::disk('local')->assertExists("comparisons/{$comparison->id}/old.csv");

    $this->actingAs($user)
        ->delete(route('comparisons.destroy', $comparison))
        ->assertRedirect(route('comparisons.index'));

    Storage::disk('local')->assertMissing("comparisons/{$comparison->id}/old.csv");
    Storage::disk('local')->assertMissing("comparisons/{$comparison->id}/new.csv");
});

test('another user cannot delete a comparison', function () {
    $comparison = Comparison::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('comparisons.destroy', $comparison))
        ->assertForbidden();

    $this->assertDatabaseHas('comparisons', ['id' => $comparison->id]);
});
