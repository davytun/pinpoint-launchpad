<x-email-layout :subject="'Your Pinpoint partner portal account'" :recipient-email="$email">

  <h1 style="color: #111827; font-size: 24px; font-weight: 800; margin-bottom: 12px; letter-spacing: -0.025em;">Your partner portal account</h1>

  <p style="margin-bottom: 24px;">Hi {{ $name }},</p>

  <p style="margin-bottom: 24px;">
    An account has been created for you at the Pinpoint partner portal{{ $firmName ? ' for '.$firmName : '' }}. Choose a password to get started. You will then be asked to connect an authenticator app.
  </p>

  <div style="text-align: center; margin-bottom: 32px; margin-top: 32px;">
    <a href="{{ $setPasswordUrl }}" class="cta-button">Choose your password</a>
  </div>

  <p style="margin-bottom: 24px; font-size: 14px; color: #6B7280;">
    This link works for 24 hours. If it expires, use "Forgot password" on the partner sign-in page, or ask Pinpoint to send a new invitation.
  </p>

</x-email-layout>
