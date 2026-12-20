<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->json('staff_menus')->nullable()->after('is_leader');
            $table->boolean('is_active')->default(true)->after('staff_menus');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('branch');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('division', ['keuangan', 'operasional', 'purchasing'])->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('division', ['Keuangan', 'Oprasional', 'Purchasing'])->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('branch', ['Rawamangun', 'Dago', 'Paskal'])->nullable()->after('employee_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn(['branch_id', 'staff_menus', 'is_active']);
        });
    }
};
