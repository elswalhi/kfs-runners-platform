<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<body style="font-family:Inter,Cairo,Arial,sans-serif;background:#f4f7f5;padding:24px;color:#092b2b;">
<div style="max-width:520px;margin:0 auto;background:#fff;border:1px solid #dce5e1;border-radius:12px;padding:28px;">
    <h2 style="margin:0 0 12px;color:#064b3e;">{{ __('Verify your email address') }}</h2>
    <p style="margin:0 0 18px;font-size:14px;line-height:1.7;">
        {{ $runnerName ? __('Hello :name,', ['name' => $runnerName]) : __('Hello,') }}<br>
        {{ __('Please confirm your email address to activate your KFS Runners account.') }}
    </p>
    <p style="margin:0 0 22px;">
        <a href="{{ $verificationUrl }}" style="display:inline-block;background:#b81420;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">
            {{ __('Verify email address') }}
        </a>
    </p>
    <p style="margin:0;font-size:12px;color:#617371;">{{ __('This link will expire in 60 minutes. If you did not create this account, you can ignore this email.') }}</p>
</div>
</body>
</html>
