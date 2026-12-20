<?php

namespace App\Services;

use App\Models\ApiMetric;
use Illuminate\Support\Collection;

class MetricsService
{
    public function summary(int $minutes): array
    {
        $rows = ApiMetric::where('created_at', '>=', now()->subMinutes($minutes))
            ->orderBy('created_at')
            ->get();

        $total  = $rows->count();
        $client = $rows->whereBetween('status_code', [400, 499])->count();
        $server = $rows->where('status_code', '>=', 500)->count();

        // Traffic per menit (hanya menit yang ada request-nya)
        $perMinute = $rows->countBy(fn ($r) => $r->created_at->format('Y-m-d H:i'));
        $activeMinutes = $perMinute->count();

        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;

        return [
            'window_minutes' => $minutes,

            'thresholds' => [
                'warn_latency_ms'    => 300,                                        // > ini = waspada
                'slow_request_ms'    => (int) config('monitoring.slow_request_ms'),  // > ini = lambat
                'error_rate_percent' => (float) config('monitoring.error_rate_threshold'),
            ],

            // LATENCY
            'latency' => [
                'avg_ms' => round((float) $rows->avg('duration_ms'), 2),
                'p95_ms' => $this->percentile($rows->pluck('duration_ms')->sort()->values()->all(), 95),
                'max_ms' => round((float) $rows->max('duration_ms'), 2),
            ],

            // TRAFFIC
            'traffic' => [
                'total_requests'        => $total,
                'active_minutes'        => $activeMinutes,
                'avg_per_active_minute' => $activeMinutes ? round($total / $activeMinutes, 1) : 0,
                'peak_per_minute'       => (int) ($perMinute->max() ?? 0),
            ],

            // ERRORS
            'errors' => [
                'client_4xx'                => $client,
                'server_5xx'                => $server,
                'client_error_rate_percent' => $this->pct($client, $total),
                'server_error_rate_percent' => $this->pct($server, $total),
            ],

            // SATURATION
            'saturation' => [
                'avg_memory_mb'       => round((float) $rows->avg('memory_peak_kb') / 1024, 2),
                'max_memory_mb'       => round((float) $rows->max('memory_peak_kb') / 1024, 2),
                'php_memory_limit_mb' => $this->memoryLimitMb(),
                'avg_db_queries'      => round((float) $rows->avg('db_query_count'), 2),
                'avg_db_time_ms'      => round((float) $rows->avg('db_time_ms'), 2),
                'cpu_load'            => $load ? round($load[0], 2) : null,   // null di Windows
                'disk_free_percent'   => $this->diskFreePercent(),
            ],

            'endpoints'       => $this->endpointStats($rows),
            'timeline'        => $this->timeline($rows, $minutes),

            // LOG: 15 request terakhir
            'recent_requests' => $rows->sortByDesc('id')->take(15)
                ->map(fn ($r) => [
                    'time'          => $r->created_at->format('H:i:s'),
                    'method'        => $r->method,
                    'path'          => $r->path,
                    'status_code'   => $r->status_code,
                    'duration_ms'   => $r->duration_ms,
                    'error_message' => $r->error_message,
                    'request_id'    => $r->request_id,
                ])->values(),
        ];
    }

    private function endpointStats(Collection $rows): Collection
    {
        return $rows->groupBy(fn ($r) => $r->method . ' ' . $r->route)
            ->map(function (Collection $g) {
                $first = $g->first();
                $count = $g->count();
                $server = $g->where('status_code', '>=', 500)->count();

                return [
                    'method'             => $first->method,
                    'route'              => $first->route,
                    'requests'           => $count,
                    'avg_ms'             => round((float) $g->avg('duration_ms'), 2),
                    'p95_ms'             => $this->percentile($g->pluck('duration_ms')->sort()->values()->all(), 95),
                    'errors_4xx'         => $g->whereBetween('status_code', [400, 499])->count(),
                    'errors_5xx'         => $server,
                    'error_rate_percent' => $this->pct($server, $count),
                ];
            })
            ->values();
    }

    /** Data grafik & health strip. Periode tanpa request bernilai null. */
    private function timeline(Collection $rows, int $minutes): array
    {
        $size = $minutes <= 60 ? 1 : ($minutes <= 360 ? 5 : 30);
        $grouped = $rows->groupBy(fn ($r) => $this->bucketKey($r->created_at, $size));

        $points = [];
        for ($t = now()->subMinutes($minutes); $t <= now(); $t->addMinutes($size)) {
            $key = $this->bucketKey($t, $size);
            if (isset($points[$key])) {
                continue;
            }

            $g = $grouped->get($key, collect());
            $has = $g->isNotEmpty();

            $points[$key] = [
                'time'          => substr($key, 11),
                'requests'      => $g->count(),
                'errors_4xx'    => $g->whereBetween('status_code', [400, 499])->count(),
                'errors_5xx'    => $g->where('status_code', '>=', 500)->count(),
                'avg_ms'        => $has ? round((float) $g->avg('duration_ms'), 2) : null,
                'p95_ms'        => $has ? $this->percentile($g->pluck('duration_ms')->sort()->values()->all(), 95) : null,
                'avg_memory_mb' => $has ? round((float) $g->avg('memory_peak_kb') / 1024, 2) : null,
                'avg_db_ms'     => $has ? round((float) $g->avg('db_time_ms'), 2) : null,
            ];
        }

        return array_values($points);
    }

    private function bucketKey($time, int $size): string
    {
        $minute = intdiv((int) $time->format('i'), $size) * $size;

        return $time->format('Y-m-d H:') . str_pad((string) $minute, 2, '0', STR_PAD_LEFT);
    }

    /** p95 = 95% request lebih cepat dari nilai ini (metode nearest-rank) */
    private function percentile(array $sorted, float $p): float
    {
        if (empty($sorted)) {
            return 0;
        }
        $index = (int) ceil($p / 100 * count($sorted)) - 1;

        return round($sorted[max(0, $index)], 2);
    }

    private function pct(int $part, int $total): float
    {
        return $total ? round($part / $total * 100, 2) : 0;
    }

    private function memoryLimitMb(): ?float
    {
        $value = trim((string) ini_get('memory_limit'));
        if ($value === '' || $value === '-1') {
            return null;
        }

        $number = (float) $value;

        return match (strtolower(substr($value, -1))) {
            'g'     => $number * 1024,
            'm'     => $number,
            'k'     => round($number / 1024, 2),
            default => round($number / 1048576, 2),
        };
    }

    private function diskFreePercent(): ?float
    {
        $free = @disk_free_space(storage_path());
        $all  = @disk_total_space(storage_path());

        return ($free && $all) ? round($free / $all * 100, 1) : null;
    }
}