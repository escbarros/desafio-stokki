@extends('layouts.app')

@section('title', __('panel.carriers.title'))

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('carriers.index') }}" class="row g-2">
                <div class="col-md-6">
                    <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="{{ __('carriers.panel.search_placeholder') }}">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('carriers.panel.search') }}</button>
                    @if ($search)
                        <a href="{{ route('carriers.index') }}" class="btn btn-outline-secondary">{{ __('carriers.panel.clear') }}</a>
                    @endif
                    <a href="{{ route('carriers.create') }}" class="btn btn-success ms-auto">{{ __('carriers.panel.new') }}</a>
                </div>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('carriers.panel.columns.name') }}</th>
                        <th>{{ __('carriers.panel.columns.cnpj') }}</th>
                        <th>{{ __('carriers.panel.columns.zip_code') }}</th>
                        <th>{{ __('carriers.panel.columns.location') }}</th>
                        <th class="text-end">{{ __('carriers.panel.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($carriers as $carrier)
                        <tr>
                            <td>{{ $carrier->name }}</td>
                            <td>{{ preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $carrier->cnpj) }}</td>
                            <td>{{ preg_replace('/^(\d{5})(\d{3})$/', '$1-$2', $carrier->zip_code) }}</td>
                            <td>{{ $carrier->city }}/{{ $carrier->state }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('carriers.edit', $carrier) }}" class="btn btn-sm btn-outline-primary">{{ __('carriers.panel.edit') }}</a>
                                <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" class="d-inline" onsubmit="return confirm(@js(__('carriers.panel.confirm_delete', ['name' => $carrier->name])))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('carriers.panel.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">{{ __('carriers.panel.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($carriers->hasPages())
            <div class="card-footer d-flex justify-content-between">
                @if ($carriers->previousPageUrl())
                    <a href="{{ $carriers->previousPageUrl() }}" class="btn btn-outline-secondary btn-sm">{{ __('carriers.panel.previous') }}</a>
                @else
                    <span></span>
                @endif
                @if ($carriers->nextPageUrl())
                    <a href="{{ $carriers->nextPageUrl() }}" class="btn btn-outline-secondary btn-sm">{{ __('carriers.panel.next') }}</a>
                @endif
            </div>
        @endif
    </div>
@stop
