<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PlayerProgress extends Model {
    protected $table = 'player_progress';
    protected $fillable = ['puzzle_id','puzzle_completed_at','word_completed_at','material_completed_at','completed_at','mode','size','moves','word_attempts','puzzle_seconds','puzzle_hints','placement_attempts','word_hint_used','score','stars'];
    protected function casts(): array { return ['puzzle_completed_at'=>'datetime','word_completed_at'=>'datetime','material_completed_at'=>'datetime','completed_at'=>'datetime','word_attempts'=>'integer','puzzle_seconds'=>'integer','puzzle_hints'=>'integer','placement_attempts'=>'integer','word_hint_used'=>'boolean','score'=>'integer','stars'=>'integer']; }
    public function player() { return $this->belongsTo(Player::class); }
    public function puzzle() { return $this->belongsTo(Puzzle::class); }
}
