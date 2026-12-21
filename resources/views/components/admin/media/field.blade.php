@props([
    'type' => 'cover',
    'item' => null,
    'mode' => 'edit',
    'featured' => false,
    'optional' => false,
    'centered' => false,
    'variant' => 'default',
    'step' => null,
    'wide' => false,
    'description' => null,
    'usage' => null,
])

@php
    use App\Models\Media;
    use Illuminate\Support\Facades\Storage;

    $definitions = [
        'banner' => [
            'data_type' => 'banner_image',
            'input_name' => 'banner_image_id',
            'preview_id' => 'banner-preview',
            'delete_id' => 'delete-banner-image',
            'title' => __('admin.BannerImage'),
            'description' => __('admin.media_field_banner_desc'),
            'pick' => __('admin.media_field_pick_banner'),
            'icon' => 'ti-layout-navbar',
            'accent' => '#0b163f',
            'method' => 'banner',
            'ratio' => '21 / 8',
            'size' => '1920 × 730 px',
        ],
        'cover' => [
            'data_type' => 'cover_image',
            'input_name' => 'cover_image_id',
            'preview_id' => 'cover-preview',
            'delete_id' => 'delete-cover-image',
            'title' => __('admin.CoverImage'),
            'description' => __('admin.media_field_cover_desc'),
            'pick' => __('admin.media_field_pick_cover'),
            'icon' => 'ti-share',
            'accent' => '#2154ff',
            'method' => 'cover',
            'ratio' => '1.91 / 1',
            'size' => '1200 × 630 px',
        ],
        'detail' => [
            'data_type' => 'detail_image',
            'input_name' => 'detail_image_id',
            'preview_id' => 'detail-preview',
            'delete_id' => 'delete-detail-image',
            'title' => __('admin.DetailImage'),
            'description' => __('admin.media_field_detail_desc'),
            'pick' => __('admin.media_field_pick_detail'),
            'icon' => 'ti-photo-search',
            'accent' => '#be185d',
            'method' => 'detailImage',
            'ratio' => '16 / 9',
            'size' => '1600 × 900 px',
        ],
    ];

    $def = $definitions[$type] ?? $definitions['cover'];
    if ($description) {
        $def['description'] = $description;
    }
    $idColumn = $def['input_name'];
    $imageId = old($idColumn, $item?->{$idColumn} ?? '');

    $previewUrl = '';
    if ($imageId) {
        $previewUrl = Storage::url(Media::getImageUrl($imageId));
    } elseif ($item && method_exists($item, $def['method'])) {
        $path = $item->{$def['method']}();
        if ($path) {
            $previewUrl = \App\Helpers\Helpers::safeStorageUrl($path) ?? Storage::url($path);
        }
    }

    $hasImage = $previewUrl !== '';
    $isPageVariant = $variant === 'page';
    $colClass = match (true) {
        $isPageVariant => 'col-12',
        $wide => 'col-12',
        $featured => 'col-12',
        $centered => 'col-12',
        default => 'col-md-6',
    };
@endphp

