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
        Schema::create('performance_warnings', function (Blueprint $table) {
            $table->id();

            // The employee being warned.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The admin who issued it. Kept as null if that account is deleted,
            // so the warning itself survives.
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();

            $table->text('reason');

            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_warnings');
    }
};
