<?php

use App\Models\Comparison;
use App\Models\User;
use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

test('uploads are written to the private disk, never the public one', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id,name\n1,Alice\n"),
        'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alicia\n"),
    ])->assertRedirect(route('comparisons.configure'));

    $draft = session(ComparisonDraftStore::SESSION_KEY);

    Storage::disk('local')->assertExists($draft['old']['path']);
    Storage::disk('local')->assertExists($draft['new']['path']);
    Storage::disk('public')->assertMissing($draft['old']['path']);
    Storage::disk('public')->assertMissing($draft['new']['path']);
});

test('archived comparison files stay on the private disk', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id,name\n1,Alice\n"),
        'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alicia\n"),
    ])->assertRedirect(route('comparisons.configure'));

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['name'],
        'options' => [],
    ])->assertRedirect();

    $comparison = Comparison::sole();

    Storage::disk('local')->assertExists($comparison->old_file_path);
    Storage::disk('local')->assertExists($comparison->new_file_path);
    Storage::disk('public')->assertMissing($comparison->old_file_path);
    Storage::disk('public')->assertMissing($comparison->new_file_path);
});
