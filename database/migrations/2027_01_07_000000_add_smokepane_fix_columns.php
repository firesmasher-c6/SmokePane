<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('smokepane_splits', 'shortfall')) {
            // Allocation limit the split holds that never came out of the main server's limit.
            Schema::table('smokepane_splits', fn (Blueprint $table) => $table->unsignedInteger('shortfall')->default(0));
        }
        if (!Schema::hasColumn('smokepane_wipes', 'user_id')) {
            Schema::table('smokepane_wipes', fn (Blueprint $table) => $table->unsignedInteger('user_id')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('smokepane_splits', 'shortfall')) {
            Schema::table('smokepane_splits', fn (Blueprint $table) => $table->dropColumn('shortfall'));
        }
        if (Schema::hasColumn('smokepane_wipes', 'user_id')) {
            Schema::table('smokepane_wipes', fn (Blueprint $table) => $table->dropColumn('user_id'));
        }
    }
};
