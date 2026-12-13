<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 管理者の場合はすべての操作を許可する
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->is_admin) {
            return true;
        }

        return null;
    }

    /**
     * 勤怠の更新を許可する
     */
    public function update(
        User $user,
        AttendanceRecord $attendanceRecord
    ): bool {
        return $attendanceRecord->user_id === $user->id;
    }

    /**
     * 勤怠の削除を許可する
     */
    public function delete(
        User $user,
        AttendanceRecord $attendanceRecord
    ): bool {
        return $attendanceRecord->user_id === $user->id;
    }
}