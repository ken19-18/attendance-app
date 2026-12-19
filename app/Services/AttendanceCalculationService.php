<?php

namespace App\Services;

use Carbon\Carbon;

// 勤怠時間の計算
class AttendanceCalculationService
{
    /**
     * 休憩時間の合計秒数を計算する。
     */
    public function calculateBreakSeconds($attendanceRecord)
    {
        $totalBreakSeconds = 0;

        foreach ($attendanceRecord->breaks as $breakRecord) {
            if ($breakRecord->break_end !== null) {
                $date = $attendanceRecord->date->format('Y-m-d');

                $breakStart = Carbon::parse(
                    $date . ' ' . $breakRecord->break_start
                );

                $breakEnd = Carbon::parse(
                    $date . ' ' . $breakRecord->break_end
                );

                $totalBreakSeconds += $breakStart->diffInSeconds($breakEnd);
            }
        }

        return $totalBreakSeconds;
    }

    public function calculateWorkSeconds($attendanceRecord)
    {
        if (
            $attendanceRecord->clock_in === null ||
            $attendanceRecord->clock_out === null
        ) {
            return null;
        }

        $date = $attendanceRecord->date->format('Y-m-d');

        $clockIn = Carbon::parse(
            $date . ' ' . $attendanceRecord->clock_in
        );

        $clockOut = Carbon::parse(
            $date . ' ' . $attendanceRecord->clock_out
        );

        $totalBreakSeconds = $this->calculateBreakSeconds(
            $attendanceRecord
        );

        return max(
            0,
            $clockIn->diffInSeconds($clockOut) - $totalBreakSeconds
        );
    }

    /**
     * 秒数を「時間:分」の形式に変換する。
     */
    public function formatDuration($seconds)
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return sprintf('%d:%02d', $hours, $minutes);
    }
}
