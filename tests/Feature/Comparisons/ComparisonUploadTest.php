<?php

use App\Models\User;
use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

test('guests are sent to the login screen', function () {
    $this->get(route('comparisons.create'))->assertRedirect(route('login'));
    $this->post(route('comparisons.store'))->assertRedirect(route('login'));
});

test('a signed-in user can open the upload step', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('comparisons.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Comparisons/Create'));
});

test('uploading two CSVs stages them and moves to configuration', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id,name\n1,Alice\n"),
        'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alicia\n"),
    ])->assertRedirect(route('comparisons.configure'));

    $draft = session(ComparisonDraftStore::SESSION_KEY);

    expect($draft)->toBeArray()
        ->and($draft['old']['name'])->toBe('old.csv')
        ->and($draft['new']['name'])->toBe('new.csv');

    Storage::disk('local')->assertExists($draft['old']['path']);
    Storage::disk('local')->assertExists($draft['new']['path']);
});

test('a fresh upload replaces the previous draft and its files', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id\n1\n"),
        'new_file' => fakeCsvUpload('new.csv', "id\n2\n"),
    ]);

    $first = session(ComparisonDraftStore::SESSION_KEY);

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old2.csv', "id\n3\n"),
        'new_file' => fakeCsvUpload('new2.csv', "id\n4\n"),
    ]);

    $second = session(ComparisonDraftStore::SESSION_KEY);

    expect($second['id'])->not->toBe($first['id']);

    Storage::disk('local')->assertDirectoryEmpty("drafts/{$first['id']}");
});

test('both files are required', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('comparisons.store'), [])
        ->assertSessionHasErrors(['old_file', 'new_file']);
});

test('a file that is not readable as CSV is rejected', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('comparisons.store'), [
            'old_file' => fakeCsvUpload('old.csv', ''),
            'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alice\n"),
        ])
        ->assertSessionHasErrors('old_file');
});

test('a file larger than the size limit is rejected', function () {
    config(['changelith.max_file_size_kb' => 1]);

    $this->actingAs(User::factory()->create())
        ->post(route('comparisons.store'), [
            'old_file' => fakeCsvUpload('old.csv', str_repeat("id,name\n", 500)),
            'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alice\n"),
        ])
        ->assertSessionHasErrors('old_file');
});

test('a file with more rows than the limit is rejected', function () {
    config(['changelith.max_rows' => 2]);

    $this->actingAs(User::factory()->create())
        ->post(route('comparisons.store'), [
            'old_file' => fakeCsvUpload('old.csv', "id,name\n1,a\n2,b\n3,c\n"),
            'new_file' => fakeCsvUpload('new.csv', "id,name\n1,a\n"),
        ])
        ->assertSessionHasErrors('old_file');
});

test('the configuration step sends you back to upload when nothing is staged', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('comparisons.configure'))
        ->assertRedirect(route('comparisons.create'));
});

test('the configuration step shows the staged files', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id,name\n1,Alice\n"),
        'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alicia\n"),
    ]);

    $this->get(route('comparisons.configure'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Configure')
            ->where('draft.old.name', 'old.csv')
            ->where('draft.new.name', 'new.csv')
            ->where('draft.old.size', fn ($size) => is_int($size) && $size > 0)
        );
});
