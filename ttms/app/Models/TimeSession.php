<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimeSession extends Model
{
    protected $fillable = [
        'user_id',
        'start_time',
        'end_time',
        'total_active_minutes',
        'break_minutes',
        'lunch_minutes',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function breakLogs()
    {
        return $this->hasMany(BreakLog::class);
    }

    public function ticketLogs()
    {
        return $this->hasMany(TicketLog::class);
    }
}
