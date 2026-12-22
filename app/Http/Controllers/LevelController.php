<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Support\LearningProgress;

class LevelController extends Controller
{
    public function index()
    {
        [$levels,$states] = LearningProgress::levels();
        return view('levels.index', compact('levels','states'));
    }

    public function show(Level $level)
    {
        LearningProgress::ensureLevel($level);
        $puzzles = $level->puzzles()->where('is_active', true)->orderBy('id')->get();

        $progress = LearningProgress::player()->progress()->whereIn('puzzle_id',$puzzles->modelKeys())->get()->keyBy('puzzle_id');
        return view('levels.show', compact('level', 'puzzles','progress'));
    }
}
