
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();

            // Unique identifier, e.g. inventory.create
            $table->string('name', 150)->unique();

            // Human-readable permission name
            $table->string('display_name');

            // Grouping, e.g. Inventory, Maintenance, Users
            $table->string('group_name', 100);

            $table->text('description')->nullable();

            $table->timestamps();

            $table->index('group_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
