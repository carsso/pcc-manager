@extends('layouts.app-with-navbar')

@section('title', $pccName . ' datacenter #' . $datacenterId)

@section('content')
<pcc-datacenter-page
    pcc-name="{{ $pccName }}"
    datacenter-id="{{ $datacenterId }}"
    ovhapi-route="{{ route('ovhapi') }}"
    home-route="{{ route('home') }}"
    pcc-route="{{ route('pcc') }}">
</pcc-datacenter-page>
@endsection
