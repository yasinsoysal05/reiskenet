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
    <div class="container-fluid edit">
        <!-- components -->
        <x-modal.image />

        <div class="row">
            <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                <h5 class="mb-0">{{ __('admin.EditPage') }}</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-admin.language-versions :item="$page" type="page" />
                    <a href="{{ url(\App\Support\Locales::url($page)) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="ti ti-external-link me-1"></i>Sitede gör</a>
                </div>
            </div>

            <!-- Default Icons Wizard -->
            <div class="col-12 mb-4">
                @php
                    $wizardConfig = \App\Support\AdminWizardConfig::for('page', $page->type ?? null);
                @endphp

                <div class="bs-stepper wizard-icons wizard-icons-example mt-2">

                    @include('components.admin.wizard.header', ['steps' => $wizardConfig['steps']])
                    <div class="bs-stepper-content">
                        <form id="edit" method="POST" action="{{ route('pages.update', ['page' => $page->id]) }}"
                            enctype="multipart/form-data">
                            @method('PUT')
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
                                            name="title" value="{{ old('title', $page->title) }}" required autofocus>

                                        @if ($errors->has('title'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('title') }}</strong>
                                            </span>
                                        @endif
                                    </div>

                                    @if ($page->type === 'standard')
                                        <div class="col-sm-6">
                                            <label class="form-label" for="plPropertyType">{{ __('admin.Parent') }}</label>
                                            <select id="plPropertyType" name="parent" class="select2 form-select"
                                                data-allow-clear="true">
                                                <option value=""></option>
                                                @foreach ($parent_pages as $key => $parent_page)
                                                    <option value="{{ $parent_page->id }}"
                                                        @if ($page->parent) @selected($page->parent->id == $parent_page->id) @endif>
                                                        {{ $parent_page->title }}
                                                    </option>
                                                    @if ($parent_page->childs)
                                                        @foreach ($parent_page->childs as $key => $child_page)
                                                            @if ($child_page->id != $page->id)
                                                                <option value="{{ $child_page->id }}"
                                                                    @if ($page->parent) @selected($page->parent->id == $child_page->id) @endif>
                                                                    --{{ $child_page->title }}
                                                                </option>
                                                                @if ($child_page->childs)
                                                                    @foreach ($child_page->childs as $key => $greenChild_page)
                                                                        @if ($greenChild_page->id != $page->id)
                                                                            <option value="{{ $greenChild_page->id }}"
                                                                                @if ($page->parent) @selected($page->parent->id == $greenChild_page->id) @endif>
                                                                                ---- {{ $greenChild_page->title }}
                                                                            </option>
                                                                        @endif
                                                                    @endforeach
                                                                @endif
                                                            @endif
                                                        @endforeach
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <input type="hidden" name="show_in_menu" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch" id="show_in_menu" name="show_in_menu" value="1" @checked(old('show_in_menu', $page->show_in_menu ?? true))>
                                                <label class="form-check-label" for="show_in_menu">Kenar menüde ve otomatik sayfa listelerinde göster</label>
                                            </div>
                                            <div class="form-text">Kapatırsanız sayfa yayında kalır (adresiyle ve verilen bağlantılarla açılır) ama kenar menüde, "Alt Sayfalar" kartlarında ve önceki / sonraki gezintisinde görünmez.</div>
                                        </div>
                                    @endif
                                    <div class="col-md-6 mb-4 mb-md-0">
                                        <label for="selectpickerDisabled"
                                            class="form-label">{{ __('admin.Template') }}</label>
                                        <select id="selectpickerDisabled" class="select2 form-select template"
                                            data-style="btn-default" name="template">
                                            <option value="{{ $page->type }}">{{ \App\Http\Controllers\Admin\AdminPageController::TYPES[$page->type][0] ?? $page->type }}</option>
                                        </select>
                                    </div>
                                    {{-- permalinks --}}
                                    <div class="form-group col-md-12 permalink-holder">
                                        <div class="row permalink show ">
                                            <label for="permalink"
                                                class="col-lg-3 col-md-4 col-form-label"><b>{{ __('admin.Permalink') }}
                                                    :</b></label>
                                            <div class="col-lg-9 col-md-8">
                                                <a class="link" href="{{ url($page->link('admin')) }}"
                                                    target="_blank">{{ url($page->rear()) }}/<b
                                                        class="edited-slug">{{ $page->pageslug->url }}</b></a>
                                                <a id="edit-perma" href=""
                                                    class="btn btn-primary">{{ __('admin.Edit') }}</a>
                                            </div>
                                        </div>
                                        <div class="row permalink-editable hide">
                                            <label for="permalink"
                                                class="col-lg-3 col-md-4 col-form-label"><b>{{ __('admin.Permalink') }}
                                                    :</b></label>
                                            <div class="col-lg-9 col-md-8">
                                                <span class="url">{{ url($page->rear()) }}/</span>
                                                <span>
                                                    <input id="permalink" name="permalink" type="text"
                                                        class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}"
                                                        value="{{ $page->pageslug->url }}" autocomplete="off">
                                                </span>
                                                <a id="submit-perma" href=""
                                                    class="btn btn-primary">{{ __('admin.Ok') }}</a>
                                            </div>
                                        </div>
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
                                    <x-meta.edit :item="$page" />
                                    <div class="form-group col-md-12">
                                        <textarea name="schema" placeholder="{{ __('Schema') }}"
                                            class="form-control{{ $errors->has('Schema') ? ' is-invalid' : '' }}" >{{ old('schema', $page->schema) }}</textarea>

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
                                'item' => $page,
                                'mode' => 'edit',
                            ])
                            <!-- Block Editor -->
                            <div id="social-links" class="content">
                                <div class="row g-3">
                                    <div class="content-header mb-3">
                                        <h6 class="mb-0">{{ $page->type === 'home' ? 'Ana sayfa içeriği' : 'Sayfa içeriği' }}</h6>
                                        <small>{{ \App\Http\Controllers\Admin\AdminPageController::TYPES[$page->type][1] ?? '' }} Bölümleri ekleyin, sürükleyerek sıralayın ve düzenleyin.</small>
                                    </div>
                                    <div class="col-lg-12">
                                        @include('components.block-builder', [
                                            'blocks' => \App\Helpers\BlockHelper::safeDecodeBlocks($page->blocks ?? '[]'),
                                            'fieldName' => 'blocks_json',
                                            'module' => 'pages',
                                            'pageType' => $page->type,
                                        ])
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
                            <input type="hidden" id="status" name="status" value="{{ $page->status ?: 'active' }}">
                            <input type="hidden" name="previous" value="{{ url()->previous() }}">
                            <input type="hidden" id="cover-image-input" name="cover_image_id"
                                value="{{ old('cover_image_id', $page->cover_image_id) }}">

                            <!-- Review -->
                            <div id="review-submit" class="content">
                                <div class="col-12 d-flex justify-content-between pt-3">
                                    <x-side.submit.edit :status="$page->status" :item="$page" />
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- /Default Icons Wizard -->
        </div>
    @endsection
