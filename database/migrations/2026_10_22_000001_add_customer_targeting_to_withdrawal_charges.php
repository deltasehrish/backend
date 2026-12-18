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
        // A charge is either collected from every customer — how all charges
        // worked before this, so existing rows default to it — or only from
        // the customers linked to it below.
        Schema::table('withdrawal_charges', function (Blueprint $table) {
            $table->boolean('applies_to_all')->default(true)->after('is_active');
        });

        Schema::create('withdrawal_charge_user', function (Blueprint $table) {
            $table->foreignId('withdrawal_charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->primary(['withdrawal_charge_id', 'user_id']);

            // The customer-side lookup goes from the user to their charges.
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawal_charge_user');

        Schema::table('withdrawal_charges', function (Blueprint $table) {
            $table->dropColumn('applies_to_all');
        });
    }
};
