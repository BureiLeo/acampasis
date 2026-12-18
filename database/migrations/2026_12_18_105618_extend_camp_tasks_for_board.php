<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('camp_tasks', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->date('due_on')->nullable();
            $table->string('phase')->default('antes');
            $table->string('priority')->default('normal');
            $table->string('team')->nullable();
            $table->boolean('started')->default(false);
            $table->json('assignees')->nullable();
            $table->json('checklist')->nullable();
            $table->unsignedInteger('revision')->default(0);
        });
        Schema::create('task_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('camp_task_id')->constrained()->cascadeOnDelete();
            $table->index(['camp_task_id', 'id']);
            $table->foreignId('user_id')->constrained();
            $table->text('message');
            $table->string('path')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_events');
        Schema::table('camp_tasks', function (Blueprint $table): void {
            $table->dropColumn(['description', 'due_on', 'phase', 'priority', 'team', 'started', 'assignees', 'checklist', 'revision']);
        });
    }
};
