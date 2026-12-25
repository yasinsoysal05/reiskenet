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
    @php
        $isNews = $kind === 'post';
        $rp = \App\Support\PostKind::routePrefix($kind); // posts | announcements | jobs
    @endphp
    <div class="container-fluid edit">
        <!-- components -->
        <x-modal.image />

        <div class="row">
            <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                <h5 class="mb-0">Yazıyı Düzenle</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-admin.language-versions :item="$post" type="post" />
                    <a href="{{ url($post->link()) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="ti ti-external-link me-1"></i>Sitede gör</a>
                </div>
            </div>

            <!-- Default Icons Wizard -->
            <div class="col-12 mb-4">

                <div class="bs-stepper wizard-icons wizard-icons-example mt-2">

                    @php
                    $wizardConfig = \App\Support\AdminWizardConfig::for('post');
                @endphp

                @include('components.admin.wizard.header', ['steps' => $wizardConfig['steps']])
                    <div class="bs-stepper-content">
                        <form id="edit" method="POST" action="{{ route($rp.'.update', ['post' => $post->id]) }}"
                            enctype="multipart/form-data">
                            @method('put')
                            @csrf
                            <!-- Account Details -->
                            <div id="details" class="content">
                                <div class="content-header mb-3">
                                    <h6 class="mb-0">{{ 'Yazı Detayları' }}</h6>
                                    <small>Yazı bilgilerini girin.</small>
                                </div>
                                <div class="row g-3">
                                    {{-- title --}}
                                    <div class="form-group col-md-6">
                                        <label class="form-label" for="title">{{ __('admin.Title') }}</label>
                                        <input id="title" type="text" placeholder="{{ __('admin.Title') }}"
                                            class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}"
                                            name="title" value="{{ old('title', $post->title) }}" required autofocus>

                                        @if ($errors->has('title'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('title') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                    {{-- summary --}}
                                    <div class="form-group col-md-6">
                                        <label class="form-label" for="summary">{{ __('admin.Summary') }} <small class="text-muted">(blog kartında ve listede görünür)</small></label>
                                        <input id="summary" type="text" placeholder="{{ __('admin.Summary') }}"
                                            class="form-control{{ $errors->has('summary') ? ' is-invalid' : '' }}"
                                            name="summary" value="{{ old('summary', $post->summary) }}">

                                        @if ($errors->has('summary'))
                                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('summary') }}</strong>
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
                                                <a class="link" href="{{ url($post->link('admin')) }}"
                                                    target="_blank">{{ url($post->rear()) }}/<b
                                                        class="edited-slug">{{ $post->postslug->url }}</b></a>
                                                <a id="edit-perma" href="javascript:void(0);"
                                                    class="btn btn-primary">{{ __('admin.Edit') }}</a>
                                            </div>
                                        </div>
                                        <div class="row permalink-editable hide">
                                            <label for="permalink"
                                                class="col-lg-3 col-md-4 col-form-label"><b>{{ __('admin.Permalink') }}
                                                    :</b></label>
                                            <div class="col-lg-9 col-md-8">
                                                <span class="url">{{ url($post->rear()) }}/</span>
                                                <span>
                                                    <input id="permalink" name="permalink" type="text"
                                                        class="form-control{{ $errors->has('title') ? ' is-invalid' : '' }}"
                                                        value="{{ $post->postslug->url }}" autocomplete="off">
                                                </span>
                                                <a id="submit-perma" href=""
                                                    class="btn btn-primary">{{ __('admin.Ok') }}</a>
                                            </div>
                                        </div>
                                    </div>


                                    {{-- Kartlarda görünen tarih --}}
                                    <div class="form-group col-md-6">
                                        <label class="form-label" for="published_at">Yayın tarihi <small class="text-muted">(Google'a bildirilir)</small></label>
                                        <input id="published_at" type="datetime-local" name="published_at" class="form-control"
                                            value="{{ old('published_at', isset($post) && $post->created_at ? $post->created_at->setTimezone(\App\Support\Site::TIMEZONE)->format('Y-m-d\\TH:i') : now(\App\Support\Site::TIMEZONE)->format('Y-m-d\\TH:i')) }}">
                                    </div>
                                    <!-- components -->
                                    <div class="form-group col-md-6">
                                        <label class="form-label" for="tag">Etiket <small class="text-muted">(blog kartında görünür: Rehber, Ürün, Bakım…)</small></label>
                                        <input id="tag" type="text" name="tag" maxlength="60" class="form-control" value="{{ old('tag', $post->tag) }}">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label class="form-label" for="body_lang">Yazının dili <small class="text-muted">(farklıysa)</small></label>
                                        <input id="body_lang" type="text" name="body_lang" maxlength="2" class="form-control" placeholder="fr" value="{{ old('body_lang', $post->body_lang) }}">
                                    </div>
                                    <div class="form-group col-md-3 d-flex align-items-end">
                                        <div class="form-check form-switch mb-2">
                                            <input type="hidden" name="show_in_list" value="0">
                                            <input class="form-check-input" type="checkbox" id="show_in_list" name="show_in_list" value="1" @checked(old('show_in_list', $post->show_in_list ?? true))>
                                            <label class="form-check-label" for="show_in_list">Blog listesinde göster</label>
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
                                    <x-meta.edit :item="$post" />
                                    <div class="form-group col-md-12">
                                        <textarea name="schema" placeholder="{{ __('Schema') }}"
                                            class="form-control{{ $errors->has('Schema') ? ' is-invalid' : '' }}" >{{ old('schema', $post->schema) }}</textarea>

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
                                'item' => $post,
                                'mode' => 'edit',
                            ])
                            <!-- Block Editor -->
                            <div id="social-links" class="content">
                                <div class="row g-3">
                                    <div class="content-header mb-3">
                                        <h6 class="mb-0">İçerik Editörü</h6>
                                    </div>
                                    <div class="col-lg-12">
                                        @include('components.block-builder', ['blocks' => \App\Helpers\BlockHelper::safeDecodeBlocks($post->blocks ?? '[]'), 'fieldName' => 'blocks_json', 'module' => 'posts'])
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
                            <input type="hidden" id="banner-image-input" name="banner_image_id" value="{{ old('banner_image_id', $post->banner_image_id) }}">
                            <input type="hidden" id="cover-image-input" name="cover_image_id"
                                value="{{ old('cover_image_id', $post->cover_image_id) }}">
                            <!-- Review -->
                            <div id="review-submit" class="content">
                                <div class="col-12 d-flex justify-content-between pt-3">
                                    <!-- components -->
                                    <x-side.submit.edit :status="$post->status" :item="$post" />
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
