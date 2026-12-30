<x-email-layout :subject="'Documents submitted for review — ' . $company_name" :recipient-email="'Admin'">

  <h1 style="color: #111827; font-size: 24px; font-weight: 800; margin-bottom: 12px; letter-spacing: -0.025em;">Documents submitted for review</h1>

  <p style="margin-bottom: 24px;"><strong>{{ $company_name }}</strong> ({{ $founder_name }}) has submitted all required documents and is waiting for review.</p>

  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #F9FAFB; border-radius: 8px; border: 1px solid #F3F4F6; margin-bottom: 32px;">
    <tr>
      <td style="padding: 24px;">
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
          <tr>
            <td style="padding: 8px 0; font-size: 14px; color: #6B7280;">Documents</td>
            <td style="padding: 8px 0; font-size: 14px; color: #111827; font-weight: 700; text-align: right;">{{ $document_count }}</td>
          </tr>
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
