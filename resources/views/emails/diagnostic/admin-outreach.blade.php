<x-email-layout :subject="$email_subject" :recipient-email="$recipient_email">

  <p style="margin-bottom: 20px;">Hi {{ $founder_name }},</p>

  <div style="background-color: #F9FAFB; border-radius: 8px; border-left: 4px solid #2F4587; padding: 20px 24px; margin-bottom: 28px; color: #1F2937; font-size: 15px; line-height: 1.7; white-space: pre-line;">{{ $email_body }}</div>

  @if($score !== null)
  <p style="margin-bottom: 24px; font-size: 13px; color: #6B7280;">
    Reference: PARAGON Self-Scan{{ $company_name ? ' for ' . $company_name : '' }} (Score: {{ $score }}/100 &middot; {{ $score_band_label }})
  </p>
  @endif

  <div style="text-align: center; margin-bottom: 32px;">
    <a href="{{ $report_url }}" class="cta-button">
      View Your Self-Scan Report
    </a>
  </div>

  <p style="margin-bottom: 0;">
    &mdash; {{ $sender_name }}
  </p>

</x-email-layout>
