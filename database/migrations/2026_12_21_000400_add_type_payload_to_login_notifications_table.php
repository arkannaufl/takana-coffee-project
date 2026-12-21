<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_notifications', function (Blueprint $table) {
            $table->string('type', 50)->nullable()->after('role');
            $table->json('payload')->nullable()->after('type');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::table('login_notifications', function (Blueprint $table) {
            $table->dropColumn(['type', 'payload']);
            $table->dropIndex(['user_id', 'read_at']);
        });
    }
};
