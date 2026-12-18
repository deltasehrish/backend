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
        // Which of the two buttons is right: "Yes" or "No". The popup reveals
        // it once the customer has picked one. Questions created before this
        // column existed start on "Yes" for the admin to correct.
        Schema::table('popup_questions', function (Blueprint $table) {
            $table->string('correct_answer', 3)->default('Yes')->after('question');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('popup_questions', function (Blueprint $table) {
            $table->dropColumn('correct_answer');
        });
    }
};
