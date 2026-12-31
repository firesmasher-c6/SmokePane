<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_wipes')) {
            Schema::create('smokepane_wipes', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('server_id')->index();
                $table->string('name', 60);
                $table->string('frequency', 10);
                $table->unsignedBigInteger('next_run_at')->nullable();
                $table->text('actions');
                $table->boolean('enabled')->default(true);
                $table->string('step', 10)->nullable();
                $table->unsignedBigInteger('step_at')->nullable();
                $table->unsignedBigInteger('backup_id')->nullable();
                $table->unsignedBigInteger('last_run_at')->nullable();
                $table->string('last_status', 190)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_wipes');
    }
};
