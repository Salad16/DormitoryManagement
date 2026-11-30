<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->date('birthdate')->nullable();
            $table->text('address')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->date('birthdate')->nullable();
            $table->string('employee_id')->nullable()->unique();
            $table->text('address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['employee_id']);
            $table->dropColumn(['birthdate', 'employee_id', 'address']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['birthdate', 'address']);
        });
    }
};
