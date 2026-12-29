<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comparison_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('comparison_id')->constrained()->cascadeOnDelete();

            // The value of the identifier column for this row. Used to match
            // records across the two files and to explain a change later.
            $table->string('record_key');

            // One of ChangeType: added | removed | modified | unchanged.
            $table->string('change_type');

            // Old/new values are stored as JSON so any column set works
            // without schema changes.
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // Only the columns that actually changed (empty for added/removed).
            $table->json('changed_fields')->nullable();

            $table->timestamps();

            // The results view filters by change type within a comparison.
            $table->index(['comparison_id', 'change_type']);

            // A record key appears at most once per comparison.
            $table->unique(['comparison_id', 'record_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comparison_results');
    }
};
