<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\AttendanceCorrectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCommentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 修正申請の承認時にコメントが勤怠レコードへ反映される
     */
    public function test_approval_copies_application_comment_to_attendance_record(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'admin_comment' => '修正前の備考',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '修正申請の備考',
            'status' => 'pending',
        ]);

        app(AttendanceCorrectionService::class)
            ->approveCorrectionRequest($application, $admin->id);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'admin_comment' => '修正申請の備考',
        ]);

        $this->assertDatabaseHas('attendance_correct_requests', [
            'id' => $application->id,
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
    }

    /**
     * 一般ユーザーの勤怠詳細に管理者が修正したコメントが表示される
     */
    public function test_user_attendance_detail_displays_admin_comment(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'admin_comment' => '管理者が修正した備考',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertOk();

        $response->assertViewHas('data', function ($data) {
            return $data['comment'] === '管理者が修正した備考';
        });
    }

    /**
     * 承認待ちの申請がある場合は申請のコメントを優先して表示する
     */
    public function test_user_attendance_detail_displays_pending_application_comment(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'admin_comment' => '管理者側の備考',
        ]);

        $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '承認待ちの申請コメント',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('attendance.detail', $attendanceRecord->id)
        );

        $response->assertOk();

        $response->assertViewHas('data', function ($data) {
            return $data['comment'] === '承認待ちの申請コメント';
        });
    }
}
