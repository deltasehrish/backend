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
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            // What the customer paid in charges alongside this payout. Purely a
            // record: the charges are collected through their own QRs, so the
            // amount held and paid out is untouched by it.
            $table->unsignedBigInteger('charge_total_paise')->default(0)->after('amount_paise');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->dropColumn('charge_total_paise');
        });
    }
};
