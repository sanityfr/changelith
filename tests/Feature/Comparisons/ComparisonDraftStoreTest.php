<?php

use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

test('it stores both files and describes the draft', function () {
    $drafts = app(ComparisonDraftStore::class);

    $draft = $drafts->store(
        fakeCsvUpload('old.csv', "id,name\n1,Alice\n"),
        fakeCsvUpload('new.csv', "id,name\n1,Bob\n"),
    );

    expect($draft->id)->not->toBe('')
        ->and($draft->old->name)->toBe('old.csv')
        ->and($draft->new->name)->toBe('new.csv')
        ->and($draft->old->size)->toBeGreaterThan(0)
        ->and($draft->directory())->toBe("drafts/{$draft->id}");

    Storage::disk('local')->assertExists("drafts/{$draft->id}/old.csv");
    Storage::disk('local')->assertExists("drafts/{$draft->id}/new.csv");

    expect($drafts->absolutePath($draft->old))
        ->toBe(Storage::disk('local')->path("drafts/{$draft->id}/old.csv"));
});

test('it removes the staged files', function () {
    $drafts = app(ComparisonDraftStore::class);

    $draft = $drafts->store(
        fakeCsvUpload('old.csv', "id,name\n1,Alice\n"),
        fakeCsvUpload('new.csv', "id,name\n1,Bob\n"),
    );

    $drafts->delete($draft);

    Storage::disk('local')->assertDirectoryEmpty("drafts/{$draft->id}");
});

test('two drafts do not share a folder', function () {
    $drafts = app(ComparisonDraftStore::class);

    $first = $drafts->store(fakeCsvUpload('a.csv', "id\n1\n"), fakeCsvUpload('b.csv', "id\n2\n"));
    $second = $drafts->store(fakeCsvUpload('c.csv', "id\n3\n"), fakeCsvUpload('d.csv', "id\n4\n"));

    expect($first->id)->not->toBe($second->id);

    // Deleting one draft leaves the other untouched.
    $drafts->delete($first);

    Storage::disk('local')->assertExists("drafts/{$second->id}/old.csv");
});
