{{-- Mail programs know no style sheets, so every style stands at its place. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="color-scheme" content="light"><title>{{ $title }}</title></head>
<body style="margin:0;background:#eef3f8;color:#14183a;font-family:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:28px 14px">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;background:#ffffff;border-radius:20px">
            <tr><td style="padding:28px 28px 0"><img src="{{ asset('img/icon-180.png') }}" width="48" height="48" alt="{{ config('app.name') }}" style="display:block;border-radius:12px"></td></tr>
            <tr><td style="padding:18px 28px 0;font-size:24px;line-height:1.35;font-weight:700">{{ $title }}</td></tr>
            @if ($code)<tr><td style="padding:16px 28px 0"><div style="padding:16px;border-radius:14px;background:#e9ecfb;font-size:36px;line-height:1.2;font-weight:700;letter-spacing:8px;text-align:center">{{ $code }}</div></td></tr>@endif
            <tr><td style="padding:14px 28px 0;font-size:17px;line-height:1.6;white-space:pre-line">{{ $lines[0] }}</td></tr>
            @if ($button)<tr><td style="padding:20px 28px 0"><a href="{{ $button[1] }}" style="display:inline-block;padding:13px 26px;border-radius:14px;background:#232c77;color:#ffffff;font-size:17px;font-weight:700;text-decoration:none">{{ $button[0] }}</a></td></tr>@endif
            <tr><td style="padding:16px 28px 28px;font-size:15px;line-height:1.6;color:#565d7e">{{ $lines[1] }}</td></tr>
        </table>
        <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#565d7e">{{ config('app.name') }}, <a href="{{ route('home') }}" style="color:#565d7e">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</a><br>{{ __('This mail comes from a machine. Answers to it are not read.') }}</p>
    </td></tr></table>
</body>
</html>
