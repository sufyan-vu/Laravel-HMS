<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('maintenance_request_id')
                ->constrained('maintenance_requests')
                ->cascadeOnDelete();

            // Team/department responsible for the work.
            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            // Assigned technician or responsible person.
            $table->foreignId('assigned_to')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('assigned_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('assigned_at');

            $table->timestamp('deadline_at')->nullable();

            $table->timestamp('acknowledged_at')->nullable();

            $table->text('assignment_remarks')->nullable();

            // Set when this assignment is replaced or released.
            $table->timestamp('released_at')->nullable();

            $table->string('release_reason')->nullable();

            $table->timestamps();

            $table->index(['maintenance_request_id', 'released_at']);
            $table->index(['assigned_to', 'released_at']);
            $table->index('deadline_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_assignments');
    }
};