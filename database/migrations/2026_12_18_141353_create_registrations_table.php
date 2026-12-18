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
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('submission')->unique();
            $table->string('profile', 12);
            $table->string('name', 180);
            $table->char('cpf_hash', 64)->nullable();
            $table->text('details');
            $table->unsignedInteger('revision')->default(1);
            $table->unique(['camp_id', 'cpf_hash']);
            $table->index(['camp_id', 'profile']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
