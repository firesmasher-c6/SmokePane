<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_subdomain_limits')) {
            Schema::create('smokepane_subdomain_limits', function (Blueprint $table) {
                $table->unsignedInteger('server_id')->primary();
                $table->unsignedInteger('slots');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_subdomain_limits');
    }
};
