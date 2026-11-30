<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('individual_asset_id')
                ->constrained('individual_assets')
                ->restrictOnDelete();

            // Initial assignment or subsequent transfer.
            $table->string('movement_type', 30)->default('transfer');

            // Previous assignment.
            $table->foreignId('from_location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();

            $table->foreignId('from_department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            // New assignment.
            $table->foreignId('to_location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete();

            $table->foreignId('to_department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('moved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('moved_at');

            $table->string('reason', 100)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['individual_asset_id', 'moved_at']);
            $table->index('movement_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
