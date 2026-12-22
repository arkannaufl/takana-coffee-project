<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_usages', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->date('usage_date');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'usage_date']);
        });

        Schema::create('stock_usage_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_usage_id')->constrained('stock_usages')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_usage_items');
        Schema::dropIfExists('stock_usages');
    }
};
