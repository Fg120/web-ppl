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
        'ventilasi',
        'kipas',
        'kipas2',
        'pemanas',
        'alarm',
        'is_manual_ventilasi',
        'is_manual_kipas',
        'is_manual_kipas2',
        'is_manual_pemanas',
        'min_suhu',
        'max_suhu',
        'min_kelembaban',
        'max_kelembaban',
        'last_alert_at',
        'anomaly_started_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'ventilasi' => 'integer',
            'kipas' => 'integer',
            'kipas2' => 'boolean',
            'pemanas' => 'boolean',
            'alarm' => 'boolean',
            'is_manual_ventilasi' => 'boolean',
            'is_manual_kipas' => 'boolean',
            'is_manual_kipas2' => 'boolean',
            'is_manual_pemanas' => 'boolean',
            'min_suhu' => 'float',
            'max_suhu' => 'float',
            'min_kelembaban' => 'float',
            'max_kelembaban' => 'float',
            'last_alert_at' => 'datetime',
            'anomaly_started_at' => 'datetime',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted()
    {
        static::creating(function ($gudang) {
            if (auth()->check()) {
                $gudang->created_by = auth()->id();
            }
        });

        static::updating(function ($gudang) {
            if (auth()->check() && auth()->user()->role === User::ROLE_MANDOR) {
                $gudang->updated_by = auth()->id();
            }
        });
    }

    /**
     * Get the user who created this gudang.
     */
    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this gudang.
     */
    public function updater(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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
