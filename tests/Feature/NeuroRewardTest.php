<?php
namespace Tests\Feature;

use App\Models\{Level,PlayerProgress};
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CompletesLearningStages;
use Tests\TestCase;

class NeuroRewardTest extends TestCase
{
    use RefreshDatabase, CompletesLearningStages;
    protected function setUp(): void { parent::setUp(); $this->withoutVite(); $this->seed(NeuroPuzzleSeeder::class); }

    public function test_score_is_only_awarded_at_completion_and_is_not_duplicated(): void
    {
        $level=Level::firstOrFail(); $puzzle=$level->puzzles()->firstOrFail();
        $this->get(route('rewards.index'))->assertOk()->assertSee('Halaman pertama masih kosong');
        $this->completeImage($level,$puzzle);
        $url=route('puzzles.word.check',[$level,$puzzle]);
        $this->postJson($url,['answer'=>'SALAH','activity_answer'=>'BERBARING','sentence_answer'=>'SALAH LAGI BERBARING','hint_used'=>true])->assertJson(['correct'=>false]);
        $this->postJson($url,['answer'=>'KUCING','activity_answer'=>'BERBARING','sentence_answer'=>'KUCING LAGI BERBARING','hint_used'=>false])->assertJson(['correct'=>true]);
        $this->assertDatabaseHas('player_progress',['puzzle_id'=>$puzzle->id,'word_attempts'=>2,'word_hint_used'=>true,'score'=>null,'stars'=>null]);
        $complete=route('puzzles.material.complete',[$level,$puzzle]);
        $this->post($complete)->assertRedirect();
        $this->post($complete)->assertRedirect();
        $this->postJson($url,['answer'=>'SALAH','activity_answer'=>'BERBARING','sentence_answer'=>'SALAH LAGI BERBARING'])->assertJson(['correct'=>false]);
        $this->completeImage($level,$puzzle,'jigsaw');
        $this->assertDatabaseCount('player_progress',1);
        $this->assertDatabaseHas('player_progress',['puzzle_id'=>$puzzle->id,'word_attempts'=>2,'score'=>90,'stars'=>3,'mode'=>'grid']);
        $this->get(route('puzzles.material.summary',[$level,$puzzle]))->assertOk()->assertSee('Hasil pertamamu')->assertSee('90');
        $this->get(route('rewards.index'))->assertOk()->assertViewHas('completed',1)->assertViewHas('stars',3)->assertViewHas('graded',1);
        $this->get(route('levels.show',$level))->assertOk()->assertSee('90/100');
    }

    public function test_client_statistics_are_optional_and_cannot_assign_score(): void
    {
        $level=Level::firstOrFail(); $puzzle=$level->puzzles()->firstOrFail();
        $start=$this->postJson(route('puzzles.round.start',[$level,$puzzle]),['mode'=>'jigsaw','size'=>2])->assertOk()->json();
        $actions=[]; for($i=0;$i<4;$i++) $actions[]=[$i,($i%2+.5)*300,(intdiv($i,2)+.5)*300];
        $finish=route('puzzles.round.finish',[$level,$puzzle]);
        $this->postJson($finish,['round'=>$start['round'],'actions'=>$actions,'stats'=>['seconds'=>-1]])->assertUnprocessable();
        $this->postJson($finish,['round'=>$start['round'],'actions'=>$actions,'stats'=>['score'=>100]])->assertUnprocessable();
        $this->postJson($finish,['round'=>$start['round'],'actions'=>$actions,'stats'=>['seconds'=>42,'hints'=>2,'attempts'=>6]])->assertOk();
        $this->assertDatabaseHas('player_progress',['moves'=>4,'placement_attempts'=>6,'puzzle_seconds'=>42,'puzzle_hints'=>2,'score'=>null]);
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),['answer'=>'KUCING','activity_answer'=>'BERBARING','sentence_answer'=>'KUCING LAGI BERBARING','hint_used'=>true,'score'=>0])->assertJson(['correct'=>true]);
        $this->post(route('puzzles.material.complete',[$level,$puzzle]))->assertRedirect();
        $this->assertDatabaseHas('player_progress',['score'=>100,'stars'=>3]);
    }

    public function test_old_results_remain_ungraded_and_history_is_private(): void
    {
        $level=Level::firstOrFail(); $puzzle=$level->puzzles()->firstOrFail();
        $this->completeLesson($level,$puzzle);
        PlayerProgress::query()->update(['word_attempts'=>null,'score'=>null,'stars'=>null]);
        $this->post(route('puzzles.material.complete',[$level,$puzzle]))->assertRedirect();
        $this->get(route('rewards.index'))->assertOk()->assertViewHas('completed',1)->assertViewHas('stars',0)->assertViewHas('graded',0)->assertSee('Belum dinilai');
        session()->flush();
        $this->withCookie('neuro_player',str_repeat('0',64))->get(route('rewards.index'))->assertOk()->assertViewHas('completed',0)->assertDontSee($puzzle->name);
    }
}
