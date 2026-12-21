{{-- PAGES --}}
@extends('layouts/layoutMaster')
@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bs-stepper/bs-stepper.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/dropzone/dropzone.css') }}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/bs-stepper/bs-stepper.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('page-script')
    <script src="{{ asset('assets/js/form-wizard-icons.js') }}"></script>
@endsection
@section('content')
    @php $presetParent = (string) old('parent', request()->input('parent', '')); @endphp
    <div class="container-fluid edit">
        <!-- components -->
        <x-modal.image />

        <div class="row">
            <div class="col-12">
                <h5>{{ __('admin.NewPage') }}</h5>
            </div>

            <!-- Default Icons Wizard -->
            <div class="col-12 mb-4">

                <div class="bs-stepper wizard-icons wizard-icons-example mt-2">

                    @php
                    $wizardConfig = \App\Support\AdminWizardConfig::for('page', request()->input('type'));
                @endphp

                @include('components.admin.wizard.header', ['steps' => $wizardConfig['steps']])
                    <div class="bs-stepper-content">
                        <form id="create" method="POST" action="{{ route('pages.store') }}"
                            enctype="multipart/form-data">
                            @csrf
                            <!-- Account Details -->
                            <div id="details" class="content">
                                <div class="content-header mb-3">
                                    <h6 class="mb-0">Sayfa Detayları</h6>
                                    <small>Sayfa bilgilerini girin.</small>
                                </div>
                                <div class="row g-3">
                                    {{-- title --}}
                                    <div class="form-group col-md-6">
                                        <label class="form-label" for="title">{{ __('admin.Title') }}</label>
                                        <input id="title" type="text" placeholder="{{ __('admin.Title') }}"
                                            class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}"
                                            name="title" required autofocus>

                                        @if ($errors->has('title'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('title') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                    @if (request()->input('type', 'standard') === 'standard')
                                        <div class="col-sm-6">
                                            <label class="form-label" for="plPropertyType">{{ __('admin.Parent') }}</label>
                                            <select id="plPropertyType2" name="parent" class="select2 form-select"
                                                data-allow-clear="true">
                                                <option value=""></option>
                                                @foreach ($parent_pages as $key => $parent_page)
                                                    <option value="{{ $parent_page->id }}" @selected($presetParent === (string) $parent_page->id)>
                                                        {{ $parent_page->title }}
                                                    </option>
                                                    @if ($parent_page->childs)
                                                        @foreach ($parent_page->childs as $key => $child_page)
                                                            <option value="{{ $child_page->id }}" @selected($presetParent === (string) $child_page->id)>
                                                                ---{{ $child_page->title }}
                                                            </option>
                                                            @if ($child_page->childs)
                                                                @foreach ($child_page->childs as $key => $greenChild_page)
                                                                    <option value="{{ $greenChild_page->id }}" @selected($presetParent === (string) $greenChild_page->id)>
                                                                        ------ {{ $greenChild_page->title }}
                                                                    </option>
                                                                @endforeach
                                                            @endif
                                                        @endforeach
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 mt-3">
                                            <input type="hidden" name="show_in_menu" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch" id="show_in_menu" name="show_in_menu" value="1" @checked(old('show_in_menu', true))>
                                                <label class="form-check-label" for="show_in_menu">Kenar menüde ve otomatik sayfa listelerinde göster</label>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="col-md-6 mb-4 mb-md-0">
                                        <label for="selectpickerDisabled"
                                            class="form-label">{{ __('admin.Template') }}</label>
                                        <select id="plPropertyType" name="template" class="select2 form-select"
                                            data-allow-clear="true">
                                            @foreach (\App\Http\Controllers\Admin\AdminPageController::TYPES as $key => [$label, $description])
                                                @continue(($key === 'home' && \App\Models\Page::where('type', 'home')->exists()) || (in_array($key, ['product_list', 'post_list', 'not_found'], true) && \App\Models\Page::where('type', $key)->where('language_code', \App\Support\Locales::admin())->exists()))
                                                <option value="{{ $key }}" @selected(old('template', request()->input('type', 'standard')) === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 d-flex justify-content-between">
                                        <a class="btn btn-label-secondary btn-prev"> <i
                                                class="ti ti-arrow-left me-sm-1"></i>
                                            <span class="align-middle d-sm-inline-block d-none">Geri</span>
                                        </a>
                                        <a class="btn btn-primary btn-next"> <span
                                                class="align-middle d-sm-inline-block d-none me-sm-1">İleri</span> <i
                                                class="ti ti-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                            <!-- Personal Info -->
                            <div id="meta" class="content">
                                <div class="row g-3">
                                    <!-- components -->
                                    <x-meta.create />
                                    <div class="form-group col-md-12">
                                        <textarea placeholder="{{ __('Schema') }}"
                                            class="form-control{{ $errors->has('Schema') ? ' is-invalid' : '' }}" name="schema"></textarea>

                                        @if ($errors->has('Schema'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('Schema') }}</strong>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="col-12 d-flex justify-content-between">
                                        <a class="btn btn-label-secondary btn-prev"> <i
                                                class="ti ti-arrow-left me-sm-1"></i>
                                            <span class="align-middle d-sm-inline-block d-none">Geri</span>
                                        </a>
                                        <a class="btn btn-primary btn-next"> <span
                                                class="align-middle d-sm-inline-block d-none me-sm-1">İleri</span> <i
                                                class="ti ti-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                            @include('components.admin.wizard.media-step', [
                                'media' => $wizardConfig['media'],
                                'item' => null,
                                'mode' => 'create',
                            ])
                            <!-- Block Editor -->
                            <div id="social-links" class="content">
                                <div class="row g-3">
                                    <div class="content-header mb-3">
                                        <h6 class="mb-0">İçerik Editörü</h6>
                                    </div>
                                    <div class="col-lg-12">
                                        @include('components.block-builder', ['blocks' => $presetBlocks ?? [], 'fieldName' => 'blocks_json', 'module' => 'pages', 'pageType' => request()->input('type', 'standard')])
                                    </div>
                                    <div class="col-12 d-flex justify-content-between">
                                        <a class="btn btn-label-secondary btn-prev"> <i
                                                class="ti ti-arrow-left me-sm-1"></i>
                                            <span class="align-middle d-sm-inline-block d-none">Geri</span>
                                        </a>
                                        <a class="btn btn-primary btn-next"> <span
                                                class="align-middle d-sm-inline-block d-none me-sm-1">İleri</span> <i
                                                class="ti ti-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" id="editor_content" value="">
                            <input type="hidden" id="status" name="status" value="">
                            <input type="hidden" name="previous" value="{{ url()->previous() }}">
                            <input type="hidden" id="cover-image-input" name="cover_image_id"
                                value="{{ old('cover_image_id') }}">
                            <!-- Review -->
                            <div id="review-submit" class="content">
                                <div class="col-12 d-flex justify-content-between pt-3">
                                    <x-side.submit.create />
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- /Default Icons Wizard -->
        </div>
    </div>
@endsection
