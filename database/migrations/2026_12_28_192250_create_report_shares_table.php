<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Founder consent to show one report (all its versions) to one investor. No foreign keys (MyISAM).
    public function up(): void
    {
        Schema::create('report_shares', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('report_number', 20);
            $table->char('founder_id', 26)->index();
            $table->char('investor_id', 26)->index();
            $table->timestamp('granted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_by', 20)->nullable(); // founder | staff
            $table->timestamps();

            $table->unique(['report_number', 'investor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_shares');
    }
};
