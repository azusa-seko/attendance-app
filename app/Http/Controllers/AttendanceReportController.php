<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class AttendanceReportController extends Controller
{
    /**
     * マイ勤怠レポートを表示する
     */
    public function index()
    {
        $userId = Auth::id();

        $startDate = Carbon::now()->startOfMonth()->subMonths(6);
        $endDate = Carbon::now()->startOfMonth()->subSecond();

        $records = AttendanceRecord::where('user_id', $userId)
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        $summary = $this->calculateSummary($records);

        $monthlyTrend = $this->calculateMonthlyTrend(
            $records,
            $startDate
        );

        $anomalies = $this->calculateAnomalies($records);

        return view('reports.index', compact(
            'summary',
            'monthlyTrend',
            'anomalies'
        ));
    }

    /**
     * 基本サマリーを計算する
     */
    private function calculateSummary($records): array
    {
        $completedRecords = $records->filter(function ($record) {
            return $record->clock_out !== null;
        });

        $totalWorkSeconds = $completedRecords->sum('total_time');

        $totalOvertimeSeconds = $completedRecords->sum(function ($record) {
            return max(0, $record->total_time - 28800);
        });

        $workDays = $completedRecords->count();

        return [
            'total_work_minutes' => (int) floor($totalWorkSeconds / 60),
            'total_overtime_minutes' => (int) floor(
                $totalOvertimeSeconds / 60
            ),
            'avg_work_minutes' => $workDays > 0
                ? (int) floor($totalWorkSeconds / 60 / $workDays)
                : 0,
        ];
    }

    /**
     * 月次推移を計算する
     */
    private function calculateMonthlyTrend(
        $records,
        Carbon $startDate
    ): array {
        $completedRecords = $records->filter(function ($record) {
            return $record->clock_out !== null;
        });

        $monthlyTrend = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $startDate->copy()->addMonths($i);

            $monthlyRecords = $completedRecords->filter(function ($record) use ($month) {
                return Carbon::parse($record->date)->format('Y-m')
                    === $month->format('Y-m');
            });

            $workSeconds = $monthlyRecords->sum('total_time');

            $overtimeSeconds = $monthlyRecords->sum(function ($record) {
                return max(0, $record->total_time - 28800);
            });

            $monthlyTrend[] = [
                'month' => $month->format('Y年n月'),
                'work_minutes' => (int) floor($workSeconds / 60),
                'overtime_minutes' => (int) floor($overtimeSeconds / 60),
            ];
        }

        return $monthlyTrend;
    }

    /**
     * 今月の異常検知を計算する
     */
    private function calculateAnomalies($records): array
    {
        $thisMonth = $records->filter(function ($record) {
            return Carbon::parse($record->date)->isSameMonth(now());
        });

        return [
            'late_count' => $thisMonth->filter(function ($record) {
                return $record->clock_in > '09:00:00';
            })->count(),

            'early_leave_count' => $thisMonth->filter(function ($record) {
                return $record->clock_out !== null
                    && $record->clock_out < '18:00:00';
            })->count(),

            'long_work_count' => $thisMonth->filter(function ($record) {
                return $record->clock_out !== null
                    && $record->total_time > 36000;
            })->count(),
        ];
    }
}
