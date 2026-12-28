<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A founder's factual correction on a draft report. Ratings are not open to dispute.
    public function up(): void
    {
        Schema::create('report_corrections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('report_id', 26)->index();
            $table->char('founder_id', 26);
            $table->text('body');
            $table->string('status', 20)->default('open')->index(); // open | accepted | declined
            $table->text('response')->nullable();
            $table->unsignedBigInteger('responded_by')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_corrections');
    }
};
