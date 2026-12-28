<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Every time an investor opens a shared report.
    public function up(): void
    {
        Schema::create('report_views', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('report_id', 26)->index();
            $table->char('investor_id', 26)->index();
            $table->timestamp('viewed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_views');
    }
};
