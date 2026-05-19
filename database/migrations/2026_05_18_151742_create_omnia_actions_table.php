<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('omnia_actions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('type');
            // Esempi:
            // device.turn_on
            // device.turn_off
            // system.check_status
            // automation.create
            // notification.send
            // robot.command

            $table->string('status')->default('pending');
            // pending
            // approved
            // executed
            // failed
            // cancelled

            $table->string('title');

            $table->text('description')->nullable();

            $table->json('payload')->nullable();

            $table->boolean('requires_confirmation')->default(true);

            $table->timestamp('confirmed_at')->nullable();

            $table->timestamp('executed_at')->nullable();

            $table->json('result')->nullable();

            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('requires_confirmation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('omnia_actions');
    }
};