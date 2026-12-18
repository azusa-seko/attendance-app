<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest as AttendanceCorrectionFormRequest;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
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

        $previousMonth = $date->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $date->copy()->addMonth()->format('Y-m-d');

        $endDate = $date->copy()->endOfMonth();

        // 対象月の勤怠記録を、日付をキーにして取得する
        $attendances = $user->attendanceRecords()
            ->whereBetween('date', [$date->toDateString(), $endDate->toDateString()])
            ->get()
            ->keyBy(function ($attendance) {
                return Carbon::parse($attendance->date)->format('Y-m-d');
            });

        // 月初から月末まで1日ずつ、表示用データを作成する
        $formattedAttendanceRecords = collect(
            CarbonPeriod::create($date, $endDate)
        )->map(function (Carbon $currentDate) use ($attendances): array {
            $dateString = $currentDate->format('Y-m-d');
            $attendance = $attendances->get($dateString);

            $totalBreakSeconds = $attendance?->total_break_time ?? 0;
            $totalWorkSeconds = $attendance?->total_time ?? 0;

            return [
                'id' => $attendance?->id ?? 'date/' . $dateString,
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
        })->values()->all();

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
        if (auth()->user()->is_admin) {
            return app(AdminAttendanceController::class)->show($id);
        }

        $user = auth()->user();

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
        $source = $application ?? $attendance;
        $date = Carbon::parse($attendance->date);

        $data = [
            'id' => $attendance->id,
            'year' => $date->format('Y年'),
            'date' => $date->format('m月d日'),
            'clock_in' => $this->formatTime($application?->new_clock_in ?? $attendance->clock_in),
            'clock_out' => $this->formatTime($application?->new_clock_out ?? $attendance->clock_out),
            'breaks' => $source->breaks->map(function ($break) use ($application): array {
                return [
                    'break_in' => $this->formatTime(
                        $application ? $break->break_in : $break->break_start
                    ),
                    'break_out' => $this->formatTime(
                        $application ? $break->break_out : $break->break_end
                    ),
                ];
            })->values()->toArray(),
            'comment' => $source->comment ?? '',
            'application' => $application,
        ];

        return view('user.user-detail', compact('user', 'data'));
    }

    /**
     * 勤怠記録がない日の詳細画面を表示する
     */
    public function showUnstamped(Request $request, string $date): View
    {
        if (auth()->user()->is_admin) {
            return app(AdminAttendanceController::class)->showUnstamped(
                (int) $request->query('user'),
                $date
            );
        }
        $user = auth()->user();
        $date = Carbon::parse($date);
        $data = [
            'id' => null,
            'year' => $date->format('Y年'),
            'date' => $date->format('m月d日'),
            'clock_in' => '',
            'clock_out' => '',
            'breaks' => [],
            'comment' => '',
            'application' => null,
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
        if (auth()->user()->is_admin) {
            return app(AdminAttendanceController::class)->update($request, $id);
        }

        return app(AttendanceCorrectionController::class)->store($request, $id);
    }

    /**
     * 時刻を画面表示用の「時:分」形式に変換する
     */
    private function formatTime(?string $time): string
    {
        return $time ? Carbon::parse($time)->format('H:i') : '';
    }
}