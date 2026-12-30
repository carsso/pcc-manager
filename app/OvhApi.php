<?php

namespace App;

use GuzzleHttp\Client;
use Ovh\Api as OvhcloudApi;

class OvhApi
{
    // New API domains, the SDK still uses the old ones. Other endpoints are resolved by the SDK
    private const API_URLS = [
        'ovh-eu' => 'https://api.eu.ovhcloud.com/1.0',
        'ovh-ca' => 'https://api.ca.ovhcloud.com/1.0',
    ];

    private String $endpoint;
    private ?String $consumerKey;
    private OvhcloudApi $api;

    public function __construct(String $endpoint, ?String $consumerKey = null)
    {
        OvhApi::checkEndpoint($endpoint);
        $this->endpoint = $endpoint;
        $this->consumerKey = $consumerKey;
        $this->api = new OvhcloudApi(
            config('ovh.'.$endpoint.'.application_key'),
            config('ovh.'.$endpoint.'.application_secret'),
            self::API_URLS[$endpoint] ?? $endpoint,
            $consumerKey,
            app(Client::class, ['config' => ['timeout' => 30, 'connect_timeout' => 5]]),
        );
    }

    public function getToken()
    {
        return $this->consumerKey;
    }

    /**
     * Requests a consumer key, usable once the user has validated it on the returned URL
     */
    public function prepareLogin($readOnly = false)
    {
        $methods = $readOnly ? ['GET'] : ['GET', 'POST', 'PUT', 'DELETE'];
        $rights = array_map(fn ($method) => ['method' => $method, 'path' => '/*'], $methods);
        $credentials = $this->api->requestCredentials($rights, route('login.redirect', ['endpoint' => $this->endpoint]));
        $this->consumerKey = $credentials['consumerKey'];
        return $credentials['validationUrl'];
    }

    public static function checkEndpoint(String $endpoint, $abort = true)
    {
        $error = null;
        if(!config('ovh.'.$endpoint)) {
            $error = 'not found';
        } elseif(!config('ovh.'.$endpoint.'.application_key')) {
            $error = 'application key not found';
        } elseif(!config('ovh.'.$endpoint.'.application_secret')) {
            $error = 'application secret not found';
        }
        if($error && $abort) {
            abort(404, 'Endpoint '.$endpoint.' '.$error);
        }
        return !$error;
    }

    public function get($path, $content = null, $headers = null)
    {
        return $this->api->get($path, $content, $headers);
    }

    public function put($path, $content = null, $headers = null)
    {
        return $this->api->put($path, $content, $headers);
    }

    public function post($path, $content = null, $headers = null)
    {
        return $this->api->post($path, $content, $headers);
    }

    public function delete($path, $content = null, $headers = null)
    {
        return $this->api->delete($path, $content, $headers);
    }
}
