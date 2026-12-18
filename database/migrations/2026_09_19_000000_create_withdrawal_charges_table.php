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
        Schema::create('withdrawal_charges', function (Blueprint $table) {
            $table->id();

            // One charge is one popup: "GST", "Platform fee". The customer is
            // walked through the active ones in sort_order before the payout
            // form is accepted.
            $table->string('title');
            $table->string('description')->nullable();
            $table->text('instructions')->nullable();

            // 'fixed' reads amount_paise, 'percent' reads percent and is worked
            // out against the amount being withdrawn.
            $table->string('type', 10)->default('fixed');
            $table->unsignedBigInteger('amount_paise')->nullable();
            $table->decimal('percent', 5, 2)->nullable();

            // Every charge carries its own QR: fees are often collected on
            // different accounts from each other and from deposits, so this is
            // deliberately not a link into payment_qr_codes.
            $table->string('qr_path');
            $table->string('qr_original_name')->nullable();
            $table->string('upi_id')->nullable();

            // Unlike payment_qr_codes, any number of rows may be active at
            // once — they are a sequence of popups, not a single live image.
            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawal_charges');
    }
};