<div class="{{ $colClass }} ya-media-field {{ $isPageVariant ? 'ya-media-field--page' : '' }} {{ $wide && ! $isPageVariant ? 'ya-media-field--wide' : '' }} {{ $hasImage ? 'is-filled' : '' }}" data-media-type="{{ $type }}">
    <div class="card border-0 shadow-sm h-100 overflow-hidden ya-media-field__card">
        @if ($isPageVariant)
            <div class="card-body pb-2 pt-3 px-3">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-start gap-2 min-w-0">
                        @if ($step)
                            <span class="badge rounded-pill bg-label-primary shrink-0">{{ $step }}</span>
                        @endif
                        <div class="min-w-0">
                            <h6 class="mb-0 fw-bold text-truncate">{{ $def['title'] }}</h6>
                            <p class="mb-0 small text-muted">{{ $def['description'] }}</p>
                        </div>
                    </div>
                    <span class="badge shrink-0 {{ $hasImage ? 'bg-label-success' : 'bg-label-secondary' }}" data-media-status>
                        {{ $hasImage ? __('admin.media_field_status_set') : __('admin.media_field_status_empty') }}
                    </span>
                </div>
            </div>
        @else
            <div class="card-header d-flex align-items-start gap-3 py-3 border-bottom">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 shrink-0"
                    style="width:2.5rem;height:2.5rem;background:color-mix(in srgb, {{ $def['accent'] }} 12%, white);color:{{ $def['accent'] }};">
                    <i class="ti {{ $def['icon'] }}"></i>
                </span>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <h6 class="mb-0 fw-bold">{{ $def['title'] }}</h6>
                        @if ($optional)
                            <span class="badge bg-label-secondary">{{ __('admin.media_field_optional') }}</span>
                        @endif
                    </div>
                    <p class="mb-0 small text-muted">{{ $def['description'] }}</p>
                    @if ($usage)
                        <p class="mb-0 small text-muted mt-1"><i class="ti ti-map-pin me-1"></i>{{ $usage }}</p>
                    @endif
                    <p class="mb-0 small text-muted mt-1"><i class="ti ti-ruler-2 me-1"></i>Önerilen: {{ $def['size'] }} · JPG / WebP</p>
                </div>
                <span class="badge shrink-0 {{ $hasImage ? 'bg-label-success' : 'bg-label-secondary' }}" data-media-status>
                    {{ $hasImage ? __('admin.media_field_status_set') : __('admin.media_field_status_empty') }}
                </span>
            </div>
        @endif

        <div class="ya-media-field__pick-zone {{ $isPageVariant ? 'mx-3 mb-0' : 'px-3 pt-3' }}" title="{{ $hasImage ? __('admin.media_field_change') : $def['pick'] }}">
            <div class="ya-media-field__preview-wrap rounded-3 {{ $isPageVariant ? 'mb-3' : '' }}" style="aspect-ratio: {{ $def['ratio'] }};">
                @if ($type === 'banner')
                    <div class="ya-media-field__hero-mock" aria-hidden="true">
                        <span class="ya-media-field__hero-line ya-media-field__hero-line--sm"></span>
                        <span class="ya-media-field__hero-line ya-media-field__hero-line--lg"></span>
                        <span class="ya-media-field__hero-line ya-media-field__hero-line--md"></span>
                    </div>
                @endif
                @if ($type === 'cover' && $isPageVariant)
                    <div class="ya-media-field__og-mock" aria-hidden="true">
                        <div class="ya-media-field__og-mock__bar ya-media-field__og-mock__bar--sm"></div>
                        <div class="ya-media-field__og-mock__bar ya-media-field__og-mock__bar--md"></div>
                    </div>
                @endif
                <img
                    id="{{ $def['preview_id'] }}"
                    src="{{ $previewUrl }}"
                    alt=""
                    class="ya-media-field__preview {{ $hasImage ? '' : 'd-none' }}"
                >
                <div class="ya-media-field__empty {{ $hasImage ? 'd-none' : '' }}" id="{{ $def['preview_id'] }}-empty">
                    <span class="ya-media-field__empty-icon"><i class="ti ti-photo-plus"></i></span>
                    <span class="fw-semibold">{{ __('admin.media_field_empty_state') }}</span>
                    <small>Seçmek için tıklayın</small>
                </div>
                @if ($isPageVariant)
                    <span class="ya-media-field__pick-hint">
                        <i class="ti ti-click me-1"></i>{{ $hasImage ? __('admin.media_field_change') : $def['pick'] }}
                    </span>
                @endif
            </div>
        </div>

        <div class="card-footer bg-white border-top-0 d-flex flex-wrap align-items-center gap-2 py-3 {{ $isPageVariant ? 'px-3 pt-0' : '' }}">
            <a
                href="javascript:void(0);"
                class="btn btn-sm {{ $isPageVariant ? 'btn-primary' : 'btn-primary' }} image-modal-link"
                data-type="{{ $def['data_type'] }}"
            >
                <i class="ti ti-photo me-1"></i>{{ $hasImage ? __('admin.media_field_change') : $def['pick'] }}
            </a>
            <button
                type="button"
                id="{{ $def['delete_id'] }}"
                class="btn btn-sm btn-outline-danger {{ $hasImage ? '' : 'd-none' }}"
            >
                <i class="ti ti-trash me-1"></i>{{ __('admin.media_field_remove') }}
            </button>
        </div>
    </div>
</div>
