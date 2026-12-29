<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comparisons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->string('identifier_column');

            // MVP runs synchronously and completes immediately; the column
            // exists so Phase Two can move work to a queue (pending /
            // processing / completed / failed) without a schema change.
            $table->string('status')->default('completed');

            // Excluded / compared columns and the normalization options that
            // were used, so a comparison can be explained (or repeated) later.
            $table->json('comparison_options');

            // The uploaded files live on the private disk; only the paths are
            // stored here so the CSV bodies never end up in the database.
            $table->string('old_file_name');
            $table->string('old_file_path');
            $table->string('new_file_name');
            $table->string('new_file_path');

            $table->unsignedInteger('total_added')->default(0);
            $table->unsignedInteger('total_removed')->default(0);
            $table->unsignedInteger('total_modified')->default(0);
            $table->unsignedInteger('total_unchanged')->default(0);

            $table->timestamps();

            // The dashboard lists a user's comparisons newest first.
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comparisons');
    }
};
