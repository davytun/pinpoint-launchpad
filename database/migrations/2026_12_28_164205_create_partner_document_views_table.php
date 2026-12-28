<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only log of every delivery of a client document to a partner user.
     * Names are snapshotted so the record stays meaningful if a user, firm or document is later removed.
     */
    public function up(): void
    {
        Schema::create('partner_document_views', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('partner_user_id', 26)->index();
            $table->char('partner_firm_id', 26)->index();
            $table->char('partner_work_order_id', 26)->index();
            $table->char('founder_document_id', 26)->index();
            $table->string('user_name', 100);
            $table->string('firm_name', 150);
            $table->string('reference', 20);
            $table->string('client_name', 150)->nullable();
            $table->string('document_name', 255);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('viewed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_document_views');
    }
};
