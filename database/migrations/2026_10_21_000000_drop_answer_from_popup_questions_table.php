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
        // Every popup question is answered with the same two buttons, Yes and
        // No, so there is no per-question answer to store any more.
        Schema::table('popup_questions', function (Blueprint $table) {
            $table->dropColumn('answer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('popup_questions', function (Blueprint $table) {
            $table->text('answer')->nullable()->after('question');
        });
    }
};
