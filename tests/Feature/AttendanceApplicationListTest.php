<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceApplicationListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 一般ユーザーは自分の修正申請だけ取得できる
     */
    public function test_user_can_only_see_own_correction_requests(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $otherAttendanceRecord = AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $ownApplication = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '自分の申請',
            'status' => 'pending',
        ]);

        $otherApplication = $otherAttendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
            'comment' => '他のユーザーの申請',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('stamp_correction_request.list'));

        $response->assertOk();

        $response->assertViewHas('formattedApplications', function ($applications) use (
            $ownApplication,
            $otherApplication
        ) {
            return $applications->contains('id', $ownApplication->id)
                && !$applications->contains('id', $otherApplication->id);
        });
    }

    /**
     * 一般ユーザーの一覧に承認待ちと承認済みの状態が渡される
     */
    public function test_user_application_list_contains_pending_and_approved_statuses(): void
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
            'comment' => '承認待ちの申請',
            'status' => 'pending',
        ]);

        $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:15:00',
            'clock_out' => '18:15:00',
            'comment' => '承認済みの申請',
            'status' => 'approved',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('stamp_correction_request.list'));

        $response->assertOk();

        $response->assertViewHas('formattedApplications', function ($applications) {
            return $applications->contains('approval_status', '承認待ち')
                && $applications->contains('approval_status', '承認済み');
        });
    }

    /**
     * 一般ユーザーの一覧に申請内容が渡される
     */
    public function test_user_application_list_contains_application_details(): void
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
            'comment' => '出勤時間を修正してください。',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        $response = $this->get(route('stamp_correction_request.list'));

        $response->assertOk();

        $response->assertViewHas('formattedApplications', function ($applications) use ($application, $attendanceRecord) {
            $item = $applications->firstWhere('id', $application->id);

            return $item !== null
                && $item['attendance_record_id'] === $attendanceRecord->id
                && $item['date'] === '2026/12/18'
                && $item['comment'] === '出勤時間を修正してください。';
        });
    }

    /**
     * 管理者は全ユーザーの修正申請を取得できる
     */
    public function test_admin_can_see_all_users_correction_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $otherAttendanceRecord = AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $firstApplication = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => 'ユーザー1の申請',
            'status' => 'pending',
        ]);

        $secondApplication = $otherAttendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
            'comment' => 'ユーザー2の申請',
            'status' => 'approved',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('stamp_correction_request.list'));

        $response->assertOk();

        $response->assertViewHas('applications', function ($applications) use (
            $firstApplication,
            $secondApplication
        ) {
            return $applications->contains('id', $firstApplication->id)
                && $applications->contains('id', $secondApplication->id);
        });
    }

    /**
     * 管理者の一覧に申請者の情報が紐づいている
     */
    public function test_admin_application_list_contains_applicant_information(): void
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

        $response = $this->get(route('stamp_correction_request.list'));

        $response->assertOk();

        $response->assertViewHas('applications', function ($applications) use (
            $application,
            $user
        ) {
            $item = $applications->firstWhere('id', $application->id);

            return $item !== null
                && $item->user->is($user)
                && $item->attendanceRecord->is($application->attendanceRecord);
        });
    }

    /**
     * 管理者の一覧に承認待ちと承認済みの申請が含まれる
     */
    public function test_admin_application_list_contains_pending_and_approved_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $pendingApplication = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
            'comment' => '承認待ち',
            'status' => 'pending',
        ]);

        $approvedApplication = $attendanceRecord->attendanceCorrectRequests()->create([
            'clock_in' => '09:15:00',
            'clock_out' => '18:15:00',
            'comment' => '承認済み',
            'status' => 'approved',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('stamp_correction_request.list'));

        $response->assertOk();

        $response->assertViewHas('applications', function ($applications) use (
            $pendingApplication,
            $approvedApplication
        ) {
            return $applications->contains('id', $pendingApplication->id)
                && $applications->contains('id', $approvedApplication->id);
        });
    }
}