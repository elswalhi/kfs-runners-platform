<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<body style="font-family:Inter,Cairo,Arial,sans-serif;background:#f4f7f5;padding:24px;color:#092b2b;">
<div style="max-width:520px;margin:0 auto;background:#fff;border:1px solid #dce5e1;border-radius:12px;padding:28px;">
    <h2 style="margin:0 0 12px;color:#064b3e;">{{ __('Reset your password') }}</h2>
    <p style="margin:0 0 18px;font-size:14px;line-height:1.7;">
        {{ __('We received a request to reset your KFS Runners account password.') }}
    </p>
    <p style="margin:0 0 22px;">
        <a href="{{ $resetUrl }}" style="display:inline-block;background:#064b3e;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">
            {{ __('Reset password') }}
        </a>
    </p>
    <p style="margin:0;font-size:12px;color:#617371;">{{ __('This link expires in :minutes minutes. If you did not request a reset, ignore this email.', ['minutes' => $expireMinutes]) }}</p>
</div>
</body>
</html>
