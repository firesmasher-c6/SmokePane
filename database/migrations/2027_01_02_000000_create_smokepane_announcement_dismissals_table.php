<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('smokepane_announcement_dismissals')) {
            Schema::create('smokepane_announcement_dismissals', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
                $table->string('announcement', 40);
                $table->unsignedBigInteger('until')->nullable();
                $table->primary(['user_id', 'announcement']);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smokepane_announcement_dismissals');
    }
};
