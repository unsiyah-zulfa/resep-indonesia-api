<?php

namespace App\Http\Middleware;

use App\Models\ApiMetric;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiMonitoring
{
    public function handle(Request $request, Closure $next): Response
    {
        
        if (! config('monitoring.enabled')
            || ! $request->is('api/*')
            || $request->is(...config('monitoring.exclude_paths', []))) {
            return $next($request);
        }

       
        $requestId = $request->header('X-Request-ID') ?: (string) Str::uuid();

        // pengukuran
        DB::flushQueryLog();
        DB::enableQueryLog();          // untuk menghitung query DB (saturation)
        memory_reset_peak_usage();     // untuk mengukur memori request ini saja
        $start = hrtime(true);         // timer presisi tinggi (nanodetik)

        $response = $next($request);   // <-- request diproses controller di sini

        $durationMs = (hrtime(true) - $start) / 1e6;
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $exception = property_exists($response, 'exception') ? $response->exception : null;
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;

        
        $request->attributes->set('monitoring_data', [
            'request_id'     => $requestId,
            'method'         => $request->method(),
            'route'          => $request->route() ? '/' . ltrim($request->route()->uri(), '/') : 'unmatched',
            'path'           => '/' . ltrim($request->path(), '/'),
            'status_code'    => $response->getStatusCode(),
            'duration_ms'    => round($durationMs, 2),
            'memory_peak_kb' => (int) round(memory_get_peak_usage() / 1024),
            'db_query_count' => count($queries),
            'db_time_ms'     => round(array_sum(array_column($queries, 'time')), 2),
            'cpu_load'       => $load ? round($load[0], 2) : null,
            'user_id'        => $this->userId(),
            'ip'             => $request->ip(),
            'error_message'  => $this->errorMessage($response, $exception),
            'created_at'     => now(),
        ]);

        $response->headers->set('X-Request-ID', $requestId);
        $response->headers->set('X-Response-Time', round($durationMs, 2) . 'ms');

        return $response;
    }

    
    public function terminate(Request $request, Response $response): void
    {
        $data = $request->attributes->get('monitoring_data');
        if (! $data) {
            return;
        }

        try {
            $this->writeLog($request, $data);
            ApiMetric::create($data);
            $this->checkAlerts($data);
        } catch (Throwable $e) {
            // Monitoring tidak boleh membuat API ikut error
            Log::error('API monitoring gagal: ' . $e->getMessage());
        }
    }

    private function writeLog(Request $request, array $data): void
    {
        $status = $data['status_code'];
        $level = $status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info');

        Log::channel('api_monitoring')->{$level}('api_request', [
            ...Arr::except($data, ['created_at']),
            'user_agent' => Str::limit((string) $request->userAgent(), 150),
            'has_token'  => $request->bearerToken() !== null,   // token TIDAK dicatat
            'input'      => $this->mask($request->all()),
        ]);
    }

    private function checkAlerts(array $data): void
    {
        // Alert 1: request lambat
        if ($data['duration_ms'] > config('monitoring.slow_request_ms')) {
            Log::channel('api_monitoring')->warning('ALERT_SLOW_REQUEST', [
                'request_id'   => $data['request_id'],
                'route'        => $data['method'] . ' ' . $data['route'],
                'duration_ms'  => $data['duration_ms'],
                'threshold_ms' => config('monitoring.slow_request_ms'),
            ]);
        }

        // Alert 2: error rate 5xx tinggi (dicek maksimal sekali per menit)
        if (Cache::add('monitoring:error_rate_check', true, 60)) {
            $since = now()->subMinutes(5);
            $total = ApiMetric::where('created_at', '>=', $since)->count();
            $errors = ApiMetric::where('created_at', '>=', $since)->where('status_code', '>=', 500)->count();

            if ($total >= 10) {
                $rate = round($errors / $total * 100, 2);
                if ($rate > config('monitoring.error_rate_threshold')) {
                    Log::channel('api_monitoring')->critical('ALERT_HIGH_ERROR_RATE', [
                        'window'            => '5 menit',
                        'total_requests'    => $total,
                        'server_errors'     => $errors,
                        'error_rate_percent'=> $rate,
                        'threshold_percent' => config('monitoring.error_rate_threshold'),
                    ]);
                }
            }
        }
    }

    private function mask(array $data): array
    {
        $sensitive = config('monitoring.mask_fields', []);

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $sensitive, true)) {
                $data[$key] = '***';
            } elseif (is_array($value)) {
                $data[$key] = $this->mask($value);
            } elseif (is_string($value)) {
                $data[$key] = Str::limit($value, 100);   // potong teks panjang (misal 'steps')
            }
        }

        return $data;
    }

    /** Ambil pesan error: dari exception, atau dari field "message" di respons JSON */
    private function errorMessage(Response $response, ?Throwable $exception): ?string
    {
        if ($exception) {
            return Str::limit($exception->getMessage(), 250);
        }

        if ($response->getStatusCode() < 400) {
            return null;   // respons sukses tidak punya pesan error
        }

        $data = json_decode((string) $response->getContent(), true);

        return is_array($data) && isset($data['message'])
            ? Str::limit((string) $data['message'], 250)
            : null;
    }

    private function userId(): ?int
    {
        try {
            return Auth::guard('api')->id();
        } catch (Throwable) {
            return null;
        }
    }
}