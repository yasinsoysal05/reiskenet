{{-- SETINGS --}}
@extends('layouts/layoutMaster')
@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-rowgroup-bs5/rowgroup.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/@form-validation/umd/styles/index.min.css') }}" />
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/moment/moment.js') }}"></script>
@endsection

@section('page-script')
    <script src="{{ asset('js/table-datatable.js') }}"></script>
@endsection
@section('content')
    <div class="row">
        <div class="col-lg-3">
            @include('admin.settings.partials.navigation')
        </div>
        <div class="col-lg-9">
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="mb-1">{{ $settingsPageTitle }}</h4>
                    <p class="text-muted mb-0">{{ $settingsPageDescription }}</p>
                </div>
            </div>
            <div class="card mb-4">
                <h5 class="card-header">Yönlendirme Oluştur</h5>
                <div class="card-body">

                    <form id="redirects" method="POST" action="{{ route('settings.redirect.store') }}"
                        enctype="multipart/form-data" autocomplete="off">
                        @method('post')
                        @csrf
                        <div class="row d-flex justify-content-center align-items-center">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text" id="basic-addon14">{{ url('/') }}/</span>
                                    <input type="text" name="url" class="form-control"
                                        placeholder="{{ __('admin.Url') }}" id="basic-url1"
                                        aria-describedby="basic-addon14" />
                                </div>
                                @if ($errors->has('url'))
                                    <span class="invalid-feedback">
                                        <strong>{{ $errors->first('url') }}</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="col-md-2 d-flex justify-content-center align-items-center">
                                <i class="fas fa-angle-double-right"></i>
                            </div>
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text" id="basic-addon14">{{ url('/') }}/</span>
                                    <input type="text" name="redirect_url" class="form-control"
                                        placeholder="{{ __('admin.RedirectUrl') }}" id="basic-url1"
                                        aria-describedby="basic-addon14" />
                                </div>

                                @if ($errors->has('redirect_url'))
                                    <span class="invalid-feedback">
                                        <strong>{{ $errors->first('redirect_url') }}</strong>
                                    </span>
                                @endif
                            </div>
                            <div class="col-md-12 pt-3">
                                <a href="#" class="btn btn-primary w-100"
                                    onclick="event.preventDefault();
                        document.getElementById('redirects').submit();">{{ __('admin.SaveChanges') }}
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-datatable table-responsive pt-0">
                    <table class="datatables-basic table">
                        <thead>
                            <tr>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th>{{ __('admin.url') }}</th>
                                <th><i class="fas fa-angle-double-right"></i></th>
                                <th>{{ __('admin.redirect_url') }}</th>
                                <th></th>
                                <th></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (count($redirects) >= 1)
                                @foreach ($redirects as $redirect)
                                    <tr>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th> <a target="_blank"
                                                href="{{ url($redirect->url) }}">{{ url($redirect->url) }}</a></th>
                                        <th><i class="fas fa-angle-double-right"></i></th>
                                        <th><a target="_blank"
                                                href="{{ url($redirect->redirect_url) }}">{{ url($redirect->redirect_url) }}</a>
                                        </th>
                                        <th class="text-right interact" data-form="listForm">
                                            <div class="d-inline-block"><a href="javascript:;"
                                                    class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                                    data-bs-toggle="dropdown"><i
                                                        class="text-primary ti ti-dots-vertical"></i></a>
                                                <ul class="dropdown-menu dropdown-menu-end m-0">
                                                    <li>

                                                        <form   method="POST"
                                                            action="{{ route('settings.redirect.destroy', ['id' => $redirect->id]) }}"
                                                            class="form-inline">
                                                            @method('DELETE')
                                                            @csrf
                                                            <button name="delete_modal"
                                                                class="delete dropdown-item text-danger delete-record"
                                                                title="{{ __('admin.Delete') }}">{{ __('admin.Delete') }}</button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>

                                        </th>
                                        <th></th>
                                        <th></th>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endsection
