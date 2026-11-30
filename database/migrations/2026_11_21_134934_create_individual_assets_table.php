<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('individual_assets', function (Blueprint $table) {
            $table->id();

            // The catalogue item this physical asset belongs to.
            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            // Generated automatically after the asset receives its database ID.
            $table->string('barcode', 30)->nullable()->unique();

            // Manufacturer's serial number, if available.
            $table->string('serial_number', 150)->nullable();

            // Current physical assignment.
            $table->foreignId('location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            // Physical condition of the asset.
            $table->string('condition', 30)->default('good');

            // Operational/lifecycle status.
            $table->string('status', 30)->default('active');

            $table->date('purchase_date')->nullable();
            $table->date('warranty_expiry')->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('registered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('inventory_item_id');
            $table->index('location_id');
            $table->index('department_id');
            $table->index('condition');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('individual_assets');
    }
};
