<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CltLayup extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'supplier_id', 'species', 'status'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function layers(): HasMany
    {
        return $this->hasMany(CltLayer::class, 'layup_id');
    }

    public function getPlyCountAttribute(): int
    {
        return $this->layers()->count();
    }

    public function getTotalThicknessAttribute(): float
    {
        return $this->layers()->sum('thickness');
    }

    protected static function booted(): void
    {
        static::deleting(function ($layup) {
            $layup->layers()->delete();
        });
    }
}
