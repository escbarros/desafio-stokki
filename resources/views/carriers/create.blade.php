@extends('layouts.app')

@section('title', __('carriers.panel.new_title'))

@section('content')
    @include('carriers.partials.form', ['action' => route('carriers.store'), 'carrier' => null])
@stop

@push('js')
    @include('carriers.partials.scripts')
@endpush
