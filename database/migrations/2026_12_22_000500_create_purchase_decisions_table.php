<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->enum('action', ['setuju', 'setuju_sebagian', 'tolak']);
            $table->decimal('amount_approved', 15, 2)->default(0);
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['purchase_request_id', 'created_at'], 'purchase_decisions_request_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_decisions');
    }
};
