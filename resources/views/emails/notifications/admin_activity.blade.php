<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; line-height: 1.5; color: #1e293b; max-width: 640px; margin: 0 auto; padding: 24px; background: #f8fafc;">
    <h1 style="font-size: 20px; margin: 0 0 16px;">{{ $heading }}</h1>

    <table cellpadding="0" cellspacing="0" style="width:100%; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 20px; background: #fff;">
        @foreach ($rows as $label => $value)
            <tr>
                <td style="padding: 16px;{{ !$loop->last ? ' border-bottom: 1px solid #e2e8f0;' : '' }}">
                    <strong>{{ $label }}</strong><br>
                    @if (is_string($value) && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')))
                        <a href="{{ $value }}" target="_blank" rel="noopener noreferrer">{{ $value }}</a>
                    @else
                        {{ $value ?? '—' }}
                    @endif
                </td>
            </tr>
        @endforeach
    </table>

    @if (!empty($actionUrl))
        <p style="margin: 0;">
            <a href="{{ $actionUrl }}" style="display: inline-block; padding: 10px 18px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600;">{{ $actionLabel }}</a>
        </p>
    @endif

    <p style="margin: 24px 0 0; font-size: 12px; color: #94a3b8;">{{ __('admin.NewContactEmailFooter') }}</p>
</body>
</html>
