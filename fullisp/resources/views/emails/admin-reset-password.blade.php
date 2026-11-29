@component('mail::message')

# Password Reset Request

Hello {{ $adminName }},

We received a request to reset your password for your Hotspot Manager admin account.

@component('mail::button', ['url' => $resetUrl])
Reset Password
@endcomponent

This link will expire in **60 minutes**.

If you did not request a password reset, no action is needed. Your password will remain unchanged.

Thanks,<br>
{{ config('app.name') }}

@endcomponent
