<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['menunggu', 'disetujui_sebagian', 'disetujui', 'ditolak', 'diterima', 'dibatalkan'])
                ->default('menunggu');
            $table->decimal('total_requested', 15, 2)->default(0);
            $table->decimal('total_approved', 15, 2)->default(0);
            $table->date('needed_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
            $table->index(['branch_id', 'status']);
        });

        Schema::create('purchase_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty_requested', 12, 3);
            $table->decimal('qty_approved', 12, 3)->default(0);
            $table->decimal('qty_received', 12, 3)->nullable();
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
