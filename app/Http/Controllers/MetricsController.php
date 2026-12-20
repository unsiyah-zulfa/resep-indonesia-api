<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Illuminate\Http\Request;

class MetricsController extends Controller
{
    public function __construct(private MetricsService $metrics)
    {
    }

    // GET /api/metrics?minutes=60
    public function index(Request $request)
    {
        $minutes = max(1, min((int) $request->query('minutes', 60), 1440)); // 1 menit s/d 24 jam

        return response()->json([
            'success' => true,
            'data' => $this->metrics->summary($minutes),
        ]);
    }

    // GET /monitoring
    public function dashboard()
    {
        return view('monitoring');
    }
}