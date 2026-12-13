<?php

namespace App\Http\Controllers;

use Carbon\CarbonPeriod;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AdminStaffController extends Controller
{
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
     * スタッフ別月次勤怠一覧を表示する
     *
     * @param Request $request
     * @param int $id
     * @return View
     */
    public function staffAttendanceList(Request $request, int $id): View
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
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->get()
            ->keyBy(function (AttendanceRecord $attendance): string {
                return Carbon::parse($attendance->date)->format('Y-m-d');
            });

        // 表示用の勤怠データを作成
        $formattedAttendanceRecords = collect(
            CarbonPeriod::create($startDate, $endDate)
        )->map(function (Carbon $currentDate) use ($attendances): array {
            $dateString = $currentDate->format('Y-m-d');
            $attendance = $attendances->get($dateString);

            $totalBreakSeconds = $attendance?->total_break_time ?? 0;
            $totalWorkSeconds = $attendance?->total_time ?? 0;

            return [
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
        })->values()->all();

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

}