@if (count($errors) > 0)
    @foreach($errors->all() as $error)
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $error }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endforeach
@endif

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">      
        {{ session('success')}}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        {{ session('warning') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error')}}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if (session('information'))
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        {{ session('information')}}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if (session('translation_results'))
    @php
        $txResult = session('translation_results');
        $txCreated = $txResult['created'] ?? [];
        $txSkipped = $txResult['skipped'] ?? [];
        $txWarnings = $txResult['warnings'] ?? [];
    @endphp
    @if (count($txCreated) || count($txSkipped))
    <div class="alert alert-info alert-dismissible fade show py-2" role="alert">
        <div class="d-flex align-items-start gap-2">
            <i class="ti ti-language mt-1 flex-shrink-0"></i>
            <div class="flex-grow-1">
                @if (count($txCreated))
                    <div class="fw-semibold mb-1">{{ count($txCreated) }} dil taslağı oluşturuldu:</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($txCreated as $tx)
                            <span>
                                <span class="badge bg-label-primary">{{ strtoupper($tx['locale']) }}</span>
                                @if (!empty($tx['edit_url']))
                                    <a href="{{ $tx['edit_url'] }}" class="ms-1">{{ $tx['title'] ?? strtoupper($tx['locale']) }}</a>
                                @else
                                    {{ $tx['title'] ?? strtoupper($tx['locale']) }}
                                @endif
                            </span>
                        @endforeach
                    </div>
                @endif
                @if (count($txSkipped))
                    <div class="small text-muted {{ count($txCreated) ? 'mt-1' : '' }}">
                        Zaten mevcut, atlandı:
                        @foreach ($txSkipped as $tx)
                            <span class="badge bg-label-secondary">{{ strtoupper($tx['locale']) }}</span>
                        @endforeach
                    </div>
                @endif
                @php $txAutoCreated = $txResult['autoCreated'] ?? $txResult['auto_created'] ?? []; @endphp
                @if (count($txAutoCreated))
                    <div class="mt-2 pt-2 border-top">
                        <div class="small fw-semibold text-warning mb-1">
                            <i class="ti ti-wand me-1"></i>Eksik bağımlılıklar otomatik oluşturuldu:
                        </div>
                        @foreach ($txAutoCreated as $ac)
                            <div class="small">
                                <span class="badge bg-label-warning me-1">{{ strtoupper($ac['locale']) }}</span>
                                <span class="text-muted me-1">{{ $ac['type'] === 'category' ? 'Kategori' : 'Sayfa' }}:</span>
                                @if (!empty($ac['edit_url']))
                                    <a href="{{ $ac['edit_url'] }}">{{ $ac['title'] }}</a>
                                @else
                                    {{ $ac['title'] }}
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                @foreach ($txWarnings as $w)
                    <div class="small text-warning mt-1"><i class="ti ti-alert-triangle me-1"></i>{{ $w }}</div>
                @endforeach
            </div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
    </div>
    @endif
@endif

<div class="alert alert-success alert-dismissible fade show" role="alert" id="js-success-alert" style="display:none;">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>