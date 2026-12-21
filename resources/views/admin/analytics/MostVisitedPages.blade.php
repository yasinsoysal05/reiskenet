@extends('layouts/layoutMaster')

@section('title', __('admin.MenuMostVisitedPages'))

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
        window.BOUSLA_PAGES_CHART = {!! json_encode([
            'viewsUnit' => __('admin.AnalyticsViewsUnit'),
        ], JSON_UNESCAPED_UNICODE) !!};
    </script>
    <script>
        (function () {
            const chartI18n = window.BOUSLA_PAGES_CHART || {};
            let headingColor, labelColor;

            if (typeof isDarkStyle !== 'undefined' && isDarkStyle) {
                headingColor = config.colors_dark.headingColor;
                labelColor = config.colors_dark.textMuted;
            } else {
                headingColor = config.colors.headingColor;
                labelColor = config.colors.textMuted;
            }

            const labels = {!! json_encode($pageChartLabels, JSON_UNESCAPED_UNICODE) !!};
            const seriesData = {!! json_encode($pageChartViews, JSON_UNESCAPED_UNICODE) !!};
            const barChartEl = document.querySelector('#pagesBarChart');

            if (!barChartEl || !seriesData.length) {
                return;
            }

            const barChart = new ApexCharts(barChartEl, {
                chart: {
                    height: 380,
                    type: 'bar',
                    fontFamily: 'Public Sans, sans-serif',
                    toolbar: { show: false }
                },
                series: [{
                    name: chartI18n.viewsUnit || '',
                    data: seriesData
                }],
                colors: ['#7367f0'],
                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 6,
                        barHeight: '62%',
                        distributed: false
                    }
                },
                dataLabels: {
                    enabled: true,
                    formatter: function (val) {
                        return parseInt(val, 10).toLocaleString();
                    },
                    style: {
                        fontSize: '0.75rem',
                        colors: ['#fff']
                    }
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
                grid: {
                    borderColor: 'rgba(67, 89, 113, 0.12)',
                    xaxis: { lines: { show: true } },
                    yaxis: { lines: { show: false } }
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val.toLocaleString() + ' ' + (chartI18n.viewsUnit || '');
                        }
                    }
                },
                responsive: [{
                    breakpoint: 576,
                    options: {
                        chart: { height: 300 },
                        dataLabels: { enabled: false }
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
                    {{ __('admin.MenuMostVisitedPages') }}
                </h4>
                <p class="text-muted small mb-0">{{ __('admin.AnalyticsMostVisitedPagesHelp') }}</p>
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
                    <div class="bousla-analytics-stat-value text-primary text-truncate" title="{{ $topPage['title'] ?? '—' }}">
                        {{ $topPage['title'] ?? '—' }}
                    </div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTopPage') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bousla-analytics-stat">
                    <div class="bousla-analytics-stat-value text-success text-truncate" title="{{ $topOs['label'] ?? '—' }}">
                        {{ $topOs['label'] ?? '—' }}
                    </div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTopOs') }}</p>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            {{-- Top pages chart --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-1">{{ __('admin.AnalyticsTopPagesChart') }}</h5>
                        <small class="text-muted">{{ __('admin.AnalyticsMostVisitedPagesHelp') }}</small>
                    </div>
                    <div class="card-body">
                        @if ($pages->count())
                            <div id="pagesBarChart"></div>
                        @else
                            <div class="bousla-empty-analytics">
                                <div><i class="ti ti-chart-bar"></i></div>
                                <p class="mb-0">{{ __('admin.AnalyticsNoPageData') }}</p>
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
                <h5 class="card-title mb-1">{{ __('admin.AnalyticsPagesList') }}</h5>
                <small class="text-muted">{{ __('admin.AnalyticsMostVisitedPagesHelp') }}</small>
            </div>
            <div class="card-body p-0">
                @forelse ($pages as $page)
                    <div class="bousla-source-row px-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="bousla-source-avatar">
                                @if ($page['favicon'])
                                    <img src="{{ $page['favicon'] }}" alt="" loading="lazy"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                    <i class="ti ti-file-text text-secondary" style="display:none;"></i>
                                @else
                                    <i class="ti ti-file-text text-secondary"></i>
                                @endif
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                    <div class="min-w-0">
                                        <div class="bousla-source-name text-truncate" title="{{ $page['title'] }}">
                                            {{ $page['title'] }}
                                        </div>
                                        @if ($page['href'] !== '#')
                                            <a href="{{ $page['href'] }}" target="_blank" rel="noopener"
                                                class="bousla-source-meta text-truncate d-block" title="{{ $page['url'] }}">
                                                {{ $page['host'] ?: $page['url'] }}
                                            </a>
                                        @endif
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
                        <div><i class="ti ti-file-off"></i></div>
                        <p class="mb-0">{{ __('admin.AnalyticsNoPageData') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
