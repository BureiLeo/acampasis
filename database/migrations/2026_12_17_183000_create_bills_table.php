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
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 10);
            $table->string('description', 180);
            $table->string('party', 120)->nullable();
            $table->string('category', 80);
            $table->bigInteger('amount_cents');
            $table->date('due_on');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason', 180)->nullable();
            $table->index(['camp_id', 'due_on']);
            $table->timestamps();
        });
        Schema::table('financial_entries', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->constrained()->restrictOnDelete();
            $table->index('bill_id');
            $table->uuid('operation_id')->nullable()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_entries', function (Blueprint $table) {
            $table->dropUnique(['operation_id']);
            $table->dropColumn('operation_id');
            $table->dropIndex(['bill_id']);
            $table->dropConstrainedForeignId('bill_id');
        });
        Schema::dropIfExists('bills');
    }
};
