<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_attendances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The calendar day in the attendance timezone, not UTC, so a
            // morning check-in in India never lands on the previous date.
            $table->date('work_date');

            $table->timestamp('check_in_at');
            $table->timestamp('check_out_at')->nullable();

            $table->timestamps();

            // One attendance row per employee per day. Also stops a double tap
            // on "Check in" from creating two rows.
            $table->unique(['user_id', 'work_date']);
            $table->index('work_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_attendances');
    }
};
