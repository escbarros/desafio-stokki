@extends('layouts.app')

@section('title', __('orders.panel.edit_title', ['id' => $order->id]))

@section('plugins.TomSelect', true)

@section('content')
    <form method="POST" action="{{ route('orders.update', $order) }}">
        @method('PUT')
        @include('orders.form')
    </form>
@stop
