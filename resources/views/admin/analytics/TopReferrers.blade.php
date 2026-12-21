@extends('layouts/layoutMaster')

@section('title', __('admin.MenuTopReferrers'))

@section('vendor-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('page-style')
    <link rel="stylesheet" href="{{ asset('css/admin-top-referrers.css') }}?v=1">
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('page-script')
    <script>
        window.BOUSLA_REFERRERS_CHART = {!! json_encode([
            'viewsUnit' => __('admin.AnalyticsViewsUnit'),
            'totalLabel' => __('admin.AnalyticsChartTotalLabel'),
            'referrerDomain' => __('admin.AnalyticsReferrerDomain'),
        ], JSON_UNESCAPED_UNICODE) !!};
    </script>
    <script>
        (function () {
            const chartI18n = window.BOUSLA_REFERRERS_CHART || {};
            let cardColor, headingColor, labelColor, legendColor;

            if (typeof isDarkStyle !== 'undefined' && isDarkStyle) {
                cardColor = config.colors_dark.cardColor;
                headingColor = config.colors_dark.headingColor;
                labelColor = config.colors_dark.textMuted;
                legendColor = config.colors_dark.bodyColor;
            } else {
                cardColor = config.colors.cardColor;
                headingColor = config.colors.headingColor;
                labelColor = config.colors.textMuted;
                legendColor = config.colors.bodyColor;
            }

            const chartColors = {
                donut: ['#7367f0', '#28c76f', '#00cfe8', '#ff9f43', '#ea5455', '#9e95f5', '#1e9ff2', '#b4b7bd']
            };

            const labels = @json($pageReferrer);
            const series = @json($screenPageViews);
            const totalViews = series.reduce(function (sum, value) {
                return sum + Number(value || 0);
            }, 0);

            const donutChartEl = document.querySelector('#donutChart');
            if (!donutChartEl || !series.length) {
                return;
            }

            const donutChart = new ApexCharts(donutChartEl, {
                chart: {
                    height: 380,
                    type: 'donut',
                    fontFamily: 'Public Sans, sans-serif'
                },
                labels: labels,
                series: series,
                colors: chartColors.donut,
                stroke: { show: false },
                dataLabels: {
                    enabled: true,
                    dropShadow: { enabled: false }
                },
                legend: {
                    show: true,
                    position: 'bottom',
                    labels: {
                        colors: legendColor,
                        useSeriesColors: false
                    }
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '72%',
                            labels: {
                                show: true,
                                name: {
                                    fontSize: '1rem',
                                    color: labelColor
                                },
                                value: {
                                    fontSize: '1.35rem',
                                    color: headingColor,
                                    fontWeight: 600,
                                    formatter: function (val) {
                                        return parseInt(val, 10).toLocaleString();
                                    }
                                },
                                total: {
                                    show: true,
                                    label: chartI18n.totalLabel || 'Total',
                                    fontSize: '0.875rem',
                                    color: labelColor,
                                    formatter: function () {
                                        return totalViews.toLocaleString() + ' ' + (chartI18n.viewsUnit || '');
                                    }
                                }
                            }
                        }
                    }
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
                        legend: { show: false }
                    }
                }]
            });

            donutChart.render();
        })();
    </script>
@endsection

