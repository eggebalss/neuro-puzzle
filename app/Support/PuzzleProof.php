<?php
namespace App\Support;
/** Pure server-side verification of a round; no browser completion flag trusted. */
class PuzzleProof {
    public static function board(int $size): array {
        $board=range(0,$size*$size-1);
        for($i=count($board)-1;$i>0;$i--){$j=random_int(0,$i);[$board[$i],$board[$j]]=[$board[$j],$board[$i]];}
        if ($board===range(0,count($board)-1)) [$board[0],$board[1]]=[$board[1],$board[0]];
        return $board;
    }
    public static function verify(array $round,array $actions): bool {
        $size=$round['size']; $n=$size*$size;
        if (!array_is_list($actions) || count($actions)>10000) return false;
        if ($round['mode']==='grid') {
            $board=$round['board'];
            foreach($actions as $a){
                if(!is_array($a)||!array_is_list($a)||count($a)!==2) return false;
                [$i,$j]=$a;
                if(!is_int($i)||!is_int($j)||$i<0||$j<0||$i>=$n||$j>=$n||$i===$j) return false;
                [$board[$i],$board[$j]]=[$board[$j],$board[$i]];
            }
            return $board===range(0,$n-1);
        }
        if ($round['mode']!=='jigsaw'||count($actions)!==$n) return false;
        $placed=[]; $cell=600/$size;
        foreach($actions as $a){
            if(!is_array($a)||!array_is_list($a)||count($a)!==3) return false;
            [$id,$x,$y]=$a;
            if(!is_int($id)||$id<0||$id>=$n||isset($placed[$id])||(!is_int($x)&&!is_float($x))||(!is_int($y)&&!is_float($y))||!is_finite((float)$x)||!is_finite((float)$y)) return false;
            if(hypot($x-(($id%$size)+.5)*$cell,$y-(intdiv($id,$size)+.5)*$cell)>$cell*.36+1e-7) return false;
            $placed[$id]=true;
        }
        return count($placed)===$n;
    }
}
