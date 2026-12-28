<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            $table->timestamp('founder_notified_at')->nullable()->after('released_at');
            // The founder's answer window closes here; a silent founder means "go ahead".
            $table->timestamp('release_after')->nullable()->index()->after('founder_notified_at');
            // proceed | different_firm
            $table->string('founder_response', 20)->nullable()->after('release_after');
            $table->timestamp('founder_responded_at')->nullable()->after('founder_response');
            $table->text('founder_response_note')->nullable()->after('founder_responded_at');
            // How a held order reached the firm: founder_proceeded | window_elapsed | admin | admin_override
            $table->string('released_via', 20)->nullable()->after('founder_response_note');
        });
    }

    public function down(): void
    {
        Schema::table('partner_work_orders', function (Blueprint $table) {
            $table->dropColumn(['founder_notified_at', 'release_after', 'founder_response', 'founder_responded_at', 'founder_response_note', 'released_via']);
        });
    }
};
