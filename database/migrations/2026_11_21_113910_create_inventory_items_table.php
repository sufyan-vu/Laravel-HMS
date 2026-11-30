<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('item_categories')
                ->restrictOnDelete();

            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();

            // consumable or non_consumable
            $table->string('item_type', 30);

            // individual or bulk
            $table->string('tracking_method', 30);

            $table->string('unit_of_measure', 50)
                ->default('piece');

            $table->decimal('minimum_stock_level', 14, 3)
                ->nullable();

            $table->string('manufacturer')->nullable();
            $table->string('model_number')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index('category_id');
            $table->index('item_type');
            $table->index('tracking_method');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};