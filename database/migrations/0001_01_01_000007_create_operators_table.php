<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('badge_number', 20)->unique();
            $table->string('team', 50);
            $table->enum('shift', ['morning', 'afternoon', 'night']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('team');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operators');
    }
};
