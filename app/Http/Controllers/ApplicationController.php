<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * 修正申請一覧を表示する
     */
    public function index(): View
    {
        $user = auth()->user();

        // 管理者の場合
        if ($user->is_admin) {
            // 全ユーザーの申請を取得
            $applications = AttendanceCorrectionRequest::with([
                'user',
                'attendanceRecord',
            ])
                ->latest('application_date')
                ->get();

            return view('admin.admin-application-list', compact(
                'applications'
            ));
        }

        // 一般ユーザー本人の申請を取得
        $applications = $user->correctionRequests()
            ->with('attendanceRecord')
            ->latest('application_date')
            ->get();

        // 表示用データを作成
        $formattedApplications = $applications->map(function ($application) {
            return [
                'id' => $application->id,
                'approval_status' => $application->approval_status,
                'date' => Carbon::parse($application->new_date)->format('Y/m/d'),
                'comment' => $application->comment,
                'application_date' => Carbon::parse($application->application_date)->format('Y/m/d'),
            ];
        })->toArray();

        return view('user.user-application-list', compact(
            'user',
            'formattedApplications'
        ));
    }

    /**
     * 申請に紐づく勤怠詳細画面へ移動する
     */
    public function show($id): RedirectResponse
    {
        // ログインユーザー本人の申請だけを取得
        $application = auth()->user()
            ->correctionRequests()
            ->findOrFail($id);

        return redirect()->route(
            'attendance.show',
            $application->attendance_record_id
        );
    }
}
