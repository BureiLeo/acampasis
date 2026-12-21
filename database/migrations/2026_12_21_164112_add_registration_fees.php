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
        Schema::table('camps', function (Blueprint $table): void {
            $table->unsignedBigInteger('camper_fee')->nullable();
            $table->unsignedBigInteger('worker_fee')->nullable();
        });
        Schema::table('registrations', function (Blueprint $table): void {
            $table->unsignedBigInteger('fee_cents')->nullable();
        });
        Schema::table('financial_entries', function (Blueprint $table): void {
            $table->foreignId('registration_id')->nullable()->index()->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_entries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('registration_id');
        });
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn('fee_cents');
        });
        Schema::table('camps', function (Blueprint $table): void {
            $table->dropColumn(['camper_fee', 'worker_fee']);
        });
    }
};
