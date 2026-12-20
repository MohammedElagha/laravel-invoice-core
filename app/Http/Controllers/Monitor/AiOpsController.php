<?php

namespace App\Http\Controllers\Monitor;

use App\Http\Controllers\Controller;
use App\Services\AiOpsReport;
use Illuminate\Http\JsonResponse;

class AiOpsController extends Controller
{
    public function index()
    {
        return view('monitor.aiops');
    }

    public function data(AiOpsReport $report): JsonResponse
    {
        return response()->json($report->build());
    }
}
