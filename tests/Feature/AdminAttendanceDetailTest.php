<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_attendance_detail_with_user_and_attendance_information(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create([
            'name' => 'テストスタッフ',
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'admin_comment' => '修正確認済み',
        ]);

        $attendanceRecord->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->actingAs($admin);

        $response = $this->get(
            route('admin.attendance.detail', [
                'id' => $attendanceRecord->id,
            ])
        );

        $response->assertOk();

        $response->assertViewIs('admin.admin-detail');

        $response->assertViewHas('user', function ($viewUser) use ($user) {
            return $viewUser->is($user);
        });

        $response->assertViewHas(
            'attendanceRecord',
            function ($data) use ($attendanceRecord) {
                return $data['id'] === $attendanceRecord->id
                    && $data['year'] === '2026年'
                    && $data['date'] === '12月18日'
                    && $data['clock_in'] === '09:00'
                    && $data['clock_out'] === '18:00'
                    && $data['breaks'][0]['break_in'] === '12:00'
                    && $data['breaks'][0]['break_out'] === '13:00'
                    && $data['comment'] === '修正確認済み';
            }
        );
    }
}

