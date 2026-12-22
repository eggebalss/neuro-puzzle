<?php

namespace Database\Seeders;

use App\Models\Puzzle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class NeuroMaterialDemoSeeder extends Seeder
{
    public function run(): void
    {
        $puzzle = Puzzle::query()->where('name', 'Kucing')
            ->whereHas('level', fn ($query) => $query->where('order_number', 1))->first();
        if (!$puzzle) {
            $this->command?->warn('Objek Kucing belum tersedia. Jalankan NeuroPuzzleSeeder terlebih dahulu.');
            return;
        }
        $paths = ['audio_path' => 'materials/kucing/narasi.mp3', 'video_path' => 'materials/kucing/kenali-kucing.mp4'];
        foreach ($paths as $path) {
            if (!Storage::disk('public')->exists($path)) {
                $this->command?->warn('File media demo belum tersedia: '.$path);
                return;
            }
        }
        $material = $puzzle->material()->firstOrCreate([], [
            'explanation' => 'Kucing adalah hewan berkaki empat. Kucing memiliki kumis, ekor, dan biasanya berbunyi meong.',
        ]);
        foreach ($paths as $field => $path) {
            if (blank($material->$field)) {
                $material->$field = $path;
            }
        }
        $material->save();
    }
}
