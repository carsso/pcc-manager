<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class VrackController extends Controller
{
    public function index(Request $request)
    {
        $vrackNames = $this->ovhGet($request, '/v1/vrack');
        sort($vrackNames);
        return view('vrack.index', compact('vrackNames'));
    }
}
