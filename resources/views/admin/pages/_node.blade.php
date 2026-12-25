{{-- Sayfa ağacındaki tek düğüm (özyinelemeli). $n: AdminPageController@index'in ürettiği dizi, $parent: üst sayfa kimliği (0 = kök) --}}
@php
    $hasKids = ! empty($n['children']);
    $pinned = $n['depth'] === 0 && in_array($n['type'], ['home', 'product_list', 'post_list', 'not_found'], true);
    $icon = match (true) {
        $n['type'] === 'home' => 'ti-home-2',
        $n['type'] === 'post_list' => 'ti-news',
        $n['type'] === 'product_list' => 'ti-package',
        $n['type'] === 'not_found' => 'ti-error-404',
        $hasKids => 'ti-folder',
        default => 'ti-file-text',
    };
    $live = $n['status'] === 'active';
    $editUrl = route('pages.edit', $n['id']);
    $siteUrl = url($n['path']);
    $seoLabel = ['good' => 'SEO: başlık ve açıklama girilmiş', 'mid' => 'SEO: yalnızca açıklama girilmiş', 'none' => 'SEO: özel açıklama yok (otomatik oluşturulur)'][$n['seo']];
@endphp
<li class="pg-node{{ $hasKids ? ' has-kids' : '' }}{{ $pinned ? ' pg-pinned' : '' }}{{ $live ? '' : ' is-draft' }}{{ $n['empty'] ? ' is-empty' : '' }}" id="p{{ $n['id'] }}"
    data-id="{{ $n['id'] }}" data-type="{{ $n['type'] }}" data-parent="{{ $parent }}" data-depth="{{ $n['depth'] }}" data-status="{{ $n['status'] }}"
    data-empty="{{ $n['empty'] ? 1 : 0 }}" data-title="{{ $n['title'] }}" data-path="{{ $n['path'] }}" data-kids="{{ $n['descendants'] }}"
    style="--depth: {{ $n['depth'] }}">
    <div class="pg-row">
        <span class="pg-drag" title="Sürükleyerek sırala">@unless ($pinned)<i class="ti ti-grip-vertical"></i>@endunless</span>
        <span class="pg-pick">@if ($n['can_update'] || $n['can_delete'])<input type="checkbox" class="form-check-input pg-check" aria-label="Seç: {{ $n['title'] }}">@endif</span>
        <div class="pg-name">
            @if ($hasKids)
                <button type="button" class="pg-caret" aria-expanded="false" aria-label="Alt sayfaları aç / kapat"><i class="ti ti-chevron-right"></i></button>
            @else
                <span class="pg-caret pg-caret--none"></span>
            @endif
            <span class="pg-icon"><i class="ti {{ $icon }}"></i></span>

            <div class="pg-main">
                <div class="pg-titleline">
                    @if ($n['can_update'])
                        <a href="{{ $editUrl }}" class="pg-title">{{ $n['title'] }}</a>
                    @else
                        <span class="pg-title">{{ $n['title'] }}</span>
                    @endif
                    @if ($hasKids)<span class="pg-chip pg-chip--count" title="{{ $n['descendants'] }} alt sayfa"><i class="ti ti-subtask"></i>{{ $n['descendants'] }}</span>@endif
                    @if ($n['empty'])<span class="pg-chip pg-chip--empty" title="Bu sayfada henüz içerik bölümü yok">İçerik boş</span>@endif
                </div>
                <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="pg-path" title="Sitede aç">{{ $n['path'] }}</a>
            </div>
        </div>

        <div class="pg-langs">
            @foreach ($otherLangs as $code)
                @php $v = $n['langs'][$code] ?? null; @endphp
                @if ($v)
                    <a href="{{ route('pages.edit', $v['id']) }}" class="pg-lang {{ $v['status'] === 'active' ? 'is-live' : 'is-draft' }}"
                        title="{{ \App\Support\Locales::adminName($code) }} sürümü: {{ $v['status'] === 'active' ? 'yayında' : 'taslak' }}">{{ strtoupper($code) }}</a>
                @elseif ($n['can_update'] && $n['type'] !== 'home')
                    <button type="button" class="pg-lang is-missing" data-post="{{ route('admin.language-versions.store', ['type' => 'page', 'id' => $n['id'], 'lang' => $code]) }}"
                        data-confirm="“{{ $n['title'] }}” sayfasının {{ \App\Support\Locales::adminName($code) }} sürümü taslak olarak oluşturulsun mu?"
                        title="{{ \App\Support\Locales::adminName($code) }} sürümü yok — oluşturmak için tıklayın">{{ strtoupper($code) }}</button>
                @else
                    <span class="pg-lang is-missing" title="{{ \App\Support\Locales::adminName($code) }} sürümü yok">{{ strtoupper($code) }}</span>
                @endif
            @endforeach
        </div>

        <span class="pg-seo pg-seo--{{ $n['seo'] }}" title="{{ $seoLabel }}"></span>

        <div class="pg-status">
            @if ($n['type'] === 'home' || ! $n['can_update'])
                <span class="pg-badge {{ $live ? 'is-live' : 'is-draft' }}">{{ $live ? 'Yayında' : 'Taslak' }}</span>
            @else
                <label class="pg-switch" title="Yayın durumunu değiştir">
                    <input type="checkbox" class="pg-toggle" role="switch" @checked($live) aria-label="Yayında: {{ $n['title'] }}">
                    <span class="pg-switch__track"></span>
                    <span class="pg-switch__label">{{ $live ? 'Yayında' : 'Taslak' }}</span>
                </label>
            @endif
        </div>

        <div class="pg-updated" title="{{ $n['updated']?->setTimezone(\App\Support\Site::TIMEZONE)->format('d.m.Y H:i') }}{{ $n['author'] ? ' · '.$n['author'] : '' }}">
            {{ $n['updated']?->locale('tr')->diffForHumans(null, true, true) }}
        </div>

        <div class="pg-actions">
            @if ($n['can_update'])
                <a href="{{ $editUrl }}" class="pg-btn" title="Düzenle"><i class="ti ti-pencil"></i></a>
            @endif
            <div class="dropdown">
                <button type="button" class="pg-btn" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-label="Diğer işlemler"><i class="ti ti-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ $siteUrl }}" target="_blank" rel="noopener"><i class="ti ti-external-link me-2"></i>Sitede gör</a></li>
                    @if ($canCreate && $n['type'] === 'standard')
                        <li><a class="dropdown-item" href="{{ route('pages.create', ['type' => 'standard', 'parent' => $n['id']]) }}"><i class="ti ti-subtask me-2"></i>Alt sayfa ekle</a></li>
                    @endif
                    @if ($canCreate && $n['type'] !== 'home')
                        <li><button type="button" class="dropdown-item" data-post="{{ route('pages.duplicate', $n['id']) }}"><i class="ti ti-copy me-2"></i>Çoğalt (taslak olarak)</button></li>
                    @endif
                    @if ($n['can_delete'])
                        <li><hr class="dropdown-divider"></li>
                        <li><button type="button" class="dropdown-item text-danger pg-delete"><i class="ti ti-trash me-2"></i>Sil</button></li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    @if ($hasKids)
        <ul class="pg-children" data-parent="{{ $n['id'] }}">
            @foreach ($n['children'] as $child)
                @include('admin.pages._node', ['n' => $child, 'parent' => $n['id']])
            @endforeach
        </ul>
    @endif
</li>
