<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('founders', function (Blueprint $table) {
            // "Complete Submission": a superadmin confirms the founder's documents are all in, before Work Orders go to a firm.
            $table->timestamp('submission_completed_at')->nullable()->index();
            $table->string('submission_completed_by', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('founders', function (Blueprint $table) {
            $table->dropIndex(['submission_completed_at']);
            $table->dropColumn(['submission_completed_at', 'submission_completed_by']);
        });
    }
};
