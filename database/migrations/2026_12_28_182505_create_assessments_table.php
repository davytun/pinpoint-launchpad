<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // No foreign keys: production is MyISAM. Indexed columns only.
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('founder_id', 26)->index();
            $table->unsignedTinyInteger('stage');
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('draft')->index(); // draft | final
            $table->boolean('on_hold')->default(false);
            $table->unsignedBigInteger('weight_set_id')->nullable();
            // Cached result of the last calculation.
            $table->json('dimension_scores')->nullable();
            $table->unsignedTinyInteger('overall_score')->nullable();
            $table->string('band', 30)->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
