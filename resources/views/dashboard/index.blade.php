@extends('layouts.app')

@section('title', __('panel.dashboard.title'))

@section('plugins.Chartjs', true)

@section('content')
    <div id="dashboard-error" class="alert alert-danger d-none" role="alert"></div>

    <div class="row">
        <div class="col-xl-4 col-12">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3 id="summary-orders-count" data-summary="orders_count">&hellip;</h3>
                    <p>{{ __('dashboard.panel.orders_count') }}</p>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-12">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3 id="summary-revenue-total" data-summary="revenue_total">&hellip;</h3>
                    <p>{{ __('dashboard.panel.revenue_total') }}</p>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-12">
            <div class="small-box text-bg-info">
                <div class="inner">
                    <h3 id="summary-average-ticket" data-summary="average_ticket">&hellip;</h3>
                    <p>{{ __('dashboard.panel.average_ticket') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('dashboard.panel.chart_title') }}</h3>
        </div>
        <div class="card-body">
            <form id="timeseries-form" class="row g-2 align-items-end mb-3">
                <div class="col-sm-3">
                    <label for="granularity" class="form-label">{{ __('dashboard.panel.granularity') }}</label>
                    <select id="granularity" class="form-select">
                        @foreach (['day', 'week', 'month'] as $granularity)
                            <option value="{{ $granularity }}">{{ __("dashboard.panel.granularities.{$granularity}") }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <label for="from" class="form-label">{{ __('dashboard.panel.from') }}</label>
                    <input type="date" id="from" class="form-control" required>
                </div>
                <div class="col-sm-3">
                    <label for="to" class="form-label">{{ __('dashboard.panel.to') }}</label>
                    <input type="date" id="to" class="form-control" required>
                </div>
                <div class="col-sm-3">
                    <button type="submit" class="btn btn-primary w-100">{{ __('dashboard.panel.apply') }}</button>
                </div>
            </form>

            <div id="chart-status" class="text-center text-secondary py-3 d-none"></div>
            <div style="position: relative; height: 360px;">
                <canvas id="timeseries-chart"></canvas>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        (() => {
            const urls = {
                summary: @json(route('api.dashboard.summary')),
                timeseries: @json(route('api.dashboard.timeseries')),
            };
            const text = @json(__('dashboard.panel'));
            const defaultRanges = {day: {unit: 'day', amount: 30}, week: {unit: 'day', amount: 182}, month: {unit: 'month', amount: 12}};

            const currency = new Intl.NumberFormat('pt-BR', {style: 'currency', currency: 'BRL'});
            const integer = new Intl.NumberFormat('pt-BR');

            const errorBox = document.getElementById('dashboard-error');
            const status = document.getElementById('chart-status');
            const form = document.getElementById('timeseries-form');
            const granularity = document.getElementById('granularity');
            const from = document.getElementById('from');
            const to = document.getElementById('to');
            let chart = null;

            const formatCents = (cents) => currency.format(cents / 100);

            const toDateInput = (date) => date.toISOString().slice(0, 10);

            const applyDefaultRange = () => {
                const range = defaultRanges[granularity.value];
                const end = new Date();
                const start = new Date(end);

                if (range.unit === 'month') {
                    start.setUTCMonth(start.getUTCMonth() - range.amount);
                    start.setUTCDate(1);
                } else {
                    start.setUTCDate(start.getUTCDate() - range.amount);
                }

                from.value = toDateInput(start);
                to.value = toDateInput(end);
            };

            const formatPeriod = (periodStart) => {
                const [year, month, day] = periodStart.split('-');

                return granularity.value === 'month' ? `${month}/${year}` : `${day}/${month}/${year}`;
            };

            const showError = (message) => {
                errorBox.textContent = message;
                errorBox.classList.remove('d-none');
            };

            const clearError = () => errorBox.classList.add('d-none');

            const showStatus = (message) => {
                status.textContent = message ?? '';
                status.classList.toggle('d-none', !message);
            };

            const getJson = async (url) => {
                const response = await fetch(url, {headers: {Accept: 'application/json'}});
                const body = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(body.message ?? text.error);
                }

                return body;
            };

            const loadSummary = async () => {
                const {data} = await getJson(urls.summary);

                document.getElementById('summary-orders-count').textContent = integer.format(data.orders_count);
                document.getElementById('summary-revenue-total').textContent = formatCents(data.revenue_total);
                document.getElementById('summary-average-ticket').textContent = formatCents(data.average_ticket);
            };

            const renderChart = (series) => {
                const labels = series.map((point) => formatPeriod(point.period_start));
                const orders = series.map((point) => point.orders_count);
                const revenue = series.map((point) => point.revenue_total / 100);

                if (chart) {
                    chart.destroy();
                }

                chart = new Chart(document.getElementById('timeseries-chart'), {
                    data: {
                        labels,
                        datasets: [
                            {type: 'bar', label: text.orders_count, data: orders, yAxisID: 'orders', backgroundColor: 'rgba(13, 110, 253, 0.5)'},
                            {type: 'line', label: text.revenue_total, data: revenue, yAxisID: 'revenue', borderColor: '#198754', backgroundColor: '#198754', tension: 0.2},
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {mode: 'index', intersect: false},
                        scales: {
                            orders: {type: 'linear', position: 'left', beginAtZero: true, ticks: {precision: 0}},
                            revenue: {type: 'linear', position: 'right', beginAtZero: true, grid: {drawOnChartArea: false}, ticks: {callback: (value) => currency.format(value)}},
                        },
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: (item) => `${item.dataset.label}: ${item.dataset.yAxisID === 'revenue' ? currency.format(item.parsed.y) : integer.format(item.parsed.y)}`,
                                },
                            },
                        },
                    },
                });
            };

            const loadTimeseries = async () => {
                const query = new URLSearchParams({granularity: granularity.value, from: from.value, to: to.value});

                showStatus(text.loading);

                try {
                    const {data} = await getJson(`${urls.timeseries}?${query}`);
                    const hasOrders = data.some((point) => point.orders_count > 0);

                    renderChart(data);
                    showStatus(hasOrders ? null : text.empty);
                } catch (error) {
                    showStatus(null);
                    throw error;
                }
            };

            const refresh = async (loaders) => {
                clearError();

                const results = await Promise.allSettled(loaders.map((load) => load()));
                const failure = results.find((result) => result.status === 'rejected');

                if (failure) {
                    showError(failure.reason?.message || text.error);
                }
            };

            granularity.addEventListener('change', () => {
                applyDefaultRange();
                refresh([loadTimeseries]);
            });

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                refresh([loadTimeseries]);
            });

            applyDefaultRange();
            refresh([loadSummary, loadTimeseries]);
        })();
    </script>
@endpush
