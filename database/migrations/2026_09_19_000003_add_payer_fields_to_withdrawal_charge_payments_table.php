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
        Schema::table('withdrawal_charge_payments', function (Blueprint $table) {
            // The charge popup shows the same form as the deposit screen, so it
            // collects the same details about who paid — the admin is matching
            // both against the same bank statement.
            $table->string('payer_name')->nullable()->after('reference');
            $table->string('payer_upi_id')->nullable()->after('payer_name');
            $table->timestamp('paid_at')->nullable()->after('payer_upi_id');

            // One UPI payment, one claim. Without this a customer could paste
            // the same UTR into every popup and pay a single charge once.
            $table->unique('reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('withdrawal_charge_payments', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn(['payer_name', 'payer_upi_id', 'paid_at']);
        });
    }
};
