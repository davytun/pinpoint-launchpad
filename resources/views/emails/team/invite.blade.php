<x-email-layout :subject="'Your Pinpoint admin account'" :recipient-email="$email">

  <h1 style="color: #111827; font-size: 24px; font-weight: 800; margin-bottom: 12px; letter-spacing: -0.025em;">Welcome to the team</h1>

  <p style="margin-bottom: 24px;">Hi {{ $name }},</p>

  <p style="margin-bottom: 24px;">
    {{ $invitedBy }} has added you to the Pinpoint admin team. Use the details below to sign in.
  </p>

  <table role="presentation" style="width: 100%; margin-bottom: 24px; background: #F3F4F6; border-radius: 8px; padding: 16px;">
    <tr><td style="font-size: 13px; color: #6B7280; padding: 4px 0;">Email</td><td style="font-weight: 700; padding: 4px 0;">{{ $email }}</td></tr>
    <tr><td style="font-size: 13px; color: #6B7280; padding: 4px 0;">Temporary password</td><td style="font-family: monospace; font-weight: 700; padding: 4px 0;">{{ $temporaryPassword }}</td></tr>
  </table>

  <div style="text-align: center; margin-bottom: 32px; margin-top: 32px;">
    <a href="{{ $loginUrl }}" class="cta-button">Sign in</a>
  </div>

  <p style="margin-bottom: 24px; font-size: 14px; color: #6B7280;">
    You'll be asked to choose a new password the first time you sign in. Please delete this email afterwards.
  </p>

</x-email-layout>
