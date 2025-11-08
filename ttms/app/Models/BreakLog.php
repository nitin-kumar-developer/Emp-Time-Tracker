<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BreakLog extends Model
{
    protected $fillable = [
        'time_session_id',
        'type',
        'start_time',
        'end_time',
        'duration_minutes',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    public function timeSession()
    {
        return $this->belongsTo(TimeSession::class);
    }
}
