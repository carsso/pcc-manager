@extends('layouts.app-with-navbar')

@section('title', 'vRacks')

@section('content')
<vracks-page
    :vrack-names='@json($vrackNames)'
    ovhapi-route="{{ route('ovhapi') }}"
    pcc-route="{{ route('pcc') }}">
</vracks-page>
@if(empty($vrackNames))
    <p class="card p-4">No vRack found on your OVHcloud account.</p>
@endif
@endsection
