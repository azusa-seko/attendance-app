<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class AttendanceStampController extends Controller
{
    /**
     * 勤怠操作を処理する
     */
    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        // 出勤
        if ($request->input('action') === 'clock_in') {
            $user->attendanceRecords()->firstOrCreate(
                [
                    'date' => today()->toDateString(),
                ],
                [
                    'clock_in' => now()->format('H:i:s'),
                ]
            );
        }

        // 休憩開始
        elseif ($request->input('action') === 'break_in') {
            // 出勤後かつ退勤前で、休憩中でない場合に開始する
            $attendance = $user->attendanceRecords()
                ->whereDate('date', today())
                ->first();

            if ($attendance && $attendance->clock_out === null) {
                $hasActiveBreak = $attendance->breaks()
                    ->whereNull('break_end')
                    ->exists();

                if (!$hasActiveBreak) {
                    $attendance->breaks()->create([
                        'break_start' => now()->format('H:i:s'),
                    ]);
                }
            }
        }

        // 休憩終了
        elseif ($request->input('action') === 'break_out') {
            // 未終了の休憩がある場合、その休憩を終了する
            $attendance = $user->attendanceRecords()
                ->whereDate('date', today())
                ->first();

            if ($attendance && $attendance->clock_out === null) {
                $activeBreak = $attendance->breaks()
                    ->whereNull('break_end')
                    ->latest('break_start')
                    ->first();

                if ($activeBreak) {
                    $activeBreak->update([
                        'break_end' => now()->format('H:i:s'),
                    ]);

                    // 実働時間と休憩時間を再計算して保存
                    $attendance->recalculateTotalTimes();
                }
            }
        }

        // 退勤
        elseif ($request->input('action') === 'clock_out') {
            // 休憩中でない場合に退勤時刻を登録する
            $attendance = $user->attendanceRecords()
                ->whereDate('date', today())
                ->first();

            if ($attendance && $attendance->clock_out === null) {
                $hasActiveBreak = $attendance->breaks()
                    ->whereNull('break_end')
                    ->exists();

                if (!$hasActiveBreak) {
                    $attendance->update([
                        'clock_out' => now()->format('H:i:s'),
                    ]);

                    // 実働時間と休憩時間を再計算して保存
                    $attendance->recalculateTotalTimes();
                }
            }
        }

        return redirect()->route('attendance.index');
    }
}
