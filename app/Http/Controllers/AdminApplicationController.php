<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminApplicationController extends Controller
{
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

        return redirect()
            ->route('admin.application.detail', $id)
            ->with('success', '申請を承認しました。');
    }
}
