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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->bigInteger('goal_cents')->nullable();
            $table->unique(['camp_id', 'name']);
            $table->timestamps();
        });
        Schema::table('financial_entries', function (Blueprint $table) {
            $table->foreignId('campaign_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('account', 10)->nullable();
            $table->string('donor', 120)->nullable();
            $table->index('campaign_id');
        });
        Schema::table('camps', function (Blueprint $table) {
            $table->bigInteger('opening_cash_cents')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_entries', function (Blueprint $table) {
            $table->dropIndex(['campaign_id']);
            $table->dropConstrainedForeignId('campaign_id');
            $table->dropColumn(['account', 'donor']);
        });
        Schema::table('camps', function (Blueprint $table) {
            $table->dropColumn('opening_cash_cents');
        });
        Schema::dropIfExists('campaigns');
    }
};
