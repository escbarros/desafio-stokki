@extends('layouts.app')

@section('title', __('panel.orders.title'))

@section('plugins.TomSelect', true)

@section('content')
    @if (session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif

    <div id="order-flash" class="alert alert-success d-none" role="alert"></div>

    <div class="card">
        <div class="card-header">
            <div class="row g-2 align-items-center">
                <div class="col-md">
                    <form method="GET" action="{{ route('orders.index') }}" class="input-group">
                        <input type="search" name="search" value="{{ $search }}" minlength="2" maxlength="255"
                               class="form-control @error('search') is-invalid @enderror"
                               placeholder="{{ __('orders.panel.search_placeholder') }}"
                               aria-label="{{ __('orders.panel.search_placeholder') }}">
                        <button type="submit" class="btn btn-outline-secondary">{{ __('orders.panel.search') }}</button>
                        @if ($search)
                            <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">{{ __('orders.panel.clear') }}</a>
                        @endif
                        @error('search')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </form>
                </div>
                <div class="col-md-auto">
                    <button type="button" class="btn btn-outline-secondary me-1" data-bs-toggle="modal" data-bs-target="#export-modal">{{ __('orders.panel.exports.button') }}</button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#order-modal">{{ __('orders.panel.new') }}</button>
                </div>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('orders.panel.customer') }}</th>
                        <th>{{ __('orders.panel.product') }}</th>
                        <th>{{ __('orders.panel.carrier') }}</th>
                        <th class="text-end">{{ __('orders.panel.quantity') }}</th>
                        <th class="text-end">{{ __('orders.panel.total') }}</th>
                        <th class="text-end">{{ __('orders.panel.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->id }}</td>
                            <td>{{ $order->customer->name }}</td>
                            <td>{{ $order->product->name }}</td>
                            <td>{{ $order->carrier->name }}</td>
                            <td class="text-end">{{ $order->quantity }}</td>
                            <td class="text-end text-nowrap">R$ {{ number_format($order->total / 100, 2, ',', '.') }}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#order-modal" data-order-id="{{ $order->id }}">{{ __('orders.panel.edit') }}</button>
                                <form method="POST" action="{{ route('orders.destroy', $order) }}" class="d-inline"
                                      onsubmit="return confirm(@js(__('orders.panel.confirm_delete', ['id' => $order->id])))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('orders.panel.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">{{ __('orders.panel.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between">
            @if ($orders->previousCursor())
                <a href="{{ route('orders.index', array_filter(['search' => $search, 'cursor' => $orders->previousCursor()->encode()])) }}" class="btn btn-outline-secondary">{{ __('orders.panel.previous') }}</a>
            @else
                <span></span>
            @endif
            @if ($orders->hasMorePages())
                <a href="{{ route('orders.index', array_filter(['search' => $search, 'cursor' => $orders->nextCursor()?->encode()])) }}" class="btn btn-outline-secondary">{{ __('orders.panel.next') }}</a>
            @endif
        </div>
    </div>

    @include('orders.partials.form-modal')
    @include('orders.partials.export')
@stop
