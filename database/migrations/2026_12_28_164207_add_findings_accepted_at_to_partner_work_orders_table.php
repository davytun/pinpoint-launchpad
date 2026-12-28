<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            // Set when Pinpoint accepts the findings (step 6). Document access ends 30 days later.
            $table->timestamp('findings_accepted_at')->nullable()->after('accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            $table->dropColumn('findings_accepted_at');
        });
    }
};
