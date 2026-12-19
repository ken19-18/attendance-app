<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 管理者が勤怠を直接修正できる
     */
    public function test_admin_can_update_attendance_record(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->actingAs($admin);

        $response = $this->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:30',
            'new_break_in' => ['12:30'],
            'new_break_out' => ['13:30'],
            'comment' => '管理者による修正',
        ]);

        $response->assertRedirect(
            route('admin.attendance.detail', ['id' => $attendanceRecord->id])
        );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'admin_comment' => '管理者による修正',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '12:30:00',
            'break_end' => '13:30:00',
        ]);
    }

    /**
     * 管理者の直接修正時に既存の休憩情報が置き換わる
     */
    public function test_admin_update_replaces_existing_break_records(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $oldBreak = $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->actingAs($admin);

        $this->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:30', '15:00'],
            'new_break_out' => ['13:00', '15:15'],
            'comment' => '休憩時間を修正',
        ]);

        $this->assertDatabaseMissing('breaks', [
            'id' => $oldBreak->id,
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '12:30:00',
            'break_end' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '15:00:00',
            'break_end' => '15:15:00',
        ]);
    }

    /**
     * 一般ユーザーが勤怠修正を申請できる
     */
    public function test_user_can_submit_attendance_correction_request(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:30',
            'new_break_in' => ['12:30'],
            'new_break_out' => ['13:30'],
            'comment' => '出勤時間の修正をお願いします。',
        ]);

        $response->assertRedirect(
            route('attendance.detail', $attendanceRecord->id)
        );

        $application = AttendanceCorrectRequest::where(
            'attendance_record_id',
            $attendanceRecord->id
        )->firstOrFail();

        $this->assertSame('pending', $application->status);
        $this->assertSame('09:30:00', $application->clock_in);
        $this->assertSame('18:30:00', $application->clock_out);
        $this->assertSame(
            '出勤時間の修正をお願いします。',
            $application->comment
        );

        $this->assertDatabaseHas('attendance_correct_request_breaks', [
            'attendance_correct_request_id' => $application->id,
            'break_start' => '12:30:00',
            'break_end' => '13:30:00',
        ]);
    }

    /**
     * 修正申請時に元の勤怠レコードは変更されない
     */
    public function test_user_correction_request_does_not_change_original_attendance(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $this->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:30',
            'new_break_in' => [],
            'new_break_out' => [],
            'comment' => '修正申請',
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }

    /**
     * 承認時に勤怠情報と休憩情報が反映される
     */
    public function test_approval_updates_attendance_and_break_records(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $oldBreak = $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '承認する修正内容',
            'status' => 'pending',
        ]);

        $application->breaks()->create([
            'break_start' => '12:30:00',
            'break_end' => '13:30:00',
        ]);

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.application.approve', [
                'attendance_correct_request_id' => $application->id,
            ])
        );

        $response->assertRedirect(
            route('admin.application.detail', [
                'attendance_correct_request_id' => $application->id,
            ])
        );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'admin_comment' => '承認する修正内容',
        ]);

        $this->assertDatabaseMissing('breaks', [
            'id' => $oldBreak->id,
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '12:30:00',
            'break_end' => '13:30:00',
        ]);

        $this->assertDatabaseHas('attendance_correct_requests', [
            'id' => $application->id,
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
    }

    /**
     * 承認済み申請を再承認しても勤怠情報は変更されない
     */
    public function test_approved_application_cannot_be_approved_again(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '承認済み申請',
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);

        $this->actingAs($admin);

        $this->post(
            route('admin.application.approve', [
                'attendance_correct_request_id' => $application->id,
            ])
        );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->assertDatabaseHas('attendance_correct_requests', [
            'id' => $application->id,
            'status' => 'approved',
        ]);
    }

    /**
     * 承認待ちの申請がある場合は二重申請できない
     */
    public function test_user_cannot_submit_another_request_while_pending_request_exists(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '先の申請',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        $response = $this->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'new_break_in' => [],
            'new_break_out' => [],
            'comment' => '2回目の申請',
        ]);

        $response->assertRedirect(
            route('attendance.detail', $attendanceRecord->id)
        );

        $this->assertDatabaseCount('attendance_correct_requests', 1);
    }

    /**
     * 出勤時刻より前の退勤時刻を使った申請は拒否される
     */
    public function test_user_cannot_submit_request_with_clock_out_before_clock_in(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->from(
            route('attendance.detail', $attendanceRecord->id)
        )->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '18:00',
            'new_clock_out' => '09:00',
            'new_break_in' => [],
            'new_break_out' => [],
            'comment' => '不正な時刻',
        ]);

        $response->assertRedirect(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertSessionHasErrors('new_clock_in');

        $this->assertDatabaseCount('attendance_correct_requests', 0);
    }

    /**
     * 休憩終了時刻が入力されていない申請は拒否される
     */
    public function test_user_cannot_submit_request_with_incomplete_break_time(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->from(
            route('attendance.detail', $attendanceRecord->id)
        )->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => [null],
            'comment' => '休憩終了時刻なし',
        ]);

        $response->assertRedirect(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertSessionHasErrors();

        $this->assertDatabaseCount('attendance_correct_requests', 0);
    }

    /**
     * 備考が未入力の申請は拒否される
     */
    public function test_user_cannot_submit_request_without_comment(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user);

        $response = $this->from(
            route('attendance.detail', $attendanceRecord->id)
        )->post('/attendance/' . $attendanceRecord->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => [],
            'new_break_out' => [],
            'comment' => '',
        ]);

        $response->assertRedirect(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertSessionHasErrors('comment');

        $this->assertDatabaseCount('attendance_correct_requests', 0);
    }
}