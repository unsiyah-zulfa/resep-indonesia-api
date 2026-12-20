<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 36)->index();
            $table->string('method', 10);                      // GET, POST, ...
            $table->string('route')->nullable();               // /api/resep/{id}
            $table->string('path');                            // /api/resep/15
            $table->unsignedSmallInteger('status_code')->index(); // ERRORS
            $table->float('duration_ms');                      // LATENCY
            $table->unsignedInteger('memory_peak_kb');         // SATURATION
            $table->unsignedSmallInteger('db_query_count')->default(0); // SATURATION
            $table->float('db_time_ms')->default(0);           // SATURATION
            $table->float('cpu_load')->nullable();             // SATURATION
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent()->index(); // TRAFFIC (per waktu)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_metrics');
    }
};