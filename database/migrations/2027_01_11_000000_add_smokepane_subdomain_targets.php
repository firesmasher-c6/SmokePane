<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('smokepane_subdomains', 'target')) {
            Schema::table('smokepane_subdomains', function (Blueprint $table) {
                $table->unsignedInteger('allocation_id')->nullable();
                $table->string('target', 191)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('smokepane_subdomains', 'target')) {
            Schema::table('smokepane_subdomains', function (Blueprint $table) {
                $table->dropColumn(['allocation_id', 'target']);
            });
        }
    }
};
