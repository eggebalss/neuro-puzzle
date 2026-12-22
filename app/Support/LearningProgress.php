<?php
namespace App\Support;
use App\Models\{Level, Puzzle, Player, PlayerProgress};
use Illuminate\Support\Facades\DB;
class LearningProgress {
    public static function player(): Player { return request()->attributes->get('neuro_player'); }
    public static function record(Puzzle $puzzle): ?PlayerProgress { return self::player()->progress()->where('puzzle_id',$puzzle->id)->first(); }
    public static function levels(): array {
        $levels = Level::where('is_active',true)->withCount(['puzzles'=>fn($q)=>$q->where('is_active',true)])->orderBy('order_number')->get();
        $counts = self::player()->progress()->whereNotNull('completed_at')->whereHas('puzzle',fn($q)=>$q->where('is_active',true))->with('puzzle:id,level_id')->get()->countBy(fn($p)=>$p->puzzle->level_id);
        $open = true; $states = [];
        foreach ($levels as $level) {
            $total = $level->puzzles_count; $done = (int)($counts[$level->id] ?? 0);
            $states[$level->id] = ['open'=>$open,'done'=>$done,'total'=>$total,'percent'=>$total ? (int)round($done*100/$total) : 0];
            if ($total > 0 && $done < $total) $open = false;
        }
        return [$levels,$states];
    }
    public static function ensureLevel(Level $level): void {
        abort_unless($level->is_active,404);
        [, $states] = self::levels();
        abort_unless($states[$level->id]['open'] ?? false,403,'Selesaikan tema sebelumnya terlebih dahulu.');
    }
    public static function ensurePuzzle(Level $level, Puzzle $puzzle): void {
        abort_unless($level->is_active && $puzzle->is_active && (int)$puzzle->level_id === (int)$level->id,404);
        self::ensureLevel($level);
    }
    public static function requireStage(Puzzle $puzzle, string $stage): PlayerProgress {
        $record = self::record($puzzle);
        abort_unless($record && $record->$stage,403,'Selesaikan aktivitas sebelumnya terlebih dahulu.');
        return $record;
    }
    public static function markPuzzle(Puzzle $puzzle,array $stats): void {
        $now = now(); $player = self::player();
        PlayerProgress::query()->insertOrIgnore(['player_id'=>$player->id,'puzzle_id'=>$puzzle->id,'created_at'=>$now,'updated_at'=>$now]);
        $player->progress()->where('puzzle_id',$puzzle->id)->whereNull('puzzle_completed_at')->update($stats+['puzzle_completed_at'=>$now]);
    }
    public static function recordWordCheck(Puzzle $puzzle, bool $correct, ?bool $hintUsed): void {
        self::requireStage($puzzle,'puzzle_completed_at');
        // A conditional atomic update prevents replay from changing the first result.
        $values = ['word_attempts'=>DB::raw('COALESCE(word_attempts, 0) + 1')];
        if ($correct) $values['word_completed_at'] = now();
        if ($hintUsed === true) $values['word_hint_used'] = true;
        elseif ($hintUsed === false) $values['word_hint_used'] = DB::raw('COALESCE(word_hint_used, 0)');
        self::player()->progress()->where('puzzle_id',$puzzle->id)->whereNull('word_completed_at')->update($values);
    }
    public static function markMaterial(Puzzle $puzzle): void {
        $record = self::requireStage($puzzle,'word_completed_at');
        $now = now();
        $assessment = LearningAssessment::result($record->word_attempts);
        self::player()->progress()->where('puzzle_id',$puzzle->id)->whereNull('completed_at')
            ->update(['material_completed_at'=>$now,'completed_at'=>$now] + $assessment);
    }
}
