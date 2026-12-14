<?php

namespace App\Http\Controllers;

use App\Services\AdSenseService;
use Illuminate\Http\Response;

class AdsTxtController extends Controller
{
    public function __invoke(AdSenseService $adsense): Response
    {
        return response($adsense->adsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
