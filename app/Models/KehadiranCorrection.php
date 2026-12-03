<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KehadiranCorrection extends Model
{
    protected $table = 'kehadiran_corrections';

    protected $fillable = [
        'user_id',
        'previous_status',
        'new_status',
        'previous_note',
        'new_note',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
