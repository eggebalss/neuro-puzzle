<?php

namespace Tests\Feature;

use App\Models\Level;
use App\Support\MaterialMedia;
use Database\Seeders\NeuroPuzzleSeeder;
use Database\Seeders\NeuroMaterialDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NeuroMaterialTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\CompletesLearningStages;

    public function test_missing_media_and_word_navigation(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail();
        $puzzle = $level->puzzles()->firstOrFail();
        $this->completeWord($level,$puzzle);
        $this->get(route('puzzles.word', [$level, $puzzle]))->assertOk()->assertSee(route('puzzles.material', [$level, $puzzle]));
        $this->get(route('puzzles.material', [$level, $puzzle]))->assertOk()
            ->assertSee('Kucing adalah hewan berkaki empat')->assertSee('Rekaman audio belum tersedia')->assertSee('Video belum tersedia');
        $puzzle->material()->delete();
        $this->get(route('puzzles.material', [$level, $puzzle]))->assertOk()->assertSee('Penjelasan objek ini belum tersedia.');
    }

    public function test_demo_seeder_media_and_existing_values(): void
    {
        Storage::fake('public');
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $disk = Storage::disk('public');
        foreach (['narasi.mp3', 'kenali-kucing.mp4', 'kenali-kucing.vtt'] as $file) {
            $disk->put('materials/kucing/'.$file, 'fixture');
        }
        $this->seed(NeuroMaterialDemoSeeder::class);
        $this->completeWord($level,$puzzle);
        $this->get(route('puzzles.material', [$level, $puzzle]))->assertOk()
            ->assertSee('id="lesson-audio"', false)->assertSee('id="lesson-video"', false)->assertSee('kind="captions"', false);
        $puzzle->material()->update(['audio_path'=>'custom.mp3', 'explanation'=>'Materi sendiri']);
        $this->seed(NeuroMaterialDemoSeeder::class);
        $this->assertDatabaseHas('materials', ['puzzle_id'=>$puzzle->id,'audio_path'=>'custom.mp3','explanation'=>'Materi sendiri']);
        $disk->delete('materials/kucing/kenali-kucing.mp4');
        $this->get(route('puzzles.material', [$level, $puzzle]))->assertOk()->assertSee('Video belum tersedia');
    }

    public function test_summary_only_links_active_next_object_and_checks_access(): void
    {
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $this->completeLesson($level,$puzzle);
        $this->get(route('puzzles.material.summary', [$level, $puzzle]))->assertOk()->assertSee(route('levels.index'));
        $attributes = ['image_path'=>$puzzle->image_path,'grid_size'=>3,'jigsaw_size'=>3];
        $level->puzzles()->create($attributes+['name'=>'Kelinci','is_active'=>false]);
        $next = $level->puzzles()->create($attributes+['name'=>'Gajah','is_active'=>true]);
        $this->get(route('puzzles.material.summary', [$level, $puzzle]))->assertOk()->assertSee(route('puzzles.show', [$level, $next]));
        $other = Level::create(['name'=>'Level 2','theme'=>'Buah','order_number'=>2,'is_active'=>true]);
        $this->get(route('puzzles.material', [$other, $puzzle]))->assertNotFound();
        $puzzle->update(['is_active'=>false]);
        $this->get(route('puzzles.material.summary', [$level, $puzzle]))->assertNotFound();
        $this->get(route('puzzles.material', [$level, $puzzle]))->assertNotFound();
    }

    public function test_unsafe_or_wrong_media_paths_are_rejected(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('lesson.mp3','fixture');
        $this->assertNotNull(MaterialMedia::url('lesson.mp3',['mp3']));
        foreach (['../lesson.mp3','/lesson.mp3','https://example.com/lesson.mp3','lesson.mp3?x=1','materials/../lesson.mp3','lesson.php'] as $path) {
            $this->assertNull(MaterialMedia::url($path,['mp3']));
        }
        $this->assertNull(MaterialMedia::url('lesson.mp3',['mp4']));
    }
}
