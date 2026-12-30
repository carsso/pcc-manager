@extends('layouts.app-with-navbar')

@section('content')
<div class="grid items-start gap-8 py-4 lg:grid-cols-2 lg:gap-12 lg:py-8">
    <div class="space-y-6">
        <div class="space-y-3">
            <h1 class="text-3xl font-bold">{{ config('app.name') }}</h1>
            <p class="max-w-prose text-lg text-pretty">
                {{ config('app.name') }} is an OVHcloud PCC (Private Cloud / Hosted Private Cloud) realtime visualization web interface.
                Visualize your virtual machines, hosts and datastores health &amp; resource usage.
            </p>
        </div>
        <section class="card p-4 sm:p-6">
            <h2 class="text-lg font-bold">Login with your OVHcloud account</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach(config('ovh') as $endpoint => $config)
                    @if($config['application_secret'] || $config['client_secret'])
                        <a href="{{ route('login', ['endpoint' => $endpoint]) }}" class="btn btn-soft justify-start py-3 sm:flex-col sm:justify-center sm:py-4">
                            <span class="fi fi-{{ $config['flag'] }} text-3xl" aria-hidden="true"></span>
                            <span class="sm:text-center">
                                {{ $config['name'] }}
                                <span class="block text-xs font-normal">{{ $config['domain'] }}</span>
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
        @include('includes.compatible-products')
        <p class="muted text-sm">
            Inspired by the great
            <a href="https://help.ovhcloud.com/csm/en-vmware-using-vscope?id=kb_article_view&sysparm_article=KB0045667" target="_blank" rel="noopener" class="link">OVHcloud vScope</a>
            interface.
            Not affiliated with OVHcloud.
        </p>
    </div>
    <div class="card overflow-hidden">
        <img src="{{ \Illuminate\Support\Facades\Vite::asset('resources/images/screenshot-light.webp') }}" width="1200" height="1200" loading="lazy" class="dark:hidden" alt="Datacenter page: datastores and hosts usage gauges, then the list of virtual machines">
        <img src="{{ \Illuminate\Support\Facades\Vite::asset('resources/images/screenshot-dark.webp') }}" width="1200" height="1200" loading="lazy" class="hidden dark:block" alt="Datacenter page: datastores and hosts usage gauges, then the list of virtual machines">
    </div>
</div>
@endsection
