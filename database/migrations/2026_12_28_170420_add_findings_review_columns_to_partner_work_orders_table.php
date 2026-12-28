<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            $table->timestamp('findings_submitted_at')->nullable()->after('findings_accepted_at');
            $table->char('findings_submitted_by', 26)->nullable()->after('findings_submitted_at');
            $table->text('findings_return_note')->nullable()->after('findings_submitted_by');
        });
    }

    public function down(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            $table->dropColumn(['findings_submitted_at', 'findings_submitted_by', 'findings_return_note']);
        });
    }
};
