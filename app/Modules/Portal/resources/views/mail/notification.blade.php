<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $notification->title }}</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #0f1c33; line-height: 1.6; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; border: 1px solid #dbe2ee; border-radius: 12px; padding: 24px; background: #ffffff;">
        <p style="margin: 0 0 8px; font-size: 12px; font-weight: 700; color: #163a78;">
            FilkomHub · {{ ucfirst($notification->source_module) }} · {{ $notification->level }}
        </p>
        <h1 style="margin: 0 0 12px; font-size: 20px; color: #002647;">{{ $notification->title }}</h1>
        <p style="margin: 0 0 20px; font-size: 15px; color: #4a5872;">{{ $notification->message }}</p>
        @if ($notification->url)
            <p style="margin: 0;">
                <a href="{{ $notification->url }}" style="display: inline-block; background: #163a78; color: #ffffff; text-decoration: none; padding: 10px 16px; border-radius: 8px; font-weight: 600; font-size: 14px;">
                    Buka di FilkomHub
                </a>
            </p>
        @endif
    </div>
</body>
</html>
