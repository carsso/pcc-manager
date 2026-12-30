<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\OvhApi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Exception\TransferException;

class OvhApiController extends Controller
{
    // Forwarded as-is to the OVHcloud API, mainly to fetch expanded object lists (X-Pagination-Mode: CachedObjectList-Pages)
    private const PAGINATION_HEADERS = [
        'X-Pagination-Mode',
        'X-Pagination-Number',
        'X-Pagination-Size',
        'X-Pagination-Sort',
        'X-Pagination-Sort-Order',
    ];

    public function loginReadOnly(String $endpoint)
    {
        return $this->login($endpoint, 'read-only');
    }

    public function login(String $endpoint, String $rightsType = 'read-write')
    {
        $ovhApi = new OvhApi($endpoint);
        $loginUrl = $ovhApi->prepareLogin($rightsType == 'read-only' ? true : false);
        session(['state' => $ovhApi->getToken()]);
        return redirect($loginUrl);
    }

    /**
     * Return from OVHcloud, once the user has validated (or not) the consumer key requested by login()
     */
    public function redirect(String $endpoint)
    {
        if(!$consumerKey = session('state')) {
            return redirect()->route('pcc');
        }
        try {
            return $this->tryLogin($endpoint, ['token' => $consumerKey, 'throw' => true]);
        } catch (ResponseException $e) {
            $json = json_decode((string) $e->getResponse()->getBody(), true);
            $errorCode = isset($json['errorCode']) ? ' ('.$json['errorCode'].')' : '';
            $error = isset($json['message']) ? $json['message'].$errorCode : $e->getMessage();
            return redirect()->route('home')->withFlashError('A login error has occured : '.$error)->withInput();
        }
    }

    public function token(String $endpoint, String $token)
    {
        return $this->tryLogin($endpoint, ['token' => $token]);
    }

    private function tryLogin(String $endpoint, array $credentials)
    {
        OvhApi::checkEndpoint($endpoint);

        session()->invalidate();
        session()->regenerateToken();
        
        if (Auth::attempt($credentials + ['endpoint' => $endpoint])) {
            return redirect()->route('pcc');
        }

        return $this->redirectWithErrror('home', 'Invalid credentials');
    }

    public function logout(Request $request)
    {
        Cache::put('session_kill_'.session()->getId(), true, 7*24*3600);

        session()->invalidate();
        session()->regenerateToken();
        Auth::guard()->logout();

        return redirect()->route('home');
    }

    public function request(Request $request, ?string $uri = '/')
    {
        if($request->getMethod() === 'OPTIONS') {
            return response(['message' => 'OPTIONS request is always allowed'], 200);
        }

        $headers = [];
        foreach (self::PAGINATION_HEADERS as $header) {
            if($value = $request->header($header)) {
                $headers[$header] = $value;
            }
        }

        if(!empty($query = http_build_query($request->query()))) {
            $uri .= '?'.$query;
        }

        $content = null;
        $rawJson = $request->getContent();
        if($rawJson) {
            // Unquoted keys are accepted too
            $content = json_decode($rawJson, true) ?? json_decode(preg_replace('/(\w+):/i', '"\1":', $rawJson), true);
            if(!is_array($content)) {
                return response(['message' => 'Invalid JSON body'], 400);
            }
        }

        $method = $request->getMethod();

        $ovhApi = $request->user()->ovhApi;
        try {
            $result = $ovhApi->request($method, $uri, $content, $headers);
            return response($result, 200);
        } catch (ResponseException $exception) {
            $this->forgetRejectedToken($exception);
            $response = $exception->getResponse();
            $contentType = $response->getHeader('Content-Type');
            return response((string) $response->getBody(), $response->getStatusCode(), ['Content-Type' => $contentType]);
        } catch (TransferException $exception) {
            return response(['message' => $exception->getMessage()], 500);
        }
    }
}
