<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();

            $table->string('reference_number', 30)->unique();

            $table->string('title');
            $table->text('description');

            $table->string('issue_type', 50);
            $table->string('priority', 20)->default('normal');

            $table->string('status', 40)->default('submitted');

            // Optional link to a registered individual asset.
            $table->foreignId('individual_asset_id')
                ->nullable()
                ->constrained('individual_assets')
                ->restrictOnDelete();

            // Physical location where the problem exists.
            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();

            // Department reporting the complaint.
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('reported_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('submitted_at');

            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('closure_remarks')->nullable();

            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index(['department_id', 'status']);
            $table->index(['location_id', 'status']);
            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_requests');
    }
};