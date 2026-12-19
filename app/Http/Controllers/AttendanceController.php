<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\AttendanceCorrectRequest;
use App\Services\AttendanceCalculationService;
use App\Services\AttendanceCorrectionService;
use App\Services\AttendanceService;
class AttendanceController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $today = now()->toDateString();

        $attendanceRecord = AttendanceRecord::with('breaks')
            ->forUserOnDate($user->id, $today)
            ->first();

        $attendanceStatus = '勤務外';

        if ($attendanceRecord) {
            if ($attendanceRecord->clock_out !== null) {
                $attendanceStatus = '退勤済';
            } else {
                $activeBreak = $attendanceRecord->breaks
                    ->whereNull('break_end')
                    ->isNotEmpty();

                if ($activeBreak) {
                    $attendanceStatus = '休憩中';
                } else {
                    $attendanceStatus = '出勤中';
                }
            }
        }

        $user->setAttribute('attendance_status', $attendanceStatus);

        $formattedDate = now()->format('Y年m月d日');
        $formattedTime = now()->format('H:i');

        return view('user.attendance-register', compact(
            'user',
            'formattedDate',
            'formattedTime'
        ));
    }

    public function store(Request $request, AttendanceService $attendanceService)
    {
        $request->validate([
            'action' => 'required|in:clock_in,clock_out,break_in,break_out',
        ]);

        $attendanceService->processAttendance(
            auth()->user(),
            $request->action
        );

        return redirect()->route('attendance.index');
    }

    public function list(Request $Request, AttendanceCalculationService $calculationService)
    {
        $user = auth()->user();

        $date = Carbon::parse(
            $Request->query('date', now()->format('Y-m'))
        )->startOfMonth();

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        $formattedAttendanceRecords = $attendanceRecords->map(
            function ($attendanceRecord) use ($calculationService) {
                $totalBreakSeconds = $calculationService
                    ->calculateBreakSeconds($attendanceRecord);

                $totalWorkSeconds = $calculationService
                    ->calculateWorkSeconds($attendanceRecord);

                return [
                    'id' => $attendanceRecord->id,
                    'date' => $attendanceRecord->date->format('Y/m/d'),
                    'clock_in' => $attendanceRecord->clock_in
                        ? Carbon::parse($attendanceRecord->clock_in)->format('H:i')
                        : '',
                    'clock_out' => $attendanceRecord->clock_out
                        ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
                        : '',
                    'total_break_time' => $totalBreakSeconds > 0
                        ? $calculationService->formatDuration($totalBreakSeconds)
                        : '',
                    'total_time' => $totalWorkSeconds !== null
                        ? $calculationService->formatDuration($totalWorkSeconds)
                        : '',
                ];
            }
        );

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    public function detail($id)
    {
        $user = auth()->user();

        $attendanceRecord = AttendanceRecord::with([
            'breaks',
            'attendanceCorrectRequests.breaks',
        ])
            ->where('user_id', $user->id)
            ->findOrFail($id);

        $application = $attendanceRecord->attendanceCorrectRequests
            ->where('status', 'pending')
            ->sortByDesc('created_at')
            ->first();

        $source = $application ?? $attendanceRecord;

        $date = $attendanceRecord->date;

        $breaks = $source->breaks->map(function ($break) {
            return [
                'break_in' => $break->break_start
                    ? Carbon::parse($break->break_start)->format('H:i')
                    : '',
                'break_out' => $break->break_end
                    ? Carbon::parse($break->break_end)->format('H:i')
                    : '',
            ];
        })->toArray();

        $data = [
            'id' => $attendanceRecord->id,
            'application' => $application,
            'year' => $date->format('Y年'),
            'date' => $date->format('m月d日'),
            'clock_in' => $source->clock_in
                ? Carbon::parse($source->clock_in)->format('H:i')
                : '',
            'clock_out' => $source->clock_out
                ? Carbon::parse($source->clock_out)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $application?->comment
            ?? $attendanceRecord->admin_comment
            ?? '',
        ];

        return view('user.user-detail', compact('user', 'data'));
    }

    public function update(AttendanceCorrectionRequest $request, $id, AttendanceCorrectionService $correctionService)
    {
        $validated = $request->validated();

        $user = auth()->user();

        $attendanceRecord = AttendanceRecord::where('user_id', $user->id)
            ->findOrFail($id);

        $hasPendingRequest = $attendanceRecord->attendanceCorrectRequests()
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingRequest) {
            return redirect()
                ->route('attendance.detail', $attendanceRecord->id);
        }

        $correctionService->storeCorrectionRequest($attendanceRecord, $validated);

        return redirect()
            ->route('attendance.detail', $attendanceRecord->id);
    }

    public function applicationDetail($id)
    {
        $user = auth()->user();

        $application = AttendanceCorrectRequest::with('attendanceRecord')
            ->whereHas('attendanceRecord', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->findOrFail($id);

        return redirect()->route('attendance.detail', [
            'id' => $application->attendance_record_id,
        ]);
    }

    public function applicationList()
    {
        $user = auth()->user();

        $applications = AttendanceCorrectRequest::with([
            'attendanceRecord',
        ])
            ->whereHas('attendanceRecord', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->latest()
            ->get();

        $formattedApplications = $applications->map(function ($application) {
            return [
                'id' => $application->id,
                'attendance_record_id' => $application->attendance_record_id,
                'approval_status' => $application->status === 'pending'
                    ? '承認待ち'
                    : '承認済み',
                'date' => $application->attendanceRecord->date->format('Y/m/d'),
                'comment' => $application->comment,
                'application_date' => $application->created_at->format('Y/m/d'),
            ];
        });

        return view('user.user-application-list', compact(
            'formattedApplications',
            'user'
        ));
    }
}