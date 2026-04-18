<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'contact', 'address', 'certification'];

    public function layups(): HasMany
    {
        return $this->hasMany(CltLayup::class);
    }

    protected static function booted(): void
    {
        static::deleting(function ($supplier) {
            $supplier->layups->each->delete();
        });
    }
}
