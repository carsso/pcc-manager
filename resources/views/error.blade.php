@extends('layouts.app-with-navbar')

@section('content')
<div>
    <div class="card text-center">
        <div class="p-4">
            <div class="my-4">
                {{ $code ?? null }} {{ $status ?? 'Error' }} : {{ $message ?? null }}
            </div>
        </div>
    </div>
</div>
@endsection
