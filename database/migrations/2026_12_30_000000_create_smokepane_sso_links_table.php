<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_sso_links')) {
            Schema::create('smokepane_sso_links', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id');
                $table->string('provider', 20);
                $table->string('subject', 191);
                $table->string('label', 191);
                $table->unique(['provider', 'subject']);
                $table->unique(['user_id', 'provider']);
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_sso_links');
    }
};
