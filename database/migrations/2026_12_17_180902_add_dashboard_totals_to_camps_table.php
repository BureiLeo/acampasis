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
        Schema::table('camps', function (Blueprint $table) {
            $table->integer('campers')->nullable();
            $table->integer('volunteers')->nullable();
            $table->bigInteger('income_cents')->nullable();
            $table->bigInteger('expense_cents')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('camps', function (Blueprint $table) {
            $table->dropColumn(['campers', 'volunteers', 'income_cents', 'expense_cents']);
        });
    }
};
