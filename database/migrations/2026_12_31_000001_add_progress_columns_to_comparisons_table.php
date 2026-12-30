<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            // How far a queued run has got (G3). `progress_phase` names the
            // step in progress — comparing records or storing results — and the
            // two counters carry real counts of rows, never a fabricated
            // percentage. All three are cleared when the run settles.
            $table->string('progress_phase')->nullable();
            $table->unsignedInteger('progress_current')->default(0);
            $table->unsignedInteger('progress_total')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            $table->dropColumn(['progress_phase', 'progress_current', 'progress_total']);
        });
    }
};
