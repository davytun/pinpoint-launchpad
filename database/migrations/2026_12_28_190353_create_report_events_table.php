<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Append-only audit trail for a report.
    public function up(): void
    {
        Schema::create('report_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('report_id', 26)->index();
            $table->string('event', 60);
            $table->string('actor_type', 20)->nullable(); // staff | founder | investor | system
            $table->string('actor_id', 40)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_events');
    }
};
