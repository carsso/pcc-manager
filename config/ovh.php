<?php

return [
    env('OVH_EU_ENDPOINT', 'ovh-eu') => [
        'name' => 'OVHcloud Europe',
        'application_key' => env('OVH_EU_APPLICATION_KEY'),
        'application_secret' => env('OVH_EU_APPLICATION_SECRET'),
        'endpoint' => env('OVH_EU_ENDPOINT', 'ovh-eu'),
        'api_url' => 'https://api.eu.ovhcloud.com',
        'flag' => 'eu',
        'domain' => 'ovhcloud.com',
    ],
    env('OVH_CA_ENDPOINT', 'ovh-ca') => [
        'name' => 'OVHcloud Canada',
        'application_key' => env('OVH_CA_APPLICATION_KEY'),
        'application_secret' => env('OVH_CA_APPLICATION_SECRET'),
        'endpoint' => env('OVH_CA_ENDPOINT', 'ovh-ca'),
        'api_url' => 'https://api.ca.ovhcloud.com',
        'flag' => 'ca',
        'domain' => 'ovhcloud.ca',
    ],
    env('OVH_US_ENDPOINT', 'ovh-us') => [
        'name' => 'OVHcloud US',
        'application_key' => env('OVH_US_APPLICATION_KEY'),
        'application_secret' => env('OVH_US_APPLICATION_SECRET'),
        'endpoint' => env('OVH_US_ENDPOINT', 'ovh-us'),
        'api_url' => 'https://api.us.ovhcloud.com',
        'flag' => 'us',
        'domain' => 'us.ovhcloud.com',
    ],
];