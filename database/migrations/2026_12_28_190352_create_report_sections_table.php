<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('report_id', 26);
            $table->string('section_key', 40);
            $table->json('content')->nullable();
            $table->timestamps();

            $table->unique(['report_id', 'section_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_sections');
    }
};
