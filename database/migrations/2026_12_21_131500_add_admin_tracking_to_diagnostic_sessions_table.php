<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagnostic_sessions', function (Blueprint $table) {
            $table->string('validity_status', 20)->default('pending')->after('ip_address');
            $table->text('validity_note')->nullable()->after('validity_status');
            $table->timestamp('validated_at')->nullable()->after('validity_note');
            $table->foreignId('validated_by')->nullable()->after('validated_at')->constrained('users')->nullOnDelete();
            $table->timestamp('contacted_at')->nullable()->after('validated_by');
            $table->foreignId('contacted_by')->nullable()->after('contacted_at')->constrained('users')->nullOnDelete();

            $table->index('validity_status');
            $table->index('contacted_at');
        });
    }

    public function down(): void
    {
        Schema::table('diagnostic_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contacted_by');
            $table->dropConstrainedForeignId('validated_by');
            $table->dropIndex(['validity_status']);
            $table->dropIndex(['contacted_at']);
            $table->dropColumn([
                'validity_status',
                'validity_note',
                'validated_at',
                'contacted_at',
            ]);
        });
    }
};
