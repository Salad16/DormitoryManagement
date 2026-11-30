<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('monthly_rate', 10, 2);   // snapshot of the agreed rate
            $table->decimal('deposit', 10, 2)->default(0);
            $table->string('status', 20)->default('pending'); // LeaseStatus
            $table->timestamp('moved_in_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('termination_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};
