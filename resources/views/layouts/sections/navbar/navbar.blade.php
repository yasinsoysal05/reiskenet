@php
    $containerNav =
        isset($configData['contentLayout']) && $configData['contentLayout'] === 'compact'
            ? 'container-xxl'
            : 'container-fluid';
    $navbarDetached = $navbarDetached ?? '';
@endphp
<!-- Navbar -->
@if (isset($navbarDetached) && $navbarDetached == 'navbar-detached')
    <nav class="layout-navbar {{ $containerNav }} navbar navbar-expand-xl {{ $navbarDetached }} align-items-center bg-navbar-theme"
        id="layout-navbar">
@endif
@if (isset($navbarDetached) && $navbarDetached == '')
    <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
        <div class="{{ $containerNav }}">
@endif

<!--  Brand demo (display only for navbar-full and hide on below xl) -->
@if (isset($navbarFull))
    <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4">
        <a href="{{ url('/') }}" class="app-brand-link gap-2">
            <span class="app-brand-logo">
                @include('_partials.brand')
            </span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none">
            <i class="ti ti-x ti-sm align-middle"></i>
        </a>
    </div>
@endif

<!-- ! Not required for layout-without-menu -->
@if (!isset($navbarHideToggle))
    <div
        class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ? ' d-xl-none ' : '' }}">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
            <i class="ti ti-menu-2 ti-sm"></i>
        </a>
    </div>
@endif

