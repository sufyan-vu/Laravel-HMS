<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_updates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('maintenance_request_id')
                ->constrained('maintenance_requests')
                ->cascadeOnDelete();

            $table->foreignId('maintenance_assignment_id')
                ->nullable()
                ->constrained('maintenance_assignments')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Examples: complaint_submitted, assigned, acknowledged,
            // work_started, work_completed, verification_rejected.
            $table->string('event_type', 60);

            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40)->nullable();

            $table->text('remarks')->nullable();

            // Inspection findings, action taken, materials used, etc.
            $table->text('action_taken')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['maintenance_request_id', 'created_at']);
            $table->index('event_type');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_updates');
    }
};