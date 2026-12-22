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
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('type'); // Anime, Movie, Manga
            $table->string('genre');
            $table->decimal('rating', 3, 1)->default(0.0);
            $table->unsignedInteger('year');
            $table->string('studio')->nullable();
            $table->string('author')->nullable();
            $table->string('country')->nullable();
            $table->unsignedInteger('episodes')->nullable();
            $table->unsignedInteger('chapters')->nullable();
            $table->string('status')->default('Completed');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
