<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceApplicationDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 一般ユーザーは自分の申請詳細から勤怠詳細画面へ移動できる
     */
    public function test_user_can_access_own_application_detail(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '修正申請',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('application.detail', ['id' => $application->id])
        );

        $response->assertRedirect(
            route('attendance.detail', ['id' => $attendanceRecord->id])
        );
    }

    /**
     * 一般ユーザーは他人の申請詳細を閲覧できない
     */
    public function test_user_cannot_access_others_application_detail(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '他人の申請',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        $response = $this->get(
            route('application.detail', ['id' => $application->id])
        );

        $response->assertNotFound();
    }

    /**
     * 管理者は申請詳細画面を表示できる
     */
    public function test_admin_can_view_application_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '出勤時間の修正',
            'status' => 'pending',
        ]);

        $this->actingAs($admin);

        $response = $this->get(
            route('admin.application.detail', [
                'attendance_correct_request_id' => $application->id,
            ])
        );

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-detail');
    }

    /**
     * 管理者の申請詳細画面に申請者情報が渡される
     */
    public function test_admin_application_detail_contains_applicant_information(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '修正申請',
            'status' => 'pending',
        ]);

        $this->actingAs($admin);

        $response = $this->get(
            route('admin.application.detail', [
                'attendance_correct_request_id' => $application->id,
            ])
        );

        $response->assertViewHas('user', function ($viewUser) use ($user) {
            return $viewUser->is($user);
        });
    }

    /**
     * 管理者の申請詳細画面に申請内容と休憩情報が渡される
     */
    public function test_admin_application_detail_contains_proposed_attendance_and_breaks(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '出勤時間を修正してください。',
            'status' => 'pending',
        ]);

        $application->breaks()->create([
            'break_start' => '12:30:00',
            'break_end' => '13:30:00',
        ]);

        $this->actingAs($admin);

        $response = $this->get(
            route('admin.application.detail', [
                'attendance_correct_request_id' => $application->id,
            ])
        );

        $response->assertViewHas('application', function ($viewApplication) use (
            $application,
            $attendanceRecord
        ) {
            return $viewApplication->id === $application->id
                && $viewApplication->new_clock_in === $application->clock_in
                && $viewApplication->new_clock_out === $application->clock_out
                && $viewApplication->new_date->isSameDay($attendanceRecord->date)
                && $viewApplication->comment === '出勤時間を修正してください。'
                && $viewApplication->proposalBreaks->count() === 1
                && $viewApplication->proposalBreaks->first()->break_start === '12:30:00';
        });
    }
}
