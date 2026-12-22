<?php
// Fresh installation only. Never reset an existing database or rotate its key.
chdir(dirname(__DIR__));
if (PHP_VERSION_ID < 80401) { fwrite(STDERR,"Gunakan PHP 8.4.1 atau lebih baru (disarankan PHP 8.4 terbaru).\n"); exit(1); }
$extensions=['pdo_sqlite','mbstring','dom','xml','xmlwriter','fileinfo','openssl','curl','zip'];
$missing=array_filter($extensions,fn($e)=>!extension_loaded($e));
if ($missing) { fwrite(STDERR,'Aktifkan ekstensi php.ini: '.implode(', ',$missing).PHP_EOL); exit(1); }
if (file_exists('.env') || file_exists('database/database.sqlite')) { fwrite(STDERR,"Instalasi sudah pernah dimulai. Untuk melanjutkan, gunakan langkah manual README (jangan hapus database).\n"); exit(1); }
function run(string $cmd): void { passthru($cmd,$code); if($code!==0){fwrite(STDERR,"Perintah gagal: $cmd\n");exit($code);} }
run('composer install --no-interaction --prefer-dist');
if(!copy('.env.example','.env')) exit(1);
if(!touch('database/database.sqlite')) exit(1);
$php=escapeshellarg(PHP_BINARY);
run("$php artisan key:generate");
run("$php artisan migrate --seed");
run("$php artisan storage:link");
run("$php scripts/sync-game-assets.php");
echo "Untuk membuat admin, isi NEURO_ADMIN_EMAIL dan NEURO_ADMIN_PASSWORD di .env, lalu jalankan php artisan db:seed --class=AdminSeeder.\n";
echo "Instalasi selesai. Jalankan MULAI.bat atau php artisan serve.\n";