<div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
    <ul class="navbar-nav flex-row align-items-center ms-auto">
        @if ($configData['hasCustomizer'] == true)
            <!-- Style Switcher -->
            <li class="nav-item dropdown-style-switcher dropdown me-2 me-xl-0">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                    <i class='ti ti-md'></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-styles">
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-theme="light">
                            <span class="align-middle"><i class='ti ti-sun me-2'></i>Aydınlık</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-theme="dark">
                            <span class="align-middle"><i class="ti ti-moon me-2"></i>Karanlık</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-theme="system">
                            <span class="align-middle"><i class="ti ti-device-desktop me-2"></i>Sistem</span>
                        </a>
                    </li>
                </ul>
            </li>
            <!--/ Style Switcher -->
        @endif

        @auth
            @php
                $contentLocales = \App\Support\Locales::all();
                $contentLocale = \App\Support\Locales::admin();
                $contentIsBase = \App\Support\Locales::isBase($contentLocale);
            @endphp
            @if (count($contentLocales) > 1)
                <!-- İçerik dili: listeler, yeni içerikler, menü, alt bant ve adres yapısı bu dilde açılır -->
                <li class="nav-item dropdown me-2 me-xl-1">
                    <a class="nav-link dropdown-toggle hide-arrow d-flex align-items-center gap-2 px-2 rounded {{ $contentIsBase ? '' : 'bg-label-warning' }}"
                        href="javascript:void(0);" data-bs-toggle="dropdown" title="Düzenlenen içeriğin dili">
                        <img src="{{ asset('images/langs/'.$contentLocale.'.svg') }}" alt="" style="width:20px;height:14px;border-radius:2px;object-fit:cover">
                        <span class="small fw-semibold"><span class="d-none d-md-inline">{{ \App\Support\Locales::adminName($contentLocale) }} içerik</span><span class="d-md-none">{{ strtoupper($contentLocale) }}</span></span>
                        <i class="ti ti-chevron-down ti-xs"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width:260px">
                        <li><h6 class="dropdown-header">İçerik dili</h6></li>
                        @foreach ($contentLocales as $code)
                            <li>
                                <form method="POST" action="{{ route('admin.content-language', $code) }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item d-flex align-items-center gap-2 {{ $code === $contentLocale ? 'active' : '' }}">
                                        <img src="{{ asset('images/langs/'.$code.'.svg') }}" alt="" style="width:20px;height:14px;border-radius:2px;object-fit:cover">
                                        <span>{{ \App\Support\Locales::adminName($code) }}</span>
                                        <small class="ms-auto {{ $code === $contentLocale ? '' : 'text-muted' }}">{{ \App\Support\Locales::home($code) }}</small>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                        <li><div class="dropdown-divider"></div></li>
                        <li><span class="dropdown-item-text small text-muted" style="white-space:normal">Listeler, yeni eklenen içerikler, üst menü, alt bant ve adres yapısı seçili dilde açılır.</span></li>
                    </ul>
                </li>
            @endif
        @endauth

        <!-- Quick links  -->
        <li class="nav-item dropdown-shortcuts navbar-dropdown dropdown me-2 me-xl-0">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown"
                data-bs-auto-close="outside" aria-expanded="false">
                <i class='ti ti-layout-grid-add ti-md'></i>
            </a>
            <div class="dropdown-menu dropdown-menu-end py-0">
                <div class="dropdown-menu-header border-bottom">
                    <div class="dropdown-header d-flex align-items-center py-3">
                        <h5 class="text-body mb-0 me-auto">Kısayollar</h5>
                        <a href="javascript:void(0)" class="dropdown-shortcuts-add text-body" data-bs-toggle="tooltip"
                            data-bs-placement="top" title="Kısayol ekle"><i class="ti ti-sm ti-apps"></i></a>
                    </div>
                </div>
                <div class="dropdown-shortcuts-list scrollable-container">
                    <div class="row row-bordered overflow-visible g-0">
                        <div class="dropdown-shortcuts-item col">
                            <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                <i class="ti ti-files fs-4"></i>
                            </span>
                            <a href="{{ route('pages.index') }}" class="stretched-link">Sayfalar</a>
                            <small class="text-muted mb-0">Ana sayfa ve iç sayfalar</small>
                        </div>
                        <div class="dropdown-shortcuts-item col">
                            <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                <i class="ti ti-article fs-4"></i>
                            </span>
                            <a href="{{ route('posts.index') }}" class="stretched-link">Blog</a>
                            <small class="text-muted mb-0">Blog yazıları</small>
                        </div>
                    </div>
                    <div class="row row-bordered overflow-visible g-0">
                        <div class="dropdown-shortcuts-item col">
                            <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                <i class="ti ti-mail fs-4"></i>
                            </span>
                            <a href="{{ route('contacts.index') }}" class="stretched-link">Formlar</a>
                            <small class="text-muted mb-0">Bilgi talep ve iletişim formları</small>
                        </div>
                        <div class="dropdown-shortcuts-item col">
                            <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                <i class="ti ti-photo fs-4"></i>
                            </span>
                            <a href="{{ route('medias.index') }}" class="stretched-link">Medya</a>
                            <small class="text-muted mb-0">Görseller ve dosyalar</small>
                        </div>
                    </div>
                    <div class="row row-bordered overflow-visible g-0">
                        <div class="dropdown-shortcuts-item col">
                            <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                <i class="ti ti-layout-navbar fs-4"></i>
                            </span>
                            <a href="{{ route('menus.index') }}" class="stretched-link">Menüler</a>
                            <small class="text-muted mb-0">Üst menü ve site menüsü</small>
                        </div>
                        <div class="dropdown-shortcuts-item col">
                            <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                <i class="ti ti-settings fs-4"></i>
                            </span>
                            <a href="{{ route('settings.general.edit') }}" class="stretched-link">Ayarlar</a>
                            <small class="text-muted mb-0">İletişim, logo, SEO</small>
                        </div>
                    </div>
                </div>
            </div>
        </li>
        <!-- Quick links -->
        <!-- Notification -->
        <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-3 me-xl-1">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown"
                data-bs-auto-close="outside" aria-expanded="false">
                <i class="ti ti-bell ti-md"></i>
                @if ($new_notifications >= 1)
                    <span class="badge bg-danger rounded-pill badge-notifications">{{ $new_notifications }}</span>
                @endif
            </a>
            <ul class="dropdown-menu dropdown-menu-end py-0">
                <li class="dropdown-menu-header border-bottom">
                    <div class="dropdown-header d-flex align-items-center py-3">
                        <h5 class="text-body mb-0 me-auto">Bildirimler</h5>
                        <form method="POST" action="{{ route('markAllAsRead') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-link p-0 dropdown-notifications-all text-body"
                                data-bs-toggle="tooltip" data-bs-placement="top" title="Tümünü okundu işaretle"><i
                                    class="ti ti-mail-opened fs-4"></i></button>
                        </form>
                    </div>
                </li>
                <li class="dropdown-notifications-list scrollable-container">
                    <ul class="list-group list-group-flush">
                        @foreach ($notifications as $notif)
                            <li class="list-group-item list-group-item-action dropdown-notifications-item">
                                <div class="d-flex">
                                    <a href="{{ route('handleNotification', ['id' => $notif->id]) }}">
                                        <div class="flex-grow-1">
                                            @if ($notif->type == 'App\Notifications\NewContact' || $notif->type == 'App\Notifications\NewMMA')
                                                <h6 class="mb-1">Yeni bir mesajınız var 🎉</h6>
                                                <h6 class="mb-1">{{ $notif->data['full_name'] ?? 'Bilinmiyor' }}</h6>
                                                <p class="mb-0">"{{ $notif->data['subject'] ?? 'Konu yok' }}"</p>
                                            @elseif ($notif->type == 'App\Notifications\PageCreated' || $notif->type == 'App\Notifications\PostCreated' || $notif->type == 'App\Notifications\ProductCreated')
                                                <h6 class="mb-1">Yeni içerik oluşturuldu 🎉</h6>
                                                <h6 class="mb-1">{{ $notif->data['user_name'] ?? 'Bilinmiyor' }}</h6>
                                                <p class="mb-0">"{{ $notif->data['title'] ?? 'Başlık yok' }}"</p>
                                            @elseif ($notif->type == 'App\Notifications\NewCareerApplication')
                                                <h6 class="mb-1">Yeni kariyer başvurusu 🎉</h6>
                                                <h6 class="mb-1">{{ $notif->data['full_name'] ?? 'Bilinmiyor' }}</h6>
                                                <p class="mb-0">"Kariyer başvurusu gönderildi"</p>
                                            @else
                                                <h6 class="mb-1">Yeni bildirim 🎉</h6>
                                                <h6 class="mb-1">Sistem</h6>
                                                <p class="mb-0">"Yeni bildirim alındı"</p>
                                            @endif
                                            <small
                                                class="text-muted">{{ $notif->created_at->diffForHumans() }}</small>
                                        </div>
                                    </a>
                                    @if (!$notif->read_at)
                                        <div class="flex-shrink-0 dropdown-notifications-actions">
                                            <a href="javascript:void(0)" class="dropdown-notifications-read"><span
                                                    class="badge badge-dot"></span></a>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach

                    </ul>
                </li>
                <li class="dropdown-menu-footer border-top">
                    <a href="{{ route('notifications') }}"
                        class="dropdown-item d-flex justify-content-center text-primary p-2 h-px-40 mb-1 align-items-center">
                        Tüm bildirimleri görüntüle
                    </a>
                </li>
            </ul>
        </li>
        <!--/ Notification -->

        <!-- User -->
        <li class="nav-item navbar-dropdown dropdown-user dropdown">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                <div class="avatar avatar-online">
                    <img src="{{ asset('assets/img/avatars/1.png') }}" alt class="h-auto rounded-circle">
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item"
                        href="{{ route('profile') }}">
                        <div class="d-flex">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar avatar-online">
                                    <img src="{{ asset('assets/img/avatars/1.png') }}" alt
                                        class="h-auto rounded-circle">
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <span class="fw-medium d-block">
                                    @if (Auth::check())
                                        {{ Auth::user()->user_name }}
                                    @else
                                        Null
                                    @endif
                                </span>
                                <small class="text-muted">{{ Auth::user()->role }}</small>
                            </div>
                        </div>
                    </a>
                </li>
                <li>
                    <div class="dropdown-divider"></div>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('profile') }}">
                        <i class="ti ti-user-check me-2 ti-sm"></i>
                        <span class="align-middle">{{ __('admin.Profile') }}</span>
                    </a>
                </li>

                <li>
                    <div class="dropdown-divider"></div>
                </li>
                @if (Auth::check())
                    <li>
                        <a class="dropdown-item" href="{{ route('logout') }}"
                            onclick="event.preventDefault() ; document.getElementById('logout-form').submit();">
                            <i class='ti ti-logout me-2'></i>
                            <span class="align-middle">Çıkış Yap</span>
                        </a>
                    </li>
                    <form method="POST" id="logout-form" action="{{ route('logout') }}">
                        @csrf
                    </form>
                @else
                    <li>
                        <a class="dropdown-item"
                            href="{{ Route::has('login') ? route('login') : url('auth/login-basic') }}">
                            <i class='ti ti-login me-2'></i>
                            <span class="align-middle">Giriş Yap</span>
                        </a>
                    </li>
                @endif
            </ul>
        </li>
        <!--/ User -->
    </ul>
</div>

<!-- Search removed -->
@if (isset($navbarDetached) && $navbarDetached == '')
    </div>
@endif
</nav>
<!-- / Navbar -->
