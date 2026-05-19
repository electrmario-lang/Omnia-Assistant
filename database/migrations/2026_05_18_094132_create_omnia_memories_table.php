<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('omnia_memories', function (Blueprint $table) {
            $table->id();

            $table->string('key')->unique();

            $table->longText('value');

            $table->string('type')->default('general');
            // general, preference, device, automation, security, user, system

            $table->unsignedTinyInteger('importance')->default(1);
            // 1 = bassa, 5 = importantissima

            $table->string('source')->nullable();
            // ai, user, system, device, sensor

            $table->timestamp('last_used_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('omnia_memories');
    }
};