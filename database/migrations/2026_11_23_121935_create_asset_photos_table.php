<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_photos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('individual_asset_id')
                ->constrained('individual_assets')
                ->cascadeOnDelete();

            $table->string('photo_path');
            $table->string('caption')->nullable();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('individual_asset_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_photos');
    }
};
