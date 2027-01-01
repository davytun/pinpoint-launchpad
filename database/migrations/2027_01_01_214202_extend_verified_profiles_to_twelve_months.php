<?php

use App\Models\FounderProfile;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Live profiles were given 90 days; the agreement promises 12 months from the issue date.
     * Profiles that have already expired are left alone.
     */
    public function up(): void
    {
        FounderProfile::whereNotNull('verified_at')->where('expires_at', '>', now())->get()
            ->each(function (FounderProfile $profile) {
                $until = $profile->verified_at->copy()->addMonthsNoOverflow(FounderProfile::VALIDITY_MONTHS);

                if ($profile->expires_at->lt($until)) {
                    $profile->forceFill(['expires_at' => $until])->save();
                }
            });
    }

    public function down(): void
    {
        // Nothing to undo: shortening a profile again would break the agreement.
    }
};
