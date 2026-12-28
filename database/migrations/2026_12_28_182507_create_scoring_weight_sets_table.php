<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Append-only: each save is a new version, the newest is the active one. Reports keep the version they used.
    public function up(): void
    {
        Schema::create('scoring_weight_sets', function (Blueprint $table) {
            $table->id();
            $table->json('weights');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scoring_weight_sets');
    }
};
