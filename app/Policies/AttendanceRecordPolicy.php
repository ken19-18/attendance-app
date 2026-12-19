<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

/**
 * 勤怠レコードの操作権限を管理するPolicy
 */
class AttendanceRecordPolicy
{
    /**
     * 管理者の操作を全て許可する
     * 
     * @param  User $user
     * @return bool|null 
     */

    public function before(User $user): ?bool
    {
        if ($user->admin_status) {
            return true;
        }

        return null;
    }



    /**
     * 勤怠レコードの更新を許可する
     * 
     * @param User $user
     * @param AttendanceRecord $attendanceRecord　対象の勤怠レコード
     * @return bool　更新を許可するかどうか
     */
    public function update(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->id === $attendanceRecord->user_id;
    }

    /**
     * 勤怠レコーの削除を許可する
     * 
     * @param User $user 操作するユーザー 
     * @param AttendanceRecord $attendanceRecord 対象の勤怠レコード
     * @return bool 削除を許可するかどうか
     */
    public function delete(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->id === $attendanceRecord->user_id;
    }
}
