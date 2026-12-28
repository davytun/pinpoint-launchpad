<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MyISAM in production: no foreign keys, indexed columns only.
     */
    public function up(): void
    {
        Schema::create('partner_work_orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('reference', 20)->unique();
            $table->char('partner_firm_id', 26)->index();
            $table->char('founder_id', 26)->index();
            $table->unsignedTinyInteger('stage');
            $table->text('scope');
            $table->json('jurisdictions');
            $table->unsignedInteger('fee_amount');
            $table->string('currency', 3)->default('USD');
            $table->unsignedSmallInteger('target_turnaround_days');
            // held | issued | accepted | declined | cancelled
            $table->string('status', 20)->default('issued')->index();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->char('responded_by', 26)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('conflict_confirmed_at')->nullable();
            $table->text('decline_reason')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_work_orders');
    }
};
