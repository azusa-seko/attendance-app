<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrectionRequestBreak extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_correction_request_id',
        'break_start',
        'break_end',
    ];

    // Blade表示用の休憩開始時刻
    public function getBreakInAttribute()
    {
        return $this->break_start;
    }

    // Blade表示用の休憩終了時刻
    public function getBreakOutAttribute()
    {
        return $this->break_end;
    }

    public function attendanceCorrectionRequest(): BelongsTo
    {
        return $this->belongsTo(AttendanceCorrectionRequest::class);
    }
}
