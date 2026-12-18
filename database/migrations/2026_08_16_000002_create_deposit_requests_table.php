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
        Schema::create('deposit_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What the customer says they sent...
            $table->unsignedBigInteger('amount_paise');
            // ...and what the admin actually saw land. Null until approved.
            $table->unsignedBigInteger('credited_paise')->nullable();

            // The UPI transaction / UTR reference, unique so the same payment
            // cannot be claimed twice even if the first claim was rejected.
            $table->string('reference', 60)->unique();

            $table->string('payer_name')->nullable();
            $table->string('payer_upi_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('screenshot_path')->nullable();

            // Which QR the customer says they scanned.
            $table->foreignId('payment_qr_code_id')->nullable()->constrained()->nullOnDelete();

            $table->string('status', 20)->default('pending');
            $table->string('admin_note')->nullable();

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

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
        Schema::dropIfExists('deposit_requests');
    }
};
