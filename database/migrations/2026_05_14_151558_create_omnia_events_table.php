<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('omnia_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('face_profile_id')
                ->nullable()
                ->constrained('face_profiles')
                ->nullOnDelete();

            $table->string('type');
            $table->string('level')->default('info');
            $table->text('message');

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index('type');
            $table->index('level');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('omnia_events');
    }
};