@section('content')
    @include('admin.partials.analytics-notice')
    @php
        $topReferrer = $referrers->first();
        $topBrowser = $browsers->first();
    @endphp

    <div class="container-fluid bousla-referrers-page">

        {{-- Header --}}
        <div class="row py-3 mb-2 align-items-center">
            <div class="col-lg-8">
                <h4 class="mb-1">
                    <span class="text-muted fw-light">{{ __('admin.Analytics') }} /</span>
                    {{ __('admin.MenuTopReferrers') }}
                </h4>
                <p class="text-muted small mb-0">{{ __('admin.AnalyticsTopReferrersHelp') }}</p>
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
                    <div class="bousla-analytics-stat-value text-heading">{{ number_format($totalReferrerViews) }}</div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTotalViews') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bousla-analytics-stat">
                    <div class="bousla-analytics-stat-value text-primary text-truncate" title="{{ $topReferrer['host'] ?? '—' }}">
                        {{ $topReferrer['host'] ?? '—' }}
                    </div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTopReferrer') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bousla-analytics-stat">
                    <div class="bousla-analytics-stat-value text-success text-truncate" title="{{ $topBrowser['label'] ?? '—' }}">
                        {{ $topBrowser['label'] ?? '—' }}
                    </div>
                    <p class="bousla-analytics-stat-label">{{ __('admin.AnalyticsTopBrowser') }}</p>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            {{-- Donut chart --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-1">{{ __('admin.MenuTopReferrers') }}</h5>
                        <small class="text-muted">{{ __('admin.AnalyticsReferrerDomain') }}</small>
                    </div>
                    <div class="card-body">
                        @if ($referrers->count())
                            <div id="donutChart"></div>
                        @else
                            <div class="bousla-empty-analytics">
                                <div><i class="ti ti-chart-donut"></i></div>
                                <p class="mb-0">{{ __('admin.AnalyticsNoReferrerData') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Browsers --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-1">{{ __('admin.AnalyticsTopBrowsers') }}</h5>
                        <small class="text-muted">{{ __('admin.AnalyticsTopBrowsersHelp') }}</small>
                    </div>
                    <div class="card-body">
                        @forelse ($browsers as $browser)
                            <div class="bousla-source-row">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="bousla-source-avatar bg-label-{{ $browser['color'] }}">
                                        @if ($browser['logo'])
                                            <img src="{{ $browser['logo'] }}" alt="{{ $browser['label'] }}"
                                                loading="lazy"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                            <i class="{{ $browser['icon'] }} text-{{ $browser['color'] }}" style="display:none;"></i>
                                        @else
                                            <i class="{{ $browser['icon'] }} text-{{ $browser['color'] }}"></i>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="min-w-0">
                                                <div class="bousla-source-name">{{ $browser['label'] }}</div>
                                                <div class="bousla-source-meta">
                                                    {{ __('admin.AnalyticsViews', ['count' => number_format($browser['views'])]) }}
                                                    · {{ $browser['percent'] }}%
                                                </div>
                                            </div>
                                            <span class="badge bg-label-{{ $browser['color'] }}">{{ $browser['percent'] }}%</span>
                                        </div>
                                        <div class="bousla-progress-thin" aria-hidden="true">
                                            <span style="width: {{ min(100, $browser['percent']) }}%;"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="bousla-empty-analytics">
                                <div><i class="ti ti-browser"></i></div>
                                <p class="mb-0">{{ __('admin.AnalyticsNoBrowserData') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Referrers list --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-1">{{ __('admin.AnalyticsReferrersList') }}</h5>
                <small class="text-muted">{{ __('admin.AnalyticsTopReferrersHelp') }}</small>
            </div>
            <div class="card-body p-0">
                @forelse ($referrers as $referrer)
                    <div class="bousla-source-row px-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="bousla-source-avatar">
                                @if ($referrer['is_direct'])
                                    <i class="ti ti-home text-primary"></i>
                                @elseif ($referrer['favicon'])
                                    <img src="{{ $referrer['favicon'] }}" alt="" loading="lazy"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                    <i class="ti ti-world text-secondary" style="display:none;"></i>
                                @else
                                    <i class="ti ti-world text-secondary"></i>
                                @endif
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                    <div class="min-w-0">
                                        <div class="bousla-source-name">{{ $referrer['host'] }}</div>
                                        @if (! $referrer['is_direct'] && $referrer['url'])
                                            <a href="{{ str_contains($referrer['url'], '://') ? $referrer['url'] : 'https://' . $referrer['url'] }}"
                                                target="_blank" rel="noopener"
                                                class="bousla-source-meta text-truncate d-block">
                                                {{ $referrer['url'] }}
                                            </a>
                                        @endif
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-semibold">{{ number_format($referrer['views']) }}</div>
                                        <small class="text-muted">{{ __('admin.AnalyticsShare') }}: {{ $referrer['percent'] }}%</small>
                                    </div>
                                </div>
                                <div class="bousla-progress-thin">
                                    <span style="width: {{ min(100, $referrer['percent']) }}%;"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bousla-empty-analytics">
                        <div><i class="ti ti-link-off"></i></div>
                        <p class="mb-0">{{ __('admin.AnalyticsNoReferrerData') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
