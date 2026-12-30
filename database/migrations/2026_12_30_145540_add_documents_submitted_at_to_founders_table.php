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
        Schema::table('founders', function (Blueprint $table) {
            // The founder presses "Submit documents for review". Required slots lock until a superadmin reopens.
            $table->timestamp('documents_submitted_at')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('founders', function (Blueprint $table) {
            $table->dropIndex(['documents_submitted_at']);
            $table->dropColumn('documents_submitted_at');
        });
    }
};
