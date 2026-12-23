<x-email-layout :subject="$email_subject" :recipient-email="$recipient_email">
  @php
    $stepIndex = match ($stage ?? 'received') {
      'in_review' => 2,
      'scope_sent' => 3,
      default => 1,
    };

    $badgeLabel = match ($stage ?? 'received') {
      'in_review' => 'In Review',
      'scope_sent' => 'Scope & Fee',
      default => 'Received',
    };

    $badgeBg = match ($stage ?? 'received') {
      'in_review' => '#EEF2FF',
      'scope_sent' => '#ECFDF5',
      default => '#F1F5F9',
    };

    $badgeColor = match ($stage ?? 'received') {
      'in_review' => '#2F4587',
      'scope_sent' => '#047857',
      default => '#334155',
    };

    $replyAddress = config('mail.admin_address', config('mail.from.address'));
  @endphp

  {{-- Eyebrow status pill --}}
  <div style="margin-bottom: 18px;">
    <span style="display: inline-block; background-color: {{ $badgeBg }}; color: {{ $badgeColor }}; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; padding: 5px 12px; border-radius: 999px;">
      {{ $badgeLabel }}
    </span>
  </div>

  {{-- Heading --}}
  <h1 style="margin: 0 0 14px 0; color: #0F172A; font-size: 24px; font-weight: 700; line-height: 1.3; letter-spacing: -0.02em;">
    {{ $heading }}
  </h1>

  <p style="margin: 0 0 18px 0; color: #334155; font-size: 15px; line-height: 1.6;">
    Hi {{ $applicant_name }},
  </p>

  {{-- Progress tracker --}}
  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin: 0 0 26px 0; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
    <tr>
      @foreach ([1 => 'Received', 2 => 'In Review', 3 => 'Scope & Fee'] as $num => $label)
        @php
          $done = $num < $stepIndex;
          $current = $num === $stepIndex;
          $dotBg = $done ? '#047857' : ($current ? '#2F4587' : '#CBD5E1');
          $textColor = $done ? '#047857' : ($current ? '#0F172A' : '#94A3B8');
          $fontWeight = $current ? '700' : '600';
        @endphp
        <td align="center" style="width: 33.33%; padding: 14px 8px;">
          <div style="display: inline-block; width: 22px; height: 22px; line-height: 22px; border-radius: 999px; background-color: {{ $dotBg }}; color: #FFFFFF; font-size: 11px; font-weight: 700; text-align: center; margin-bottom: 6px;">
            {{ $done ? '✓' : $num }}
          </div>
          <div style="font-size: 11px; font-weight: {{ $fontWeight }}; color: {{ $textColor }}; letter-spacing: 0.02em;">
            {{ $label }}
          </div>
        </td>
      @endforeach
    </tr>
  </table>

  {{-- Body copy --}}
  <div style="margin: 0 0 26px 0; color: #334155; font-size: 15px; line-height: 1.7; white-space: pre-line;">{{ $email_body }}</div>

  {{-- Structured application summary --}}
  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin: 0 0 28px 0; border: 1px solid #E2E8F0; border-radius: 10px; overflow: hidden;">
    <tr>
      <td colspan="2" style="background-color: #F8FAFC; padding: 11px 16px; border-bottom: 1px solid #E2E8F0; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #64748B;">
        Application Summary
      </td>
    </tr>
    <tr>
      <td style="padding: 11px 16px; border-bottom: 1px solid #F1F5F9; font-size: 13px; color: #64748B; width: 40%;">Company</td>
      <td align="right" style="padding: 11px 16px; border-bottom: 1px solid #F1F5F9; font-size: 13px; font-weight: 600; color: #0F172A;">{{ $company }}</td>
    </tr>
    <tr>
      <td style="padding: 11px 16px; border-bottom: 1px solid #F1F5F9; font-size: 13px; color: #64748B;">Stage</td>
      <td align="right" style="padding: 11px 16px; border-bottom: 1px solid #F1F5F9; font-size: 13px; font-weight: 600; color: #0F172A;">{{ $stage_label }}</td>
    </tr>
    <tr>
      <td style="padding: 11px 16px; font-size: 13px; color: #64748B;">Raise Target</td>
      <td align="right" style="padding: 11px 16px; font-size: 13px; font-weight: 600; color: #0F172A;">{{ $raise_target }}</td>
    </tr>
  </table>

  {{-- CTA --}}
  <div style="text-align: center; margin: 0 0 24px 0;">
    <a href="mailto:{{ $replyAddress }}?subject={{ rawurlencode('Re: ' . $email_subject) }}" style="display: inline-block; background-color: #2F4587; color: #FFFFFF !important; padding: 13px 26px; border-radius: 8px; font-weight: 600; text-decoration: none; font-size: 14px; letter-spacing: 0.01em;">
      Reply to Our Team
    </a>
  </div>

  <p style="margin: 0 0 24px 0; text-align: center; font-size: 12px; color: #94A3B8; line-height: 1.5;">
    Or email us directly at <a href="mailto:{{ $replyAddress }}" style="color: #2F4587; text-decoration: none;">{{ $replyAddress }}</a>
  </p>

  <p style="margin: 0; padding-top: 20px; border-top: 1px solid #F1F5F9; font-size: 14px; color: #475569;">
    Best regards,<br>
    <strong style="color: #0F172A;">{{ $sender_name }}</strong><br>
    <span style="font-size: 12px; color: #94A3B8;">Pinpoint Launchpad</span>
  </p>
</x-email-layout>
