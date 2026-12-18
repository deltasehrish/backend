<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tear down the withdrawal charges feature.
     *
     * The migrations that built it have been removed, so a fresh database
     * never sees these tables at all; the guards below are for databases that
     * already ran them.
     */
    public function up(): void
    {
        if (Schema::hasColumn('withdrawal_requests', 'withdrawal_charge_notice_id')) {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->dropConstrainedForeignId('withdrawal_charge_notice_id');
            });
        }

        foreach (['charge_total_paise', 'charge_breakdown'] as $column) {
            if (Schema::hasColumn('withdrawal_requests', $column)) {
                Schema::table('withdrawal_requests', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        Schema::dropIfExists('withdrawal_charge_items');
        Schema::dropIfExists('withdrawal_charge_notices');

        // The seeder only ever adds permissions, so the ability that guarded
        // the screen has to be cleared out by hand. Role grants go with it on
        // the pivot's cascade.
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'withdrawals.charges.manage')->delete();
        }
    }

    /**
     * Reverse the migrations.
     *
     * The feature is gone, so there is nothing to put back.
     */
    public function down(): void
    {
        //
    }
};
