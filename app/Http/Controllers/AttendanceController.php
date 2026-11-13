<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\AttendanceRecord;
use App\Http\Requests\AttendanceCorrectionRequest as AttendanceCorrectionFormRequest;
use App\Models\AttendanceCorrectionRequest as AttendanceCorrection;
use Illuminate\Support\Facades\DB;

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

        /**
     * 勤怠一覧画面を表示する
     */
    public function list(Request $request)
    {
        // ログイン中のユーザーを取得
        $user = auth()->user();

        // 表示する年月を取得（指定がなければ今月）
        $date = Carbon::parse(
            $request->query('date', now()->format('Y-m-d'))
        )->startOfMonth();

        // 前月・翌月を取得
        $previousMonth = $date->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $date->copy()->addMonth()->format('Y-m-d');

        // 表示する月の初日と末日
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        // 対象月の勤怠記録を取得
        $attendances = $user->attendanceRecords()
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->get()
            ->keyBy(function ($attendance) {
                return Carbon::parse($attendance->date)->format('Y-m-d');
            });

        // 表示用の勤怠データを作成
        $formattedAttendanceRecords = [];

        // 月初から月末まで1日ずつ処理
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {

            $dateString = $currentDate->format('Y-m-d');

            // 該当日の勤怠記録を取得
            $attendance = $attendances->get($dateString);

            // 初期値
            $totalBreakSeconds = 0;
            $totalWorkSeconds = 0;

            if ($attendance) {

                // 休憩時間を合計
                foreach ($attendance->breaks as $break) {

                    // 休憩終了時刻がある場合だけ計算
                    if ($break->break_start && $break->break_end) {

                        $breakStart = Carbon::parse(
                            $dateString . ' ' . $break->break_start
                        );

                        $breakEnd = Carbon::parse(
                            $dateString . ' ' . $break->break_end
                        );

                        $totalBreakSeconds += max(
                            0,
                            $breakEnd->timestamp - $breakStart->timestamp
                        );
                    }
                }

                // 退勤済みの場合だけ実働時間を計算
                if ($attendance->clock_in && $attendance->clock_out) {

                    $clockIn = Carbon::parse(
                        $dateString . ' ' . $attendance->clock_in
                    );

                    $clockOut = Carbon::parse(
                        $dateString . ' ' . $attendance->clock_out
                    );

                    $totalWorkSeconds = max(
                        0,
                        $clockOut->timestamp
                            - $clockIn->timestamp
                            - $totalBreakSeconds
                    );
                }
            }

            // 表示用データを作成
            $formattedAttendanceRecords[] = [
                'id' => $attendance?->id,
                'date' => $currentDate->format('m/d'),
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

            // 次の日へ進める
            $currentDate->addDay();
        }

        // 勤怠一覧画面に情報を渡す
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
    public function show($id)
    {
        // ログイン中のユーザーを取得
        $user = auth()->user();

        // ログインユーザー本人の勤怠記録だけを取得
        $attendance = AttendanceRecord::with([
            'breaks',
            'correctionRequests' => function ($query) {
                $query->where('status', 'pending')
                    ->with('breaks')
                    ->latest();
            },
        ])
        ->where('user_id', $user->id)
        ->findOrFail($id);

    // 承認待ちの申請を取得
    $application = $attendance->correctionRequests->first();

    // 表示する日付を整える
    $date = Carbon::parse($attendance->date);

    // 承認待ちがある場合は申請内容を表示する
    if ($application) {
        $clockIn = $application->requested_clock_in;
        $clockOut = $application->requested_clock_out;
        $comment = $application->comment;
        $breakRecords = $application->breaks;
    } else {
        // 承認待ちがない場合は元の勤怠記録を表示する
        $clockIn = $attendance->clock_in;
        $clockOut = $attendance->clock_out;
        $comment = $attendance->comment;
        $breakRecords = $attendance->breaks;
    }



    // 時刻を表示用に整える
    $formatTime = function ($time) {
        return $time
            ? Carbon::parse($time)->format('H:i')
            : '';
    };

    // 休憩時間を表示用の配列にする
    $formattedBreaks = $breakRecords->map(function ($break) use ($application, $formatTime) {
        return [
            'break_in' => $formatTime(
                $application ? $break->break_start : $break->break_start
            ),
            'break_out' => $formatTime($break->break_end),
        ];
    })->values()->toArray();

    // Bladeに渡すデータを作成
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

    public function requestCorrection(AttendanceCorrectionFormRequest $request, $id)
{
    $user = auth()->user();

    // ログイン中のユーザー本人の勤怠データを取得
    $attendance = AttendanceRecord::where('user_id', $user->id)
        ->findOrFail($id);

    // すでに承認待ちの申請がある場合は、新しい申請を受け付けない
    if ($attendance->correctionRequests()->where('status', 'pending')->exists()) {
        return redirect()
            ->route('attendance.show', $attendance->id)
            ->with('error', '承認待ちのため修正はできません。');
    }

    // 修正申請をまとめて保存
    DB::transaction(function () use ($request, $attendance, $user) {

        // 修正申請の基本情報を保存
        $application = $attendance->correctionRequests()->create([
            'user_id' => $user->id,
            'requested_clock_in' => $request->input('new_clock_in') . ':00',
            'requested_clock_out' => $request->input('new_clock_out') . ':00',
            'date' => $attendance->date,
            'comment' => $request->input('comment'),
            'status' => 'pending',
        ]);

        // 休憩時間を保存
        $breakStarts = $request->input('new_break_in', []);
        $breakEnds = $request->input('new_break_out', []);

        foreach ($breakStarts as $index => $breakStart) {

            $breakEnd = $breakEnds[$index] ?? null;

            // 開始・終了ともに空なら保存しない
            if (!$breakStart) {
                continue;
            }

            $application->breaks()->create([
                'break_start' => $breakStart . ':00',
                'break_end' => $breakEnd ? $breakEnd . ':00' : null,
            ]);
        }
    });

    // 勤怠詳細画面へ戻る
    return redirect()->route('attendance.show', $attendance->id);
}
}