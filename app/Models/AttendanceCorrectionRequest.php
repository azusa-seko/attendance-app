<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceCorrectionRequest extends Model
{
    use HasFactory;

    // 申請日時のDBカラム名
    const CREATED_AT = 'application_date';

    protected $fillable = [
        'attendance_record_id',
        'user_id',
        'new_clock_in',
        'new_clock_out',
        'new_date',
        'comment',
        'approval_status',
    ];

    protected $casts = [
        'new_date' => 'date',
    ];

    // DBの承認状態を画面表示用の日本語に変換
    public function getApprovalStatusAttribute(): string
    {
        $status = $this->attributes['approval_status'] ?? '';

        return match ($status) {
            'pending' => '承認待ち',
            'approved' => '承認済み',
            default => $status,
        };
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequestBreak::class);
    }

    // Bladeで使用する名前のリレーション
    public function proposalBreaks(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequestBreak::class);
    }
}
