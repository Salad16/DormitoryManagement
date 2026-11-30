<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('occupant_type', 20);              // student | teacher
            $table->string('id_number', 50);                  // student number or employee ID
            $table->string('affiliation', 150)->nullable();   // school / program or department
            $table->date('start_date');
            $table->date('end_date');
            $table->text('message')->nullable();              // note from the tenant
            $table->string('status', 20)->default('pending'); // ReservationStatus
            $table->string('decision_note')->nullable();      // staff note / rejection reason
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_requests');
    }
};
