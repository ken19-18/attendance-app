<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use Illuminate\Support\Facades\DB;


// 日々の勤怠操作
class AttendanceService
{
    public function processAttendance($user, $action)
    {
        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        DB::transaction(function () use (
            $user,
            $action,
            $today,
            $currentTime
        ) {
            $attendanceRecord = AttendanceRecord::with('breaks')
                ->forUserOnDate($user->id, $today)
                ->lockForUpdate()
                ->first();

            switch ($action) {
                case 'clock_in':
                    if ($attendanceRecord) {
                        return;
                    }

                    AttendanceRecord::create([
                        'user_id' => $user->id,
                        'date' => $today,
                        'clock_in' => $currentTime,
                    ]);

                    break;

                case 'clock_out':
                    if (
                        !$attendanceRecord ||
                        $attendanceRecord->clock_out !== null
                    ) {
                        return;
                    }

                    $activeBreak = $attendanceRecord->breaks
                        ->whereNull('break_end')
                        ->isNotEmpty();

                    if ($activeBreak) {
                        return;
                    }

                    $attendanceRecord->update([
                        'clock_out' => $currentTime,
                    ]);

                    break;

                case 'break_in':
                    if (
                        !$attendanceRecord ||
                        $attendanceRecord->clock_out !== null
                    ) {
                        return;
                    }

                    $activeBreak = $attendanceRecord->breaks
                        ->whereNull('break_end')
                        ->isNotEmpty();

                    if ($activeBreak) {
                        return;
                    }

                    $attendanceRecord->breaks()->create([
                        'break_start' => $currentTime,
                    ]);

                    break;

                case 'break_out':
                    if (
                        !$attendanceRecord ||
                        $attendanceRecord->clock_out !== null
                    ) {
                        return;
                    }

                    $activeBreak = $attendanceRecord->breaks
                        ->whereNull('break_end')
                        ->first();

                    if (!$activeBreak) {
                        return;
                    }

                    $activeBreak->update([
                        'break_end' => $currentTime,
                    ]);

                    break;
            }
        });
    }
}