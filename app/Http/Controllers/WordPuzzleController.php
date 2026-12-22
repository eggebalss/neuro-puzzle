<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Models\Puzzle;
use App\Support\LearningProgress;
use App\Support\WordPuzzle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WordPuzzleController extends Controller
{
    private function ensureAvailable(Level $level, Puzzle $puzzle): void
    {
        LearningProgress::ensurePuzzle($level, $puzzle);
        LearningProgress::requireStage($puzzle, 'puzzle_completed_at');
    }

    public function show(Level $level, Puzzle $puzzle)
    {
        $this->ensureAvailable($level, $puzzle);
        $targets = WordPuzzle::targets($puzzle->name, $puzzle->activity);
        $objectType = Str::contains(Str::lower($level->theme), 'hewan') ? 'hewan' : 'objek';
        $questions = [
            'answer' => "Apa nama {$objectType} tersebut?",
            'sentence_answer' => "Apa nama {$objectType} tersebut dan sedang apa?",
        ];
        $boards = [];
        foreach ($targets as $field => $target) {
            $groups = WordPuzzle::groups($target);
            $letters = array_merge(...$groups);
            abort_if(count($letters) === 0 || count($letters) > ($field === 'sentence_answer' ? 164 : 80), 422, 'Jawaban belum sesuai untuk permainan susun huruf.');
            $boards[] = [
                'field' => $field,
                'question' => $questions[$field],
                'tiles' => WordPuzzle::shuffled($letters),
                'firstLetter' => $letters[0],
                'wordLengths' => array_map('count', $groups),
            ];
        }
        $hasActivity = count($boards) > 1;

        return view('puzzles.word', compact('level', 'puzzle', 'boards', 'hasActivity'));
    }

    public function check(Request $request, Level $level, Puzzle $puzzle)
    {
        $this->ensureAvailable($level, $puzzle);
        $targets = WordPuzzle::targets($puzzle->name, $puzzle->activity);
        $rules = ['hint_used' => ['sometimes', 'boolean']];
        foreach ($targets as $field => $target) {
            $rules[$field] = ['required', 'string', 'max:512'];
        }
        $data = $request->validate($rules);

        $results = [];
        foreach ($targets as $field => $target) {
            $results[$field] = WordPuzzle::matches($target, $data[$field]);
        }
        $correct = !in_array(false, $results, true);

        // Count one attempt for checking the entire set of questions.
        LearningProgress::recordWordCheck($puzzle, $correct, array_key_exists('hint_used', $data) ? (bool) $data['hint_used'] : null);

        return response()->json(['correct' => $correct, 'results' => $results]);
    }
}
