@extends('layouts.app')

@section('title', __('orders.panel.new'))

@section('plugins.TomSelect', true)

@section('content')
    <form method="POST" action="{{ route('orders.store') }}">
        @include('orders.form')
    </form>
@stop
