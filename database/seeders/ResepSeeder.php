<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use League\Csv\Reader;

class ResepSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = database_path('seeders/data/recipes.csv');

        $csv = Reader::createFromPath($csvPath, 'r');
        $csv->setHeaderOffset(0);

        $records = $csv->getRecords();

        $batch = [];
        $count = 0;
        $limit = 1000; // ambil 1000 baris pertama aja, biar ringan

        foreach ($records as $record) {
            if ($count >= $limit) {
                break;
            }

            $batch[] = [
                'title' => $record['Title'] ?? '-',
                'ingredients' => $record['Ingredients'] ?? '-',
                'steps' => $record['Steps'] ?? '-',
                'loves' => is_numeric($record['Loves']) ? (int) $record['Loves'] : 0,
                'url' => $record['URL'] ?? null,
                'category' => $record['Category'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $count++;

            // insert per 100 baris biar efisien
            if (count($batch) >= 100) {
                DB::table('reseps')->insert($batch);
                $batch = [];
            }
        }

        // insert sisa baris yang belum ke-insert
        if (!empty($batch)) {
            DB::table('reseps')->insert($batch);
        }

        $this->command->info("Berhasil import {$count} resep ke database.");
    }
}