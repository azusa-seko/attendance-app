<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'comment',
        'total_time',
        'total_break_time',
    ];

    protected $casts = [
        'total_time' => 'integer',
        'total_break_time' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }

    /**
     * 実働時間と休憩時間を再計算して保存する
     */
    public function recalculateTotalTimes(): void
    {
        $date = Carbon::parse($this->date)->format('Y-m-d');

        // 終了済みの休憩時間を合計
        $totalBreakSeconds = 0;

        foreach ($this->breaks()->get() as $break) {
            if ($break->break_start && $break->break_end) {
                $breakStart = Carbon::parse(
                    $date . ' ' . $break->break_start
                );

                $breakEnd = Carbon::parse(
                    $date . ' ' . $break->break_end
                );

                $totalBreakSeconds += max(
                    0,
                    $breakEnd->timestamp - $breakStart->timestamp
                );
            }
        }

        // 退勤済みの場合だけ実働時間を計算
        $totalWorkSeconds = 0;

        if ($this->clock_in && $this->clock_out) {
            $clockIn = Carbon::parse(
                $date . ' ' . $this->clock_in
            );

            $clockOut = Carbon::parse(
                $date . ' ' . $this->clock_out
            );

            $totalWorkSeconds = max(
                0,
                $clockOut->timestamp
                    - $clockIn->timestamp
                    - $totalBreakSeconds
            );
        }

        // 計算結果を保存
        $this->update([
            'total_time' => $totalWorkSeconds,
            'total_break_time' => $totalBreakSeconds,
        ]);
    }
}
