<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('signatures', function (Blueprint $table) {
            $table->string('rc_number')->nullable();
            $table->string('signer_position')->nullable();
            $table->string('country')->nullable();
            $table->string('jurisdictions')->nullable();
            $table->string('agreement_version')->nullable();
            $table->string('accepted_ip', 45)->nullable();
            $table->text('accepted_user_agent')->nullable();
        });

        Schema::table('founders', function (Blueprint $table) {
            $table->string('agreement_version')->nullable();
            $table->timestamp('agreement_accepted_at')->nullable();
            $table->string('agreement_accepted_ip', 45)->nullable();
            $table->boolean('marketing_opt_in')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('signatures', function (Blueprint $table) {
            $table->dropColumn(['rc_number', 'signer_position', 'country', 'jurisdictions', 'agreement_version', 'accepted_ip', 'accepted_user_agent']);
        });

        Schema::table('founders', function (Blueprint $table) {
            $table->dropColumn(['agreement_version', 'agreement_accepted_at', 'agreement_accepted_ip', 'marketing_opt_in']);
        });
    }
};
