<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_clarifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('partner_work_order_id', 26)->index();
            // partner | staff. Exactly one of the two author columns is set.
            $table->string('author_type', 10);
            $table->char('partner_user_id', 26)->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->text('body');
            // A firm message that asks for information Pinpoint must obtain. It pauses the turnaround clock until resolved.
            $table->boolean('is_information_request')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamps();

            $table->index(['partner_work_order_id', 'is_information_request', 'resolved_at'], 'pc_order_open_requests');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_clarifications');
    }
};
