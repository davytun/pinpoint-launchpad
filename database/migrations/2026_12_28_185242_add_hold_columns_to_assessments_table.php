<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            // none | on_hold | awaiting_founder | cleared | closed
            $table->string('hold_state', 20)->default('none')->after('on_hold');
            $table->unsignedSmallInteger('hold_round')->default(1)->after('hold_state');
            // Red flags already decided: 'r:<rating id>' or 'f:<red flag id>'. A flag not listed here puts the report back on hold.
            $table->json('cleared_keys')->nullable()->after('hold_round');
            $table->timestamp('hold_resolved_at')->nullable()->after('cleared_keys');
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn(['hold_state', 'hold_round', 'cleared_keys', 'hold_resolved_at']);
        });
    }
};
