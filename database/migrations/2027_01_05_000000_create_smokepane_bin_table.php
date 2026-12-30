<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_bin')) {
            Schema::create('smokepane_bin', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('server_id')->index();
                $table->string('folder', 40);
                $table->mediumText('paths');
                $table->timestamp('created_at')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_bin');
    }
};
