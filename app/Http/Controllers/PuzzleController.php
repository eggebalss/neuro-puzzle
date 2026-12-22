<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Models\Puzzle;
use App\Support\LearningProgress;

class PuzzleController extends Controller
{
    private function ensureAvailable(Level $level, Puzzle $puzzle): void
    {
        LearningProgress::ensurePuzzle($level,$puzzle);
    }

    public function show(Level $level, Puzzle $puzzle)
    {
        $this->ensureAvailable($level, $puzzle);
        $progress = LearningProgress::record($puzzle);
        return view('puzzles.show', compact('level', 'puzzle','progress'));
    }

    public function play(Level $level, Puzzle $puzzle, string $mode)
    {
        $this->ensureAvailable($level, $puzzle);
        abort_unless(in_array($mode, ['grid', 'jigsaw'], true), 404);
        // Keep the existing game engines' supported difficulty ranges.
        $size = $mode === 'grid' ? $puzzle->grid_size : $puzzle->jigsaw_size;
        $size = max(2, min($mode === 'grid' ? 5 : 4, (int) $size));
        $view = $mode === 'grid' ? 'puzzle' : 'jigsaw';
        return view($view, compact('level', 'puzzle', 'size'));
    }
}
