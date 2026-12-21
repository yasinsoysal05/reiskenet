@php
    $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', __('admin.Analytics'))

@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/swiper/swiper.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-checkboxes-jquery/datatables.checkboxes.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-rowgroup-bs5/rowgroup.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/@form-validation/umd/styles/index.min.css') }}" />
@endsection

@section('page-style')
    <!-- Page -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/pages/cards-advance.css') }}">
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/swiper/swiper.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/moment/moment.js') }}"></script>
@endsection

@section('page-script')
    <script src="{{ asset('assets/js/dashboards-analytics.js') }}"></script>
    <script src="{{ asset('js/table-datatable.js') }}"></script>
@endsection

@section('content')
    <div class="content-wrapper">
        <!-- Content -->
        <div class="flex-grow-1 container-p-y">
            <div class="row">
                <div class="col-md-12">

                    <div class="row">
                        <div class="col-md-9 py-3 mb-2">
                            <h4 class="">
                                <span class="text-muted fw-light"> {{ __('admin.PageStatusTest') }} /</span>
                                {{ __('admin.PageStatusTest') }}
                            </h4>
                        </div>
                        <div class="col-md-3 py-3 mb-2">
                            <div class="demo-inline-spacing">
                                <form action="{{ route('GetPageStatus') }}">
                                    <button type="submit" class="btn btn-primary" data-bs-toggle="modal"
                                        data-bs-target="#onboardHorizontalImageModal">
                                        <i class="ti ti-plus me-sm-1"></i>{{ __('admin.NewPageStatusTest') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="modal-onboarding modal fade animate__animated" id="onboardHorizontalImageModal"
                            tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-xl" role="document">
                                <div class="modal-content text-center">
                                    <div class="modal-header border-0">
                                        <a class="text-muted close-label" href="javascript:void(0);"
                                            data-bs-dismiss="modal">Atla</a>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                                        </button>
                                    </div>
                                    <div class="modal-body onboarding-horizontal p-0">
                                        <div class="onboarding-media">
                                            <img src="{{ asset('assets/img/illustrations/boy-verify-email-' . $configData['style'] . '.png') }}"
                                                alt="boy-verify-email-light" width="273" class="img-fluid"
                                                data-app-light-img="illustrations/boy-verify-email-light.png"
                                                data-app-dark-img="illustrations/boy-verify-email-dark.png">
                                        </div>
                                        <div class="onboarding-content mb-0">
                                            <h4 class="onboarding-title text-body">{{ __('admin.AnalyticsWaitProcess') }}</h4>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="button" class="btn btn-label-secondary"
                                            data-bs-dismiss="modal">Kapat</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card">
                        <div class="card-datatable table-responsive pt-0">
                            <table class="datatables-basic table" data-dt-title="{{ __('admin.Analytics') }}">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th>{{ __('admin.pageTitle') }}</th>
                                        <th>{{ __('admin.fullPageUrl') }}</th>
                                        <th>{{ __('admin.statusCode') }}</th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="table-sortable">
                                    @foreach ($sitemapItems as $sitemapItem)
                                        <tr>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td><a href="{{ $sitemapItem->url }}"
                                                    target="_blank">{{ $sitemapItem->title }}</a>
                                            </td>
                                            <td><a href="{{ $sitemapItem->url }}"
                                                    target="_blank">{{ $sitemapItem->url }}</a>
                                            </td>
                                            @if ($sitemapItem->status_code == 200)
                                                <td> <span
                                                        class="badge  bg-label-success">{{ $sitemapItem->status_code }}</span>
                                                </td>
                                            @else
                                                <td> <span class="badge  bg-label-danger">{{ $sitemapItem->status_code }}
                                                    </span></td>
                                            @endif
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->
    </div>
@endsection
<script>
    const buttonT = document.querySelector('.CreatePageTest')
    buttonT.addEventListener('click', async () => {
        const resp = await fetch('/write-files?rmjs=true')
        const res = await resp.text()
        alert('Temizlendi')
    })
</script>
