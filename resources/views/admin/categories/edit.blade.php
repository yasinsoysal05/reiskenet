{{-- CATEGORIES --}}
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
    <x-modal.image />

    <div class="container-fluid edit">
        <div class="row">
            <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                <h5 class="mb-0">{{ __('admin.EditCategory') }}</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-admin.language-versions :item="$category" type="category" />
                    <a href="{{ url($category->link()) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="ti ti-external-link me-1"></i>Sitede gör</a>
                </div>
            </div>

            <!-- Default Icons Wizard -->
            <div class="col-12 mb-4">

                <div class="bs-stepper wizard-icons wizard-icons-example mt-2">

                    @php
                    $wizardConfig = \App\Support\AdminWizardConfig::for('category', $category->type ?? null);
                @endphp

                @include('components.admin.wizard.header', ['steps' => $wizardConfig['steps']])
                    <div class="bs-stepper-content">
                        <form id="edit" method="POST"
                            action="{{ route('categories.update', ['category' => $category->id]) }}"
                            enctype="multipart/form-data">
                            @method('put')
                            @csrf
                            <!-- Account Details -->
                            <div id="details" class="content">
                                <div class="content-header mb-3">
                                    <h6 class="mb-0">Kategori Detayları</h6>
                                    <small>Kategori bilgilerini girin.</small>
                                </div>
                                <div class="row g-3">
                                    {{-- title --}}
                                    <div class="form-group col-md-6">
                                        <label class="form-label" for="title">{{ __('admin.Title') }}</label>
                                        <input id="title" type="text" placeholder="{{ __('admin.Title') }}"
                                            class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}"
                                            name="title" value="{{ old('title', $category->title) }}" required autofocus>

                                        @if ($errors->has('title'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('title') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                    @include('admin.categories._parentSelect', ['selected' => old('parent_id', $category->parent_id)])
                                    {{-- Açıklama --}}
                                    <div class="form-group col-md-12">
                                        <label class="form-label" for="category-content">Açıklama</label>
                                        <textarea id="category-content" name="content" rows="3" maxlength="2000"
                                            class="form-control{{ $errors->has('content') ? ' is-invalid' : '' }}"
                                            placeholder="Kategori sayfasının üstünde görünür.">{{ old('content', strip_tags((string) $category->content)) }}</textarea>
                                        @if ($errors->has('content'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('content') }}</strong>
                                            </span>
                                        @endif
                                    </div>

                                    {{-- permalinks --}}
                                    <div class="form-group col-md-12 permalink-holder">
                                        <div class="row permalink show ">
                                            <label for="permalink"
                                                class="col-lg-3 col-md-4 col-form-label"><b>{{ __('admin.Permalink') }}
                                                    :</b></label>
                                            <div class="col-lg-9 col-md-8">
                                                <a class="link" href="{{ url($category->link('admin')) }}"
                                                    target="_blank">{{ url($category->rear()) }}/<b
                                                        class="edited-slug">{{ $category->categoryslug->url }}</b></a>
                                                <a id="edit-perma" href="javascript:void(0);"
                                                    class="btn btn-primary">{{ __('admin.Edit') }}</a>
                                            </div>
                                        </div>
                                        <div class="row permalink-editable hide">
                                            <label for="permalink"
                                                class="col-lg-3 col-md-4 col-form-label"><b>{{ __('admin.Permalink') }}
                                                    :</b></label>
                                            <div class="col-lg-9 col-md-8">
                                                <span class="url">{{ url($category->rear()) }}/</span>
                                                <span>
                                                    <input id="permalink" name="permalink" type="text"
                                                        class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}"
                                                        value="{{ $category->categoryslug->url }}" autocomplete="off">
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
                                    <x-meta.edit :item="$category" />
                                    <div class="form-group col-md-12">
                                        <textarea name="schema" placeholder="{{ __('Schema') }}"
                                            class="form-control{{ $errors->has('Schema') ? ' is-invalid' : '' }}" >{{ old('schema', $category->schema) }}</textarea>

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
                                'item' => $category,
                                'mode' => 'edit',
                            ])
                            <!-- Content Editor -->
                            <div id="social-links" class="content">
                                <div class="row g-3">
                                    <div class="content-header mb-3">
                                        <h6 class="mb-0">Sayfa İçeriği</h6>
                                        <small class="text-muted">Kategori sayfasında ürün listesinin altında görünür: detaylı bilgi metni, SSS, teklif bandı.</small>
                                    </div>
                                    <div class="col-lg-12">
                                        @include('components.block-builder', ['blocks' => \App\Helpers\BlockHelper::safeDecodeBlocks(old('blocks_json', $category->blocks ?? '[]')), 'fieldName' => 'blocks_json', 'module' => 'categories'])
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
                            <input type="hidden" id="type" name="type" value="{{ $category->type }}">
                            <input type="hidden" id="editor_content" value="">
                            <input type="hidden" id="status" name="status" value="">
                            <input type="hidden" id="cover-image-input" name="cover_image_id"
                                value="{{ old('cover_image_id', $category->cover_image_id) }}">
                            <input type="hidden" name="previous" value="{{ $returnUrl }}">
                            <!-- Review -->
                            <div id="review-submit" class="content">
                                <div class="col-12 d-flex justify-content-between pt-3">
                                    <!-- components -->
                                    <x-side.submit.edit :status="$category->status" :item="$category" />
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
