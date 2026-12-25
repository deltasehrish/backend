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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'security_question')) {
                $table->string('security_question', 255)->nullable()->after('remember_token');
            }
            if (! Schema::hasColumn('users', 'security_answer_hash')) {
                $table->string('security_answer_hash', 255)->nullable()->after('security_question');
            }
            if (! Schema::hasColumn('users', 'security_question_updated_at')) {
                $table->timestamp('security_question_updated_at')->nullable()->after('security_answer_hash');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['security_question', 'security_answer_hash', 'security_question_updated_at'],
                fn (string $column) => Schema::hasColumn('users', $column),
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
