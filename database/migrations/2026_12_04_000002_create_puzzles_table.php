<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('puzzles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->restrictOnDelete();
            $table->string('name');
            $table->string('image_path');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('grid_size')->default(3);
            $table->unsignedTinyInteger('jigsaw_size')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['level_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puzzles');
    }
};
