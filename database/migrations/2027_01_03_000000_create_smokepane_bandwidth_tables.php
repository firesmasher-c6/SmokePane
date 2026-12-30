<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_bandwidth')) {
            Schema::create('smokepane_bandwidth', function (Blueprint $table) {
                $table->unsignedInteger('server_id');
                $table->unsignedInteger('hour');
                $table->unsignedBigInteger('rx')->default(0);
                $table->unsignedBigInteger('tx')->default(0);
                $table->primary(['server_id', 'hour']);
                $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            });
        }
        if (!Schema::hasTable('smokepane_bandwidth_counters')) {
            Schema::create('smokepane_bandwidth_counters', function (Blueprint $table) {
                $table->unsignedInteger('server_id')->primary();
                $table->unsignedBigInteger('rx');
                $table->unsignedBigInteger('tx');
                $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_bandwidth');
        Schema::dropIfExists('smokepane_bandwidth_counters');
    }
};
