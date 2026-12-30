<?php

use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Stage a draft folder on the private disk and back-date it by whole days.
 */
function stageDraftFolder(string $id, int $ageInDays): void
{
    $disk = Storage::disk('local');

    $disk->put("drafts/{$id}/old.csv", "id,name\n1,Alice\n");
    $disk->put("drafts/{$id}/new.csv", "id,name\n1,Alice\n");

    $timestamp = now()->subDays($ageInDays)->getTimestamp();

    foreach (["drafts/{$id}", "drafts/{$id}/old.csv", "drafts/{$id}/new.csv"] as $path) {
        touch($disk->path($path), $timestamp);
    }
}

test('it prunes drafts older than the retention window and keeps recent ones', function () {
    stageDraftFolder('abandoned', 8);
    stageDraftFolder('recent', 1);

    $this->artisan('changelith:prune-drafts')->assertSuccessful();

    expect(Storage::disk('local')->exists('drafts/abandoned'))->toBeFalse()
        ->and(Storage::disk('local')->exists('drafts/recent'))->toBeTrue();
});

test('it honours the configured retention window', function () {
    config(['changelith.draft_retention_days' => 30]);

    stageDraftFolder('abandoned', 10);

    $this->artisan('changelith:prune-drafts')->assertSuccessful();

    expect(Storage::disk('local')->exists('drafts/abandoned'))->toBeTrue();
});

test('it reports how many drafts it pruned', function () {
    stageDraftFolder('abandoned', 8);

    $this->artisan('changelith:prune-drafts')
        ->expectsOutput('Pruned 1 abandoned draft(s).')
        ->assertSuccessful();
});

test('it leaves an empty drafts directory alone', function () {
    $this->artisan('changelith:prune-drafts')
        ->expectsOutput('Pruned 0 abandoned draft(s).')
        ->assertSuccessful();
});
