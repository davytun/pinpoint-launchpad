<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            // Seconds Pinpoint spent reviewing findings that were then returned: not the firm's time.
            $table->unsignedInteger('clock_review_seconds')->default(0)->after('findings_return_note');
            // not_received | received | approved | paid. Set by Pinpoint, read-only for the firm.
            $table->string('invoice_status', 20)->default('not_received')->after('clock_review_seconds');
            $table->string('invoice_reference', 60)->nullable()->after('invoice_status');
            $table->timestamp('invoice_updated_at')->nullable()->after('invoice_reference');
        });
    }

    public function down(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            $table->dropColumn(['clock_review_seconds', 'invoice_status', 'invoice_reference', 'invoice_updated_at']);
        });
    }
};
