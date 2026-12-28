<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // One decision per superadmin per round. Two different superadmins agreeing resolves the round. No foreign keys (MyISAM).
    public function up(): void
    {
        Schema::create('assessment_hold_decisions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('assessment_id', 26);
            $table->unsignedSmallInteger('round');
            $table->string('decision', 20); // proceed | ask_founder | close_engagement
            $table->text('reason');
            $table->unsignedBigInteger('decided_by');
            $table->timestamps();

            $table->unique(['assessment_id', 'round', 'decided_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_hold_decisions');
    }
};
