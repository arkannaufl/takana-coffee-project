<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->foreignId('leave_request_id')->nullable()->after('shift_schedule_id')->constrained('leave_requests')->nullOnDelete();
            $table->unsignedTinyInteger('balance_days')->default(0)->after('status');
            $table->index(['user_id', 'leave_request_id']);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'leave_request_id']);
            $table->dropConstrainedForeignId('leave_request_id');
            $table->dropColumn('balance_days');
        });
    }
};
