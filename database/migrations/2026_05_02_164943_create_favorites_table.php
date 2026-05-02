<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->morphs('favoriteable'); // works for shops AND offers
            $table->timestamps();

            // Prevent duplicate favorites
            $table->unique([
                'user_id',
                'favoriteable_id',
                'favoriteable_type'
            ], 'unique_favorite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};