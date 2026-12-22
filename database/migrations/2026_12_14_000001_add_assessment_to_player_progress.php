<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('player_progress', function (Blueprint $table) {
            $table->unsignedInteger('word_attempts')->nullable();
            $table->unsignedInteger('puzzle_seconds')->nullable();
            $table->unsignedInteger('puzzle_hints')->nullable();
            $table->unsignedInteger('placement_attempts')->nullable();
            $table->boolean('word_hint_used')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->unsignedTinyInteger('stars')->nullable();
        });
    }
    public function down(): void {
        Schema::table('player_progress', fn (Blueprint $table) => $table->dropColumn([
            'word_attempts','puzzle_seconds','puzzle_hints','placement_attempts','word_hint_used','score','stars'
        ]));
    }
};
