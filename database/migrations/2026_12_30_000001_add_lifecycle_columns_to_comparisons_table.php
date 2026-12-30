<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            // The columns the user chose to compare, stored so the queued run
            // (G1) does not have to read them back out of the request. Null
            // means "every column except the identifier", which the engine
            // resolves from the files themselves.
            $table->json('compared_columns')->nullable();

            // Why a run failed — shown to the owner in place of a stack trace.
            $table->text('failure_reason')->nullable();
        });

        // A comparison is now queued rather than finished inside the request,
        // so the implicit status of a new row is "waiting to run".
        Schema::table('comparisons', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            $table->string('status')->default('completed')->change();
            $table->dropColumn(['compared_columns', 'failure_reason']);
        });
    }
};
