@php
    $c = $contact;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.NewContactEmailSubject') }}</title>
</head>
<body style="font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; line-height: 1.5; color: #1e293b; max-width: 640px; margin: 0 auto; padding: 24px; background: #f8fafc;">
    <h1 style="font-size: 20px; margin: 0 0 8px;">{{ __('admin.NewContactEmailHeading') }}</h1>
    @if($c->form_source)
        <p style="margin: 0 0 16px; font-size: 14px; color: #64748b;">
            <strong>{{ __('admin.ContactFormSourceLabel') }}:</strong> {{ $c->form_source_label }}
        </p>
    @endif

    <table cellpadding="0" cellspacing="0" style="width:100%; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 20px; background: #fff;">
        <tr>
            <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                <strong>{{ __('admin.FullName') }}</strong><br>
                {{ $c->full_name }}
            </td>
        </tr>
        <tr>
            <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                <strong>{{ __('admin.Email') }}</strong><br>
                <a href="mailto:{{ $c->email }}">{{ $c->email }}</a>
            </td>
        </tr>
        <tr>
            <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                <strong>{{ __('admin.Phone') }}</strong><br>
                {{ $c->phone_number ?: '—' }}
            </td>
        </tr>
        @if($c->subject)
            <tr>
                <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                    <strong>Konu</strong><br>
                    {{ $c->subject }}
                </td>
            </tr>
        @endif
        @if($c->company)
            <tr>
                <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                    <strong>Firma</strong><br>
                    {{ $c->company }}
                </td>
            </tr>
        @endif
        @foreach (\App\Models\Contact::META_LABELS as $metaKey => $metaLabel)
            @php($metaValue = data_get($c->meta, $metaKey))
            @if (is_scalar($metaValue) && (string) $metaValue !== '')
                <tr>
                    <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                        <strong>{{ $metaLabel }}</strong><br>
                        {{ $metaValue }}
                    </td>
                </tr>
            @endif
        @endforeach
        @if (data_get($c->meta, 'files'))
            <tr>
                <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                    <strong>Ekler</strong><br>
                    {{ count((array) data_get($c->meta, 'files')) }} dosya (panelden indirilebilir)
                </td>
            </tr>
        @endif
        @if(!empty($c->url))
            <tr>
                <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                    <strong>Gönderildiği sayfa</strong><br>
                    <a href="{{ $c->url }}" target="_blank" rel="noopener noreferrer">{{ $c->url }}</a>
                </td>
            </tr>
        @endif
        <tr>
            <td style="padding: 16px; border-bottom: 1px solid #e2e8f0;">
                <strong>{{ __('ip') }}</strong><br>
                {{ $c->ip ?: '—' }}
            </td>
        </tr>
        <tr>
            <td style="padding: 16px;">
                <strong>{{ __('admin.Message') }}</strong>
                <div style="margin-top: 8px; white-space: pre-wrap; font-size: 14px; color: #334155;">{{ $c->message }}</div>
            </td>
        </tr>
    </table>

    <p style="margin: 0;">
        <a href="{{ route('contacts.show', $c) }}" style="display: inline-block; padding: 10px 18px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600;">{{ __('admin.NewContactEmailOpenAdmin') }}</a>
    </p>
    <p style="margin: 24px 0 0; font-size: 12px; color: #94a3b8;">{{ __('admin.NewContactEmailFooter') }}</p>
</body>
</html>
