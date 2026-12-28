<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_ratings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('assessment_id', 26)->index();
            $table->string('matter_key', 60);
            $table->string('source', 20); // legal | commercial | self_scan
            $table->string('dimension', 20);
            $table->string('market', 60)->nullable(); // Stage 3 matters repeat per market
            $table->string('rating', 20)->nullable();
            $table->unsignedTinyInteger('points')->nullable();
            $table->boolean('not_applicable')->default(false);
            $table->timestamps();

            $table->index(['assessment_id', 'matter_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_ratings');
    }
};
