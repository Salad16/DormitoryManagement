<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->string('room_number', 20);
            $table->unsignedSmallInteger('floor')->default(1);
            $table->string('type', 20)->default('double');       // single|double|quad|bunk
            $table->unsignedSmallInteger('capacity');            // beds
            $table->unsignedSmallInteger('occupants')->default(0); // only changed via RoomCapacity
            $table->decimal('monthly_rate', 10, 2);
            $table->string('status', 20)->default('available');   // available|maintenance
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['building_id', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
