@extends('layouts.app')

@section('title', __('carriers.panel.edit_title'))

@section('content')
    @include('carriers.partials.form', ['action' => route('carriers.update', $carrier), 'carrier' => $carrier])
@stop

@push('js')
    @include('carriers.partials.scripts')
@endpush
