<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('puzzles', function (Blueprint $table) {
            $table->string('activity', 80)->nullable();
        });
        // The bundled cat photograph shows a cat lying down, not drinking.
        // Leave all other existing content untouched.
        DB::table('puzzles')->where('name', 'Kucing')
            ->where('image_path', 'images/puzzle/kucing.jpg')
            ->whereNull('activity')->update(['activity' => 'Berbaring']);
    }
    public function down(): void
    {
        Schema::table('puzzles', fn (Blueprint $table) => $table->dropColumn('activity'));
    }
};
