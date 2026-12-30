@extends('layouts.app-with-navbar')

@section('title', $pccName)

@section('content')
<pcc-page
    pcc-name="{{ $pccName }}"
    ovhapi-route="{{ route('ovhapi') }}"
    home-route="{{ route('home') }}"
    pcc-route="{{ route('pcc') }}">
</pcc-page>
@endsection
