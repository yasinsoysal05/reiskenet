<div class="col-12 mt-2">
    <div class="card h-100">
        <h5 class="card-header">{{ __('admin.CoverImage') }}</h5>
        <div class="card-body">
            <a href="javascript:void(0);" class="image-modal-link" data-type="cover_image">
                <div class="dz-message needsclick">
                    Dosyaları buraya sürükleyin veya seçmek için tıklayın
                    <span class="note needsclick">(Görsel seçmek için medya kütüphanesini kullanın.)</span>
                    {{ __('admin.SetCoverImage') }}
                    <a href="javascript:void(0);" id="delete-cover-image"
                        class="float-right @if (!old('cover_image_id')) d-none @endif"> <small class="delete-link">
                            {{ __('admin.DeleteImage') }} </small></a>
                    </br>
                    <img id="cover-preview" class="w-25 p-5 @if (!old('cover_image_id')) d-none @endif"
                        src="@if (old('cover_image_id')) {{ Storage::url(\App\Models\Media::getImageUrl(old('cover_image_id'))) }} @endif"
                        alt="cover-image-preview" />
                </div>
            </a>
        </div>
    </div>
</div>
