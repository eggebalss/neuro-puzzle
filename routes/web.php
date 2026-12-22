<?php

use App\Http\Controllers\LevelController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PuzzleController;
use App\Http\Controllers\WordPuzzleController;
use Illuminate\Http\Request;
use App\Http\Middleware\IdentifyPlayer;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\RewardController;
use App\Support\LearningProgress;
use Illuminate\Support\Facades\Route;

Route::middleware(IdentifyPlayer::class)->group(function () {
Route::view('/', 'welcome')->name('home');
Route::post('/player', function (Request $request) {
    $data = $request->validate(['name' => ['required', 'string', 'max:40']]);
    LearningProgress::player()->update(['name'=>$data['name']]);
    $request->session()->put('player_name', $data['name']);
    return redirect()->route('levels.index');
})->name('player.store');

Route::get('/rewards', [RewardController::class, 'index'])->name('rewards.index');
Route::get('/levels', [LevelController::class, 'index'])->name('levels.index');
Route::get('/levels/{level}', [LevelController::class, 'show'])->name('levels.show');
Route::get('/levels/{level}/puzzles/{puzzle}', [PuzzleController::class, 'show'])->name('puzzles.show');
Route::get('/levels/{level}/puzzles/{puzzle}/play/{mode}', [PuzzleController::class, 'play'])
    ->whereIn('mode', ['grid', 'jigsaw'])->name('puzzles.play');

Route::get('/levels/{level}/puzzles/{puzzle}/word', [WordPuzzleController::class, 'show'])->name('puzzles.word');
Route::post('/levels/{level}/puzzles/{puzzle}/word', [WordPuzzleController::class, 'check'])->name('puzzles.word.check');

Route::get('/levels/{level}/puzzles/{puzzle}/material', [MaterialController::class, 'show'])->name('puzzles.material');
Route::get('/levels/{level}/puzzles/{puzzle}/material/summary', [MaterialController::class, 'summary'])->name('puzzles.material.summary');

Route::post('/levels/{level}/puzzles/{puzzle}/round', [ProgressController::class,'start'])->name('puzzles.round.start')->block(10,10);
Route::post('/levels/{level}/puzzles/{puzzle}/round/finish', [ProgressController::class,'finish'])->name('puzzles.round.finish')->block(10,10);
Route::post('/levels/{level}/puzzles/{puzzle}/material/complete', [MaterialController::class,'complete'])->name('puzzles.material.complete');
});

// Preserve old bookmarks without bypassing the object selection flow.
Route::redirect('/puzzle', '/levels')->name('puzzle');
Route::redirect('/jigsaw', '/levels')->name('jigsaw');

// Admin uses Laravel's account session, separate from anonymous player identity.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\AdminController::class,'loginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\AdminController::class,'login'])->middleware('throttle:5,1')->name('authenticate');
    Route::middleware(\App\Http\Middleware\RequireAdmin::class)->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminController::class,'index'])->name('index');
        Route::post('/logout', [\App\Http\Controllers\AdminController::class,'logout'])->name('logout');
        Route::get('/levels/create', [\App\Http\Controllers\AdminController::class,'levelForm'])->name('levels.create');
        Route::post('/levels', [\App\Http\Controllers\AdminController::class,'saveLevel'])->name('levels.store');
        Route::get('/levels/{level}/edit', [\App\Http\Controllers\AdminController::class,'levelForm'])->name('levels.edit');
        Route::put('/levels/{level}', [\App\Http\Controllers\AdminController::class,'saveLevel'])->name('levels.update');
        Route::get('/puzzles/create', [\App\Http\Controllers\AdminController::class,'puzzleForm'])->name('puzzles.create');
        Route::post('/puzzles', [\App\Http\Controllers\AdminController::class,'savePuzzle'])->name('puzzles.store');
        Route::get('/puzzles/{puzzle}/edit', [\App\Http\Controllers\AdminController::class,'puzzleForm'])->name('puzzles.edit');
        Route::put('/puzzles/{puzzle}', [\App\Http\Controllers\AdminController::class,'savePuzzle'])->name('puzzles.update');
    });
});
