<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\AttendanceCorrectRequest;
use App\Http\Requests\AdminAttendanceRequest;
use App\Services\AttendanceCalculationService;
use App\Services\AttendanceCorrectionService;

class AdminAttendanceController extends Controller
{
    public function index(Request $request, AttendanceCalculationService $calculationService)
    {
        $date = Carbon::parse(
            $request->query('date', now()->toDateString())
        )->startOfDay();

        $previousDay = $date->copy()->subDay()->toDateString();
        $nextDay = $date->copy()->addDay()->toDateString();

        $users = User::generalUsers()->get();

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->whereIn('user_id', $users->pluck('id'))
            ->whereDate('date', $date->toDateString())
            ->get();

        foreach ($attendanceRecords as $attendanceRecord) {
            $totalBreaksSeconds = $calculationService
                ->calculateBreakSeconds($attendanceRecord);

            $attendanceRecord->total_break_time =
                $calculationService->formatDuration($totalBreaksSeconds);

            $totalWorkSeconds = $calculationService
                ->calculateWorkSeconds($attendanceRecord);

            $attendanceRecord->total_time = $totalWorkSeconds !== null
                ? $calculationService->formatDuration($totalWorkSeconds)
                : null;
        }

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }

    public function detail($id)
    {
        $attendance = AttendanceRecord::with([
            'user',
            'breaks',
        ])->findOrFail($id);

        $breaks = $attendance->breaks->map(function ($break) {
            return [
                'break_in' => $break->break_start
                    ? Carbon::parse($break->break_start)->format('H:i')
                    : '',
                'break_out' => $break->break_end
                    ? Carbon::parse($break->break_end)->format('H:i')
                    : '',
            ];
        })->toArray();

        $attendanceRecord = [
            'id' => $attendance->id,
            'year' => $attendance->date->format('Y年'),
            'date' => $attendance->date->format('m月d日'),
            'clock_in' => $attendance->clock_in
                ? Carbon::parse($attendance->clock_in)->format('H:i')
                : '',
            'clock_out' => $attendance->clock_out
                ? Carbon::parse($attendance->clock_out)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $attendance->admin_comment ?? '',
        ];

        $user = $attendance->user;

        return view('admin.admin-detail', compact(
            'user',
            'attendanceRecord'
        ));
    }

    public function staffList()
    {
        $users = User::generalUsers()->get();

        return view('admin.staff-list', compact('users'));
    }

    public function staffAttendance(Request $request, $id, AttendanceCalculationService $calculationService)
    {
        $user = User::where('admin_status', false)
            ->findOrFail($id);

        $date = Carbon::parse(
            $request->query('date', now()->format('Y-m'))
        )->startOfMonth();

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->forUserInMonth($user->id, $date)
            ->get();

        $formattedAttendanceRecords = $attendanceRecords->map(
            function ($attendanceRecord) use ($calculationService) {
                $totalBreaksSeconds = $calculationService
                    ->calculateBreakSeconds($attendanceRecord);

                $totalWorkSeconds = $calculationService
                    ->calculateWorkSeconds($attendanceRecord);

                return [
                    'id' => $attendanceRecord->id,
                    'date' => $attendanceRecord->date->format('Y-m-d'),
                    'clock_in' => $attendanceRecord->clock_in
                        ? Carbon::parse($attendanceRecord->clock_in)->format('H:i')
                        : '',
                    'clock_out' => $attendanceRecord->clock_out
                        ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
                        : '',
                    'total_break_time' => $totalBreaksSeconds > 0
                        ? $calculationService->formatDuration($totalBreaksSeconds)
                        : '',
                    'total_time' => $totalWorkSeconds !== null
                        ? $calculationService->formatDuration($totalWorkSeconds)
                        : '',
                ];
            }
        );

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    public function applicationList()
    {
        $applications = AttendanceCorrectRequest::with([
            'attendanceRecord.user',
            'breaks',
        ])->latest()->get();

        foreach ($applications as $application) {

            $application->application_date = $application->created_at;

            $application->new_date = $application->attendanceRecord->date;

            $application->new_clock_in = $application->clock_in;
            $application->new_clock_out = $application->clock_out;

            $application->setRelation(
                'user',
                $application->attendanceRecord->user
            );

            $application->setRelation(
                'AttendanceRecord',
                $application->attendanceRecord
            );

            $application->setRelation('proposalBreaks', $application->breaks);
        }

        return view('admin.admin-application-list', compact(
            'applications'
        ));
    }

    public function applicationDetail($id)
    {
        $application = AttendanceCorrectRequest::with([
            'attendanceRecord.user',
            'breaks',
        ])->findOrFail($id);

        $application->new_date = $application->attendanceRecord->date;
        $application->new_clock_in = $application->clock_in;
        $application->new_clock_out = $application->clock_out;

        $application->setRelation('proposalBreaks', $application->breaks);

        $user = $application->attendanceRecord->user;

        return view('admin.admin-application-detail', compact(
            'application',
            'user'
        ));
    }

    public function approve($id, AttendanceCorrectionService $correctionService)
    {
        $application = AttendanceCorrectRequest::with([
            'attendanceRecord',
            'breaks',
        ])->findOrFail($id);

        if ($application->status !== 'pending') {
            return redirect()
                ->route('admin.application.detail', [
                    'attendance_correct_request_id' => $application->id,
                ]);
        }

        $correctionService->approveCorrectionRequest(
            $application,
            auth()->id()
        );

        return redirect()
            ->route('admin.application.detail', [
                'attendance_correct_request_id' => $application->id,
            ]);
    }

    public function update(AdminAttendanceRequest $request, $id, AttendanceCorrectionService $correctionService)
    {
        $validated = $request->validated();

        $attendanceRecord = AttendanceRecord::findOrFail($id);

        $correctionService->updateAttendance(
            $attendanceRecord,
            $validated
        );

        return redirect()
            ->route('admin.attendance.detail', ['id' => $id]);
    }

    public function export(Request $request, AttendanceCalculationService $calculationService)
    {
        $user = User::where('admin_status', false)
            ->findOrFail($request->input('user_id'));

        $date = Carbon::createFromFormat(
            'Y-m',
            $request->input('year_month')
        );

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->forUserInMonth($user->id, $date)
            ->get();

        $csvData = [];

        $csvData[] = [
            '日付',
            '出勤時間',
            '退勤時間',
            '休憩時間',
            '合計勤務時間',
        ];

        foreach ($attendanceRecords as $attendanceRecord) {
            $totalBreakSeconds = $calculationService
                ->calculateBreakSeconds($attendanceRecord);

            $totalWorkSeconds = $calculationService
                ->calculateWorkSeconds($attendanceRecord);

            $csvData[] = [
                $attendanceRecord->date->format('Y/m/d'),
                $attendanceRecord->clock_in
                ? Carbon::parse($attendanceRecord->clock_in)->format('H:i')
                : '',
                $attendanceRecord->clock_out
                ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
                : '',
                $calculationService->formatDuration($totalBreakSeconds),
                $totalWorkSeconds !== null
                ? $calculationService->formatDuration($totalWorkSeconds)
                : '',
            ];
        }

        $filename = $user->name . '_' . $date->format('Y-m') . '_attendance.csv';

        $callback = function () use ($csvData) {
            $file = fopen('php://output', 'w');

            fwrite($file, "\xEF\xBB\xBF");

            foreach ($csvData as $row) {
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->streamDownload(
            $callback,
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }
}

