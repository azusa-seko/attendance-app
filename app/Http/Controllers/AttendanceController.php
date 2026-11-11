<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /**
     * 勤怠登録画面を表示する
     */
    public function index()
    {
        $user = auth()->user();
        // 現在の日付
        $formattedDate = now()->format('Y年m月d日');

        // 現在の時刻
        $formattedTime = now()->format('H:i:s');

        return view('user.attendance-register', compact(
            'user',
            'formattedDate',
            'formattedTime'
        ));

    }

    /**
     * 勤怠操作を処理する
     */
    public function store(Request $request)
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
                }
            }
        }

        // 退勤
        elseif ($request->input('action') === 'clock_out') {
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
                }
            }
        }

        return redirect()->route('attendance.index');
    }
}