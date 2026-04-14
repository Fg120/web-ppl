<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogLingkungan extends Model
{
    protected $table = 'log_lingkungan';

    protected $fillable = [
        'gudang_id',
        'suhu',
        'kelembaban',
    ];

    protected function casts(): array
    {
        return [
            'suhu' => 'decimal:2',
            'kelembaban' => 'decimal:2',
        ];
    }

    /**
     * Get the gudang that owns this log.
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class);
    }
}
