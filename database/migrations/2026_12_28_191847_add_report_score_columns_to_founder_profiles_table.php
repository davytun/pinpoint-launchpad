<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('founder_profiles', function (Blueprint $table) {
            // Set when the profile's scores came from a Final report. While set, the typed score fields are locked.
            $table->char('score_report_id', 26)->nullable()->after('overall_score');
            $table->timestamp('scored_at')->nullable()->after('score_report_id');
        });
    }

    public function down(): void
    {
        Schema::table('founder_profiles', function (Blueprint $table) {
            $table->dropColumn(['score_report_id', 'scored_at']);
        });
    }
};
