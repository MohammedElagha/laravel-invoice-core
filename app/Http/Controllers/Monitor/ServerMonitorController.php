<?php

namespace App\Http\Controllers\Monitor;

use App\Http\Controllers\Controller;
use App\Services\ServerStats;
use Illuminate\Http\JsonResponse;

class ServerMonitorController extends Controller
{
    public function index()
    {
        return view('monitor.server');
    }

    public function data(ServerStats $stats): JsonResponse
    {
        return response()->json($stats->snapshot());
    }
}
