<?php

namespace App\Observers;

use App\Mail\ProfileCreatedAdminMail;
use App\Mail\VerificationPageLiveMail;
use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\VerificationBadge;
use App\Services\ReportService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PaymentObserver
{
    public function updated(Payment $payment): void
    {
        if (! $payment->wasChanged('audit_status')) {
            return;
        }

        if ($payment->audit_status !== 'complete') {
            return;
        }

        $founder = $payment->founderProfile?->founder
            ?? Founder::where('payment_id', $payment->id)->first();

        if (! $founder) {
            return;
        }

        $slug = Str::slug($founder->company_name ?? $founder->email);
        $baseSlug = $slug;
        $counter = 1;

        while (FounderProfile::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $profile = FounderProfile::updateOrCreate(
            ['founder_id' => $founder->id],
            [
                'payment_id' => $payment->id,
                'slug' => $slug,
                'is_public' => true,
                'batch' => 'Spring 2026',
                'verified_at' => now(),
                'expires_at' => now()->addMonthsNoOverflow(FounderProfile::VALIDITY_MONTHS),
            ]
        );

        // The score is only ever the paid one: none until a report is Final, and picked up here if that happened first.
        $final = Report::where('founder_id', $founder->id)->where('status', Report::FINAL)->latest('finalised_at')->first();

        if ($final) {
            app(ReportService::class)->publishScores($final);
            $profile->refresh();
        }

        $defaultBadges = [
            'legal' => 'LEGAL: VERIFIED',
            'financial' => 'FINANCING: VERIFIED',
            'tech_stack' => 'TECH STACK: AUDITED',
            'cap_table' => 'CAP TABLE: CLEAN',
            'ip_ownership' => 'IP OWNERSHIP: CONFIRMED',
            'unit_economics' => 'UNIT ECONOMICS: VERIFIED',
            'market_size' => 'MARKET SIZE: VALIDATED',
        ];

        foreach ($defaultBadges as $type => $label) {
            VerificationBadge::firstOrCreate(
                ['profile_id' => $profile->id, 'badge_type' => $type],
                ['label' => $label, 'is_verified' => false]
            );
        }

        // The profile is already saved. A mail outage must not turn this into a 500 for the admin.
        try {
            Mail::to($founder->email)->send(new VerificationPageLiveMail($founder, $profile));
            Mail::to(config('mail.admin_address'))->send(new ProfileCreatedAdminMail($founder, $profile));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
