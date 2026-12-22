<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('players', function (Blueprint $table) {
            $table->id(); $table->string('token_hash',64)->unique();
            $table->string('name',40)->nullable(); $table->timestamps();
        });
        Schema::create('player_progress', function (Blueprint $table) {
            $table->id(); $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('puzzle_id')->constrained()->cascadeOnDelete();
            $table->timestamp('puzzle_completed_at')->nullable();
            $table->timestamp('word_completed_at')->nullable();
            $table->timestamp('material_completed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('mode',10)->nullable(); $table->unsignedTinyInteger('size')->nullable();
            $table->unsignedInteger('moves')->nullable(); $table->timestamps();
            $table->unique(['player_id','puzzle_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('player_progress'); Schema::dropIfExists('players'); }
};
