<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_profile_samples', function (Blueprint $table) {
            $table->id();

            $table->foreignId('face_profile_id')
                ->constrained('face_profiles')
                ->cascadeOnDelete();

            $table->string('name')->nullable();
            $table->json('descriptor');
            $table->float('detection_score')->nullable();

            $table->timestamps();

            $table->index('face_profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_profile_samples');
    }
};