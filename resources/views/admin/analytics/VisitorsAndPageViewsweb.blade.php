@extends('layouts/layoutMaster')

@section('title', __('admin.MenuVisitorsAndPageViews'))

@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('page-style')
    <link rel="stylesheet" href="{{ asset('css/admin-top-referrers.css') }}?v=2">
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-script')
    <script>
        window.BOUSLA_VISITORS_CHART = {!! json_encode([
            'viewsUnit' => __('admin.AnalyticsViewsUnit'),
            'usersUnit' => __('admin.AnalyticsUsersUnit'),
        ], JSON_UNESCAPED_UNICODE) !!};
    </script>
    <script>
        (function () {
            const chartI18n = window.BOUSLA_VISITORS_CHART || {};
            let labelColor, legendColor;

            if (typeof isDarkStyle !== 'undefined' && isDarkStyle) {
                labelColor = config.colors_dark.textMuted;
                legendColor = config.colors_dark.bodyColor;
            } else {
                labelColor = config.colors.textMuted;
                legendColor = config.colors.bodyColor;
            }

            const labels = {!! json_encode($pageChartLabels, JSON_UNESCAPED_UNICODE) !!};
            const viewsData = {!! json_encode($pageChartViews, JSON_UNESCAPED_UNICODE) !!};
            const usersData = {!! json_encode($pageChartUsers, JSON_UNESCAPED_UNICODE) !!};
            const barChartEl = document.querySelector('#visitorsBarChart');

            if (!barChartEl || !viewsData.length) {
                return;
            }

            const barChart = new ApexCharts(barChartEl, {
                chart: {
                    height: 380,
                    type: 'bar',
                    fontFamily: 'Public Sans, sans-serif',
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: chartI18n.usersUnit || '',
                        data: usersData
                    },
                    {
                        name: chartI18n.viewsUnit || '',
                        data: viewsData
                    }
                ],
                colors: ['#28c76f', '#7367f0'],
                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 6,
                        barHeight: '62%',
                        dataLabels: { position: 'top' }
                    }
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    show: true,
                    width: 2,
                    colors: ['transparent']
                },
                xaxis: {
                    categories: labels,
                    labels: {
                        style: {
                            colors: labelColor,
                            fontSize: '0.8125rem'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: labelColor,
                            fontSize: '0.8125rem'
                        }
                    }
                },
                legend: {
                    show: true,
                    position: 'top',
                    horizontalAlign: 'right',
                    labels: { colors: legendColor }
                },
                grid: {
                    borderColor: 'rgba(67, 89, 113, 0.12)',
                    xaxis: { lines: { show: true } },
                    yaxis: { lines: { show: false } }
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val.toLocaleString();
                        }
                    }
                },
                responsive: [{
                    breakpoint: 576,
                    options: {
                        chart: { height: 320 },
                        legend: { show: false }
                    }
                }]
            });

            barChart.render();
        })();
    </script>
@endsection

