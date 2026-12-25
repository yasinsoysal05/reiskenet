{{-- Dilin bayrağı (public/images/langs/{kod}.svg); dosyası olmayan dilde kodu yazar. --}}
@props(['code'])
@php $file = 'images/langs/'.\App\Support\Locales::flag($code).'.svg'; @endphp
@if (is_file(public_path($file)))
    <img src="{{ asset($file) }}" alt="" style="width:20px;height:14px;border-radius:2px;object-fit:cover">
@else
    <span class="badge bg-label-secondary px-1">{{ strtoupper($code) }}</span>
@endif
