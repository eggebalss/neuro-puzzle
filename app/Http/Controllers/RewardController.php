<?php
namespace App\Http\Controllers;

use App\Support\{LearningProgress, LearningAssessment};

class RewardController extends Controller
{
    public function index()
    {
        $query = LearningProgress::player()->progress()->whereNotNull('completed_at');
        $completed = (clone $query)->count();
        $graded = (clone $query)->whereNotNull('score')->count();
        $stars = (int) (clone $query)->sum('stars');
        $threeStar = (clone $query)->where('stars',3)->count();
        $badges = LearningAssessment::badges($completed,$threeStar);
        $history = $query->with('puzzle.level')->orderByDesc('completed_at')->orderByDesc('id')->paginate(12);
        return view('rewards.index', compact('completed','graded','stars','badges','history'));
    }
}
