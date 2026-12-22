<?php
require __DIR__.'/../../app/Support/LearningAssessment.php';
use App\Support\LearningAssessment as A;
$cases = [
    'legacy'=>[null,['score'=>null,'stars'=>null]],
    'invalid zero'=>[0,['score'=>null,'stars'=>null]],
    'first check'=>[1,['score'=>100,'stars'=>3]],
    'second check'=>[2,['score'=>90,'stars'=>3]],
    'third check'=>[3,['score'=>80,'stars'=>2]],
    'fourth check'=>[4,['score'=>70,'stars'=>1]],
    'many checks'=>[100000,['score'=>70,'stars'=>1]],
];
foreach($cases as $name=>[$input,$expected]) {
    if(A::result($input)!==$expected) throw new RuntimeException('FAILED '.$name);
    echo "PASS $name\n";
}
foreach([[0,0,[false,false,false,false]],[1,0,[true,false,false,false]],[3,1,[true,true,false,true]],[5,2,[true,true,true,true]]] as [$done,$three,$expected]) {
    $badges=A::badges($done,$three);
    if(array_column($badges,'earned')!==$expected) throw new RuntimeException('FAILED badges');
    foreach($badges as $badge) if($badge['progress']>$badge['target']) throw new RuntimeException('FAILED cap');
    echo "PASS badges $done/$three\n";
}
echo "11 groups passed.\n";
