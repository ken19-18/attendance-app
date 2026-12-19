<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffListTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_see_general_users_in_staff_list(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin);

        $response = $this->get(route('admin.staff.list'));

        $response->assertOk();

        $response->assertViewHas('users', function ($users) use ($user) {
            return $users->contains('id', $user->id);
        });
    }

    public function test_admin_staff_list_excludes_admin_users(): void
    {
        $admin = User::factory()->admin()->create();
        $anotherAdmin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin);

        $response = $this->get(route('admin.staff.list'));

        $response->assertOk();

        $response->assertViewHas('users', function ($users) use ($anotherAdmin, $user) {
            return !$users->contains('id', $anotherAdmin->id)
                && $users->contains('id', $user->id);
        });
    }

    public function test_admin_can_see_selected_staff_attendance_records(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $anotherUser->id,
            'date' => '2026-12-10',
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.staff.attendance', [
            'id' => $user->id,
            'date' => '2026-12',
        ]));

        $response->assertOk();

        $response->assertViewHas('user', function ($viewUser) use ($user) {
            return $viewUser->id === $user->id;
        });

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($attendanceRecord) {
                return collect($records)->contains(function ($record) use ($attendanceRecord) {
                    return data_get($record, 'id') === $attendanceRecord->id;
                });
            }
        );
    }

    public function test_admin_staff_attendance_list_displays_correct_month_navigation(): void
    {
        Carbon::setTestNow('2026-12-18 09:00:00');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin);

        $response = $this->get(route('admin.staff.attendance', [
            'id' => $user->id,
            'date' => '2026-12',
        ]));

        $response->assertOk();

        $response->assertViewHas('date', function ($date) {
            return $date->format('Y-m') === '2026-12';
        });

        $response->assertViewHas('previousMonth', '2026-11');
        $response->assertViewHas('nextMonth', '2027-01');
    }
}
