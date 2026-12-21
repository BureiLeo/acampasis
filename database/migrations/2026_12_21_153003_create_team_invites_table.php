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
        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('kind', 16);
            $table->string('token', 48)->unique();
            $table->unique(['camp_id', 'kind']);
            $table->timestamps();
        });
        Schema::table('registrations', function (Blueprint $table): void {
            $table->boolean('coordinator')->default(false);
            $table->boolean('self_registered')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_invites');
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn(['coordinator', 'self_registered']);
        });
    }
};
