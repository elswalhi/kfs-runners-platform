<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<body style="font-family:Inter,Cairo,Arial,sans-serif;background:#f4f7f5;padding:24px;color:#092b2b;">
<div style="max-width:520px;margin:0 auto;background:#fff;border:1px solid #dce5e1;border-radius:12px;padding:28px;">
    <h2 style="margin:0 0 12px;color:#064b3e;">{{ __('Confirm sharing your runner details') }}</h2>
    <p style="margin:0 0 16px;font-size:14px;line-height:1.7;">
        {{ __('Someone is trying to load your saved KFS Runners profile details into a group race registration.') }}<br>
        {{ __('Only share this code with someone you trust to register you.') }}
    </p>
    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px;text-align:center;margin:0 0 18px;">
        <span style="font-size:30px;font-weight:900;letter-spacing:8px;color:#064b3e;font-family:monospace;" dir="ltr">{{ $code }}</span>
    </div>
    <p style="margin:0;font-size:12px;color:#617371;">
        {{ __('This code expires in :minutes minutes. If you did not expect this, ignore this email.', ['minutes' => $lifetimeMinutes]) }}
    </p>
</div>
</body>
</html>
