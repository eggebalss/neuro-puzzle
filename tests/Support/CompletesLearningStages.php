<?php
namespace Tests\Support;
use App\Models\{Level,Puzzle};
trait CompletesLearningStages {
    protected function completeImage(Level $level,Puzzle $puzzle,string $mode='grid'): void {
        $start=$this->postJson(route('puzzles.round.start',[$level,$puzzle]),['mode'=>$mode,'size'=>2])->assertOk()->json();
        $actions=[];
        if($mode==='grid') {
            $board=$start['board'];
            foreach($board as $i=>$_){if($board[$i]!==$i){$j=array_search($i,$board,true);$actions[]=[$i,$j];[$board[$i],$board[$j]]=[$board[$j],$board[$i]];}}
        } else { for($i=0;$i<4;$i++) $actions[]=[$i,($i%2+.5)*300,(intdiv($i,2)+.5)*300]; }
        $this->postJson(route('puzzles.round.finish',[$level,$puzzle]),['round'=>$start['round'],'actions'=>$actions])->assertOk()->assertJson(['saved'=>true]);
    }
    protected function completeWord(Level $level,Puzzle $puzzle): void {
        $this->completeImage($level,$puzzle);
        $this->postJson(route('puzzles.word.check',[$level,$puzzle]),\App\Support\WordPuzzle::targets($puzzle->name,$puzzle->activity))->assertOk()->assertJson(['correct'=>true]);
    }
    protected function completeLesson(Level $level,Puzzle $puzzle): void {
        $this->completeWord($level,$puzzle);
        $this->post(route('puzzles.material.complete',[$level,$puzzle]))->assertRedirect(route('puzzles.material.summary',[$level,$puzzle]));
    }
}
