<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceBasicFunctionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * 現在の日付と時刻が画面に表示される
     */
    public function test_attendance_page_displays_current_date_and_time(): void
    {
        Carbon::setTestNow('2026-12-18 09:30:00');

        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get(route('attendance.index'));

        $response->assertOk();

        $response->assertViewHas('formattedDate', '2026年12月18日');
        $response->assertViewHas('formattedTime', '09:30');
    }

    /**
     * 勤務外のユーザーには「勤務外」と表示される
     */
    public function test_attendance_status_is_off_duty(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get(route('attendance.index'));

        $response->assertOk();

        $response->assertViewHas('user', function ($viewUser) {
            return $viewUser->attendance_status === '勤務外';
        });
    }

    /**
     * 出勤中のユーザーには「出勤中」と表示される
     */
    public function test_attendance_status_is_working(): void
    {
        $user = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('attendance.index'));

        $response->assertOk();

        $response->assertViewHas('user', function ($viewUser) {
            return $viewUser->attendance_status === '出勤中';
        });
    }

    /**
     * 休憩中のユーザーには「休憩中」と表示される
     */
    public function test_attendance_status_is_on_break(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => null,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('attendance.index'));

        $response->assertOk();

        $response->assertViewHas('user', function ($viewUser) {
            return $viewUser->attendance_status === '休憩中';
        });
    }

    /**
     * 退勤済みのユーザーには「退勤済」と表示される
     */
    public function test_attendance_status_is_finished(): void
    {
        $user = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('attendance.index'));

        $response->assertOk();

        $response->assertViewHas('user', function ($viewUser) {
            return $viewUser->attendance_status === '退勤済';
        });
    }

    /**
     * 出勤処理を行うと勤怠情報が登録される
     */
    public function test_user_can_clock_in(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        $response->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);
    }

    /**
     * 同じ日に二重で出勤できない
     */
    public function test_user_cannot_clock_in_twice_on_same_day(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $user = User::factory()->create();

        $this->actingAs($user);

        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-12-18 10:00:00');

        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        $this->assertDatabaseCount('attendance_records', 1);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
        ]);
    }

    /**
     * 休憩開始処理を行うと休憩情報が登録される
     */
    public function test_user_can_start_break(): void
    {
        Carbon::setTestNow('2026-12-18 12:00:00');

        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        $response->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '12:00:00',
            'break_end' => null,
        ]);
    }

    /**
     * 休憩終了処理を行うと休憩終了時刻が登録される
     */
    public function test_user_can_end_break(): void
    {
        Carbon::setTestNow('2026-12-18 13:00:00');

        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
        ]);

        $breakRecord = $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => null,
        ]);

        $this->actingAs($user);

        $response = $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $response->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('breaks', [
            'id' => $breakRecord->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);
    }

    /**
     * 1日に複数回の休憩を取得できる
     */
    public function test_user_can_take_break_multiple_times(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->actingAs($user);

        Carbon::setTestNow('2026-12-18 15:00:00');

        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        Carbon::setTestNow('2026-12-18 15:30:00');

        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $this->assertDatabaseCount('breaks', 2);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '15:00:00',
            'break_end' => '15:30:00',
        ]);
    }

    /**
     * 退勤処理を行うと退勤時刻が登録される
     */
    public function test_user_can_clock_out(): void
    {
        Carbon::setTestNow('2026-12-18 18:00:00');

        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }
}
