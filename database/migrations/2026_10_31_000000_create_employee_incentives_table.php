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
        // One row per incentive. An incentive carries no amount or reason —
        // only how many an employee has matters — but a row each keeps who
        // added it and when.
        Schema::create('employee_incentives', function (Blueprint $table) {
            $table->id();

            // The employee given the incentive.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The admin who added it. Kept as null if that account is deleted,
            // so the incentive itself survives.
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_incentives');
    }
};
