<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest as AttendanceCorrectionFormRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
    /**
     * 日次勤怠一覧を表示する
     *
     * @param Request $request
     * @return View
     */
    public function attendanceList(Request $request): View
    {
        // 表示する日付を取得（指定がなければ今日）
        $date = Carbon::parse(
            $request->query('date', now()->format('Y-m-d'))
        )->startOfDay();

        // 前日・翌日を取得
        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        // 一般ユーザーを取得
        $users = User::where('is_admin', 0)
            ->orderBy('id')
            ->get();

        // 選択日の勤怠記録を取得
        $attendanceRecords = AttendanceRecord::whereDate(
            'date',
            $date->toDateString()
        )->get()->map(function (AttendanceRecord $attendance): AttendanceRecord {
            $totalBreakSeconds = (int) $attendance->getRawOriginal('total_break_time');
            $totalTimeSeconds = (int) $attendance->getRawOriginal('total_time');

            // この取得結果だけ、合計時間を文字列として扱う
            $attendance->mergeCasts([
                'total_break_time' => 'string',
                'total_time' => 'string',
            ]);

            $attendance->setAttribute(
                'total_break_time',
                $totalBreakSeconds > 0 ? gmdate('H:i:s', $totalBreakSeconds) : ''
            );

            $attendance->setAttribute(
                'total_time',
                $totalTimeSeconds > 0 ? gmdate('H:i:s', $totalTimeSeconds) : ''
            );

            return $attendance;
        });

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }

    /**
     * 勤怠詳細を表示する
     *
     * @param int $id
     * @return View
     */
    public function show(int $id): View
    {
        $attendance = AttendanceRecord::with(['user', 'breaks'])
            ->findOrFail($id);

        $user = $attendance->user;

        $date = Carbon::parse($attendance->date);

        $attendanceRecord = [
            'id' => $attendance->id,
            'year' => $date->format('Y年'),
            'date' => $date->format('n月j日'),
            'clock_in' => $attendance->clock_in
                ? Carbon::parse($attendance->clock_in)->format('H:i')
                : '',
            'clock_out' => $attendance->clock_out
                ? Carbon::parse($attendance->clock_out)->format('H:i')
                : '',
            'breaks' => $attendance->breaks->map(function ($break) {
                return [
                    'break_in' => $break->break_start
                        ? Carbon::parse($break->break_start)->format('H:i')
                        : '',
                    'break_out' => $break->break_end
                        ? Carbon::parse($break->break_end)->format('H:i')
                        : '',
                ];
            })->toArray(),
            'comment' => $attendance->comment ?? '',
        ];

        return view('admin.admin-detail', compact(
            'user',
            'attendanceRecord'
        ));
    }

    /**
     * 勤怠情報を更新する
     *
     * @param AttendanceCorrectionFormRequest $request
     * @param int $id
     * @return RedirectResponse
     */
    public function update(
        AttendanceCorrectionFormRequest $request,
        int $id
    ): RedirectResponse {
        $attendance = AttendanceRecord::findOrFail($id);

        $validated = $request->validated();

        DB::transaction(function () use ($attendance, $validated) {
            // 勤怠情報を更新
            $attendance->update([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
            ]);

            // 既存の休憩データを削除
            $attendance->breaks()->delete();

            // 新しい休憩データを登録
            $breakIns = $validated['new_break_in'] ?? [];
            $breakOuts = $validated['new_break_out'] ?? [];

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                // 開始・終了の両方が入力されている場合だけ登録
                if (empty($breakIn) || empty($breakOut)) {
                    continue;
                }

                $attendance->breaks()->create([
                    'break_start' => $breakIn,
                    'break_end' => $breakOut,
                ]);
            }

            // 実働時間と休憩時間を再計算して保存
            $attendance->recalculateTotalTimes();
        });

        return redirect()
            ->route('attendance.show', $attendance->id)
            ->with('success', '勤怠を修正しました。');
    }
    /**
     * 未打刻スタッフの勤怠詳細を表示する
     */
    public function showUnstamped(int $userId, string $date): View
    {
        $user = User::where('is_admin', 0)->findOrFail($userId);

        $date = Carbon::parse($date)->startOfDay();

        $attendanceRecord = [
            'id' => null,
            'year' => $date->format('Y年'),
            'date' => $date->format('m月d日'),
            'clock_in' => '',
            'clock_out' => '',
            'breaks' => [],
            'comment' => '',
        ];

        return view('admin.admin-detail', compact(
            'user',
            'attendanceRecord'
        ));
    }
}
