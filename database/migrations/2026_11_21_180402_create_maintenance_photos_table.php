<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_photos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('maintenance_request_id')
                ->constrained('maintenance_requests')
                ->cascadeOnDelete();

            $table->foreignId('maintenance_update_id')
                ->nullable()
                ->constrained('maintenance_updates')
                ->nullOnDelete();

            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->restrictOnDelete();

            // before, inspection, completion, verification
            $table->string('photo_type', 30);

            $table->string('file_path');

            $table->string('original_filename')->nullable();

            $table->string('mime_type', 100)->nullable();

            $table->unsignedInteger('file_size')->nullable();

            $table->text('caption')->nullable();

            $table->timestamp('uploaded_at');

            $table->index(['maintenance_request_id', 'photo_type']);
            $table->index('uploaded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_photos');
    }
};