{{-- Üst kategori seçimi (alt kategori yapısı). $parentOptions: ağaç sırasıyla kategoriler (depth), $selected: seçili id --}}
<div class="form-group col-md-6">
    <label class="form-label" for="parent_id">Üst Kategori</label>
    <select id="parent_id" name="parent_id" class="form-select{{ $errors->has('parent_id') ? ' is-invalid' : '' }}">
        <option value="">— Ana kategori (üst kategorisi yok) —</option>
        @foreach ($parentOptions as $option)
            <option value="{{ $option->id }}" @selected((int) $selected === (int) $option->id)>
                {{ str_repeat('— ', (int) $option->depth) }}{{ $option->title }}
            </option>
        @endforeach
    </select>
    @if ($errors->has('parent_id'))
        <span class="invalid-feedback"><strong>{{ $errors->first('parent_id') }}</strong></span>
    @else
        <small class="text-muted">Seçerseniz bu kategori, seçilen kategorinin alt kategorisi olur; adresi de onun altına taşınır.</small>
    @endif
</div>
