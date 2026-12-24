<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit'); // ItemUnit enum values
            $table->decimal('package_qty', 12, 3)->unsigned();
            $table->decimal('package_price', 15, 2)->unsigned();
            $table->decimal('unit_price', 15, 2)->unsigned()->default(0);
            $table->decimal('min_stock', 12, 3)->unsigned()->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
