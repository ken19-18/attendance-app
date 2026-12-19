<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceRecordsSeeder extends Seeder
{
    public function run(): void
    {
        // ユーザーを取得
        $user1 = User::where('email', 'user1@example.com')->firstOrFail();
        $user2 = User::where('email', 'user2@example.com')->firstOrFail();
        $user3 = User::where('email', 'user3@example.com')->firstOrFail();

        // 過去5か月分の平日を取得
        $pastDates = [];

        for ($month = 5; $month >= 1; $month--) {
            $date = now()->subMonthsNoOverflow($month)->startOfMonth();

            $weekdayCount = 0;

            while ($weekdayCount < 15) {
                if ($date->isWeekday()) {
                    $pastDates[] = $date->copy();
                    $weekdayCount++;
                }

                $date->addDay();
            }
        }

        // 当月の平日を17日分取得
        $currentMonthDates = [];

        $date = now()->startOfMonth();

        while (count($currentMonthDates) < 17) {
            if ($date->isWeekday()) {
                $currentMonthDates[] = $date->copy();
            }

            $date->addDay();
        }

        // user1の過去5か月分の固定データ
        foreach ($pastDates as $date) {
            $attendanceRecord = $user1->attendanceRecords()->create([
                'date' => $date->toDateString(),
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]);

            $attendanceRecord->breaks()->create([
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);
        }

        // user1の当月17日分の固定パターン
        $workPatterns = array_merge(
            // 通常勤務10日
            array_fill(0, 10, [
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]),

            // 残業3日
            array_fill(0, 3, [
                'clock_in' => '09:00:00',
                'clock_out' => '20:00:00',
            ]),

            // 遅刻2日
            array_fill(0, 2, [
                'clock_in' => '09:30:00',
                'clock_out' => '18:00:00',
            ]),

            // 早退1日
            array_fill(0, 1, [
                'clock_in' => '09:00:00',
                'clock_out' => '17:00:00',
            ]),

            // 長時間労働1日
            array_fill(0, 1, [
                'clock_in' => '08:00:00',
                'clock_out' => '21:00:00',
            ]),
        );

        foreach ($currentMonthDates as $index => $date) {
            $pattern = $workPatterns[$index];

            $attendanceRecord = $user1->attendanceRecords()->create([
                'date' => $date->toDateString(),
                'clock_in' => $pattern['clock_in'],
                'clock_out' => $pattern['clock_out'],
            ]);

            $attendanceRecord->breaks()->create([
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);
        }

        // user2・user3のランダムデータ
        foreach ([$user2, $user3] as $user) {
            $allDates = array_merge($pastDates, $currentMonthDates);

            foreach ($allDates as $date) {
                $clockInHour = fake()->numberBetween(8, 10);
                $clockInMinute = fake()->randomElement([0, 15, 30, 45]);

                $clockOutHour = fake()->numberBetween(17, 20);
                $clockOutMinute = fake()->randomElement([0, 15, 30, 45]);

                $attendanceRecord = $user->attendanceRecords()->create([
                    'date' => $date->toDateString(),
                    'clock_in' => sprintf(
                        '%02d:%02d:00',
                        $clockInHour,
                        $clockInMinute
                    ),
                    'clock_out' => sprintf(
                        '%02d:%02d:00',
                        $clockOutHour,
                        $clockOutMinute
                    ),
                ]);

                $attendanceRecord->breaks()->create([
                    'break_start' => '12:00:00',
                    'break_end' => '13:00:00',
                ]);
            }
        }
    }
}
