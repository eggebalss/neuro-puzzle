<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Player extends Model {
    protected $fillable = ['name','token_hash'];
    protected $hidden = ['token_hash'];
    public function progress() { return $this->hasMany(PlayerProgress::class); }
}
