<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Puzzle extends Model
{
    protected $fillable = ['level_id', 'name', 'activity', 'image_path', 'description', 'grid_size', 'jigsaw_size', 'is_active'];

    protected function casts(): array
    {
        return ['grid_size' => 'integer', 'jigsaw_size' => 'integer', 'is_active' => 'boolean'];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function material(): HasOne
    {
        return $this->hasOne(Material::class);
    }
}
