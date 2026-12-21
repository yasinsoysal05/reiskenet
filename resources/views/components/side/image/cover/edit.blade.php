<div class="m-2 col-12">
    <div class="card">
        <h5 class="card-header">{{ __('admin.CoverImage') }}</h5>
        <div class="card-body">
            <a href="javascript:void(0);" class="image-modal-link" data-type="cover_image">
                <div class="dz-message needsclick">
                    Dosyaları buraya sürükleyin veya seçmek için tıklayın
                    <span class="note needsclick">(Görsel seçmek için medya kütüphanesini kullanın.)</span>
                    <a href="javascript:void(0);" id="delete-cover-image"
                        class="@if (!$item->cover() && !old('cover_image_id')) d-none @endif"> <small class="delete-link">
                            {{ __('admin.DeleteImage') }} </small></a>
                    </br>
                    <img id="cover-preview" class="w-25 @if (!$item->cover() && !old('cover_image_id')) d-none @endif"
                        src="@if (($item->cover_image_id && $item->cover()) || old('cover_image_id')) {{ Storage::url(\App\Models\Media::getImageUrl(old('cover_image_id', $item))) }} @endif"
                        alt="cover-image-preview" />
                </div>
            </a>
        </div>
    </div>
</div>
