<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrectionRequestBreak extends Model
{
    use HasFactory;

    /**
     * 一括代入を許可する項目
     */
    protected $fillable = [
        'attendance_correction_request_id',
        'break_start',
        'break_end',
    ];

    public function attendanceCorrectionRequest(): BelongsTo
    {
        return $this->belongsTo(AttendanceCorrectionRequest::class);
    }
}