@section('content')
    @include('admin.partials.analytics-notice')
    @php
        $topPage = $pages->first();
        $topOs = $operatingSystems->first();
    @endphp

    <div class="container-fluid bousla-referrers-page">

        {{-- Header --}}
        <div class="row py-3 mb-2 align-items-center">
            <div class="col-lg-8">
                <h4 class="mb-1">
                    <span class="text-muted fw-light">{{ __('admin.Analytics') }} /</span>
                    {{ __('admin.MenuVisitorsAndPageViews') }}
                </h4>
                <p class="text-muted small mb-0">{{ __('admin.AnalyticsVisitorsAndPageViewsHelp') }}</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <span class="badge bg-label-primary fs-6 px-3 py-2">
                    <i class="ti ti-calendar me-1"></i>{{ __('admin.AnalyticsPeriod30Days') }}
                </span>
            </div>
        </div>

        {{-- Stats --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="bousla-analytics-stat">
                    <div class="bousla-analytics-stat-value text-heading">{{ number_format($totalPageViews) }}</div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTotalViews') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bousla-analytics-stat">
                    <div class="bousla-analytics-stat-value text-success">{{ number_format($totalActiveUsers) }}</div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTotalVisitors') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bousla-analytics-stat">
                    <div class="bousla-analytics-stat-value text-primary text-truncate" title="{{ $topPage['title'] ?? '—' }}">
                        {{ $topPage['title'] ?? '—' }}
                    </div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTopPage') }}</p>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            {{-- Visitors vs views chart --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-1">{{ __('admin.AnalyticsVisitorsAndViewsChart') }}</h5>
                        <small class="text-muted">{{ __('admin.AnalyticsVisitorsAndPageViewsHelp') }}</small>
                    </div>
                    <div class="card-body">
                        @if ($pages->count())
                            <div id="visitorsBarChart"></div>
                        @else
                            <div class="bousla-empty-analytics">
                                <div><i class="ti ti-chart-bar"></i></div>
                                <p class="mb-0">{{ __('admin.AnalyticsNoVisitorData') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Operating systems --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-1">{{ __('admin.AnalyticsTopOperatingSystems') }}</h5>
                        <small class="text-muted">{{ __('admin.AnalyticsTopOperatingSystemsHelp') }}</small>
                    </div>
                    <div class="card-body">
                        @forelse ($operatingSystems as $os)
                            <div class="bousla-source-row">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="bousla-source-avatar bg-label-{{ $os['color'] }}">
                                        @if ($os['logo'])
                                            <img src="{{ $os['logo'] }}" alt="{{ $os['label'] }}"
                                                loading="lazy"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                            <i class="{{ $os['icon'] }} text-{{ $os['color'] }}" style="display:none;"></i>
                                        @else
                                            <i class="{{ $os['icon'] }} text-{{ $os['color'] }}"></i>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="min-w-0">
                                                <div class="bousla-source-name">{{ $os['label'] }}</div>
                                                <div class="bousla-source-meta">
                                                    {{ __('admin.AnalyticsViews', ['count' => number_format($os['views'])]) }}
                                                    · {{ $os['percent'] }}%
                                                </div>
                                            </div>
                                            <span class="badge bg-label-{{ $os['color'] }}">{{ $os['percent'] }}%</span>
                                        </div>
                                        <div class="bousla-progress-thin" aria-hidden="true">
                                            <span style="width: {{ min(100, $os['percent']) }}%;"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="bousla-empty-analytics">
                                <div><i class="ti ti-device-laptop"></i></div>
                                <p class="mb-0">{{ __('admin.AnalyticsNoOsData') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Pages list --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-1">{{ __('admin.AnalyticsVisitorsList') }}</h5>
                <small class="text-muted">{{ __('admin.AnalyticsVisitorsAndPageViewsHelp') }}</small>
            </div>
            <div class="card-body p-0">
                @forelse ($pages as $page)
                    <div class="bousla-source-row px-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="bousla-source-avatar">
                                <i class="ti ti-file-text text-secondary"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                    <div class="min-w-0">
                                        <div class="bousla-source-name text-truncate" title="{{ $page['title'] }}">
                                            {{ $page['title'] }}
                                        </div>
                                        <div class="bousla-source-meta">
                                            {{ __('admin.activeUsers') }}: {{ number_format($page['users']) }}
                                            · {{ __('admin.screenPageViews') }}: {{ number_format($page['views']) }}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-semibold">{{ number_format($page['views']) }}</div>
                                        <small class="text-muted">{{ __('admin.AnalyticsShare') }}: {{ $page['percent'] }}%</small>
                                    </div>
                                </div>
                                <div class="bousla-progress-thin">
                                    <span style="width: {{ min(100, $page['percent']) }}%;"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bousla-empty-analytics">
                        <div><i class="ti ti-users-off"></i></div>
                        <p class="mb-0">{{ __('admin.AnalyticsNoVisitorData') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
