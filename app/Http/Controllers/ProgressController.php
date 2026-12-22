<?php
namespace App\Http\Controllers;
use App\Models\{Level,Puzzle};
use App\Support\{LearningProgress,PuzzleProof};
use Illuminate\Http\Request;
class ProgressController extends Controller {
    public function start(Request $request, Level $level, Puzzle $puzzle) {
        LearningProgress::ensurePuzzle($level,$puzzle);
        $data=$request->validate(['mode'=>'required|in:grid,jigsaw','size'=>'required|integer|min:2|max:5']);
        $size=(int)$data['size']; abort_if($data['mode']==='jigsaw' && $size>4,422);
        $round=['player'=>LearningProgress::player()->id,'puzzle'=>$puzzle->id,'mode'=>$data['mode'],'size'=>$size,'board'=>$data['mode']==='grid'?PuzzleProof::board($size):null,'expires'=>time()+7200];
        $id=bin2hex(random_bytes(24));
        $rounds=array_filter($request->session()->get('neuro_rounds',[]),fn($r)=>$r['expires']>=time());
        $rounds=array_slice($rounds,-11,null,true); $rounds[$id]=$round;
        $request->session()->put('neuro_rounds',$rounds);
        return response()->json(['round'=>$id,'board'=>$round['board']]);
    }
    public function finish(Request $request, Level $level, Puzzle $puzzle) {
        LearningProgress::ensurePuzzle($level,$puzzle);
        $data=$request->validate(['round'=>'required|string|size:48','actions'=>'present|array|max:10000','stats'=>'sometimes|array:seconds,hints,attempts','stats.seconds'=>'sometimes|integer|min:0|max:7200','stats.hints'=>'sometimes|integer|min:0|max:100000','stats.attempts'=>'sometimes|integer|min:1|max:100000']);
        $round=$request->session()->get('neuro_rounds.'.$data['round']);
        abort_unless($round && $round['expires']>=time() && $round['player']===LearningProgress::player()->id && $round['puzzle']===$puzzle->id,422,'Sesi permainan berakhir. Mulai permainan baru.');
        abort_unless(PuzzleProof::verify($round,$data['actions']),422,'Susunan puzzle belum valid.');
        $stats = $data['stats'] ?? [];
        $moves = count($data['actions']);
        // Optional client observations are not proof and never affect the score.
        $attempts = isset($stats['attempts']) && $stats['attempts'] >= $moves ? (int)$stats['attempts'] : null;
        LearningProgress::markPuzzle($puzzle,[
            'mode'=>$round['mode'],'size'=>$round['size'],'moves'=>$moves,
            'puzzle_seconds'=>$stats['seconds'] ?? null,'puzzle_hints'=>$stats['hints'] ?? null,
            'placement_attempts'=>$round['mode']==='jigsaw' ? $attempts : $moves,
        ]);
        // Repeated valid submission is safe and permits retry after a lost response.
        return response()->json(['saved'=>true]);
    }
}
