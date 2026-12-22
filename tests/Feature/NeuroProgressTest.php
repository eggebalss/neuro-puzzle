<?php
namespace Tests\Feature;
use App\Models\{Level,Player,PlayerProgress};
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CompletesLearningStages;
use Tests\TestCase;
class NeuroProgressTest extends TestCase {
    use RefreshDatabase, CompletesLearningStages;
    protected function setUp(): void { parent::setUp(); $this->withoutVite(); $this->seed(NeuroPuzzleSeeder::class); }
    public function test_order_unlock_and_resume(): void {
        $level=Level::firstOrFail(); $puzzle=$level->puzzles()->firstOrFail();
        $second=$level->puzzles()->create(['name'=>'Kelinci','image_path'=>$puzzle->image_path,'grid_size'=>2,'jigsaw_size'=>2]);
        $next=Level::create(['name'=>'Level 2','theme'=>'Buah','order_number'=>2,'is_active'=>true]);
        $nextPuzzle=$next->puzzles()->create(['name'=>'Apel','image_path'=>$puzzle->image_path,'grid_size'=>2,'jigsaw_size'=>2]);
        $this->get(route('levels.index'))->assertOk()->assertSee('Terkunci');
        $this->get(route('levels.show',$next))->assertForbidden();
        $this->get(route('puzzles.play',[$next,$nextPuzzle,'grid']))->assertForbidden();
        $this->get(route('puzzles.word',[$level,$puzzle]))->assertForbidden();
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),['answer'=>'KUCING','activity_answer'=>'BERBARING','sentence_answer'=>'KUCING LAGI BERBARING'])->assertForbidden();
        $this->get(route('puzzles.material',[$level,$puzzle]))->assertForbidden();
        $this->post(route('puzzles.material.complete',[$level,$puzzle]))->assertForbidden();
        $this->get(route('puzzles.material.summary',[$level,$puzzle]))->assertForbidden();
        $this->completeImage($level,$puzzle);
        $this->get(route('levels.show',$level))->assertSee('Lanjut susun huruf');
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),['answer'=>'SALAH','activity_answer'=>'BERBARING','sentence_answer'=>'SALAH LAGI BERBARING'])->assertJson(['correct'=>false]);
        $this->get(route('puzzles.material',[$level,$puzzle]))->assertForbidden();
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),['answer'=>'KUCING','activity_answer'=>'BERBARING','sentence_answer'=>'KUCING LAGI BERBARING'])->assertJson(['correct'=>true]);
        $this->get(route('levels.show',$level))->assertSee('Lanjut belajar');
        $this->post(route('puzzles.material.complete',[$level,$puzzle]))->assertRedirect();
        $this->get(route('levels.show',$next))->assertForbidden();
        $this->completeLesson($level,$second);
        $this->get(route('levels.show',$next))->assertOk();
        $this->get(route('levels.index'))->assertSee('100%');
        $this->assertDatabaseCount('player_progress',2);
    }
    public function test_invalid_proofs_and_repeat_save(): void {
        $level=Level::firstOrFail();$puzzle=$level->puzzles()->firstOrFail();
        $url=route('puzzles.round.finish',[$level,$puzzle]);
        $this->postJson($url,['round'=>str_repeat('a',48),'actions'=>[]])->assertUnprocessable();
        $start=$this->postJson(route('puzzles.round.start',[$level,$puzzle]),['mode'=>'grid','size'=>2])->assertOk()->json();
        $this->postJson($url,['round'=>$start['round'],'actions'=>[]])->assertUnprocessable();
        $this->assertDatabaseCount('player_progress',0);
        $this->completeImage($level,$puzzle,'jigsaw'); $this->completeImage($level,$puzzle,'grid');
        $this->assertDatabaseCount('player_progress',1);
        $this->assertDatabaseHas('player_progress',['puzzle_id'=>$puzzle->id,'mode'=>'jigsaw']);
    }
    public function test_cookie_restores_player_and_new_player_is_separate(): void {
        $level=Level::firstOrFail();$puzzle=$level->puzzles()->firstOrFail();
        $this->post(route('player.store'),['name'=>'Nara'])->assertRedirect();
        $this->completeLesson($level,$puzzle);
        $token=session('neuro_player_token');
        session()->flush();
        $this->withCookie('neuro_player',$token)->get(route('levels.index'))->assertOk()->assertSee('100%')->assertSee('Halo, Nara!');
        session()->flush();
        $this->withCookie('neuro_player',str_repeat('0',64))->get(route('levels.index'))->assertOk()->assertSee('0/1 objek selesai');
        $this->assertDatabaseCount('players',2);
    }
}
