<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A report is a numbered series; each version is its own row. No foreign keys (MyISAM).
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('founder_id', 26)->index();
            $table->char('assessment_id', 26)->index();
            $table->string('report_number', 20); // PP-YYYY-NNNN
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('draft')->index(); // draft | founder_review | final | superseded
            $table->unsignedBigInteger('weight_set_id')->nullable();
            $table->timestamp('review_opens_at')->nullable();
            $table->timestamp('review_closes_at')->nullable();
            $table->timestamp('finalised_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['report_number', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
