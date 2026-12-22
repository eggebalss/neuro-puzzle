<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Level extends Model
{
    protected $fillable = ['name', 'theme', 'description', 'order_number', 'is_active'];

    protected function casts(): array
    {
        return ['order_number' => 'integer', 'is_active' => 'boolean'];
    }

    public function puzzles(): HasMany
    {
        return $this->hasMany(Puzzle::class);
    }
}
