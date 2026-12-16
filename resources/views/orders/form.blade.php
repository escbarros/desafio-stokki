@csrf

<div class="card">
    <div class="card-body">
        <div class="mb-3">
            <label for="description" class="form-label">{{ __('orders.panel.description') }}</label>
            <input type="text" id="description" name="description" maxlength="255"
                   value="{{ old('description', $order->description ?? '') }}"
                   class="form-control @error('description') is-invalid @enderror" required>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="customer_id" class="form-label">{{ __('orders.panel.customer') }}</label>
            <select id="customer_id" name="customer_id" class="@error('customer_id') is-invalid @enderror" data-url="{{ route('api.customers.index') }}" required>
                @if ($customer)
                    <option value="{{ $customer->id }}" selected>{{ $customer->name }}</option>
                @endif
            </select>
            @error('customer_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="product_id" class="form-label">{{ __('orders.panel.product') }}</label>
            <select id="product_id" name="product_id" class="@error('product_id') is-invalid @enderror" data-url="{{ route('api.products.index') }}" required>
                @if ($product)
                    <option value="{{ $product->id }}" data-price="{{ $product->price }}" selected>{{ $product->name }}</option>
                @endif
            </select>
            @error('product_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="carrier_id" class="form-label">{{ __('orders.panel.carrier') }}</label>
            <select id="carrier_id" name="carrier_id" class="@error('carrier_id') is-invalid @enderror" data-url="{{ route('api.carriers.index') }}" required>
                @if ($carrier && ! $carrier->trashed())
                    <option value="{{ $carrier->id }}" selected>{{ $carrier->name }}</option>
                @endif
            </select>
            @error('carrier_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="quantity" class="form-label">{{ __('orders.panel.quantity') }}</label>
                <input type="number" id="quantity" name="quantity" min="1" max="9999"
                       value="{{ old('quantity', $order->quantity ?? 1) }}"
                       class="form-control @error('quantity') is-invalid @enderror" required>
                @error('quantity')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">{{ __('orders.panel.total') }}</label>
                <div id="order-total" class="form-control-plaintext fs-4 fw-bold">&mdash;</div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-between">
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">{{ __('orders.panel.cancel') }}</a>
        <button type="submit" class="btn btn-primary">{{ __('orders.panel.save') }}</button>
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
    </style>
@endpush

@push('js')
    <script>
        (() => {
            const currency = new Intl.NumberFormat('pt-BR', {style: 'currency', currency: 'BRL'});
            const placeholder = @json(__('orders.panel.select_placeholder'));
            const noResults = @json(__('orders.panel.no_results'));

            const remoteSelect = (id) => {
                const element = document.getElementById(id);

                return new TomSelect(element, {
                    valueField: 'id',
                    labelField: 'name',
                    searchField: ['name'],
                    maxItems: 1,
                    preload: 'focus',
                    loadThrottle: 300,
                    placeholder,
                    render: {no_results: () => `<div class="no-results">${noResults}</div>`},
                    load: (query, callback) => {
                        fetch(`${element.dataset.url}?${new URLSearchParams({search: query})}`, {headers: {Accept: 'application/json'}})
                            .then((response) => response.json())
                            .then((body) => callback(body.data))
                            .catch(() => callback());
                    },
                });
            };

            remoteSelect('customer_id');
            remoteSelect('carrier_id');
            const product = remoteSelect('product_id');
            const quantity = document.getElementById('quantity');
            const total = document.getElementById('order-total');

            const updateTotal = () => {
                const price = Number(product.options[product.getValue()]?.price ?? NaN);
                const amount = parseInt(quantity.value, 10);

                total.textContent = Number.isNaN(price) || !(amount > 0) ? '\u2014' : currency.format((price * amount) / 100);
            };

            product.on('change', updateTotal);
            quantity.addEventListener('input', updateTotal);
            updateTotal();
        })();
    </script>
@endpush
