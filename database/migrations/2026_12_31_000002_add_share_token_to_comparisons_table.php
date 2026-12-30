<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            // The public read-only share link (G6). A `null` token means the
            // comparison is private; a token lets anyone holding it view the
            // stored results without signing in. Unique so one link maps to one
            // comparison, and nullable so many private rows coexist.
            $table->string('share_token', 64)->nullable()->unique()->after('failure_reason');
        });
    }

    public function down(): void
    {
        Schema::table('comparisons', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn('share_token');
        });
    }
};
