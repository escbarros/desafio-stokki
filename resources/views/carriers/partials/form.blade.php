@php
    $fields = [
        ['name', 'col-md-8', 'text'],
        ['cnpj', 'col-md-4', 'text'],
        ['zip_code', 'col-md-3', 'text'],
        ['state', 'col-md-2', 'text'],
        ['city', 'col-md-7', 'text'],
        ['neighborhood', 'col-md-4', 'text'],
        ['street', 'col-md-5', 'text'],
        ['number', 'col-md-3', 'text'],
        ['complement', 'col-md-12', 'text'],
    ];
@endphp

<form method="POST" action="{{ $action }}" id="carrier-form" class="card" novalidate>
    @csrf
    @if ($carrier)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="row g-3">
            @foreach ($fields as [$field, $width, $type])
                <div class="{{ $width }}">
                    <label for="{{ $field }}" class="form-label">{{ Str::ucfirst(__("carriers.attributes.{$field}")) }}</label>
                    <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $carrier?->{$field}) }}" class="form-control @error($field) is-invalid @enderror" @if ($field === 'state') maxlength="2" @endif>
                    @error($field)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if ($field === 'zip_code')
                        <div id="zip-code-status" class="form-text"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ __('carriers.panel.save') }}</button>
        <a href="{{ route('carriers.index') }}" class="btn btn-outline-secondary">{{ __('carriers.panel.cancel') }}</a>
    </div>
</form>
