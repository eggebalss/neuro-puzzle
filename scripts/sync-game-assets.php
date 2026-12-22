<?php
// Game code remains canonical in resources/js. Browser loads native ES modules.
$root = dirname(__DIR__);
$target = $root.'/public/js/game';
if (!is_dir($target) && !mkdir($target,0755,true)) exit(1);
foreach (glob($root.'/resources/js/*.js') as $file) {
    if (!copy($file,$target.'/'.basename($file))) { fwrite(STDERR,"Gagal menyalin $file\n"); exit(1); }
}
echo "Aset permainan siap.\n";
