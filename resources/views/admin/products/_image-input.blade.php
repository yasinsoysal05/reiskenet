{{-- Görsel / dosya yolu alanı: elle yazılabilir ya da "Yükle" ile medya kütüphanesine yüklenip adresi alana yazılır. --}}
@php $accept = $accept ?? 'image/*'; @endphp
<div class="input-group input-group-sm ya-upload" data-upload>
    @if (($preview ?? true))<span class="input-group-text p-1" style="width:46px;justify-content:center"><img data-upload-preview src="{{ $value ? \App\Support\Site::media($value) : '' }}" alt="" style="max-width:38px;max-height:28px;object-fit:contain{{ $value ? '' : ';display:none' }}"></span>@endif
    <input type="text" class="form-control" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $placeholder ?? '/site/img/... ya da yükleyin' }}" data-upload-input>
    <button type="button" class="btn btn-outline-primary" data-upload-button><i class="ti ti-upload me-1"></i>Yükle</button>
    <input type="file" accept="{{ $accept }}" hidden data-upload-file>
</div>
