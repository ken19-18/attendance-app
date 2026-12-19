<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    /**
     * マイ勤怠レポート画面を表示する。
     *
     * ログインユーザーの過去6ヶ月分の勤怠データを取得し、
     * 基本サマリー、月次推移、今月の異常検知を集計する。
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $now = Carbon::now();
        $startMonth = $now->copy()->startOfMonth()->subMonths(5);
        $endMonth = $now->copy()->endOfMonth();

        /** @var EloquentCollection<int, AttendanceRecord> $records */
        $records = AttendanceRecord::with('breaks')
            ->where('user_id', $request->user()->id)
            ->whereBetween('date', [
                $startMonth->toDateString(),
                $endMonth->toDateString(),
            ])
            ->get();

        $dailyStats = $records
            ->map(
                fn(AttendanceRecord $record): ?array =>
                    $this->calculateDailyStats($record)
            )
            ->filter()
            ->values();

        $summary = $this->calculateSummary($dailyStats);

        $monthlyTrend = $this->calculateMonthlyTrend(
            $dailyStats,
            $startMonth
        );

        $anomalies = $this->calculateAnomalies(
            $dailyStats,
            $now
        );

        return view('reports.index', compact(
            'summary',
            'monthlyTrend',
            'anomalies'
        ));
    }

    /**
     * 1日分の実労働時間と残業時間を計算する。
     *
     * 休憩時間を差し引き、勤務が完了していない勤怠データは
     * 集計対象から除外する。
     *
     * @param AttendanceRecord $record
     * @return array{
     *     date: Carbon,
     *     month: string,
     *     clock_in: Carbon,
     *     clock_out: Carbon,
     *     work_minutes: int,
     *     overtime_minutes: int
     * }|null
     */
    private function calculateDailyStats(AttendanceRecord $record): ?array
    {
        if (!$record->clock_in || !$record->clock_out) {
            return null;
        }
        
        $date = $record->date->format('Y-m-d');

        $clockIn = Carbon::parse($date . ' ' . $record->clock_in);
        $clockOut = Carbon::parse($date . ' ' . $record->clock_out);

        $breakMinutes = $record->breaks
            ->filter(fn($break): bool => !empty($break->break_end))
            ->sum(function ($break) use ($date): int {
                $breakStart = Carbon::parse(
                    $date . ' ' . $break->break_start
                );

                $breakEnd = Carbon::parse(
                    $date . ' ' . $break->break_end
                );

                return $breakStart->diffInMinutes($breakEnd);
            });

        $workMinutes = max(
            0,
            $clockIn->diffInMinutes($clockOut) - $breakMinutes
        );

        return [
            'date' => $record->date,
            'month' => $record->date->format('Y-m'),
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
            'work_minutes' => $workMinutes,
            'overtime_minutes' => max(0, $workMinutes - 480),
        ];
    }

    /**
     * 過去6ヶ月分の基本サマリーを計算する。
     *
     * @param Collection<int, array> $dailyStats
     * @return array{
     *     total_work_minutes: int,
     *     total_overtime_minutes: int,
     *     avg_work_minutes: int
     * }
     */
    private function calculateSummary(Collection $dailyStats): array
    {
        $totalWorkMinutes = $dailyStats->sum('work_minutes');
        $totalOvertimeMinutes = $dailyStats->sum('overtime_minutes');
        $workDayCount = $dailyStats->count();

        return [
            'total_work_minutes' => $totalWorkMinutes,
            'total_overtime_minutes' => $totalOvertimeMinutes,
            'avg_work_minutes' => $workDayCount > 0
                ? (int) floor($totalWorkMinutes / $workDayCount)
                : 0,
        ];
    }

    /**
     * 過去6ヶ月分の月次推移を計算する。
     *
     * 勤怠データが存在しない月も0分として表示する。
     *
     * @param Collection<int, array> $dailyStats
     * @param Carbon $startMonth
     * @return array<int, array{
     *     month: string,
     *     work_minutes: int,
     *     overtime_minutes: int
     * }>
     */
    private function calculateMonthlyTrend(
        Collection $dailyStats,
        Carbon $startMonth
    ): array {
        $monthlyTotals = $dailyStats
            ->groupBy('month')
            ->map(fn(Collection $records): array => [
                'work_minutes' => $records->sum('work_minutes'),
                'overtime_minutes' => $records->sum('overtime_minutes'),
            ]);

        return collect(range(0, 5))
            ->map(function (int $i) use ($startMonth, $monthlyTotals): array {
                $month = $startMonth->copy()
                    ->addMonths($i)
                    ->format('Y-m');

                return [
                    'month' => $month,
                    'work_minutes' => $monthlyTotals->get($month)['work_minutes'] ?? 0,
                    'overtime_minutes' => $monthlyTotals->get($month)['overtime_minutes'] ?? 0,
                ];
            })
            ->all();
    }

    /**
     * 今月の遅刻・早退・長時間労働の回数を計算する。
     *
     * @param Collection<int, array> $dailyStats
     * @param Carbon $now
     * @return array{
     *     late_count: int,
     *     early_leave_count: int,
     *     long_work_count: int
     * }
     */
    private function calculateAnomalies(
        Collection $dailyStats,
        Carbon $now
    ): array {
        $thisMonthRecords = $dailyStats->filter(
            fn(array $record): bool =>
                $record['date']->isSameMonth($now)
        );

        return [
            'late_count' => $thisMonthRecords
                ->filter(
                    fn(array $record): bool =>
                        $record['clock_in']->format('H:i:s') > '09:00:00'
                )
                ->count(),

            'early_leave_count' => $thisMonthRecords
                ->filter(
                    fn(array $record): bool =>
                        $record['clock_out']->format('H:i:s') < '18:00:00'
                )
                ->count(),

            'long_work_count' => $thisMonthRecords
                ->filter(
                    fn(array $record): bool =>
                        $record['work_minutes'] > 600
                )
                ->count(),
        ];
    }
}
