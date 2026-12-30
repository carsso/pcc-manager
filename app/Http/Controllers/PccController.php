<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Exception\ResponseException;

class PccController extends Controller
{
    public function index(Request $request)
    {
        $pccNames = $this->ovhGet($request, '/v1/dedicatedCloud');
        sort($pccNames);

        $debug = null;
        if (strtoupper(config('app.env')) != 'PRODUCTION') {
            $debug = ['currentCredential' => null, 'userinfo' => $this->ovhGet($request, '/v1/me')];
            try {
                $debug['currentCredential'] = $request->user()->ovhApi->get('/v1/auth/currentCredential');
            } catch (ResponseException $exception) {
                // Not available with every kind of token
            }
        }

        return view('pcc.index', compact('pccNames', 'debug'));
    }

    public function pcc(Request $request, String $pccName)
    {
        $this->ovhGet($request, '/v1/dedicatedCloud/'.$pccName);
        $this->ovhGet($request, '/v1/dedicatedCloud/'.$pccName.'/datacenter');
        return view('pcc.pcc', compact('pccName'));
    }

    public function datacenter(Request $request, String $pccName, String $datacenterId)
    {
        $this->ovhGet($request, '/v1/dedicatedCloud/'.$pccName.'/datacenter/'.$datacenterId);
        return view('pcc.datacenter', compact('pccName', 'datacenterId'));
    }
}
