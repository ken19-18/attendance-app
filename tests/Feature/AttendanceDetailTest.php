<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠詳細画面の名前がログインユーザーの氏名になっている
     */
    public function test_attendance_detail_displays_logged_in_user_name(): void
    {
        $user = User::factory()->create([
            'name' => 'テストユーザー',
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertOk();

        $response->assertViewHas('user', function ($viewUser) {
            return $viewUser->name === 'テストユーザー';
        });
    }

    /**
     * 勤怠詳細画面の日付が選択した日付になっている
     */
    public function test_attendance_detail_displays_selected_date(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertOk();

        $response->assertViewHas('data', function ($data) {
            return $data['year'] === '2026年'
                && $data['date'] === '12月10日';
        });
    }

    /**
     * 勤怠詳細画面の出勤・退勤時刻が正しく表示される
     */
    public function test_attendance_detail_displays_clock_in_and_clock_out(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertOk();

        $response->assertViewHas('data', function ($data) {
            return $data['clock_in'] === '09:00'
                && $data['clock_out'] === '18:00';
        });
    }

    /**
     * 勤怠詳細画面の休憩時刻が正しく表示される
     */
    public function test_attendance_detail_displays_break_times(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertOk();

        $response->assertViewHas('data', function ($data) {
            return count($data['breaks']) === 1
                && $data['breaks'][0]['break_in'] === '12:00'
                && $data['breaks'][0]['break_out'] === '13:00';
        });
    }
}
