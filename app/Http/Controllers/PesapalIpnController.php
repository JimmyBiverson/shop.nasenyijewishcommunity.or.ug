<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PesapalIpnController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 503,
            'message' => 'Store order payment processing is not enabled.',
        ], 503);
    }
}
