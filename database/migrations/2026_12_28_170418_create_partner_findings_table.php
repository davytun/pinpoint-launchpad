<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_findings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('partner_work_order_id', 26)->index();
            $table->string('matter_key', 60);
            // verified | minor_gap | material_gap | red_flag | not_verifiable
            $table->string('rating', 20);
            $table->text('finding');
            $table->text('evidence');
            $table->char('drafted_by', 26);
            $table->char('signed_off_by', 26)->nullable();
            $table->timestamp('signed_off_at')->nullable();
            $table->timestamps();

            $table->unique(['partner_work_order_id', 'matter_key'], 'pf_order_matter_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_findings');
    }
};
