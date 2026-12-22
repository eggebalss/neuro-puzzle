<?php

namespace Tests\Feature;

use App\Models\Level;
use App\Models\Material;
use App\Models\Puzzle;
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeuroContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_creates_related_content_without_duplicates(): void
    {
        $this->seed(NeuroPuzzleSeeder::class);
        $this->seed(NeuroPuzzleSeeder::class);

        $this->assertDatabaseCount('levels', 1);
        $this->assertDatabaseCount('puzzles', 1);
        $this->assertDatabaseCount('materials', 1);

        $level = Level::with('puzzles.material')->firstOrFail();
        $puzzle = $level->puzzles->sole();
        $this->assertSame('Hewan', $level->theme);
        $this->assertSame('Kucing', $puzzle->name);
        $this->assertTrue($puzzle->level->is($level));
        $this->assertInstanceOf(Material::class, $puzzle->material);
        $this->assertTrue($puzzle->material->puzzle->is($puzzle));
        $this->assertSame(3, $puzzle->grid_size);
        $this->assertNull($puzzle->material->audio_path);
        $this->assertNull($puzzle->material->video_path);
        $this->assertFileExists(public_path($puzzle->image_path));
    }
}
