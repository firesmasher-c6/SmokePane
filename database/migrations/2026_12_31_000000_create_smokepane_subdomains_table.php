<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_subdomains')) {
            Schema::create('smokepane_subdomains', function (Blueprint $table) {
                $table->increments('id');
                // No foreign key: the DNS records must be removed before a row goes.
                $table->unsignedInteger('server_id')->index();
                $table->string('name', 40);
                $table->string('domain', 191);
                $table->string('zone', 64);
                $table->text('records');
                $table->unsignedInteger('port');
                $table->unique(['name', 'domain']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_subdomains');
    }
};
