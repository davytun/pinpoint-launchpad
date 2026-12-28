<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_red_flags', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('partner_work_order_id', 26)->index();
            $table->char('partner_finding_id', 26)->nullable()->index();
            $table->string('matter_key', 60)->nullable();
            $table->char('raised_by', 26);
            $table->timestamp('raised_at');
            $table->text('summary');
            // Fraud, sanctions or AML: handled by compliance only (enforced in the scoring phase).
            $table->boolean('is_restricted')->default(false);
            $table->boolean('alert_delivered')->default(false);
            // open | resolved (decisions are recorded in the scoring phase)
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_red_flags');
    }
};
