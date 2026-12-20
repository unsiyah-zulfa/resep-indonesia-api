<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SimulateTraffic extends Command
{
    protected $signature = 'monitoring:simulate
                            {--count=100 : Jumlah request yang dikirim}
                            {--url=http://127.0.0.1:8000 : Alamat aplikasi}';

    protected $description = 'Kirim traffic buatan ke API untuk menguji sistem monitoring';

    public function handle(): int
    {
        $base = rtrim($this->option('url'), '/') . '/api';
        $count = max(1, (int) $this->option('count'));

        $scenarios = [
            [30, 'GET',  '/resep', null],                       // 200
            [15, 'GET',  '/resep?cari=ayam', null],             // 200
            [10, 'GET',  '/resep?kategori=sapi', null],         // 200
            [15, 'GET',  '/resep/{random}', null],              // 200
            [5,  'GET',  '/resep/999999', null],                // 404
            [5,  'GET',  '/resep?min_loves=abc', null],         // 400
            [5,  'GET',  '/me', null],                          // 401 (tanpa token)
            [4,  'POST', '/login', ['email' => 'random@contoh.com', 'password' => 'gatauMauBilangApa']], // 401
            [3,  'POST', '/register', []],                      // 422 (validasi gagal)
            [5,  'GET',  '/demo/slow', null],                   // 200 tapi lambat
            [3,  'GET',  '/demo/error', null],                  // 500
        ];
        $totalWeight = array_sum(array_column($scenarios, 0));

        $statuses = [];
        $bar = $this->output->createProgressBar($count);

        for ($i = 0; $i < $count; $i++) {
            // Pilih skenario secara acak berdasarkan bobot
            $r = random_int(1, $totalWeight);
            foreach ($scenarios as $s) {
                if (($r -= $s[0]) <= 0) {
                    break;
                }
            }
            [, $method, $path, $body] = $s;
            $path = str_replace('{random}', (string) random_int(1, 1000), $path);

            try {
                $http = Http::acceptJson()->timeout(15);
                $res = $method === 'GET'
                    ? $http->get($base . $path)
                    : $http->post($base . $path, $body ?? []);

                $statuses[$res->status()] = ($statuses[$res->status()] ?? 0) + 1;
            } catch (ConnectionException) {
                $bar->clear();
                $this->error("Tidak bisa terhubung ke {$base}. Sudah jalankan `php artisan serve`?");
                return self::FAILURE;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        ksort($statuses);
        $this->table(['Status code', 'Jumlah'], collect($statuses)->map(fn ($n, $code) => [$code, $n])->values()->all());
        $this->info('Selesai! Buka /monitoring atau /api/metrics untuk melihat hasilnya.');

        return self::SUCCESS;
    }
}