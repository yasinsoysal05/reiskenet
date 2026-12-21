<div class="row">
    <div class="col-12">
        <div class="card">
            <h5 class="card-header">{{ __('admin.DetailImage') }}</h5>
            <div class="card-body">
                <a href="javascript:void(0);" class="image-modal-link" data-type="detail_image">
                    <div class="dz-message needsclick">
                        Dosyaları buraya sürükleyin veya seçmek için tıklayın
                        <span class="note needsclick">(Görsel seçmek için medya kütüphanesini kullanın.)</span>
                        {{ __('admin.DetailImage') }}
                        <a href="javascript:void(0);" id="delete-detail-image"
                            class="@if (!old('detail_image_id')) d-none @endif"> <small class="delete-link">
                                {{ __('admin.DeleteImage') }} </small></a>
                        </br>

                        <img id="detail-preview" class="w-25 p-5 @if (!$item->detailImage() && !old('detail_image_id')) d-none @endif"
                            src="@if (($item->detail_image_id && $item->detailImage()) || old('detail_image_id')) {{ Storage::url(\App\Models\Media::getImageUrl(old('detail_image_id', $item))) }} @endif"
                            alt="detail-image-preview" />
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
