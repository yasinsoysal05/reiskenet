{{-- Gelen başvuru ayrıntısı --}}
@extends('layouts/layoutMaster')

@section('title', 'Başvuru')

@section('content')
    @php
        $tel = preg_replace('/[^\d+]/', '', (string) $contact->phone_number);
        $when = $contact->created_at?->setTimezone('Europe/Istanbul');
    @endphp
    <div class="container-fluid px-0" style="max-width: 980px">
        <nav class="mb-2 small text-muted">
            <a href="{{ route('contacts.index') }}" class="text-muted"><i class="ti ti-inbox me-1"></i>Gelen Başvurular</a>
            <i class="ti ti-chevron-right mx-1"></i><span>{{ $contact->full_name ?: 'Başvuru #'.$contact->id }}</span>
        </nav>

        <div class="card mb-4">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar avatar-lg"><span class="avatar-initial rounded-circle bg-label-primary fs-4">{{ mb_strtoupper(mb_substr($contact->full_name ?: '?', 0, 1)) }}</span></span>
                    <div>
                        <h4 class="mb-1">{{ $contact->full_name ?: 'İsimsiz başvuru' }}</h4>
                        <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                            <span class="badge bg-label-primary">{{ $contact->form_source_label }}</span>
                            @if ($contact->language_code)<span class="badge bg-label-info">{{ \App\Support\Locales::adminName($contact->language_code) }}</span>@endif
                            <span title="{{ $when?->format('d.m.Y H:i') }}"><i class="ti ti-clock me-1"></i>{{ $when?->locale('tr')->translatedFormat('d F Y, H:i') }} ({{ $contact->created_at?->locale('tr')->diffForHumans() }})</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if ($contact->email)<a href="mailto:{{ $contact->email }}?subject={{ rawurlencode(\App\Support\Site::name().' – '.($contact->subject ?: 'Başvurunuz hakkında')) }}" class="btn btn-primary"><i class="ti ti-mail me-1"></i>E-posta yaz</a>@endif
                    @if ($tel !== '')<a href="tel:{{ $tel }}" class="btn btn-outline-secondary"><i class="ti ti-phone me-1"></i>Ara</a>@endif
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">Mesaj</h5></div>
                    <div class="card-body">
                        @if ($contact->subject)<p class="fw-semibold mb-2">{{ $contact->subject }}</p>@endif
                        <div class="p-3 rounded bg-lighter" style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $contact->message ?: 'Mesaj yazılmamış.' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">İletişim bilgileri</h5></div>
                    <div class="card-body">
                        <dl class="row mb-0 g-2">
                            <dt class="col-4 text-muted fw-normal">E-posta</dt>
                            <dd class="col-8 mb-0 text-break">@if ($contact->email)<a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>@else — @endif</dd>
                            <dt class="col-4 text-muted fw-normal">Telefon</dt>
                            <dd class="col-8 mb-0">@if ($tel !== '')<a href="tel:{{ $tel }}">{{ $contact->phone_number }}</a>@else — @endif</dd>
                            <dt class="col-4 text-muted fw-normal">Firma</dt>
                            <dd class="col-8 mb-0">{{ $contact->company ?: '—' }}</dd>
                            <dt class="col-4 text-muted fw-normal">Sayfa</dt>
                            <dd class="col-8 mb-0 text-break">@if ($contact->url)<a href="{{ $contact->url }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit(parse_url($contact->url, PHP_URL_PATH) ?: $contact->url, 40) }}</a>@else — @endif</dd>
                            @foreach ($contact->attachments() as $field => $file)
                                <dt class="col-4 text-muted fw-normal">Dosya eki</dt>
                                <dd class="col-8 mb-0"><a class="btn btn-sm btn-label-primary" href="{{ route('contacts.file', [$contact, $field]) }}"><i class="ti ti-download me-1"></i>{{ $file['name'] ?? 'İndir' }}</a></dd>
                            @endforeach
                            @if (!empty($contact->meta) && is_array($contact->meta))
                                @foreach (collect($contact->meta)->except(['files']) as $key => $value)
                                    <dt class="col-4 text-muted fw-normal">{{ \App\Models\Contact::META_LABELS[$key] ?? $key }}</dt>
                                    <dd class="col-8 mb-0 text-break">{{ is_bool($value) ? ($value ? 'Evet' : 'Hayır') : (is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)) }}</dd>
                                @endforeach
                            @endif
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="{{ route('contacts.index') }}" class="btn btn-label-secondary"><i class="ti ti-arrow-left me-1"></i>Listeye dön</a>
            @can('delete', $contact)
                <form method="POST" action="{{ route('contacts.destroy', $contact) }}" onsubmit="return confirm('Bu başvuru kalıcı olarak silinsin mi?')">
                    @method('DELETE') @csrf
                    <button type="submit" class="btn btn-label-danger"><i class="ti ti-trash me-1"></i>Sil</button>
                </form>
            @endcan
        </div>
    </div>
@endsection
