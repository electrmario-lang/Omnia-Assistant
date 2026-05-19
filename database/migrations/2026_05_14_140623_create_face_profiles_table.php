<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('name');
            $table->string('label')->nullable();
            $table->text('notes')->nullable();

            $table->json('descriptor');

            $table->boolean('is_trusted')->default(true);
            $table->timestamp('last_seen_at')->nullable();

            $table->timestamps();

            $table->index('name');
            $table->index('is_trusted');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_profiles');
    }
};