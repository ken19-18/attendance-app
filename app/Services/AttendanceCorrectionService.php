<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;


// 勤怠修正・申請
class AttendanceCorrectionService
{
    public function storeCorrectionRequest($attendanceRecord, $validated)
    {
        DB::transaction(function () use ($attendanceRecord, $validated) {

            $application = $attendanceRecord->attendanceCorrectRequests()->create([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
                'status' => 'pending',
            ]);

            $breakRows = [];

            $breakIns = $validated['new_break_in'] ?? [];
            $breakOuts = $validated['new_break_out'] ?? [];

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                if ($breakIn === null || $breakOut === null) {
                    continue;
                }

                $breakRows[] = [
                    'break_start' => $breakIn,
                    'break_end' => $breakOut,
                ];
            }

            $application->breaks()->createMany($breakRows);
        });
    }

    public function approveCorrectionRequest($application, $approvedBy)
    {
        DB::transaction(function () use ($application, $approvedBy) {

            $attendanceRecord = $application->attendanceRecord;

            $attendanceRecord->update([
                'clock_in' => $application->clock_in,
                'clock_out' => $application->clock_out,
                'admin_comment' => $application->comment,
            ]);

            $attendanceRecord->breaks()->delete();

            $breakRows = $application->breaks
                ->map(function ($requestBreak) {
                    return [
                        'break_start' => $requestBreak->break_start,
                        'break_end' => $requestBreak->break_end,
                    ];
                })
                ->all();

            $attendanceRecord->breaks()->createMany($breakRows);

            $application->update([
                'status' => 'approved',
                'approved_by' => $approvedBy,
            ]);
        });
    }

    public function updateAttendance($attendanceRecord, $validated)
    {
        DB::transaction(function () use ($attendanceRecord, $validated) {

            $attendanceRecord->update([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'] ?? null,
                'admin_comment' => $validated['comment'],
            ]);

            $attendanceRecord->breaks()->delete();

            $breakIns = $validated['new_break_in'] ?? [];
            $breakOuts = $validated['new_break_out'] ?? [];

            $breakRows = [];

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                if (!$breakIn && !$breakOut) {
                    continue;
                }

                $breakRows[] = [
                    'break_start' => $breakIn,
                    'break_end' => $breakOut,
                ];
            }

            $attendanceRecord->breaks()->createMany($breakRows);
        });
    }
}
