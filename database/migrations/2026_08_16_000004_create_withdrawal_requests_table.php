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
        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->unsignedBigInteger('amount_paise');

            // Captured on the form rather than read from the user record: the
            // payout must go to the details as they were when it was approved,
            // even if the customer edits their profile afterwards.
            $table->string('name');
            $table->string('email');
            $table->string('mobile_number', 20);
            $table->string('upi_id');

            $table->string('status', 20)->default('pending');
            $table->string('admin_note')->nullable();

            // The bank/UPI reference of the transfer the admin actually made.
            $table->string('payment_reference')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawal_requests');
    }
};
