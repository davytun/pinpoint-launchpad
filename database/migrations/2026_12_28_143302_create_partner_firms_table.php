<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Production is MyISAM, so partner tables use plain indexed columns and no foreign keys.
     */
    public function up(): void
    {
        Schema::create('partner_firms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('contact_email')->nullable();
            $table->string('status', 20)->default('active')->index();
            // Related-party firms trigger a disclosure to the founder before a review starts.
            $table->boolean('is_related_party')->default(false);
            $table->text('related_party_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_firms');
    }
};
