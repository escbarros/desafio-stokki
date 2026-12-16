@extends('layouts.app')

@section('title', __('panel.dashboard.title'))

@section('plugins.Chartjs', true)

@section('content')
    <div id="dashboard-error" class="alert alert-danger d-none" role="alert"></div>

    <form id="period-form" class="st-filter-bar card card-body flex-row flex-wrap align-items-end gap-3 mb-3">
        <div class="btn-group" role="group" aria-label="{{ __('dashboard.panel.period') }}">
            @foreach (['7d', '30d', '90d', '12m', 'all'] as $preset)
                <button type="button" class="btn btn-outline-secondary" data-preset="{{ $preset }}">{{ __("dashboard.panel.presets.{$preset}") }}</button>
            @endforeach
        </div>
        <div>
            <label for="from" class="form-label mb-1">{{ __('dashboard.panel.from') }}</label>
            <input type="date" id="from" class="form-control form-control-sm">
        </div>
        <div>
            <label for="to" class="form-label mb-1">{{ __('dashboard.panel.to') }}</label>
            <input type="date" id="to" class="form-control form-control-sm">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">{{ __('dashboard.panel.apply') }}</button>
    </form>

    <div class="row">
        <div class="col-xl-4 col-12">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <p>{{ __('dashboard.panel.orders_count') }}</p>
                    <h3 id="summary-orders-count" data-summary="orders_count">&hellip;</h3>
                    <small class="text-secondary">{{ __('dashboard.panel.all_time') }}</small>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-12">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <p>{{ __('dashboard.panel.revenue_total') }}</p>
                    <h3 id="summary-revenue-total" data-summary="revenue_total">&hellip;</h3>
                    <small class="text-secondary">{{ __('dashboard.panel.all_time') }}</small>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-12">
            <div class="small-box text-bg-info">
                <div class="inner">
                    <p>{{ __('dashboard.panel.average_ticket') }}</p>
                    <h3 id="summary-average-ticket" data-summary="average_ticket">&hellip;</h3>
                    <small class="text-secondary">{{ __('dashboard.panel.all_time') }}</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="card-title mb-0">{{ __('dashboard.panel.chart_title') }}</h3>
            <div class="d-flex align-items-center gap-2">
                <label for="granularity" class="form-label mb-0 text-secondary small">{{ __('dashboard.panel.granularity') }}</label>
                <select id="granularity" class="form-select form-select-sm w-auto">
                    @foreach (['day', 'week', 'month'] as $granularity)
                        <option value="{{ $granularity }}">{{ __("dashboard.panel.granularities.{$granularity}") }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-body">
            <div id="chart-status" class="text-center text-secondary py-3 d-none"></div>
            <div class="st-chart-box">
                <canvas id="timeseries-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xxl-6 col-12">
            @include('dashboard.partials.ranking', [
                'key' => 'products',
                'title' => __('dashboard.panel.top_products'),
                'label' => __('dashboard.panel.product'),
                'placeholder' => __('dashboard.panel.search_products'),
            ])
        </div>
        <div class="col-xxl-6 col-12">
            @include('dashboard.partials.ranking', [
                'key' => 'customers',
                'title' => __('dashboard.panel.top_customers'),
                'label' => __('dashboard.panel.customer'),
                'placeholder' => __('dashboard.panel.search_customers'),
            ])
        </div>
    </div>
@stop

@push('js')
    <script>
        (() => {
            const urls = {
                summary: @json(route('api.dashboard.summary')),
                timeseries: @json(route('api.dashboard.timeseries')),
                products: @json(route('api.dashboard.top_products')),
                customers: @json(route('api.dashboard.top_customers')),
            };
            const text = @json(__('dashboard.panel'));
            const maxDays = {day: 90, week: 728, month: 1800};
            const presetDays = {'7d': 7, '30d': 30, '90d': 90, '12m': 365};
            const perPage = 10;

            const currency = new Intl.NumberFormat('pt-BR', {style: 'currency', currency: 'BRL'});
            const integer = new Intl.NumberFormat('pt-BR');

            const errorBox = document.getElementById('dashboard-error');
            const status = document.getElementById('chart-status');
            const periodForm = document.getElementById('period-form');
            const granularity = document.getElementById('granularity');
            const from = document.getElementById('from');
            const to = document.getElementById('to');
            const presetButtons = document.querySelectorAll('[data-preset]');
            let chart = null;
            let chartSeries = [];
            let activePreset = '30d';

            const formatCents = (cents) => currency.format(cents / 100);
            const toDateInput = (date) => date.toISOString().slice(0, 10);
            const addDays = (date, days) => new Date(date.getTime() + days * 86400000);
            const cssVar = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

            const showError = (message) => {
                errorBox.textContent = message;
                errorBox.classList.remove('d-none');
            };

            const clearError = () => errorBox.classList.add('d-none');

            const showStatus = (message) => {
                status.textContent = message ?? '';
                status.classList.toggle('d-none', !message);
            };

            const errorMessage = (body) => {
                const details = Object.values(body.error?.details ?? {}).flat();

                return details.length ? details.join(' ') : (body.message ?? text.error);
            };

            const getJson = async (url, params) => {
                const response = await fetch(`${url}?${new URLSearchParams(params)}`, {headers: {Accept: 'application/json'}});
                const body = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(errorMessage(body));
                }

                return body;
            };

            const period = () => {
                const params = {};

                if (from.value) {
                    params.from = from.value;
                }

                if (to.value) {
                    params.to = to.value;
                }

                return params;
            };

            const applyPreset = (preset) => {
                activePreset = preset;
                presetButtons.forEach((button) => button.classList.toggle('active', button.dataset.preset === preset));

                if (!preset) {
                    return;
                }

                const end = new Date();
                to.value = toDateInput(end);
                from.value = preset === 'all' ? '' : toDateInput(addDays(end, -presetDays[preset]));

                const days = preset === 'all' ? Infinity : presetDays[preset];
                granularity.value = days <= maxDays.day ? 'day' : (days <= maxDays.week ? 'week' : 'month');
            };

            const chartRange = () => {
                const end = to.value ? new Date(`${to.value}T00:00:00Z`) : new Date();
                const earliest = addDays(end, -maxDays[granularity.value]);
                const start = from.value ? new Date(`${from.value}T00:00:00Z`) : earliest;

                return {from: toDateInput(start < earliest ? earliest : start), to: toDateInput(end)};
            };

            const formatPeriod = (periodStart) => {
                const [year, month, day] = periodStart.split('-');

                return granularity.value === 'month' ? `${month}/${year}` : `${day}/${month}`;
            };

            const loadSummary = async () => {
                const {data} = await getJson(urls.summary, {});

                document.getElementById('summary-orders-count').textContent = integer.format(data.orders_count);
                document.getElementById('summary-revenue-total').textContent = formatCents(data.revenue_total);
                document.getElementById('summary-average-ticket').textContent = formatCents(data.average_ticket);
            };

            const renderChart = () => {
                const accent = cssVar('--st-accent');
                const second = cssVar('--st-chart-2');
                const muted = cssVar('--st-muted');
                const grid = cssVar('--st-border');
                const font = cssVar('--bs-body-font-family');

                if (chart) {
                    chart.destroy();
                }

                chart = new Chart(document.getElementById('timeseries-chart'), {
                    data: {
                        labels: chartSeries.map((point) => formatPeriod(point.period_start)),
                        datasets: [
                            {type: 'bar', label: text.orders_count, data: chartSeries.map((point) => point.orders_count), yAxisID: 'orders', backgroundColor: `${accent}59`, borderColor: accent, borderWidth: 1, borderRadius: 4, order: 2},
                            {type: 'line', label: text.revenue_total, data: chartSeries.map((point) => point.revenue_total / 100), yAxisID: 'revenue', borderColor: second, backgroundColor: second, borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, tension: 0.3, order: 1},
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {mode: 'index', intersect: false},
                        font: {family: font},
                        color: muted,
                        scales: {
                            x: {grid: {display: false}, ticks: {color: muted, autoSkip: true, maxRotation: 0, maxTicksLimit: 12}},
                            orders: {type: 'linear', position: 'left', beginAtZero: true, grid: {color: grid}, border: {display: false}, ticks: {color: muted, precision: 0, callback: (value) => integer.format(value)}},
                            revenue: {type: 'linear', position: 'right', beginAtZero: true, grid: {drawOnChartArea: false}, border: {display: false}, ticks: {color: muted, callback: (value) => currency.format(value)}},
                        },
                        plugins: {
                            legend: {labels: {color: muted, usePointStyle: true, boxWidth: 8}},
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
                const range = chartRange();

                showStatus(text.loading);

                try {
                    const {data} = await getJson(urls.timeseries, {granularity: granularity.value, ...range});

                    chartSeries = data;
                    renderChart();
                    showStatus(data.some((point) => point.orders_count > 0) ? null : text.empty);
                } catch (error) {
                    showStatus(null);
                    throw error;
                }
            };

            const createRanking = (key) => {
                const root = document.getElementById(`ranking-${key}`);
                const part = (role) => root.querySelector(`[data-role="${role}"]`);
                const rows = part('rows');
                const statusBox = part('status');
                const state = {page: 1, sort: 'revenue', direction: 'desc', search: ''};
                let lastPage = 1;
                let timer = null;
                let sequence = 0;

                const cell = (content, className) => {
                    const td = document.createElement('td');
                    td.textContent = content;

                    if (className) {
                        td.className = className;
                    }

                    return td;
                };

                const renderHeaders = () => {
                    root.querySelectorAll('.st-sortable').forEach((header) => {
                        const active = header.dataset.sort === state.sort;

                        header.classList.toggle('st-sorted', active);
                        header.dataset.direction = active ? state.direction : '';
                    });
                };

                const renderRows = (items, from) => {
                    const max = Math.max(...items.map((item) => item.revenue), 1);

                    rows.replaceChildren(...items.map((item, index) => {
                        const tr = document.createElement('tr');
                        const revenue = cell(formatCents(item.revenue), 'text-end st-revenue-cell');
                        const bar = document.createElement('span');

                        bar.className = 'st-revenue-bar';
                        bar.style.width = `${Math.max((item.revenue / max) * 100, 2)}%`;
                        revenue.append(bar);

                        tr.append(
                            cell(from + index + 1, 'st-rank-col text-secondary'),
                            cell(item.name, 'st-name-col'),
                            cell(integer.format(item.orders_count), 'text-end'),
                            cell(integer.format(item.quantity), 'text-end'),
                            revenue,
                        );

                        return tr;
                    }));
                };

                const setStatus = (message) => {
                    statusBox.textContent = message ?? '';
                    statusBox.classList.toggle('d-none', !message);
                };

                const load = async () => {
                    const current = ++sequence;
                    const params = {...period(), sort: state.sort, direction: state.direction, page: state.page, per_page: perPage};

                    if (state.search) {
                        params.search = state.search;
                    }

                    renderHeaders();
                    setStatus(text.loading);

                    try {
                        const {data, meta} = await getJson(urls[key], params);

                        if (current !== sequence) {
                            return;
                        }

                        lastPage = meta.last_page;
                        renderRows(data, (meta.current_page - 1) * meta.per_page);
                        setStatus(data.length ? null : text.empty_ranking);
                        part('page-info').textContent = text.page_of.replace(':page', meta.current_page).replace(':last', meta.last_page).replace(':total', integer.format(meta.total));
                        part('prev').disabled = meta.current_page <= 1;
                        part('next').disabled = meta.current_page >= meta.last_page;
                    } catch (error) {
                        if (current !== sequence) {
                            return;
                        }

                        rows.replaceChildren();
                        setStatus(null);
                        throw error;
                    }
                };

                part('search').addEventListener('input', (event) => {
                    clearTimeout(timer);
                    timer = setTimeout(() => {
                        const value = event.target.value.trim();
                        const next = value.length >= 2 ? value : '';

                        if (next === state.search) {
                            return;
                        }

                        state.search = next;
                        state.page = 1;
                        reload([load]);
                    }, 300);
                });

                root.querySelectorAll('.st-sortable').forEach((header) => {
                    header.addEventListener('click', () => {
                        state.direction = state.sort === header.dataset.sort && state.direction === 'desc' ? 'asc' : 'desc';
                        state.sort = header.dataset.sort;
                        state.page = 1;
                        reload([load]);
                    });
                });

                part('prev').addEventListener('click', () => {
                    state.page = Math.max(state.page - 1, 1);
                    reload([load]);
                });

                part('next').addEventListener('click', () => {
                    state.page = Math.min(state.page + 1, lastPage);
                    reload([load]);
                });

                return {
                    load,
                    reset: () => {
                        state.page = 1;

                        return load();
                    },
                };
            };

            const reload = async (loaders) => {
                clearError();

                const results = await Promise.allSettled(loaders.map((load) => load()));
                const failure = results.find((result) => result.status === 'rejected');

                if (failure) {
                    showError(failure.reason?.message || text.error);
                }
            };

            const rankings = [createRanking('products'), createRanking('customers')];

            const refreshPeriod = () => reload([loadTimeseries, ...rankings.map((ranking) => ranking.reset)]);

            presetButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    applyPreset(button.dataset.preset);
                    refreshPeriod();
                });
            });

            [from, to].forEach((input) => input.addEventListener('input', () => applyPreset(null)));

            periodForm.addEventListener('submit', (event) => {
                event.preventDefault();
                refreshPeriod();
            });

            granularity.addEventListener('change', () => reload([loadTimeseries]));

            new MutationObserver(() => {
                if (chart) {
                    renderChart();
                }
            }).observe(document.documentElement, {attributes: true, attributeFilter: ['data-bs-theme']});

            applyPreset('30d');
            reload([loadSummary, loadTimeseries, ...rankings.map((ranking) => ranking.load)]);
        })();
    </script>
@endpush
