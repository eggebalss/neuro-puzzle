<?php

namespace Tests\Feature;

use App\Models\Level;
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeuroJigsawTest extends TestCase
{
    use RefreshDatabase;

    public function test_jigsaw_uses_selected_object_and_controls(): void
    {
        $this->withoutVite();
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail();
        $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['jigsaw_size' => 4]);
        $this->get(route('puzzles.play', [$level,$puzzle,'jigsaw']))
            ->assertOk()->assertViewHas('size',4)
            ->assertSee('id="jigsaw-board"',false)
            ->assertSee('id="jigsaw-tray"',false)
            ->assertSee('id="jigsaw-hint"',false)
            ->assertSee('id="jigsaw-pause"',false)
            ->assertSee('images/puzzle/kucing.jpg')
            ->assertSee('css/neuro-jigsaw.css');
        $this->get(route('puzzles.play', [$level,$puzzle,'grid']))
            ->assertOk()->assertDontSee('css/neuro-jigsaw.css');
    }
}
