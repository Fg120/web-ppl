<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gudang extends Model
{
    protected $table = 'gudang';

    protected $fillable = [
        'nama',
        'kode',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the log lingkungan for this gudang.
     */
    public function logLingkungan(): HasMany
    {
        return $this->hasMany(LogLingkungan::class);
    }

    /**
     * Scope a query to only include active gudang.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
