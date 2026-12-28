<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_work_order_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('partner_work_order_id', 26)->index();
            $table->char('founder_document_id', 26)->index();
            // Admin-uploaded replacement used when the original cannot be watermarked (see preflight).
            $table->string('firm_copy_path')->nullable();
            $table->unsignedSmallInteger('page_count')->nullable();
            // ok | needs_copy
            $table->string('preflight_status', 20)->default('ok');
            $table->text('preflight_error')->nullable();
            $table->unsignedBigInteger('attached_by')->nullable();
            $table->timestamps();

            $table->unique(['partner_work_order_id', 'founder_document_id'], 'pwod_order_document_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_work_order_documents');
    }
};
