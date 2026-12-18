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
        Schema::create('payment_qr_codes', function (Blueprint $table) {
            $table->id();

            // Path on the "public" disk. Uploads are kept rather than
            // overwritten, so an old deposit still shows the QR it was paid to.
            $table->string('path');
            $table->string('original_name')->nullable();

            $table->string('label')->nullable();
            $table->string('upi_id')->nullable();

            // Exactly one row is active at a time; activating one deactivates
            // the rest (see PaymentQrCode::activate).
            $table->boolean('is_active')->default(false)->index();

            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_qr_codes');
    }
};
