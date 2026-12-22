<?php
namespace Tests\Feature;

use App\Models\Level;
use App\Support\WordPuzzle;
use Database\Seeders\NeuroPuzzleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeuroWordTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\CompletesLearningStages;

    public function test_three_questions_in_order_three_trays_and_both_game_links(): void
    {
        $this->withoutVite();
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['name'=>'Gajah','activity'=>'Makan']);
        $this->completeImage($level,$puzzle);
        $response = $this->get(route('puzzles.word', [$level,$puzzle]))
            ->assertOk()->assertViewHas('boards', function ($boards) {
                $targets = WordPuzzle::targets('Gajah', 'Makan');
                if (array_column($boards,'field') !== array_keys($targets)
                    || array_column($boards,'wordLengths') !== [[5],[5],[5,4,5]]) {
                    return false;
                }
                foreach ($boards as $board) {
                    $letters = WordPuzzle::letters($targets[$board['field']]);
                    $tiles = $board['tiles'];
                    if ($tiles === $letters) return false;
                    sort($letters); sort($tiles);
                    if ($tiles !== $letters) return false;
                }
                return true;
            })
            ->assertSeeInOrder([
                'Apa nama hewan tersebut?',
                'Sedang apa hewan tersebut?',
                'Apa nama hewan tersebut dan sedang apa?',
            ]);
        $this->assertSame(3, substr_count($response->getContent(), 'data-part="tray"'));
        $this->assertSame(3, substr_count($response->getContent(), 'data-part="slots"'));
        foreach (['grid','jigsaw'] as $mode) {
            $this->get(route('puzzles.play', [$level,$puzzle,$mode]))->assertOk()->assertSee(route('puzzles.word',[$level,$puzzle]));
        }
    }

    public function test_all_three_answers_required_and_recorded_as_one_attempt(): void
    {
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['name'=>'Gajah','activity'=>'Makan']);
        $this->completeImage($level,$puzzle);
        $url = route('puzzles.word.check', [$level,$puzzle]);
        $correct = ['answer'=>'GAJAH','activity_answer'=>'MAKAN','sentence_answer'=>'GAJAH LAGI MAKAN'];
        $this->postJson($url,['answer'=>'GAJAH'])->assertUnprocessable();
        $this->postJson($url,['answer'=>'GAJAH','activity_answer'=>'MAKAN'])->assertUnprocessable();
        $this->postJson($url,['sentence_answer'=>'GAJAH LAGI MAKAN'])->assertUnprocessable();
        $this->postJson($url,array_replace($correct,['answer'=>'GAJHA']))
            ->assertExactJson(['correct'=>false,'results'=>['answer'=>false,'activity_answer'=>true,'sentence_answer'=>true]]);
        $this->postJson($url,array_replace($correct,['activity_answer'=>'MINUM']))
            ->assertExactJson(['correct'=>false,'results'=>['answer'=>true,'activity_answer'=>false,'sentence_answer'=>true]]);
        $this->postJson($url,array_replace($correct,['sentence_answer'=>'GAJAH MAKAN']))
            ->assertExactJson(['correct'=>false,'results'=>['answer'=>true,'activity_answer'=>true,'sentence_answer'=>false]]);
        $this->get(route('puzzles.material',[$level,$puzzle]))->assertForbidden();
        $this->postJson($url,$correct+['hint_used'=>true])
            ->assertExactJson(['correct'=>true,'results'=>['answer'=>true,'activity_answer'=>true,'sentence_answer'=>true]]);
        $this->assertDatabaseHas('player_progress',['puzzle_id'=>$puzzle->id,'word_attempts'=>4,'word_hint_used'=>true]);
        $this->get(route('puzzles.material',[$level,$puzzle]))->assertOk();
        $this->postJson($url,$correct)->assertJson(['correct'=>true]);
        $this->assertDatabaseHas('player_progress',['puzzle_id'=>$puzzle->id,'word_attempts'=>4]);
    }

    public function test_admin_data_multiword_activity_and_duplicate_connector(): void
    {
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['name'=>'Kupu-kupu','activity'=>'Lagi Makan Daun']);
        $this->completeImage($level,$puzzle);
        $url = route('puzzles.word.check',[$level,$puzzle]);
        $this->get(route('puzzles.word',[$level,$puzzle]))->assertOk()
            ->assertViewHas('boards', fn ($boards) => array_column($boards,'wordLengths') === [[8],[5,4],[8,4,5,4]]);
        $this->postJson($url,['answer'=>'KUPUKUPU','activity_answer'=>'MAKAN DAUN','sentence_answer'=>'KUPUKUPU LAGI LAGI MAKAN DAUN'])
            ->assertJson(['correct'=>false]);
        $this->postJson($url,['answer'=>'KUPUKUPU','activity_answer'=>'MAKAN DAUN','sentence_answer'=>'KUPUKUPU LAGI MAKAN DAUN'])
            ->assertJson(['correct'=>true]);
        $puzzle->update(['activity'=>'Sedang Terbang']);
        $this->postJson($url,['answer'=>'KUPUKUPU','activity_answer'=>'TERBANG','sentence_answer'=>'KUPUKUPU LAGI TERBANG'])->assertJson(['correct'=>true]);
        $this->assertSame(['K','U','P','U','K','U','P','U'], WordPuzzle::letters('Kupu-kupu'));
    }

    public function test_legacy_object_without_activity_still_works(): void
    {
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $puzzle->update(['activity'=>null]);
        $this->completeImage($level,$puzzle);
        $response = $this->get(route('puzzles.word',[$level,$puzzle]))->assertOk()
            ->assertViewHas('boards',fn($boards) => array_column($boards,'wordLengths') === [[6]])
            ->assertDontSee('dan sedang apa?');
        $this->assertSame(1,substr_count($response->getContent(),'data-part="tray"'));
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),['answer'=>'KUCING'])
            ->assertExactJson(['correct'=>true,'results'=>['answer'=>true]]);
    }

    public function test_inactive_or_mismatched_objects_are_rejected(): void
    {
        $this->seed(NeuroPuzzleSeeder::class);
        $level = Level::firstOrFail(); $puzzle = $level->puzzles()->firstOrFail();
        $other = Level::create(['name'=>'Level 2','theme'=>'Buah','order_number'=>2,'is_active'=>true]);
        $payload = ['answer'=>'KUCING','activity_answer'=>'BERBARING','sentence_answer'=>'KUCING LAGI BERBARING'];
        $this->get(route('puzzles.word',[$other,$puzzle]))->assertNotFound();
        $this->postJson(route('puzzles.word.check',[$other,$puzzle]),$payload)->assertNotFound();
        $puzzle->update(['is_active'=>false]);
        $this->get(route('puzzles.word',[$level,$puzzle]))->assertNotFound();
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),$payload)->assertNotFound();
    }
}
