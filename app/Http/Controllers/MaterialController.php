<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Models\Puzzle;
use App\Support\LearningProgress;
use App\Support\MaterialMedia;

class MaterialController extends Controller
{
    private function ensureAvailable(Level $level, Puzzle $puzzle): void
    {
        LearningProgress::ensurePuzzle($level,$puzzle);
    }

    public function show(Level $level, Puzzle $puzzle)
    {
        $this->ensureAvailable($level, $puzzle);
        LearningProgress::requireStage($puzzle,'word_completed_at');
        $material = $puzzle->material;
        $explanation = trim($material?->explanation ?? '');
        $audioUrl = MaterialMedia::url($material?->audio_path, ['mp3', 'wav', 'ogg', 'm4a']);
        $videoUrl = MaterialMedia::url($material?->video_path, ['mp4', 'webm']);
        $captionUrl = $videoUrl
            ? MaterialMedia::url(preg_replace('/\.[^.]+$/', '.vtt', $material->video_path), ['vtt'])
            : null;

        return view('materials.show', compact('level', 'puzzle', 'explanation', 'audioUrl', 'videoUrl', 'captionUrl'));
    }

    public function complete(Level $level, Puzzle $puzzle)
    {
        $this->ensureAvailable($level,$puzzle);
        LearningProgress::markMaterial($puzzle);
        return redirect()->route('puzzles.material.summary',[$level,$puzzle]);
    }

    public function summary(Level $level, Puzzle $puzzle)
    {
        $this->ensureAvailable($level, $puzzle);
        $record = LearningProgress::requireStage($puzzle,'completed_at');
        $next = $level->puzzles()->where('is_active', true)->whereNotIn('id',LearningProgress::player()->progress()->whereNotNull('completed_at')->select('puzzle_id'))->orderBy('id')->first();
        return view('materials.summary', compact('level', 'puzzle', 'next', 'record'));
    }
}
