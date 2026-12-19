<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * 管理者の勤怠一覧に指定した日付が表示される
     */
    public function test_admin_attendance_list_displays_selected_date(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $response = $this->get(route('admin.attendance.list', [
            'date' => '2026-12-15',
        ]));

        $response->assertOk();

        $response->assertViewHas('date', function ($date) {
            return $date->toDateString() === '2026-12-15';
        });
    }

    /**
     * 管理者の勤怠一覧に一般ユーザーの勤怠情報が表示される
     */
    public function test_admin_can_see_general_users_attendance_records(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.attendance.list', [
            'date' => '2026-12-18',
        ]));

        $response->assertOk();

        $response->assertViewHas(
            'attendanceRecords',
            function ($records) use ($attendanceRecord) {
                return $records->contains('id', $attendanceRecord->id);
            }
        );
    }

    /**
     * 管理者の勤怠一覧には管理者自身の勤怠情報が含まれない
     */
    public function test_admin_attendance_list_excludes_admin_records(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $adminRecord = AttendanceRecord::create([
            'user_id' => $admin->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $userRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.attendance.list', [
            'date' => '2026-12-18',
        ]));

        $response->assertOk();

        $response->assertViewHas(
            'attendanceRecords',
            function ($records) use ($adminRecord, $userRecord) {
                return !$records->contains('id', $adminRecord->id)
                    && $records->contains('id', $userRecord->id);
            }
        );
    }

    /**
     * 前日と翌日の日付が正しく設定される
     */
    public function test_admin_attendance_list_has_correct_previous_and_next_day(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $response = $this->get(route('admin.attendance.list', [
            'date' => '2026-12-18',
        ]));

        $response->assertOk();

        $response->assertViewHas('previousDay', '2026-12-17');
        $response->assertViewHas('nextDay', '2026-12-19');
    }
}

