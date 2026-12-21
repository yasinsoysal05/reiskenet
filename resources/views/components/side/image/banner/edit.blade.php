<div class="row">
    <div class="col-12">
        <div class="card">
            <h5 class="card-header">{{ __('admin.BannerImage') }}</h5>
            <div class="card-body">
                <a href="javascript:void(0);" class="image-modal-link" data-type="banner_image">
                    <div class="dz-message needsclick">
                        Dosyaları buraya sürükleyin veya seçmek için tıklayın
                        <span class="note needsclick">(Görsel seçmek için medya kütüphanesini kullanın.)</span>
                        {{ __('admin.SetBannerImage') }}
                        <a href="javascript:void(0);" id="delete-banner-image"
                            class="@if (!old('banner_image_id')) d-none @endif"> <small class="delete-link">
                                {{ __('admin.DeleteImage') }} </small></a>
                        </br>

                        <img id="banner-preview" class="w-25 p-5 @if (!$item->banner() && !old('banner_image_id')) d-none @endif"
                            src="@if (($item->banner_image_id && $item->banner()) || old('banner_image_id')) {{ Storage::url(\App\Models\Media::getImageUrl(old('banner_image_id', $item))) }} @endif"
                            alt="banner-image-preview" />
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
