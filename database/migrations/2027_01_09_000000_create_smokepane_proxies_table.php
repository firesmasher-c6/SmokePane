<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_proxies')) {
            Schema::create('smokepane_proxies', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('server_id')->index();
                $table->unsignedInteger('node_id');
                $table->string('domain', 190)->unique();
                $table->string('target', 100);
                $table->string('ssl', 20);
                $table->string('zone', 40)->nullable();
                $table->string('record', 40)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_proxies');
    }
};
