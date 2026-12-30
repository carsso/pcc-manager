<?php

namespace App;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\Cache;

/**
 * OVHcloud API client, authenticated with an application key and the consumer key of the user
 */
class OvhApi
{
    private const TIME_DELTA_TTL = 600;

    private String $endpoint;
    private ?String $consumerKey;
    private Client $client;

    public function __construct(String $endpoint, ?String $consumerKey = null)
    {
        OvhApi::checkEndpoint($endpoint);
        $this->endpoint = $endpoint;
        $this->consumerKey = $consumerKey;
        $this->client = app(Client::class, ['config' => ['timeout' => 30, 'connect_timeout' => 5]]);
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
        $credentials = $this->send('POST', '/auth/credential', [
            'accessRules' => array_map(fn ($method) => ['method' => $method, 'path' => '/*'], $methods),
            'redirection' => route('login.redirect', ['endpoint' => $this->endpoint]),
        ]);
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

    public function get(String $path, array $headers = [])
    {
        return $this->request('GET', $path, null, $headers);
    }

    /**
     * Sends a signed request, returns the decoded response
     */
    public function request(String $method, String $path, ?array $content = null, array $headers = [])
    {
        try {
            return $this->send($method, $path, $content, $headers, true);
        } catch (ClientException $exception) {
            $error = json_decode((string) $exception->getResponse()->getBody(), true);
            if(($error['errorCode'] ?? null) !== 'QUERY_TIME_OUT') {
                throw $exception;
            }
            // Refused because of its timestamp, one of the clocks has changed
            Cache::forget($this->timeDeltaKey());
            return $this->send($method, $path, $content, $headers, true);
        }
    }

    private function send(String $method, String $path, ?array $content = null, array $headers = [], bool $signed = false)
    {
        $body = $content === null ? '' : json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $request = new Request($method, $this->url($path), $headers + [
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Ovh-Application' => config('ovh.'.$this->endpoint.'.application_key'),
        ], $body);

        if($signed) {
            $timestamp = (string) (now()->timestamp + $this->timeDelta());
            // The signature must cover the URL really sent, once encoded by the request
            $signature = sha1(implode('+', [
                config('ovh.'.$this->endpoint.'.application_secret'),
                $this->consumerKey,
                $method,
                $request->getUri(),
                $body,
                $timestamp,
            ]));
            $request = $request
                ->withHeader('X-Ovh-Consumer', (string) $this->consumerKey)
                ->withHeader('X-Ovh-Timestamp', $timestamp)
                ->withHeader('X-Ovh-Signature', '$1$'.$signature);
        }

        $response = (string) $this->client->send($request)->getBody();
        return $response === '' ? null : json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    }

    private function url(String $path)
    {
        // Paths without version are the ones of the v1, also known as 1.0
        return config('ovh.'.$this->endpoint.'.api_url').(preg_match('/^\/v\d/', $path) ? '' : '/1.0').$path;
    }

    /**
     * Seconds between our clock and the API one
     */
    private function timeDelta(): int
    {
        return Cache::remember(
            $this->timeDeltaKey(),
            self::TIME_DELTA_TTL,
            fn () => (int) $this->send('GET', '/auth/time') - now()->timestamp
        );
    }

    private function timeDeltaKey()
    {
        return 'ovh_time_delta_'.$this->endpoint;
    }
}
