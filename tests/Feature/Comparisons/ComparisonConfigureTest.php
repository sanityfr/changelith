<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

test('guests are sent to the login screen', function () {
    $this->get(route('comparisons.configure'))->assertRedirect(route('login'));
});

test('the configuration step previews both files and their structure', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id,name,extra\n1,Alice,a\n2,Bob,b\n"),
        'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alicia\n"),
    ]);

    $this->get(route('comparisons.configure'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Configure')
            ->where('draft.old.name', 'old.csv')
            ->where('preview.old.row_count', 2)
            ->where('preview.old.column_count', 3)
            ->where('preview.old.headers', ['id', 'name', 'extra'])
            ->where('preview.new.headers', ['id', 'name'])
            ->where('preview.common_columns', ['id', 'name'])
            ->where('preview.columns_only_in_old', ['extra'])
            ->where('preview.columns_only_in_new', [])
            ->has('preview.old.sample_rows', 2)
            ->has('preview.new.sample_rows', 1)
        );
});

test('the preview reports rows that could not be read', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', "id,name\n1,Alice\n2\n"),
        'new_file' => fakeCsvUpload('new.csv', "id,name\n1,Alice\n"),
    ]);

    $this->get(route('comparisons.configure'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('preview.old.malformed_count', 1)
            ->where('preview.old.row_count', 1)
        );
});
