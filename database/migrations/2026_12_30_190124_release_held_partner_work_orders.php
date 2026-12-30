<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Work Orders are no longer held for the founder's answer. Any still held go to the firm, except where the founder
     * had already asked for a different firm: those are cancelled so a new order can be issued.
     */
    public function up(): void
    {
        DB::table('partner_work_orders')->where('status', 'held')->where('founder_response', 'different_firm')->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => 'The founder asked for a different firm.',
            'updated_at' => now(),
        ]);

        DB::table('partner_work_orders')->where('status', 'held')->update([
            'status' => 'issued',
            'issued_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Data only: the earlier held state cannot be told apart afterwards.
    }
};
