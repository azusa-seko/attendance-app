<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Http\Requests\AttendanceCorrectionRequest as AttendanceCorrectionFormRequest;
use Illuminate\Support\Facades\DB;

class AdminAttendanceController extends Controller
{

    /**
 * 日次勤怠一覧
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
    )->get();

    // 秒数で保存されている合計時間を表示用に変換
foreach ($attendanceRecords as $attendance) {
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
}

    return view('admin.admin-attendance-list', compact(
        'date',
        'previousDay',
        'nextDay',
        'users',
        'attendanceRecords'
    ));
}
    /**
     * スタッフ一覧
     */
    public function staffList(): View
    {
        $users = User::where('is_admin', 0)
            ->orderBy('id')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
 * スタッフ別月次勤怠一覧
 */
public function staffAttendanceList(Request $request, $id): View
{
    // 対象スタッフを取得
    $user = User::where('is_admin', 0)->findOrFail($id);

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

    // 対象スタッフの勤怠記録を取得
    $attendances = $user->attendanceRecords()
        ->with('breaks')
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

    $currentDate = $startDate->copy();

    while ($currentDate->lte($endDate)) {

        $dateString = $currentDate->format('Y-m-d');
        $attendance = $attendances->get($dateString);

        $totalBreakSeconds = $attendance?->total_break_time ?? 0;
        $totalWorkSeconds = $attendance?->total_time ?? 0;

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

        $currentDate->addDay();
    }

    return view('admin.staff-attendance-list', compact(
        'user',
        'date',
        'previousMonth',
        'nextMonth',
        'formattedAttendanceRecords'
    ));
}

/**
 * 修正申請の詳細画面
 */
public function applicationDetail($id): View
{
    $application = AttendanceCorrectionRequest::with([
        'user',
        'attendanceRecord',
        'proposalBreaks',
    ])->findOrFail($id);

    $user = $application->user;

    $application->new_clock_in = $application->new_clock_in
    ? Carbon::parse($application->new_clock_in)->format('H:i')
    : '';

    $application->new_clock_out = $application->new_clock_out
    ? Carbon::parse($application->new_clock_out)->format('H:i')
    : '';

    return view('admin.admin-application-detail', compact(
        'application',
        'user'
    ));
}

/**
 * 修正申請を承認する
 */
public function approveApplication($id)
{
    DB::transaction(function () use ($id) {
        $application = AttendanceCorrectionRequest::with([
            'attendanceRecord',
            'proposalBreaks',
        ])->findOrFail($id);

        // 承認済みの場合は処理しない
        if ($application->getRawOriginal('approval_status') !== 'pending') {
            return;
        }

        $attendance = $application->attendanceRecord;

        // 勤怠データを申請内容に更新
        $attendance->update([
            'date' => $application->new_date,
            'clock_in' => $application->new_clock_in,
            'clock_out' => $application->new_clock_out,
            'comment' => $application->comment,
        ]);

        // 既存の休憩を削除
        $attendance->breaks()->delete();

        // 申請された休憩を登録
        foreach ($application->proposalBreaks as $proposalBreak) {
            if (!$proposalBreak->break_in || !$proposalBreak->break_out) {
                continue;
            }

            $attendance->breaks()->create([
                'break_start' => $proposalBreak->break_in,
                'break_end' => $proposalBreak->break_out,
            ]);
        }

        // 勤怠時間を再計算
        $attendance->recalculateTotalTimes();

        // 申請を承認済みにする
        $application->approval_status = 'approved';
        $application->approved_at = now()->toDateString();
        $application->save();
    });

    return redirect('/stamp_correction_request/approve/' . $id)
        ->with('success', '申請を承認しました。');
}

public function show($id): View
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

public function update(AttendanceCorrectionFormRequest $request, $id)
{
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
}
