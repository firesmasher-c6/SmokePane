<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_env')) {
            Schema::create('smokepane_env', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('server_id');
                // Values belong to whoever set them, so changing a server's owner does not hand them over.
                $table->unsignedInteger('owner_id');
                $table->string('name', 64);
                $table->text('value');
                $table->unique(['server_id', 'owner_id', 'name']);
                $table->foreign('server_id')->references('id')->on('servers')->onDelete('cascade');
                $table->foreign('owner_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_env');
    }
};
