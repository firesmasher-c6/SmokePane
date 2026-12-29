<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_splits')) {
            Schema::create('smokepane_splits', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('parent_id')->index();
                $table->unsignedInteger('server_id')->unique();
                $table->foreign('parent_id')->references('id')->on('servers')->onDelete('cascade');
                $table->foreign('server_id')->references('id')->on('servers')->onDelete('cascade');
            });
        }
        if (!Schema::hasTable('smokepane_split_limits')) {
            Schema::create('smokepane_split_limits', function (Blueprint $table) {
                $table->unsignedInteger('server_id')->primary();
                $table->unsignedInteger('splits');
                $table->foreign('server_id')->references('id')->on('servers')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_split_limits');
        Schema::dropIfExists('smokepane_splits');
    }
};
