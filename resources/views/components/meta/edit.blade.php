<div id="account-details" class="content active dstepper-block">
    <div class="content-header mb-3">
        <h6 class="mb-0">Meta Bilgileri</h6>
        <small>Meta bilgilerini girin.</small>
    </div>
    <div class="row g-3">
        <div class="form-group col-md-12">
            <label class="form-label" for="meta_title">{{ __('admin.Title') }}</label>
            <input id="meta_title" type="text" placeholder="{{ __('admin.Title') }}"
                class="form-control{{ $errors->has('meta_title') ? ' is-invalid' : '' }}" name="meta_title"
                value="{{ old('meta_title', $item->meta != null ? $item->meta->title : '') }}">

            @if ($errors->has('meta_title'))
                <span class="invalid-feedback">
                    <strong>{{ $errors->first('meta_title') }}</strong>
                </span>
            @endif
        </div>
        <div class="form-group col-md-12">
            <label class="form-label" for="meta_description">{{ __('admin.Description') }}</label>
            <input id="meta_description" type="text" placeholder="{{ __('admin.Description') }}"
                class="form-control{{ $errors->has('meta_description') ? ' is-invalid' : '' }}" name="meta_description"
                value="{{ old('meta_description', $item->meta != null ? $item->meta->description : '') }}">

            @if ($errors->has('meta_description'))
                <span class="invalid-feedback">
                    <strong>{{ $errors->first('meta_description') }}</strong>
                </span>
            @endif
        </div>
        <div class="form-group col-md-12">
            <label class="form-label" for="meta_keywords">{{ __('admin.Keywords') }}</label>
            <input id="meta_keywords" type="text" placeholder="{{ __('admin.Keywords') }}"
                class="form-control{{ $errors->has('meta_keywords') ? ' is-invalid' : '' }}" name="meta_keywords"
                value="{{ old('meta_keywords', $item->meta != null ? $item->meta->keywords : '') }}">
            @if ($errors->has('meta_keywords'))
                <span class="invalid-feedback">
                    <strong>{{ $errors->first('meta_keywords') }}</strong>
                </span>
            @endif
        </div>
    </div>
</div>
