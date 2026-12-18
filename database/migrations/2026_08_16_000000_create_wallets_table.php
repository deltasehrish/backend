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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // Everything the customer owns, including money currently held.
            $table->unsignedBigInteger('balance_paise')->default(0);

            // The slice of the balance that is committed to a trading run or a
            // pending payout. Spendable balance is balance - locked.
            $table->unsignedBigInteger('locked_paise')->default(0);

            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();

            $table->string('type', 40);

            // Signed deltas, so the ledger replays into the current balance.
            $table->bigInteger('amount_paise')->default(0);
            $table->bigInteger('locked_delta_paise')->default(0);

            // Snapshots taken inside the same locked transaction that applied
            // the deltas, so a row can be audited without replaying the table.
            $table->unsignedBigInteger('balance_after_paise');
            $table->unsignedBigInteger('locked_after_paise');

            $table->string('description')->nullable();

            // The deposit / trading / withdrawal request that caused the move.
            $table->nullableMorphs('source');

            // The admin who performed it; null for customer-initiated holds.
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['wallet_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
