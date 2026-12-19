<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * ログインユーザー自身の勤怠情報が表示される
     */
    public function test_user_can_see_own_attendance_records(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-12-11',
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('attendance.list'));

        $response->assertOk();

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($ownRecord) {
                return $records->count() === 1
                    && $records->first()['id'] === $ownRecord->id
                    && $records->first()['date'] === '2026/12/10'
                    && $records->first()['clock_in'] === '09:00'
                    && $records->first()['clock_out'] === '18:00';
            }
        );
    }

    /**
     * 勤怠一覧に現在の月が表示される
     */
    public function test_attendance_list_displays_current_month(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get(route('attendance.list'));

        $response->assertOk();

        $response->assertViewHas('date', function ($date) {
            return $date->format('Y-m') === '2026-12';
        });
    }

    /**
     * 前月の勤怠情報が表示される
     */
    public function test_user_can_view_previous_month_attendance_records(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();

        $previousMonthRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('attendance.list', [
            'date' => '2026-11',
        ]));

        $response->assertOk();

        $response->assertViewHas('date', function ($date) {
            return $date->format('Y-m') === '2026-11';
        });

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($previousMonthRecord) {
                return $records->count() === 1
                    && $records->first()['id'] === $previousMonthRecord->id;
            }
        );
    }

    /**
     * 翌月の勤怠情報が表示される
     */
    public function test_user_can_view_next_month_attendance_records(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();

        $nextMonthRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2027-01-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('attendance.list', [
            'date' => '2027-01',
        ]));

        $response->assertOk();

        $response->assertViewHas('date', function ($date) {
            return $date->format('Y-m') === '2027-01';
        });

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($nextMonthRecord) {
                return $records->count() === 1
                    && $records->first()['id'] === $nextMonthRecord->id;
            }
        );
    }

    /**
     * 前月と翌月の遷移先が正しく設定される
     */
    public function test_attendance_list_has_correct_previous_and_next_month(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get(route('attendance.list'));

        $response->assertOk();

        $response->assertViewHas('previousMonth', '2026-11');
        $response->assertViewHas('nextMonth', '2027-01');
    }
}
