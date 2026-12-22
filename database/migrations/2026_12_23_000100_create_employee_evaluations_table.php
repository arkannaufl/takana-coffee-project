<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            $table->string('period', 7);
            $table->json('scores');
            $table->decimal('total_score', 4, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['evaluator_id', 'subject_id', 'period'], 'employee_evaluations_unique');
            $table->index(['subject_id', 'period']);
            $table->index(['period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_evaluations');
    }
};
