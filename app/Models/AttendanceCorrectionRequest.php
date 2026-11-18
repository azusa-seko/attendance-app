<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceCorrectionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_record_id',
        'user_id',
        'requested_clock_in',
        'requested_clock_out',
        'date',
        'comment',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    // DBのstatusを画面表示用の日本語に変換
    public function getApprovalStatusAttribute(): string
    {
        return match ($this->status) {
            'pending' => '承認待ち',
            'approved' => '承認済み',
            default => $this->status,
        };
    }

    // 申請日時
    public function getApplicationDateAttribute()
    {
        return $this->created_at;
    }

    // 修正申請の日付
    public function getNewDateAttribute()
    {
        return $this->date;
    }

    // 修正申請の出勤時刻
    public function getNewClockInAttribute()
    {
        return $this->requested_clock_in;
    }

    // 修正申請の退勤時刻
    public function getNewClockOutAttribute()
    {
        return $this->requested_clock_out;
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
