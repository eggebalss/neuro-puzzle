<?php
require __DIR__.'/../../app/Support/PuzzleProof.php';
use App\Support\PuzzleProof;
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "PASS $label\n";}
foreach(range(2,5) as $size){
    $valid=true;
    for($repeat=0;$repeat<50;$repeat++){
        $board=PuzzleProof::board($size);$sorted=$board;sort($sorted);$n=$size*$size;
        $round=['size'=>$size,'mode'=>'grid','board'=>$board];$actions=[];
        $valid=$valid && $sorted===range(0,$n-1) && $board!==$sorted && !PuzzleProof::verify($round,[]);
        for($i=0;$i<$n;$i++){if($board[$i]!==$i){$j=array_search($i,$board,true);$actions[]=[$i,$j];[$board[$i],$board[$j]]=[$board[$j],$board[$i]];}}
        $valid=$valid && PuzzleProof::verify($round,$actions) && !PuzzleProof::verify($round,[[-1,0]]) && !PuzzleProof::verify($round,[[0,0]]);
    }
    check($valid,"Grid {$size}x{$size} shuffle, valid replay and invalid replay (50 rounds)");
}
foreach(range(2,4) as $size){
    $round=['size'=>$size,'mode'=>'jigsaw'];$actions=[];$cell=600/$size;
    for($i=0;$i<$size*$size;$i++)$actions[]=[$i,($i%$size+.5)*$cell,(intdiv($i,$size)+.5)*$cell];
    check(PuzzleProof::verify($round,$actions),"Jigsaw {$size}x{$size} valid placement");
    $bad=$actions;$bad[1]=$bad[0];check(!PuzzleProof::verify($round,$bad),"Jigsaw {$size}x{$size} duplicate rejection");
    $bad=$actions;$bad[0][1]+=$cell*.37;check(!PuzzleProof::verify($round,$bad),"Jigsaw {$size}x{$size} tolerance rejection");
}
