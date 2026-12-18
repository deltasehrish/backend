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
        Schema::create('withdrawal_charge_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Null until the customer finishes the walk and submits the payout
            // form. Each popup is paid and recorded on its own, so abandoning
            // halfway still leaves proof that real money changed hands — the
            // admin can see it and refund rather than the customer losing it.
            $table->foreignId('withdrawal_request_id')->nullable()
                ->constrained()->cascadeOnDelete();

            // Kept on nullOnDelete so deleting a charge from the catalogue
            // never takes the record of a payment against it with it.
            $table->foreignId('withdrawal_charge_id')->nullable()
                ->constrained()->nullOnDelete();

            // Snapshot of the charge as it was quoted. An admin editing the
            // charge afterwards must not rewrite what this customer was asked
            // for, so none of this is read back through the relation.
            $table->string('title');
            $table->string('rule');
            $table->unsignedBigInteger('amount_paise');
            $table->string('upi_id')->nullable();
            $table->string('qr_path')->nullable();

            // The withdrawal amount the quote was worked out against. Percentage
            // charges depend on it, so the payout form is refused if the amount
            // changed between paying the charges and submitting.
            $table->unsignedBigInteger('withdrawal_amount_paise');

            // What the customer says they paid, and the screenshot if they
            // attached one.
            $table->string('reference')->nullable();
            $table->string('screenshot_path')->nullable();

            $table->string('status', 20)->default('pending');
            $table->string('admin_note')->nullable();

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // Named by hand: the generated names would run past MySQL's
            // 64-character limit for identifiers.
            $table->index(['withdrawal_request_id', 'sort_order'], 'wcp_request_sort_index');
            $table->index(['user_id', 'withdrawal_request_id'], 'wcp_user_request_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawal_charge_payments');
    }
};
