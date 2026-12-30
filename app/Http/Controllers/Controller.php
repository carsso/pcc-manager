<?php

namespace App\Http\Controllers;

use App\OvhApiUserProvider;
use Exception;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Str;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * GET on the OVHcloud API for a page, API errors being turned into the matching error page
     */
    protected function ovhGet(Request $request, string $path)
    {
        try {
            return $request->user()->ovhApi->get($path);
        } catch (RequestException $exception) {
            if ($this->forgetRejectedToken($exception)) {
                throw new HttpResponseException(redirect()->to($request->fullUrl()));
            }
            $response = $exception->getResponse();
            if ($response?->getStatusCode() === 404) {
                abort(404);
            }
            if ($response?->getStatusCode() === 460) {
                abort(403, json_decode($response->getBody(), true)['message'] ?? '');
            }
            throw $exception;
        }
    }

    /**
     * Forces a new token check on next request when the API says the token isn't valid anymore
     */
    protected function forgetRejectedToken(RequestException $exception): bool
    {
        $response = $exception->getResponse();
        $errorCode = json_decode((string) $response?->getBody(), true)['errorCode'] ?? null;
        if ($response?->getStatusCode() !== 401 && !in_array($errorCode, ['INVALID_CREDENTIAL', 'NOT_CREDENTIAL'])) {
            return false;
        }
        // A token checked a few seconds ago is valid: redirecting again would loop
        $recentlyVerified = (session(OvhApiUserProvider::VERIFIED_KEY)['at'] ?? 0) > time() - 5;
        session()->forget(OvhApiUserProvider::VERIFIED_KEY);
        return !$recentlyVerified;
    }

    /**
     * @param string $message
     * @param \Exception|null $e
     * @param string $sessionBag
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function backWithError(string $message, ?Exception $e = null, $sessionBag = 'flash')
    {
        $withError = 'with' . Str::studly($sessionBag) . 'Error';
        $withErrorException = $withError . 'Exception';

        $response = back()->$withError($message)
                          ->withInput();
        if ($e) {
            $response = $response->$withErrorException($e->getMessage());
        }

        return $response;
    }

    /**
     * @param string $message
     * @param string $sessionBag
     * @param RedirectResponse $redirectResponse
     *
     * @return RedirectResponse
     */
    protected function backWithSuccess(string $message, $sessionBag = 'flash', RedirectResponse $redirectResponse = null)
    {
        $withSuccess = 'with' . Str::studly($sessionBag) . 'Success';

        $redirect = $redirectResponse ?? back();

        return $redirect->$withSuccess($message);
    }

    /**
     * @param string $route
     * @param string $message
     * @param \Exception|null $e
     * @param string $sessionBag
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function redirectWithErrror(string $route, string $message, ?Exception $e = null, $sessionBag = 'flash')
    {
        $withError = 'with' . Str::studly($sessionBag) . 'Error';
        $withErrorException = $withError . 'Exception';

        $response = redirect()->route($route)->$withError($message)
                          ->withInput();
        if ($e) {
            $response = $response->$withErrorException($e->getMessage());
        }

        return $response;
    }

    /**
     * @param string $message
     * @param \Illuminate\Http\RedirectResponse $redirectResponse
     * @param string $sessionBag
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function redirectWithSuccess(string $message, RedirectResponse $redirectResponse, $sessionBag = 'flash')
    {
        $withSuccess = 'with' . Str::studly($sessionBag) . 'Success';

        return $redirectResponse->$withSuccess($message);
    }
}
