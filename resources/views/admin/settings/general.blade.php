@extends('layouts/layoutMaster')

@section('content')
    <x-modal.image />
    @php
        $v = fn ($k, $d = '') => old($k, $values[$k] ?? $d);
        $pickers = [
            ['name' => 'site_logo', 'type' => 'cover', 'label' => 'Logo (renkli)', 'help' => 'Açık zeminlerde kullanılır. SVG ya da şeffaf PNG önerilir.', 'fallback' => asset('site/logo/reis-kenet-logo.png'), 'dark' => false],
            ['name' => 'site_logo_light', 'type' => 'banner', 'label' => 'Logo (beyaz)', 'help' => 'Koyu zeminlerde (üst alan, site menüsü ve alt bant) kullanılır.', 'fallback' => asset('site/logo/reis-kenet-logo-beyaz.png'), 'dark' => true],
        ];
    @endphp
    <div class="row">
        <div class="col-lg-3">
            @include('admin.settings.partials.navigation')
        </div>
        <div class="col-lg-9">
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="mb-1">{{ $settingsPageTitle }}</h4>
                    <p class="text-muted mb-0">{{ $settingsPageDescription }}</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('settings.general.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="site_name" class="form-label">Site Başlığı</label>
                            <input id="site_name" type="text" class="form-control @error('site_name') is-invalid @enderror" name="site_name"
                                value="{{ $v('site_name') }}" required>
                            <div class="form-text">Sayfa başlıklarının sonunda ("… | REİS Kenet") kullanılır.</div>
                            @error('site_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="site_tagline" class="form-label">Slogan</label>
                            <input id="site_tagline" type="text" class="form-control @error('site_tagline') is-invalid @enderror" name="site_tagline"
                                value="{{ $v('site_tagline') }}">
                            <div class="form-text">Ana sayfa başlığı ve paylaşım metinlerinde kullanılır.</div>
                            @error('site_tagline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="site_desc" class="form-label">Açıklama</label>
                            <input id="site_desc" type="text" maxlength="300" class="form-control @error('site_desc') is-invalid @enderror" name="site_desc"
                                value="{{ $v('site_desc') }}">
                            <div class="form-text">Kendi açıklaması olmayan sayfalarda arama motoru açıklaması olarak kullanılır.</div>
                            @error('site_desc')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            @foreach ($pickers as $picker)
                                @php
                                    $id = $v($picker['name']);
                                    $url = $id ? \App\Support\Site::media($id) : $picker['fallback'];
                                    $t = $picker['type'];
                                @endphp
                                <div class="col-md-6">
                                    <label class="form-label">{{ $picker['label'] }}</label>
                                    <input type="hidden" id="{{ $t }}-image-input" name="{{ $picker['name'] }}" value="{{ $id }}">
                                    <div class="border rounded-3 p-2 mb-2 d-flex align-items-center justify-content-center" style="height:84px;background:{{ $picker['dark'] ? '#1B2E60' : '#fff' }}">
                                        <img id="{{ $t }}-preview" src="{{ $url }}" alt="" style="max-height:68px;max-width:100%;width:auto">
                                    </div>
                                    <span id="{{ $t }}-preview-empty" class="d-none"></span>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.openImageModalForType('{{ $t }}_image')"><i class="ti ti-photo me-1"></i>Değiştir</button>
                                        <button type="button" id="delete-{{ $t }}-image" class="btn btn-sm btn-outline-danger {{ $id ? '' : 'd-none' }}"
                                            onclick="document.getElementById('{{ $t }}-image-input').value='';document.getElementById('{{ $t }}-preview').src=@js($picker['fallback']);this.classList.add('d-none');"
                                            title="Varsayılana dön"><i class="ti ti-x"></i></button>
                                    </div>
                                    <div class="form-text">{{ $picker['help'] }}</div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <label for="site_email" class="form-label">E-posta</label>
                            <input id="site_email" type="text" class="form-control @error('site_email') is-invalid @enderror" name="site_email"
                                value="{{ $v('site_email') }}">
                            @error('site_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="site_phone" class="form-label">Telefon</label>
                            <input id="site_phone" type="text" class="form-control @error('site_phone') is-invalid @enderror" name="site_phone"
                                value="{{ $v('site_phone') }}" placeholder="+90 (212) 320 20 69">
                            @error('site_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="whatsapp" class="form-label">WhatsApp numarası</label>
                            <input id="whatsapp" type="text" class="form-control @error('whatsapp') is-invalid @enderror" name="whatsapp"
                                value="{{ $v('whatsapp') }}" placeholder="902123202069">
                            <div class="form-text">Ülke koduyla, yalnızca rakam. Boşsa telefon numarası kullanılır. Sağ alttaki WhatsApp butonu ve tüm "WhatsApp'tan yazın" bağlantıları buna gider.</div>
                            @error('whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="telegram" class="form-label">Telegram numarası ya da kullanıcı adı</label>
                            <input id="telegram" type="text" class="form-control @error('telegram') is-invalid @enderror" name="telegram"
                                value="{{ $v('telegram') }}" placeholder="+905313745065">
                            <div class="form-text">Ülke koduyla. Üst menüdeki ve footer'daki Telegram ikonu buna gider; boşsa ikon görünmez.</div>
                            @error('telegram')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        @foreach (\App\Support\Site::LOCALIZED as $name => [$label, $isUrl, $fieldType])
                            @continue(in_array($name, ['site_name', 'site_tagline', 'site_desc'], true))
                            <div class="mb-3">
                                <label for="{{ $name }}" class="form-label">{{ $label }}</label>
                                @if ($fieldType === 'textarea')
                                    <textarea id="{{ $name }}" class="form-control @error($name) is-invalid @enderror" name="{{ $name }}" rows="2">{{ $v($name) }}</textarea>
                                @else
                                    <input id="{{ $name }}" type="text" class="form-control @error($name) is-invalid @enderror" name="{{ $name }}" value="{{ $v($name) }}" @if ($isUrl) placeholder="/..." @endif>
                                @endif
                                @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="indexing" name="indexing" value="1"
                                @checked($v('site_indexing', 'true') === 'false')>
                            <label class="form-check-label" for="indexing">Arama motoru indekslemesini devre dışı bırak</label>
                            @if (config('app.noindex'))
                                <div class="form-text text-warning"><i class="ti ti-lock me-1"></i>Bu sunucuda <code>APP_NOINDEX=true</code>: bu ayardan bağımsız olarak site her durumda "noindex, nofollow".</div>
                            @endif
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="sitemap" name="sitemap" value="1"
                                @checked($v('sitemap', 'true') === 'true')>
                            <label class="form-check-label" for="sitemap">Site haritasını etkinleştir</label>
                        </div>

                        @foreach (\App\Support\Locales::all() as $code)
                            @continue(\App\Support\Locales::isBase($code))
                            <hr class="my-4">
                            <h5 class="mb-1">{{ \App\Support\Locales::adminName($code) }} site (/{{ \App\Support\Locales::prefix($code) }})</h5>
                            <p class="text-muted small mb-3">Boş bırakılan alanlarda Türkçe değer kullanılır: metinler sitenin hazır {{ \App\Support\Locales::adminName($code) }} karşılığıyla, linkler sayfanın {{ \App\Support\Locales::adminName($code) }} sürümüne çevrilerek.</p>
                            <div class="row g-3 mb-4">
                                @foreach (\App\Support\Site::LOCALIZED as $name => [$label, $isUrl, $fieldType])
                                    @php $key = $name.'_'.$code; @endphp
                                    <div class="{{ $fieldType === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                        <label for="{{ $key }}" class="form-label">{{ $label }} <span class="badge bg-label-secondary">{{ strtoupper($code) }}</span></label>
                                        @if ($fieldType === 'textarea')
                                            <textarea id="{{ $key }}" class="form-control @error($key) is-invalid @enderror" name="{{ $key }}" rows="2">{{ $v($key) }}</textarea>
                                        @else
                                            <input id="{{ $key }}" type="text" class="form-control @error($key) is-invalid @enderror" name="{{ $key }}" value="{{ $v($key) }}" @if ($isUrl) placeholder="/{{ \App\Support\Locales::prefix($code) }}/..." @endif>
                                        @endif
                                        @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        <button type="submit" class="btn btn-primary">Genel Ayarları Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
