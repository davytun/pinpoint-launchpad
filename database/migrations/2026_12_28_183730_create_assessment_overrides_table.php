<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A request to change a rating. Nothing changes until a second superadmin approves it. No foreign keys (MyISAM).
    public function up(): void
    {
        Schema::create('assessment_overrides', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('assessment_id', 26)->index();
            $table->char('assessment_rating_id', 26)->index();
            $table->string('from_rating', 20);
            $table->string('to_rating', 20);
            $table->text('reason');
            $table->unsignedBigInteger('requested_by');
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_overrides');
    }
};
