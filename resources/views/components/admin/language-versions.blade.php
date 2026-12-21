{{-- Düzenleme ekranlarındaki dil çubuğu: bu içeriğin diğer dillerdeki sürümleri ya da "… sürümünü oluştur". --}}
@props(['item', 'type'])
@php
    use App\Support\Locales;
    $codes = Locales::all();
    $versions = $item->exists ? Locales::versions($item) : collect();
    $resource = ['page' => 'pages', 'category' => 'categories', 'post' => 'posts', 'product' => 'products', 'product_category' => 'product-categories'][$type];
    $flag = fn ($code) => is_file(public_path('images/langs/'.Locales::flag($code).'.svg')) ? '<img src="'.e(asset('images/langs/'.Locales::flag($code).'.svg')).'" alt="" style="width:18px;height:12px;border-radius:2px;object-fit:cover">' : '<span class="badge bg-label-secondary">'.e(strtoupper($code)).'</span>';
@endphp
@if (count($codes) > 1 && $item->exists)
    <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="Dil sürümleri">
        @foreach ($codes as $code)
            @php $version = $versions->get($code); @endphp
            @if ($code === $item->language_code)
                <span class="badge bg-label-primary d-inline-flex align-items-center gap-1 py-2 px-2" title="Şu an düzenlenen sürüm">{!! $flag($code) !!} {{ Locales::adminName($code) }}</span>
            @elseif ($version)
                <a href="{{ route($resource.'.edit', $version->id) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                    {!! $flag($code) !!} {{ Locales::adminName($code) }} sürümünü aç
                    @if ($version->status !== 'active')<span class="badge bg-label-warning ms-1">Taslak</span>@endif
                </a>
            @else
                <form method="POST" action="{{ route('admin.language-versions.store', [$type, $item->id, $code]) }}" class="d-inline"
                    onsubmit="return confirm(@js('Bu içerik '.Locales::adminName($code).' taslağı olarak kopyalanacak (metinler Türkçe gelir, siz çevirirsiniz). Devam edilsin mi?'))">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-warning d-inline-flex align-items-center gap-1">{!! $flag($code) !!} {{ Locales::adminName($code) }} sürümünü oluştur</button>
                </form>
            @endif
        @endforeach
    </div>
@endif
