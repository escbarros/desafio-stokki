<div class="modal fade" id="order-modal" tabindex="-1" aria-labelledby="order-modal-title" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="order-form" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="order-modal-title"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('orders.panel.cancel') }}"></button>
                </div>
                <div class="modal-body">
                    <div id="order-form-error" class="alert alert-danger d-none" role="alert"></div>

                    <div class="mb-3">
                        <label for="order-description" class="form-label">{{ __('orders.panel.description') }}</label>
                        <input type="text" id="order-description" name="description" maxlength="255" class="form-control" required>
                        <div class="invalid-feedback" data-error-for="description"></div>
                    </div>

                    <div class="mb-3">
                        <label for="order-customer" class="form-label">{{ __('orders.panel.customer') }}</label>
                        <select id="order-customer" name="customer_id" data-url="{{ route('api.customers.index') }}" required></select>
                        <div class="invalid-feedback" data-error-for="customer_id"></div>
                    </div>

                    <div class="mb-3">
                        <label for="order-product" class="form-label">{{ __('orders.panel.product') }}</label>
                        <select id="order-product" name="product_id" data-url="{{ route('api.products.index') }}" required></select>
                        <div class="invalid-feedback" data-error-for="product_id"></div>
                    </div>

                    <div class="mb-3">
                        <label for="order-carrier" class="form-label">{{ __('orders.panel.carrier') }}</label>
                        <select id="order-carrier" name="carrier_id" data-url="{{ route('api.carriers.index') }}" required></select>
                        <div class="invalid-feedback" data-error-for="carrier_id"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="order-quantity" class="form-label">{{ __('orders.panel.quantity') }}</label>
                            <input type="number" id="order-quantity" name="quantity" min="1" max="9999" value="1" class="form-control" required>
                            <div class="invalid-feedback" data-error-for="quantity"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('orders.panel.total') }}</label>
                            <div id="order-total" class="form-control-plaintext fs-4 fw-bold">&mdash;</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('orders.panel.cancel') }}</button>
                    <button type="submit" id="order-submit" class="btn btn-primary">{{ __('orders.panel.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('css')
    <style>
        [data-bs-theme=dark] .ts-control,
        [data-bs-theme=dark] .ts-control input,
        [data-bs-theme=dark] .ts-control .item,
        [data-bs-theme=dark] .ts-dropdown,
        [data-bs-theme=dark] .ts-dropdown .option {
            color: var(--bs-body-color);
        }

        #order-form .ts-wrapper.is-invalid + .invalid-feedback {
            display: block;
        }
    </style>
@endpush

@push('js')
    <script>
        (() => {
            const urls = {
                store: @json(route('api.orders.store')),
                show: @json(route('api.orders.show', ['order' => 0])),
                update: @json(route('api.orders.update', ['order' => 0])),
            };
            const text = @json(__('orders.panel'));
            const currency = new Intl.NumberFormat('pt-BR', {style: 'currency', currency: 'BRL'});
            const headers = {'Accept': 'application/json', 'Content-Type': 'application/json'};
            const flashKey = 'orders.flash';

            const modalElement = document.getElementById('order-modal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
            const form = document.getElementById('order-form');
            const title = document.getElementById('order-modal-title');
            const errorBox = document.getElementById('order-form-error');
            const submit = document.getElementById('order-submit');
            const description = document.getElementById('order-description');
            const quantity = document.getElementById('order-quantity');
            const total = document.getElementById('order-total');
            let editingId = null;

            const remoteSelect = (id) => {
                const element = document.getElementById(id);

                return new TomSelect(element, {
                    valueField: 'id',
                    labelField: 'name',
                    searchField: ['name'],
                    maxItems: 1,
                    preload: 'focus',
                    loadThrottle: 300,
                    placeholder: text.select_placeholder,
                    render: {no_results: () => `<div class="no-results">${text.no_results}</div>`},
                    load: (query, callback) => {
                        fetch(`${element.dataset.url}?${new URLSearchParams({search: query})}`, {headers: {Accept: 'application/json'}})
                            .then((response) => response.json())
                            .then((body) => callback(body.data))
                            .catch(() => callback());
                    },
                });
            };

            const selects = {
                customer_id: remoteSelect('order-customer'),
                product_id: remoteSelect('order-product'),
                carrier_id: remoteSelect('order-carrier'),
            };

            const updateTotal = () => {
                const price = Number(selects.product_id.options[selects.product_id.getValue()]?.price ?? NaN);
                const amount = parseInt(quantity.value, 10);

                total.textContent = Number.isNaN(price) || !(amount > 0) ? '\u2014' : currency.format((price * amount) / 100);
            };

            const clearErrors = () => {
                errorBox.classList.add('d-none');
                form.querySelectorAll('.is-invalid').forEach((element) => element.classList.remove('is-invalid'));
                form.querySelectorAll('[data-error-for]').forEach((element) => {
                    element.textContent = '';
                });
            };

            const showFieldError = (field, message) => {
                const feedback = form.querySelector(`[data-error-for="${field}"]`);
                const control = selects[field]?.wrapper ?? form.elements[field];

                if (!feedback) {
                    return false;
                }

                control.classList.add('is-invalid');
                feedback.textContent = message;

                return true;
            };

            const showError = (message) => {
                errorBox.textContent = message;
                errorBox.classList.remove('d-none');
            };

            const resetForm = () => {
                clearErrors();
                form.reset();
                Object.values(selects).forEach((select) => {
                    select.clear(true);
                    select.clearOptions();
                });
                quantity.value = 1;
                updateTotal();
            };

            const preload = (order) => {
                description.value = order.description;
                quantity.value = order.quantity;
                [['customer_id', order.customer], ['product_id', order.product], ['carrier_id', order.carrier]].forEach(([field, item]) => {
                    selects[field].addOption(item);
                    selects[field].setValue(item.id, true);
                });
                updateTotal();
            };

            modalElement.addEventListener('show.bs.modal', (event) => {
                resetForm();
                editingId = event.relatedTarget?.dataset.orderId ?? null;
                title.textContent = editingId ? text.edit_title.replace(':id', editingId) : text.new;
                submit.disabled = editingId !== null;

                if (editingId === null) {
                    return;
                }

                fetch(urls.show.replace(/0$/, editingId), {headers: {Accept: 'application/json'}})
                    .then((response) => response.ok ? response.json() : Promise.reject())
                    .then((body) => preload(body.data))
                    .catch(() => showError(text.load_failed))
                    .finally(() => {
                        submit.disabled = false;
                    });
            });

            selects.product_id.on('change', updateTotal);
            quantity.addEventListener('input', updateTotal);

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                clearErrors();
                submit.disabled = true;

                const payload = {
                    description: description.value,
                    customer_id: selects.customer_id.getValue() || null,
                    product_id: selects.product_id.getValue() || null,
                    carrier_id: selects.carrier_id.getValue() || null,
                    quantity: quantity.value === '' ? null : Number(quantity.value),
                };

                try {
                    const response = await fetch(editingId ? urls.update.replace(/0$/, editingId) : urls.store, {
                        method: editingId ? 'PUT' : 'POST',
                        headers,
                        body: JSON.stringify(payload),
                    });

                    if (response.ok) {
                        sessionStorage.setItem(flashKey, editingId ? text.updated : text.created);
                        modal.hide();
                        window.location.reload();

                        return;
                    }

                    const body = await response.json().catch(() => ({}));
                    const details = body.error?.details ?? null;

                    if (response.status !== 422 || !details) {
                        showError(body.message ?? text.save_failed);
                    } else {
                        const unmatched = [];

                        Object.entries(details).forEach(([field, messages]) => {
                            if (!showFieldError(field, messages[0])) {
                                unmatched.push(messages[0]);
                            }
                        });

                        if (unmatched.length > 0) {
                            showError(unmatched.join(' '));
                        }
                    }
                } catch {
                    showError(text.save_failed);
                } finally {
                    submit.disabled = false;
                }
            });

            const flash = sessionStorage.getItem(flashKey);

            if (flash) {
                sessionStorage.removeItem(flashKey);
                const alert = document.getElementById('order-flash');
                alert.textContent = flash;
                alert.classList.remove('d-none');
            }
        })();
    </script>
@endpush
