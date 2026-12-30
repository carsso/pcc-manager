@extends('layouts.app-with-navbar')

@section('title', 'PCCs')

@section('content')
<pccs-page
    :pcc-names='@json($pccNames)'
    ovhapi-route="{{ route('ovhapi') }}"
    pcc-route="{{ route('pcc') }}">
</pccs-page>
@if(empty($pccNames))
    <div class="card space-y-3 p-4">
        <p class="font-bold">No compatible product found on your OVHcloud account.</p>
        @include('includes.compatible-products')
        <a href="{{ route('logout') }}" class="btn btn-primary">Sign out</a>
    </div>
@endif
@if($debug)
    <div class="rounded-md bg-red-50 dark:bg-red-800 p-4 text-sm text-red-700 dark:text-red-100 mt-8">
        <div>
            <strong>DEV debug logged-in user session info - DO NOT SHARE WITH ANYBODY YOU DON'T TRUST</strong>
        </div>
        <div>
            Endpoint: {{ Auth::user()->endpoint }}
        </div>
        <div class="truncate">
            Consumer key: {{ Auth::user()->ovhApi->getToken() }}
        </div>
        @if(Auth::user()->ovhApi->getToken() != Auth::user()->ovhApi->getToken(true))
            <div class="whitespace-pre overflow-x-auto text-red-900 dark:text-red-300">
                <pre><code>@json(Auth::user()->ovhApi->getToken(true), JSON_PRETTY_PRINT)</code></pre>
            </div>
        @endif
        <div class="truncate">
            Auto-login link:
            <a class="text-red-800 hover:text-red-600 dark:text-red-400 dark:hover:text-red-600" href="{{ route('login.token', ['endpoint' => Auth::user()->endpoint, 'token' => Auth::user()->ovhApi->getToken()]) }}">
                {{ route('login.token', ['endpoint' => Auth::user()->endpoint, 'token' => Auth::user()->ovhApi->getToken()]) }}
            </a>
        </div>
        <div class="mt-3">
            OVHcloud API credential:
        </div>
        <div class="whitespace-pre overflow-x-auto text-red-900 dark:text-red-300">
            <pre><code>@json($debug['currentCredential'], JSON_PRETTY_PRINT)</code></pre>
        </div>
        <div class="mt-3">
            User info:
        </div>
        <div class="whitespace-pre overflow-x-auto text-red-900 dark:text-red-300">
            <pre><code>@json($debug['userinfo'], JSON_PRETTY_PRINT)</code></pre>
        </div>
    </div>
@endif
@endsection
