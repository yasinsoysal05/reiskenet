@props([
    'media' => [],
    'item' => null,
    'mode' => 'edit',
])

@php
    $showCover = (bool) ($media['cover'] ?? true);
    $showDetail = (bool) ($media['detail'] ?? false);
    $showBanner = (bool) ($media['banner'] ?? true);
    $layout = (string) ($media['layout'] ?? 'default');
    $blockNote = $media['block_note'] ?? null;
    $isPageDual = $layout === 'page-dual' && $showCover && $showBanner && ! $showDetail;
@endphp

<div id="address" class="content ya-media-wizard {{ $isPageDual ? 'ya-media-wizard--page-dual' : '' }}">
    <style>
        .ya-media-wizard {
            --ya-navy: #0b163f;
            --ya-border: rgba(67, 89, 113, 0.12);
        }
        .ya-media-wizard--page-dual .ya-media-page-head {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .ya-media-wizard--page-dual .ya-media-page-head__title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--ya-navy);
            margin-bottom: 0.25rem;
        }
        .ya-media-wizard--page-dual .ya-media-page-head__sub {
            color: #697a8d;
            font-size: 0.875rem;
            margin: 0;
            max-width: 36rem;
        }
        .ya-media-wizard--page-dual .ya-media-steps {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem;
            border-radius: 999px;
            background: #f4f6f8;
            border: 1px solid var(--ya-border);
        }
        .ya-media-wizard--page-dual .ya-media-steps__item {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #566a7f;
            background: transparent;
        }
        .ya-media-wizard--page-dual .ya-media-steps__item.is-active {
            background: #fff;
            color: var(--ya-navy);
            box-shadow: 0 1px 4px rgba(11, 22, 63, 0.08);
        }
        .ya-media-wizard--page-dual .ya-media-steps__num {
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.6875rem;
            font-weight: 700;
            background: rgba(11, 22, 63, 0.08);
            color: var(--ya-navy);
        }
        .ya-media-wizard--page-dual .ya-media-steps__item.is-active .ya-media-steps__num {
            background: var(--ya-navy);
            color: #fff;
        }
        .ya-media-wizard--page-dual .ya-media-note {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            padding: 0.85rem 1rem;
            margin-bottom: 1.25rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(33, 84, 255, 0.14);
            background: rgba(33, 84, 255, 0.04);
            color: #566a7f;
            font-size: 0.8125rem;
        }
        .ya-media-wizard--page-dual .ya-media-note i {
            color: #2154ff;
            font-size: 1.1rem;
            margin-top: 0.1rem;
        }
        .ya-media-wizard .ya-media-intro {
            border-radius: 1rem;
            overflow: hidden;
            background: linear-gradient(120deg, var(--ya-navy) 0%, #14235e 65%, #1f3480 100%);
            color: #fff;
            padding: 1.1rem 1.35rem;
            margin-bottom: 1.25rem;
        }
        .ya-media-wizard .ya-media-intro__icon {
            width: 3rem;
            height: 3rem;
            border-radius: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.12);
            font-size: 1.35rem;
            flex-shrink: 0;
        }
        .ya-media-wizard .ya-media-intro__title {
            font-size: 1.125rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .ya-media-wizard .ya-media-intro__subtitle,
        .ya-media-wizard .ya-media-intro__hint {
            color: rgba(255, 255, 255, 0.78);
            font-size: 0.875rem;
            margin-bottom: 0;
        }
        .ya-media-wizard .ya-media-field__card {
            border: 1px solid var(--ya-border) !important;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .ya-media-wizard .ya-media-field__card:hover {
            box-shadow: 0 0.35rem 1.25rem rgba(11, 22, 63, 0.08) !important;
            border-color: rgba(11, 22, 63, 0.16) !important;
        }
        .ya-media-wizard .ya-media-field__preview-wrap {
            position: relative;
            background: #0b163f;
            overflow: hidden;
        }
        .ya-media-wizard .ya-media-field__preview {
            position: absolute;
            inset: 0;
            z-index: 1;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .ya-media-wizard .ya-media-field__empty {
            position: absolute;
            inset: 0;
            z-index: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            color: #566a7f;
            font-size: 0.875rem;
            background: #f6f7fb;
            border: 2px dashed rgba(11, 22, 63, 0.14);
            border-radius: inherit;
            transition: border-color 0.2s ease, background 0.2s ease;
        }
        .ya-media-wizard .ya-media-field__empty small { color: #8592a3; }
        .ya-media-wizard .ya-media-field__empty-icon {
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(11, 22, 63, 0.08);
            color: var(--ya-navy);
            font-size: 1.4rem;
            margin-bottom: 0.25rem;
        }
        .ya-media-wizard .ya-media-field__pick-zone { cursor: pointer; }
        .ya-media-wizard .ya-media-field__pick-zone:hover .ya-media-field__empty {
            border-color: rgba(115, 103, 240, 0.55);
            background: rgba(115, 103, 240, 0.04);
        }
        .ya-media-wizard .ya-media-field:not(.is-filled) .ya-media-field__preview-wrap { background: transparent; }
        /* Tek görsel alanı: solda önizleme, sağda açıklama ve düğmeler */
        @media (min-width: 768px) {
            .ya-media-wizard .ya-media-field--wide .ya-media-field__card {
                display: grid;
                grid-template-columns: minmax(260px, 440px) minmax(0, 1fr);
                grid-template-rows: auto 1fr;
            }
            .ya-media-wizard .ya-media-field--wide .card-header {
                grid-column: 2;
                grid-row: 1;
                border-bottom: 0 !important;
                padding-top: 1.25rem !important;
            }
            .ya-media-wizard .ya-media-field--wide .ya-media-field__pick-zone {
                grid-column: 1;
                grid-row: 1 / span 2;
                padding: 1rem !important;
            }
            .ya-media-wizard .ya-media-field--wide .card-footer {
                grid-column: 2;
                grid-row: 2;
                align-self: start;
                padding-top: 0.25rem !important;
            }
        }
        .ya-media-wizard .ya-media-field.is-filled .ya-media-field__hero-mock,
        .ya-media-wizard .ya-media-field.is-filled .ya-media-field__og-mock {
            display: none;
        }
        .ya-media-wizard--page-dual .ya-media-field--page .ya-media-field__pick-zone {
            cursor: pointer;
        }
        .ya-media-wizard--page-dual .ya-media-field--page .ya-media-field__pick-zone:hover .ya-media-field__empty {
            background: linear-gradient(135deg, rgba(11, 22, 63, 0.96), rgba(30, 41, 57, 0.92));
        }
        .ya-media-wizard--page-dual .ya-media-field--page .ya-media-field__pick-hint {
            position: absolute;
            bottom: 0.75rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 2;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.92);
            color: var(--ya-navy);
            font-size: 0.75rem;
            font-weight: 600;
            opacity: 0;
            transition: opacity 0.2s ease;
            pointer-events: none;
            white-space: nowrap;
        }
        .ya-media-wizard--page-dual .ya-media-field--page .ya-media-field__pick-zone:hover .ya-media-field__pick-hint {
            opacity: 1;
        }
        .ya-media-wizard--page-dual .ya-media-field__og-mock {
            position: absolute;
            inset: auto 0.75rem 0.75rem 0.75rem;
            z-index: 2;
            border-radius: 0.5rem;
            background: #fff;
            padding: 0.55rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
            pointer-events: none;
        }
        .ya-media-wizard--page-dual .ya-media-field__og-mock__bar {
            height: 0.35rem;
            border-radius: 999px;
            background: #eceef1;
            margin-bottom: 0.35rem;
        }
        .ya-media-wizard--page-dual .ya-media-field__og-mock__bar--sm { width: 45%; }
        .ya-media-wizard--page-dual .ya-media-field__og-mock__bar--md { width: 70%; }
        .ya-media-wizard--page-dual .ya-media-field__hero-mock {
            position: absolute;
            inset: auto auto 1rem 1.25rem;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            max-width: 55%;
            pointer-events: none;
        }
        .ya-media-wizard--page-dual .ya-media-field__hero-line {
            display: block;
            height: 0.55rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.22);
        }
        .ya-media-wizard--page-dual .ya-media-field__hero-line--sm { width: 4.5rem; }
        .ya-media-wizard--page-dual .ya-media-field__hero-line--lg { width: 100%; height: 0.85rem; }
        .ya-media-wizard--page-dual .ya-media-field__hero-line--md { width: 72%; }
        .ya-media-wizard--page-dual .ya-media-field__preview-wrap::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(11, 22, 63, 0.55), rgba(11, 22, 63, 0.12));
            pointer-events: none;
        }
        .ya-media-wizard--page-dual .ya-media-field[data-media-type="cover"] .ya-media-field__preview-wrap::after {
            background: linear-gradient(180deg, transparent 40%, rgba(11, 22, 63, 0.25));
        }
        .ya-media-wizard .product-cover-thumbs {
            min-height: 0;
        }
        .ya-media-wizard .product-cover-item {
            flex-shrink: 0;
        }
        .ya-media-wizard .product-cover-thumb {
            width: 52px;
            height: 52px;
            background: #fff;
            line-height: 0;
        }
        .ya-media-wizard .product-cover-item-actions {
            opacity: 0;
            transition: opacity 0.15s ease;
        }
        .ya-media-wizard .product-cover-item:hover .product-cover-item-actions,
        .ya-media-wizard .product-cover-item:focus-within .product-cover-item-actions {
            opacity: 1;
        }
    </style>

    @if ($isPageDual)
        <div class="ya-media-page-head">
            <div>
                <div class="ya-media-page-head__title">{{ $media['title'] ?? __('admin.wizard_media_title') }}</div>
                <p class="ya-media-page-head__sub">{{ $media['subtitle'] ?? __('admin.wizard_media_subtitle') }}</p>
            </div>
            <div class="ya-media-steps" aria-hidden="true">
                <span class="ya-media-steps__item is-active">
                    <span class="ya-media-steps__num">1</span>
                    {{ __('admin.media_flow_banner') }}
                </span>
                <span class="ya-media-steps__item is-active">
                    <span class="ya-media-steps__num">2</span>
                    {{ __('admin.media_flow_cover') }}
                </span>
            </div>
        </div>

        @if ($blockNote)
            <div class="ya-media-note">
                <i class="ti ti-info-circle"></i>
                <div>{!! $blockNote !!}</div>
            </div>
        @elseif (! empty($media['hint']))
            <div class="ya-media-note">
                <i class="ti ti-photo"></i>
                <div>{{ $media['hint'] }}</div>
            </div>
        @endif

        <div class="row g-4 align-items-stretch">
            <div class="col-lg-7">
                @include('components.admin.media.field', [
                    'type' => 'banner',
                    'item' => $item,
                    'mode' => $mode,
                    'variant' => 'page',
                    'step' => 1,
                ])
            </div>
            <div class="col-lg-5">
                @include('components.admin.media.field', [
                    'type' => 'cover',
                    'item' => $item,
                    'mode' => $mode,
                    'variant' => 'page',
                    'step' => 2,
                ])
            </div>
        </div>
    @else
        @php
            $slotCount = collect([$showBanner, $showCover, $showDetail])->filter()->count();
            $single = $slotCount === 1;
        @endphp

        <div class="ya-media-intro">
            <div class="d-flex align-items-start gap-3">
                <span class="ya-media-intro__icon"><i class="ti ti-photo-plus"></i></span>
                <div class="min-w-0">
                    <div class="ya-media-intro__title">{{ $media['title'] ?? __('admin.wizard_media_title') }}</div>
                    @if (! empty($media['subtitle']))
                        <p class="ya-media-intro__subtitle mb-1">{{ $media['subtitle'] }}</p>
                    @endif
                    @if (! empty($media['hint']) && ! $single)
                        <p class="ya-media-intro__hint">{{ $media['hint'] }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-4">
            @if ($showBanner)
                @include('components.admin.media.field', [
                    'type' => 'banner',
                    'item' => $item,
                    'mode' => $mode,
                    'featured' => true,
                    'optional' => true,
                ])
            @endif

            @if ($showCover)
                @include('components.admin.media.field', [
                    'type' => 'cover',
                    'item' => $item,
                    'mode' => $mode,
                    'optional' => false,
                    'wide' => $single,
                    'usage' => $single ? ($media['hint'] ?? null) : null,
                ])
            @endif

            @if ($showDetail)
                @include('components.admin.media.field', [
                    'type' => 'detail',
                    'item' => $item,
                    'mode' => $mode,
                    'optional' => true,
                ])
            @endif

        </div>
    @endif

    <div class="d-flex justify-content-between pt-3 mt-2">
        <a class="btn btn-label-secondary btn-prev">
            <i class="ti ti-arrow-left me-sm-1"></i>
            <span class="align-middle d-sm-inline-block d-none">{{ __('admin.wizard_prev') }}</span>
        </a>
        <a class="btn btn-primary btn-next">
            <span class="align-middle d-sm-inline-block d-none me-sm-1">{{ __('admin.wizard_next') }}</span>
            <i class="ti ti-arrow-right"></i>
        </a>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.querySelector('.ya-media-wizard');
        if (!root) return;

        if (typeof window.syncYaMediaPreviewFields === 'function') {
            window.syncYaMediaPreviewFields();
        }

        root.querySelectorAll('.ya-media-field__pick-zone').forEach(function (zone) {
            zone.addEventListener('click', function (e) {
                if (e.target.closest('button, a.btn')) return;
                const link = zone.closest('.ya-media-field')?.querySelector('.image-modal-link');
                if (link) link.click();
            });
        });

        document.addEventListener('imageSelected', function () {
            setTimeout(function () {
                if (typeof window.syncYaMediaPreviewFields === 'function') {
                    window.syncYaMediaPreviewFields();
                }
            }, 50);
        });

        ['delete-cover-image', 'delete-detail-image', 'delete-banner-image'].forEach(function (id) {
            const btn = document.getElementById(id);
            if (!btn) return;
            btn.addEventListener('click', function () {
                setTimeout(function () {
                    if (typeof window.syncYaMediaPreviewFields === 'function') {
                        window.syncYaMediaPreviewFields();
                    }
                }, 50);
            });
        });
    });
</script>
