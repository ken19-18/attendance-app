<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\BreakRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ログインユーザーがマイ勤怠レポートを表示できること
     */
    public function test_user_can_view_attendance_report(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk()
            ->assertViewIs('reports.index')
            ->assertViewHasAll([
                'summary',
                'monthlyTrend',
                'anomalies',
            ]);
    }

    /**
     * 他のユーザーの勤怠データが集計されないこと
     */
    public function test_report_only_uses_authenticated_users_attendance_records(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk()
            ->assertViewHas('summary', function ($summary) {
                return $summary['total_work_minutes'] === 540;
            });
    }

    /**
     * 労働時間から休憩時間が差し引かれること
     */
    public function test_report_subtracts_break_time_from_work_time(): void
    {
        $user = User::factory()->create();

        $record = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        BreakRecord::create([
            'attendance_record_id' => $record->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk()
            ->assertViewHas('summary', function ($summary) {
                return $summary['total_work_minutes'] === 480
                    && $summary['total_overtime_minutes'] === 0
                    && $summary['avg_work_minutes'] === 480;
            });
    }

    /**
     * 未退勤の勤怠データが集計対象から除外されること
     */
    public function test_incomplete_attendance_is_excluded_from_report(): void
    {
        $user = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk()
            ->assertViewHas('summary', function ($summary) {
                return $summary['total_work_minutes'] === 0
                    && $summary['total_overtime_minutes'] === 0
                    && $summary['avg_work_minutes'] === 0;
            });
    }

    /**
     * 過去6ヶ月分の月次推移が表示されること
     */
    public function test_report_displays_six_monthly_trends(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk()
            ->assertViewHas('monthlyTrend', function ($monthlyTrend) {
                return count($monthlyTrend) === 6;
            });
    }

    /**
     * 今月の遅刻・早退・長時間労働が集計されること
     */
    public function test_report_counts_monthly_attendance_anomalies(): void
    {
        $user = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:30:00',
            'clock_out' => '17:30:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk()
            ->assertViewHas('anomalies', function ($anomalies) {
                return $anomalies['late_count'] === 1
                    && $anomalies['early_leave_count'] === 1
                    && $anomalies['long_work_count'] === 0;
            });
    }
}
