<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('shift_schedule_id')->nullable()->constrained('shift_schedules')->nullOnDelete();
            $table->date('work_date');
            $table->dateTime('check_in_at')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->decimal('check_in_distance_m', 10, 2)->nullable();
            $table->foreignId('check_in_attachment_id')->nullable()->constrained('attachments')->nullOnDelete();
            $table->text('check_in_reason')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->decimal('check_out_distance_m', 10, 2)->nullable();
            $table->foreignId('check_out_attachment_id')->nullable()->constrained('attachments')->nullOnDelete();
            $table->text('check_out_reason')->nullable();
            $table->enum('status', ['hadir', 'terlambat', 'pulang_cepat', 'alpha', 'izin', 'cuti', 'sakit'])->default('hadir');
            $table->boolean('is_auto_checkout')->default(false);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_minutes')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'work_date'], 'attendance_user_date_unique');
            $table->index(['branch_id', 'work_date']);
            $table->index(['status', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
