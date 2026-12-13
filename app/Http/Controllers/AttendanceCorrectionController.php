<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest as AttendanceCorrectionFormRequest;
use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionController extends Controller
{
    /**
     * 勤怠修正申請を登録する
     */
    public function store(
        AttendanceCorrectionFormRequest $request,
        int $id
    ): RedirectResponse {
        $user = auth()->user();

        // ログインユーザー本人の勤怠データを取得
        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->findOrFail($id);

        // すでに承認待ちの申請がある場合は、新しい申請を受け付けない
        if ($attendance->correctionRequests()->where('approval_status', 'pending')->exists()) {
            return redirect()
                ->route('attendance.show', $attendance->id)
                ->with('error', '承認待ちのため修正はできません。');
        }

        // 修正申請をまとめて保存
        DB::transaction(function () use ($request, $attendance, $user) {
            // 修正申請の基本情報を保存
            $application = $attendance->correctionRequests()->create([
                'user_id' => $user->id,
                'new_clock_in' => $request->input('new_clock_in') . ':00',
                'new_clock_out' => $request->input('new_clock_out') . ':00',
                'new_date' => $attendance->date,
                'comment' => $request->input('comment'),
                'approval_status' => 'pending',
            ]);

            // 申請された休憩時間を開始・終了の組み合わせで保存する
            $breakStarts = $request->input('new_break_in', []);
            $breakEnds = $request->input('new_break_out', []);

            foreach ($breakStarts as $index => $breakStart) {
                $breakEnd = $breakEnds[$index] ?? null;

                // 開始・終了ともに空なら保存しない
                if (!$breakStart) {
                    continue;
                }

                $application->breaks()->create([
                    'break_in' => $breakStart . ':00',
                    'break_out' => $breakEnd ? $breakEnd . ':00' : null,
                ]);
            }
        });

        // 勤怠詳細画面へ戻る
        return redirect()->route('attendance.show', $attendance->id);
    }
}
