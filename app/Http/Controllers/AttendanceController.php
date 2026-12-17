<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest as AttendanceCorrectionFormRequest;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * 勤怠登録画面を表示する
     */
    public function index(): View
    {
        $user = auth()->user();

        $formattedDate = now()->isoFormat('YYYY年MM月DD日(ddd)');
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
    public function store(Request $request): RedirectResponse
    {
        return app(AttendanceStampController::class)->store($request);
    }

    /**
     * 勤怠一覧画面を表示する
     */
    public function list(Request $request): View
    {
        $user = auth()->user();

        $date = Carbon::parse(
            $request->query('date', now()->format('Y-m-d'))
        )->startOfMonth();

        // 前月・翌月の表示に使用する日付を取得
        $previousMonth = $date->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $date->copy()->addMonth()->format('Y-m-d');

        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        // 対象月の勤怠記録を取得し、日付ごとに整理する
        $attendances = $user->attendanceRecords()
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->get()
            ->keyBy(function ($attendance) {
                return Carbon::parse($attendance->date)->format('Y-m-d');
            });

        $formattedAttendanceRecords = [];
        $currentDate = $startDate->copy();

        // 月初から月末まで1日ずつ処理し、表示用データを作成する
        while ($currentDate->lte($endDate)) {
            $dateString = $currentDate->format('Y-m-d');
            $attendance = $attendances->get($dateString);

            // DBに保存されている合計時間（秒）を取得
            $totalBreakSeconds = $attendance?->total_break_time ?? 0;
            $totalWorkSeconds = $attendance?->total_time ?? 0;

            $formattedAttendanceRecords[] = [
                'id' => $attendance?->id,
                'date' => $currentDate->isoFormat('M/D(ddd)'),
                'clock_in' => $attendance?->clock_in
                    ? Carbon::parse($attendance->clock_in)->format('H:i')
                    : '',
                'clock_out' => $attendance?->clock_out
                    ? Carbon::parse($attendance->clock_out)->format('H:i')
                    : '',
                'total_break_time' => $totalBreakSeconds > 0
                    ? gmdate('H:i:s', $totalBreakSeconds)
                    : '',
                'total_time' => $totalWorkSeconds > 0
                    ? gmdate('H:i:s', $totalWorkSeconds)
                    : '',
            ];

            $currentDate->addDay();
        }

        return view('user.user-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    /**
     * 勤怠詳細画面を表示する
     */
    public function show(int $id): View
    {
        // 管理者の場合は管理者用の詳細画面を表示
        if (auth()->user()->is_admin) {
            return app(AdminAttendanceController::class)->show($id);
        }

        $user = auth()->user();

        // ログインユーザー本人の勤怠記録だけを取得
        $attendance = AttendanceRecord::with([
            'breaks',
            'correctionRequests' => function ($query) {
                $query->where('approval_status', 'pending')
                    ->with('breaks')
                    ->latest();
            },
        ])
            ->where('user_id', $user->id)
            ->findOrFail($id);

        // 承認待ちの申請があれば、その申請内容を表示する
        $application = $attendance->correctionRequests->first();
        $date = Carbon::parse($attendance->date);

        if ($application) {
            $clockIn = $application->new_clock_in;
            $clockOut = $application->new_clock_out;
            $comment = $application->comment;
            $breakRecords = $application->breaks;
        } else {
            $clockIn = $attendance->clock_in;
            $clockOut = $attendance->clock_out;
            $comment = $attendance->comment;
            $breakRecords = $attendance->breaks;
        }

        // 時刻を画面表示用の「時:分」形式に変換する
        $formatTime = function ($time) {
            return $time
                ? Carbon::parse($time)->format('H:i')
                : '';
        };

        // 申請中かどうかによって、休憩時刻の取得元を切り替える
        $formattedBreaks = $breakRecords->map(function ($break) use ($application, $formatTime) {
            return [
                'break_in' => $formatTime(
                    $application ? $break->break_in : $break->break_start
                ),
                'break_out' => $formatTime(
                    $application ? $break->break_out : $break->break_end
                ),
            ];
        })->values()->toArray();

        $data = [
            'id' => $attendance->id,
            'year' => $date->format('Y年'),
            'date' => $date->format('m月d日'),
            'clock_in' => $formatTime($clockIn),
            'clock_out' => $formatTime($clockOut),
            'breaks' => $formattedBreaks,
            'comment' => $comment ?? '',
            'application' => $application,
        ];

        return view('user.user-detail', compact('user', 'data'));
    }

    /**
     * 勤怠修正申請を登録する
     */
    public function requestCorrection(
        AttendanceCorrectionFormRequest $request,
        int $id
    ): RedirectResponse {
        // 管理者の場合は勤怠を直接修正
        if (auth()->user()->is_admin) {
            return app(AdminAttendanceController::class)->update($request, $id);
        }

        return app(AttendanceCorrectionController::class)->store($request, $id);
    }
}
