<?php

namespace Tests\Feature;

use App\Models\Level;
use App\Models\Puzzle;
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeuroNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(NeuroPuzzleSeeder::class);
    }

    public function test_home_and_player_name(): void
    {
        $this->get('/')->assertOk()->assertSee('Bermain tanpa nama');
        $this->post(route('player.store'), ['name' => 'Nara'])
            ->assertRedirect(route('levels.index'))->assertSessionHas('player_name', 'Nara');
        $this->get(route('levels.index'))->assertOk()->assertSee('Halo, Nara!');
        $this->post(route('player.store'), ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_active_levels_are_ordered_and_inactive_content_is_hidden(): void
    {
        $level = Level::firstOrFail();
        Level::create(['name'=>'Level 3','theme'=>'Kendaraan','order_number'=>3,'is_active'=>true]);
        Level::create(['name'=>'Level 2','theme'=>'Buah','order_number'=>2,'is_active'=>true]);
        $inactive = Level::create(['name'=>'Level 4','theme'=>'Rahasia','order_number'=>4,'is_active'=>false]);
        $hidden = $level->puzzles()->create(['name'=>'Tersembunyi','image_path'=>'images/puzzle/kucing.jpg','is_active'=>false]);
        $this->get(route('levels.index'))->assertOk()->assertSeeInOrder(['Hewan','Buah','Kendaraan'])->assertDontSee('Rahasia')->assertSee('1 objek');
        $this->get(route('levels.show', $level))->assertOk()->assertSee('Kucing')->assertDontSee('Tersembunyi');
        $this->get(route('levels.show', $inactive))->assertNotFound();
        $this->get(route('puzzles.show', [$level,$hidden]))->assertNotFound();
    }

    public function test_game_modes_use_the_selected_object_and_difficulty(): void
    {
        $level = Level::firstOrFail();
        $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['grid_size'=>4,'jigsaw_size'=>2]);
        $this->get(route('puzzles.show', [$level,$puzzle]))->assertOk()->assertSee('Main Grid')->assertSee('Main Jigsaw');
        $this->get(route('puzzles.play', [$level,$puzzle,'grid']))->assertOk()->assertViewHas('size',4)->assertSee('id="puzzle-board"',false)->assertSee('images/puzzle/kucing.jpg');
        $this->get(route('puzzles.play', [$level,$puzzle,'jigsaw']))->assertOk()->assertViewHas('size',2)->assertSee('id="jigsaw-board"',false);
        $this->get('/levels/'.$level->id.'/puzzles/'.$puzzle->id.'/play/invalid')->assertNotFound();
        $other = Level::create(['name'=>'Level 2','theme'=>'Buah','order_number'=>2,'is_active'=>true]);
        $this->get(route('puzzles.show', [$other,$puzzle]))->assertNotFound();
        $this->get(route('puzzles.play', [$other,$puzzle,'grid']))->assertNotFound();
        $this->get('/puzzle')->assertRedirect('/levels');
    }

    public function test_empty_catalog_has_a_message(): void
    {
        Level::query()->update(['is_active'=>false]);
        $this->get(route('levels.index'))->assertOk()->assertSee('Belum ada tema.');
    }
}
