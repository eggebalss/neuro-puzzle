<?php

namespace Database\Seeders;

use App\Models\Level;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NeuroPuzzleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $level = Level::firstOrCreate(
                ['order_number' => 1],
                ['name' => 'Level 1', 'theme' => 'Hewan', 'description' => 'Mari mengenal berbagai hewan.', 'is_active' => true]
            );

            $puzzle = $level->puzzles()->firstOrCreate(
                ['name' => 'Kucing'],
                ['activity' => 'Berbaring', 'image_path' => 'images/puzzle/kucing.jpg', 'description' => 'Kenali kucing melalui permainan puzzle.', 'grid_size' => 3, 'jigsaw_size' => 3, 'is_active' => true]
            );

            $puzzle->material()->firstOrCreate([], [
                'explanation' => 'Kucing adalah hewan berkaki empat. Kucing memiliki kumis, ekor, dan biasanya berbunyi meong.',
            ]);
        });
    }
}
