<x-email-layout :subject="'Assessment questions answered — ' . $company_name" :recipient-email="'Admin'">

  <h1 style="color: #111827; font-size: 24px; font-weight: 800; margin-bottom: 12px; letter-spacing: -0.025em;">Assessment questions answered</h1>

  <p style="margin-bottom: 24px;"><strong>{{ $company_name }}</strong> ({{ $founder_name }}) has answered and submitted all the assessment questions.</p>

  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #F9FAFB; border-radius: 8px; border: 1px solid #F3F4F6; margin-bottom: 32px;">
    <tr>
      <td style="padding: 24px;">
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
          <tr>
            <td style="padding: 8px 0; font-size: 14px; color: #6B7280;">Submitted</td>
            <td style="padding: 8px 0; font-size: 14px; color: #111827; font-weight: 700; text-align: right;">{{ $submitted_at }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <div style="text-align: center; margin-bottom: 32px; margin-top: 32px;">
    <a href="{{ $review_url }}" class="cta-button">
      Open assessment
    </a>
  </div>

  <p style="margin-bottom: 0;">
    &mdash; Pinpoint System
  </p>

</x-email-layout>
