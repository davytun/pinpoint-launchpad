<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_ratings', function (Blueprint $table) {
            // Set when an approved override replaced the source's rating; the row then reads "Pinpoint assessment".
            $table->string('original_rating', 20)->nullable()->after('rating');
            $table->timestamp('overridden_at')->nullable()->after('original_rating');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_ratings', function (Blueprint $table) {
            $table->dropColumn(['original_rating', 'overridden_at']);
        });
    }
};
