<?php

namespace Tests\Feature;

use App\Models\Level;
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeuroGridTest extends TestCase
{
    use RefreshDatabase;

    public function test_grid_uses_object_and_includes_controls(): void
    {
        $this->withoutVite();
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail();
        $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['grid_size' => 5]);

        $this->get(route('puzzles.play', [$level, $puzzle, 'grid']))
            ->assertOk()
            ->assertViewHas('size', 5)
            ->assertSee('id="puzzle-board"', false)
            ->assertSee('id="hint-button"', false)
            ->assertSee('id="pause-button"', false)
            ->assertSee('id="grid-progress"', false)
            ->assertSee('images/puzzle/kucing.jpg')
            ->assertSee('css/neuro-grid.css');

        $this->get(route('puzzles.play', [$level, $puzzle, 'jigsaw']))
            ->assertOk()
            ->assertDontSee('css/neuro-grid.css');
    }
}
