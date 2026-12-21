{{-- Karşılama paneli --}}
@extends('layouts/layoutMaster')

@section('title', 'Panel')

@section('page-style')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard.css') }}?v={{ @filemtime(public_path('assets/css/admin-dashboard.css')) }}">
@endsection

@section('content')
    @php
        use App\Support\Locales;
        $hour = (int) now('Europe/Istanbul')->format('G');
        $greeting = $hour < 6 ? 'İyi geceler' : ($hour < 12 ? 'Günaydın' : ($hour < 18 ? 'İyi günler' : 'İyi akşamlar'));
        $attention = 0;
    @endphp

    <div class="dash">
        {{-- Karşılama --}}
        <section class="dash-hero">
            <div class="dash-hero__text">
                <h1>{{ $greeting }}, {{ \Illuminate\Support\Str::before($user->user_name ?? 'Yönetici', ' ') }} 👋</h1>
                <p>
                    @if ($contactStats['unread'] > 0)
                        <a href="{{ route('contacts.index') }}"><b>{{ $contactStats['unread'] }} okunmamış başvuru</b></a> sizi bekliyor.
                    @else
                        Bekleyen yeni başvuru yok.
                    @endif
                    Sitede <b>{{ $pageStats['total'] }}</b> sayfa, <b>{{ $productStats['total'] }}</b> ürün ve <b>{{ $postStats['total'] }}</b> blog yazısı var
                    <span class="dash-flag">{{ strtoupper($lang) }}</span>
                </p>
            </div>
            <div class="dash-hero__actions">
                @can('create', \App\Models\Page::class)
                    <a href="{{ route('pages.create', ['type' => 'standard']) }}" class="btn btn-primary"><i class="ti ti-file-plus me-1"></i>Yeni sayfa</a>
                    <a href="{{ route('products.create') }}" class="btn btn-label-primary"><i class="ti ti-package me-1"></i>Yeni ürün</a>
                    <a href="{{ route('posts.create') }}" class="btn btn-label-primary"><i class="ti ti-news me-1"></i>Yeni blog yazısı</a>
                @endcan
                <a href="{{ route('medias.index') }}" class="btn btn-outline-secondary"><i class="ti ti-photo-up me-1"></i>Görsel yükle</a>
                <a href="{{ \App\Support\Locales::home($lang) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="ti ti-external-link me-1"></i>Siteyi aç</a>
            </div>
        </section>

        {{-- Sayılar --}}
        <section class="dash-stats">
            <a class="dash-stat" href="{{ route('pages.index') }}">
                <span class="dash-stat__ico is-primary"><i class="ti ti-files"></i></span>
                <span class="dash-stat__body">
                    <span class="dash-stat__n">{{ $pageStats['total'] }}</span>
                    <span class="dash-stat__l">Sayfa</span>
                    <span class="dash-stat__s">{{ $pageStats['draft'] > 0 ? $pageStats['draft'].' taslak' : 'tümü yayında' }}</span>
                </span>
            </a>
            <a class="dash-stat" href="{{ route('posts.index') }}">
                <span class="dash-stat__ico is-info"><i class="ti ti-article"></i></span>
                <span class="dash-stat__body">
                    <span class="dash-stat__n">{{ $postStats['total'] }}</span>
                    <span class="dash-stat__l">Blog yazısı</span>
                    <span class="dash-stat__s">{{ $productStats['total'] }} ürün{{ ($postStats['draft'] + $productStats['draft']) > 0 ? ' · '.($postStats['draft'] + $productStats['draft']).' taslak' : '' }}</span>
                </span>
            </a>
            <a class="dash-stat" href="{{ route('contacts.index') }}">
                <span class="dash-stat__ico is-danger"><i class="ti ti-inbox"></i></span>
                <span class="dash-stat__body">
                    <span class="dash-stat__n">{{ $contactStats['week'] }}</span>
                    <span class="dash-stat__l">Başvuru (son 7 gün)</span>
                    <span class="dash-stat__s">{{ $contactStats['unread'] > 0 ? $contactStats['unread'].' okunmamış' : 'toplam '.$contactStats['total'] }}</span>
                </span>
            </a>
            <a class="dash-stat" href="{{ route('medias.index') }}">
                <span class="dash-stat__ico is-success"><i class="ti ti-photo"></i></span>
                <span class="dash-stat__body">
                    <span class="dash-stat__n">{{ number_format((int) $mediaCount, 0, ',', '.') }}</span>
                    <span class="dash-stat__l">Medya dosyası</span>
                    <span class="dash-stat__s">{{ $mediaTotalSize }} MB</span>
                </span>
            </a>
        </section>

        <div class="row g-4">
            {{-- Son başvurular --}}
            <div class="col-xl-7">
                <section class="dash-card">
                    <header class="dash-card__head">
                        <h2><i class="ti ti-inbox"></i>Son başvurular</h2>
                        <a href="{{ route('contacts.index') }}" class="dash-link">Tümü <i class="ti ti-arrow-right"></i></a>
                    </header>
                    @forelse ($latestContacts as $c)
                        <a class="dash-row{{ $c->read_at ? '' : ' is-unread' }}" href="{{ route('contacts.show', $c) }}">
                            <span class="dash-avatar">{{ mb_strtoupper(mb_substr($c->full_name ?: '?', 0, 1)) }}</span>
                            <span class="dash-row__main">
                                <span class="dash-row__title">{{ $c->full_name ?: 'İsimsiz' }}@unless ($c->read_at)<span class="dash-new">Yeni</span>@endunless</span>
                                <span class="dash-row__sub">{{ $c->form_source_label }}@if ($c->level) · {{ $c->level }}@endif @if ($c->subject) · {{ $c->subject }}@endif</span>
                            </span>
                            <span class="dash-row__meta" title="{{ $c->created_at?->setTimezone('Europe/Istanbul')->format('d.m.Y H:i') }}">{{ $c->created_at?->locale('tr')->diffForHumans(null, true, true) }}</span>
                        </a>
                    @empty
                        <p class="dash-empty"><i class="ti ti-mail-opened"></i>Henüz başvuru gelmedi.<small>Ön kayıt ve iletişim formlarından gelenler burada görünür.</small></p>
                    @endforelse
                </section>
            </div>

            {{-- Dikkat gerektirenler --}}
            <div class="col-xl-5">
                <section class="dash-card">
                    <header class="dash-card__head">
                        <h2><i class="ti ti-bell-ringing"></i>Dikkat gerektirenler</h2>
                    </header>
                    <ul class="dash-todo">
                        @if ($contactStats['unread'] > 0)
                            @php $attention++; @endphp
                            <li><a href="{{ route('contacts.index') }}"><i class="ti ti-inbox is-danger"></i><span><b>{{ $contactStats['unread'] }}</b> okunmamış başvuru</span><i class="ti ti-chevron-right"></i></a></li>
                        @endif
                        @if ($pageStats['draft'] > 0)
                            @php $attention++; @endphp
                            <li>
                                <a href="{{ route('pages.index', ['durum' => 'taslak']) }}"><i class="ti ti-eye-off is-warning"></i><span><b>{{ $pageStats['draft'] }}</b> taslak sayfa yayınlanmayı bekliyor</span><i class="ti ti-chevron-right"></i></a>
                                <ul class="dash-todo__sub">
                                    @foreach ($draftPages as $p)
                                        <li><a href="{{ route('pages.edit', $p) }}">{{ $p->title }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                        @if ($pageStats['empty'] > 0)
                            @php $attention++; @endphp
                            <li>
                                <a href="{{ route('pages.index', ['durum' => 'bos']) }}"><i class="ti ti-file-alert is-warning"></i><span><b>{{ $pageStats['empty'] }}</b> yayındaki sayfanın içeriği boş</span><i class="ti ti-chevron-right"></i></a>
                                <ul class="dash-todo__sub">
                                    @foreach ($emptyPages as $p)
                                        <li><a href="{{ route('pages.edit', $p) }}">{{ $p->title }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                        @foreach ($unpublishedHomes as $row)
                            @php $attention++; @endphp
                            <li><a href="{{ route('pages.edit', $row['home']) }}"><i class="ti ti-language is-info"></i><span><b>{{ Locales::adminName($row['code']) }}</b> ana sayfası henüz yayında değil</span><i class="ti ti-chevron-right"></i></a></li>
                        @endforeach
                        @if ($trashCount > 0)
                            <li><a href="{{ route('trashs.index') }}"><i class="ti ti-trash is-muted"></i><span>Çöp kutusunda <b>{{ $trashCount }}</b> öğe var</span><i class="ti ti-chevron-right"></i></a></li>
                        @endif
                    </ul>
                    @if ($attention === 0)
                        <p class="dash-empty dash-empty--ok"><i class="ti ti-circle-check"></i>Her şey yolunda.<small>Bekleyen başvuru, taslak ya da boş sayfa yok.</small></p>
                    @endif
                </section>
            </div>

            {{-- Son düzenlenen sayfalar --}}
            <div class="col-xl-7">
                <section class="dash-card">
                    <header class="dash-card__head">
                        <h2><i class="ti ti-history"></i>Son düzenlenen sayfalar</h2>
                        <a href="{{ route('pages.index') }}" class="dash-link">Sayfa ağacı <i class="ti ti-arrow-right"></i></a>
                    </header>
                    @foreach ($recentPages as $p)
                        <a class="dash-row" href="{{ route('pages.edit', $p) }}">
                            <span class="dash-avatar is-soft"><i class="ti {{ $p->type === 'home' ? 'ti-home-2' : 'ti-file-text' }}"></i></span>
                            <span class="dash-row__main">
                                <span class="dash-row__title">{{ $p->title }}</span>
                                <span class="dash-row__sub dash-mono">/{{ $p->type === 'home' ? '' : $p->link() }}</span>
                            </span>
                            <span class="dash-pill {{ $p->status === 'active' ? 'is-live' : 'is-draft' }}">{{ $p->status === 'active' ? 'Yayında' : 'Taslak' }}</span>
                            <span class="dash-row__meta">{{ $p->updated_at?->locale('tr')->diffForHumans(null, true, true) }}</span>
                        </a>
                    @endforeach
                </section>
            </div>

            {{-- Son blog yazıları --}}
            <div class="col-xl-5">
                <section class="dash-card">
                    <header class="dash-card__head">
                        <h2><i class="ti ti-news"></i>Son blog yazıları</h2>
                        <span class="dash-links"><a href="{{ route('posts.index') }}" class="dash-link">Blog</a><a href="{{ route('products.index') }}" class="dash-link">Ürünler</a></span>
                    </header>
                    @forelse ($latestPosts as $post)
                        <a class="dash-row" href="{{ route('posts.edit', $post) }}">
                            <span class="dash-row__main">
                                <span class="dash-row__title dash-clamp">{{ $post->title }}</span>
                                <span class="dash-row__sub">{{ $post->tag ?: 'Blog' }}</span>
                            </span>
                            @if ($post->status !== 'active')<span class="dash-pill is-draft">Taslak</span>@endif
                            <span class="dash-row__meta">{{ $post->created_at?->locale('tr')->translatedFormat('d M') }}</span>
                        </a>
                    @empty
                        <p class="dash-empty"><i class="ti ti-news-off"></i>Bu dilde blog yazısı yok.</p>
                    @endforelse
                </section>
            </div>
        </div>

        @if ($analyticsReady)
            <p class="dash-foot"><i class="ti ti-chart-line"></i> Ziyaretçi istatistikleri için soldaki <a href="{{ url('admin/visitors-and-page-views') }}">Ziyaretçi Analitiği</a> menüsünü kullanın.</p>
        @else
            <p class="dash-foot"><i class="ti ti-chart-line"></i> Ziyaretçi istatistiklerini görmek için <a href="{{ route('settings.resources.edit') }}">Ayarlar › Entegrasyonlar</a> bölümünden Google Analytics bağlanabilir.</p>
        @endif
    </div>
@endsection
