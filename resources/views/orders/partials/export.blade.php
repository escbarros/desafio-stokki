<div class="modal fade" id="export-modal" tabindex="-1" aria-labelledby="export-modal-title" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="export-form" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="export-modal-title">{{ __('orders.panel.exports.title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('orders.panel.exports.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div id="export-errors" class="alert alert-danger d-none" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="export-created-from" class="form-label">{{ __('orders.panel.exports.from') }}</label>
                            <input type="date" id="export-created-from" name="created_from" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label for="export-created-to" class="form-label">{{ __('orders.panel.exports.to') }}</label>
                            <input type="date" id="export-created-to" name="created_to" class="form-control">
                        </div>
                    </div>
                    <p class="form-text">{{ __('orders.panel.exports.hint') }}</p>
                    <div id="export-status" class="d-none align-items-center gap-2 mt-3" role="status">
                        <span id="export-spinner" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                        <span id="export-status-text"></span>
                        <a id="export-download" href="#" class="btn btn-sm btn-success d-none">{{ __('orders.panel.exports.download') }}</a>
                    </div>
                    <div id="export-recent" class="mt-4 d-none">
                        <h6>{{ __('orders.panel.exports.recent') }}</h6>
                        <ul id="export-recent-list" class="list-group list-group-flush"></ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('orders.panel.exports.close') }}</button>
                    <button type="submit" id="export-submit" class="btn btn-primary">{{ __('orders.panel.exports.submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
    <script>
        (() => {
            const urls = {
                store: @json(route('api.exports.store')),
                show: @json(route('api.exports.show', ['export' => 0])),
                recent: @json(route('api.exports.index', ['per_page' => 5])),
            };
            const text = @json(__('orders.panel.exports'));
            const headers = {'Accept': 'application/json', 'Content-Type': 'application/json'};
            const activeStatuses = ['pending', 'processing'];
            const integer = new Intl.NumberFormat('pt-BR');

            const modalElement = document.getElementById('export-modal');
            const form = document.getElementById('export-form');
            const errorsBox = document.getElementById('export-errors');
            const statusBox = document.getElementById('export-status');
            const statusText = document.getElementById('export-status-text');
            const spinner = document.getElementById('export-spinner');
            const downloadLink = document.getElementById('export-download');
            const submitButton = document.getElementById('export-submit');
            const recentBox = document.getElementById('export-recent');
            const recentList = document.getElementById('export-recent-list');

            let timer = null;

            const showUrl = (id) => urls.show.replace(/\/0$/, '/' + id);

            const stopPolling = () => {
                clearTimeout(timer);
                timer = null;
            };

            const showErrors = (messages) => {
                errorsBox.replaceChildren(...messages.map((message) => {
                    const line = document.createElement('div');
                    line.textContent = message;
                    return line;
                }));
                errorsBox.classList.toggle('d-none', messages.length === 0);
            };

            const renderStatus = (data) => {
                const active = activeStatuses.includes(data.status);
                statusBox.classList.remove('d-none');
                statusBox.classList.add('d-flex');
                spinner.classList.toggle('d-none', !active);
                downloadLink.classList.toggle('d-none', data.status !== 'completed' || !data.download_url);

                let label = text.statuses[data.status] ?? data.status;
                if (data.status === 'completed') {
                    label += ' ' + text.rows.replace(':count', integer.format(data.rows_count ?? 0));
                    downloadLink.href = data.download_url ?? '#';
                }
                if (data.status === 'failed') {
                    label += ' ' + text.failed;
                }
                statusText.textContent = label;
            };

            const poll = async (id) => {
                try {
                    const response = await fetch(showUrl(id), {headers});
                    if (!response.ok) {
                        throw new Error(String(response.status));
                    }
                    const {data} = await response.json();
                    renderStatus(data);
                    if (activeStatuses.includes(data.status)) {
                        timer = setTimeout(() => poll(id), 2000);
                        return;
                    }
                    loadRecent();
                } catch (error) {
                    spinner.classList.add('d-none');
                    showErrors([text.status_failed]);
                }
            };

            const loadRecent = async () => {
                try {
                    const response = await fetch(urls.recent, {headers});
                    if (!response.ok) {
                        return;
                    }
                    const {data} = await response.json();
                    recentList.replaceChildren(...data.map((item) => {
                        const row = document.createElement('li');
                        row.className = 'list-group-item d-flex justify-content-between align-items-center px-0';
                        const period = [item.filters.created_from, item.filters.created_to].filter(Boolean).join(' - ');
                        const label = document.createElement('span');
                        label.textContent = '#' + item.id + ' · ' + (period || text.all_dates) + ' · ' + (text.statuses[item.status] ?? item.status);
                        row.append(label);
                        if (item.download_url) {
                            const link = document.createElement('a');
                            link.href = item.download_url;
                            link.textContent = text.download;
                            row.append(link);
                        }
                        return row;
                    }));
                    recentBox.classList.toggle('d-none', data.length === 0);
                } catch (error) {
                    return;
                }
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                stopPolling();
                showErrors([]);
                submitButton.disabled = true;

                const body = {};
                const createdFrom = form.created_from.value;
                const createdTo = form.created_to.value;
                if (createdFrom) {
                    body.created_from = createdFrom;
                }
                if (createdTo) {
                    body.created_to = createdTo;
                }

                try {
                    const response = await fetch(urls.store, {method: 'POST', headers, body: JSON.stringify(body)});
                    const payload = await response.json().catch(() => null);

                    if (response.status === 422 && payload?.error?.details) {
                        showErrors(Object.values(payload.error.details).flat());
                        return;
                    }
                    if (!response.ok || !payload?.data) {
                        showErrors([text.request_failed]);
                        return;
                    }

                    renderStatus(payload.data);
                    if (activeStatuses.includes(payload.data.status)) {
                        timer = setTimeout(() => poll(payload.data.id), 2000);
                    } else {
                        loadRecent();
                    }
                } catch (error) {
                    showErrors([text.request_failed]);
                } finally {
                    submitButton.disabled = false;
                }
            });

            modalElement.addEventListener('show.bs.modal', loadRecent);
            modalElement.addEventListener('hidden.bs.modal', () => {
                stopPolling();
                showErrors([]);
                statusBox.classList.add('d-none');
                statusBox.classList.remove('d-flex');
            });
        })();
    </script>
@endpush
