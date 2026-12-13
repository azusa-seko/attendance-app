<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceRecordController extends Controller
{
    /**
     * 勤怠一覧を取得する
     */
    public function index(
        IndexAttendanceRecordRequest $request
    ): AnonymousResourceCollection {
        $validated = $request->validated();

        $attendanceRecords = AttendanceRecord::with([
            'user',
            'breaks',
        ])
            ->when(
                $validated['user_id'] ?? null,
                fn ($query, $userId) => $query->where('user_id', $userId)
            )
            ->when(
                $validated['date'] ?? null,
                fn ($query, $date) => $query->where('date', $date)
            )
            ->when(
                $validated['month'] ?? null,
                fn ($query, $month) => $query->where(
                    'date',
                    'like',
                    $month . '%'
                )
            )
            ->latest('date')
            ->paginate($validated['per_page'] ?? 20);

        return AttendanceRecordResource::collection($attendanceRecords);
    }

    /**
     * 勤怠詳細を取得する
     */
    public function show(
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $attendanceRecord->load([
            'user',
            'breaks',
            'correctionRequests',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 勤怠を新規登録する
     */
    public function store(
        StoreAttendanceRecordRequest $request
    ): \Illuminate\Http\JsonResponse {
        $validated = $request->validated();

        $attendanceRecord = $request->user()
            ->attendanceRecords()
            ->create($validated);

        $attendanceRecord->load([
            'user',
            'breaks',
        ]);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(201);
    }


    /**
     * 勤怠を更新する
     */
    public function update(
        UpdateAttendanceRecordRequest $request,
        AttendanceRecord $attendanceRecord
    ): \Illuminate\Http\JsonResponse {
        $this->authorize('update', $attendanceRecord);

        $attendanceRecord->update($request->validated());
        $attendanceRecord->recalculateTotalTimes();

        $attendanceRecord->load([
            'user',
            'breaks',
        ]);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response();
    }

    /**
     * 勤怠を削除する
     */
    public function destroy(
        \Illuminate\Http\Request $request,
        AttendanceRecord $attendanceRecord
    ): \Illuminate\Http\Response {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }

}