<?php

namespace App\Mail;

use App\Models\Founder;
use App\Models\Payment;
use App\Models\PiaApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Confirmed — Your PARAGON Audit Has Been Secured',
        );
    }

    public function content(): Content
    {
        $currency = strtoupper($this->payment->currency ?? 'USD');
        $currencySymbol = $currency === 'NGN' ? '₦' : '$';
        $emailLower = strtolower((string) $this->payment->customer_email);

        $name = trim((string) (
            $this->payment->diagnosticSession?->name
            ?: $this->payment->signature?->signer_full_name
            ?: $this->payment->signature?->signer_name
            ?: Founder::query()->whereRaw('LOWER(email) = ?', [$emailLower])->value('full_name')
            ?: PiaApplication::query()->whereRaw('LOWER(email) = ?', [$emailLower])->latest('id')->value('name')
            ?: ''
        ));

        return new Content(
            view: 'emails.payment.confirmation',
            with: [
                'name' => $name !== '' ? $name : null,
                'tier_label' => $this->payment->tier_label,
                'total_amount' => $this->payment->total_amount,
                'email' => $this->payment->customer_email,
                'paid_at' => $this->payment->paid_at,
                'currency' => $currency,
                'currency_symbol' => $currencySymbol,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
