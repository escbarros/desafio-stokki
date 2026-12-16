<script>
    (() => {
        const zipCodeUrl = @json(route('api.zip_codes.show', ['zip_code' => '00000000']));
        const text = @json(__('carriers.panel.zip_lookup'));

        const cnpj = document.getElementById('cnpj');
        const zipCode = document.getElementById('zip_code');
        const status = document.getElementById('zip-code-status');
        const state = document.getElementById('state');

        const digits = (value) => value.replace(/\D/g, '');

        const maskCnpj = (value) => digits(value).slice(0, 14)
            .replace(/^(\d{2})(\d)/, '$1.$2')
            .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
            .replace(/\.(\d{3})(\d)/, '.$1/$2')
            .replace(/(\d{4})(\d)/, '$1-$2');

        const maskZipCode = (value) => digits(value).slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2');

        const bindMask = (input, mask) => {
            input.value = mask(input.value);
            input.addEventListener('input', () => {
                input.value = mask(input.value);
            });
        };

        bindMask(cnpj, maskCnpj);
        bindMask(zipCode, maskZipCode);
        state.addEventListener('input', () => {
            state.value = state.value.toUpperCase();
        });

        const fill = (address) => {
            ['state', 'city', 'neighborhood', 'street'].forEach((field) => {
                document.getElementById(field).value = address[field] ?? '';
            });
            document.getElementById('number').focus();
        };

        let lastLookup = '';

        zipCode.addEventListener('input', async () => {
            const value = digits(zipCode.value);
            status.textContent = '';

            if (value.length !== 8 || value === lastLookup) {
                return;
            }

            lastLookup = value;
            status.textContent = text.loading;

            try {
                const response = await fetch(zipCodeUrl.replace('00000000', value), {headers: {Accept: 'application/json'}});

                if (digits(zipCode.value) !== value) {
                    return;
                }

                if (response.status === 404) {
                    status.textContent = text.not_found;
                    return;
                }

                if (!response.ok) {
                    status.textContent = text.failed;
                    return;
                }

                const body = await response.json();
                status.textContent = '';
                fill(body.data);
            } catch (error) {
                status.textContent = text.failed;
            }
        });
    })();
</script>
