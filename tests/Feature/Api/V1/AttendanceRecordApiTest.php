<?php

namespace Tests\Feature\Api\V1;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Models\BreakRecord;
use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceCorrectRequestBreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * 勤怠レコードAPIの認証テスト
 */
class AttendanceRecordApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 未認証ユーザーによる勤怠登録を拒否する
     */
    public function test_unauthenticated_user_cannot_create_attendance_record(): void
    {
        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response->assertUnauthorized();

        $response->assertJson([
            'message' => 'Unauthenticated.',
        ]);
    }

    /**
     * 未認証ユーザーによる勤怠更新を拒否する
     */
    public function test_unauthenticated_user_cannot_update_attendance_record(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->putJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}",
            ['clock_in' => '09:30:00']
        );

        $response->assertUnauthorized();

        $response->assertJson([
            'message' => 'Unauthenticated.',
        ]);
    }

    /**
     * 未認証ユーザーによる勤怠削除を拒否する
     */
    public function test_unauthenticated_user_cannot_delete_attendance_record(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->deleteJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}"
        );

        $response->assertUnauthorized();

        $response->assertJson([
            'message' => 'Unauthenticated.',
        ]);
    }

    /**
     * 認証ずみユーザーが勤怠を登録できる
     */
    public function test_authenticated_user_can_create_attendance_record(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response->assertCreated();

        $this->assertDataBaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }

    /**
     * 認証ずみユーザーが自分の勤怠を更新できる
     */
    public function test_authenticated_user_can_update_own_attendance_record(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->putJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}",
            [
                'clock_in' => '09:30:00',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $user->id,
            'clock_in' => '09:30:00',
        ]);
    }

    /**
     * 認証済みユーザーが自分の勤怠を削除できる
     */
    public function test_authenticated_user_can_delete_own_attendance_redord(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}"
        );

        $response->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $attendanceRecord->id,
        ]);
    }

    /**
     * 認証済みユーザーが他人の勤怠を更新できない
     */
    public function test_authenticated_user_cannot_update_others_attendance_record(): void
    {
        // 所有者
        $owner = User::factory()->create();

        // 別ユーザー
        $otherUser = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $owner->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 別ユーザーの認証
        Sanctum::actingAs($otherUser, ['*']);

        $response = $this->putJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}",
            [
                'clock_in' => '09:30:00',
            ]
        );

        $response->assertForbidden();

        $response->assertJson([
            'error' => 'この操作を実行する権限がありません。',
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $owner->id,
            'clock_in' => '09:00:00',
        ]);
    }

    /**
     * 認証済みユーザーが他人の勤怠を削除できない
     */
    public function test_authenticated_user_cannot_delete_others_attendance_record(): void
    {
        $owner = User::factory()->create();

        $otherUser = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $owner->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($otherUser, ['*']);

        $response = $this->deleteJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}"
        );

        $response->assertForbidden();

        $response->assertJson([
            'error' => 'この操作を実行する権限がありません。',
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $owner->id,
            'clock_in' => '09:00:00',
        ]);
    }

    /**
     * 管理者が他人の勤怠レコードを更新できる
     */
    public function test_admin_can_update_others_attendance_record(): void
    {
        $owner = User::factory()->create();

        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $owner->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($admin, ['*']);

        $response = $this->putJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}",
            [
                'clock_in' => '09:30:00',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $owner->id,
            'clock_in' => '09:30:00',
        ]);
    }

    /**
     * 管理者が他人の勤怠レコードを削除できる
     */
    public function test_admin_can_delete_others_attendance_record(): void
    {
        $owner = User::factory()->create();

        $admin = User::factory()->admin()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $owner->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($admin, ['*']);

        $response = $this->deleteJson(
            "/api/v1/attendance-records/{$attendanceRecord->id}"
        );

        $response->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $attendanceRecord->id,
        ]);
    }

    /**
     * 認証不要: 勤怠一覧を取得できる
     */
    public function test_anyone_can_get_attendance_record_list(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $attendanceRecord1 = AttendanceRecord::create([
            'user_id' => $user1->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendanceRecord2 = AttendanceRecord::create([
            'user_id' => $user2->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertOk();

        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'user_id',
                    'user_name',
                    'user',
                    'date',
                    'clock_in',
                    'clock_out',
                    'total_time',
                    'total_break_time',
                    'comment',
                    'breaks',
                    'applications',
                ],
            ],
            'meta' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
            ],
        ]);

        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.last_page', 1);
        $response->assertJsonPath('meta.per_page', 20);
        $response->assertJsonPath('meta.total', 2);

        $response->assertJsonFragment([
            'id' => $attendanceRecord1->id,
        ]);

        $response->assertJsonFragment([
            'id' => $attendanceRecord2->id,
        ]);
    }

    /**
     * 認証不要: user_idで勤怠一覧を絞り込める
     */
    public function test_anypne_can_filter_attendance_records_by_user_id(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $attendanceRecord1 = AttendanceRecord::create([
            'user_id' => $user1->id,
            'date' => '2026-12-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user2->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?user_id=' . $user1->id
        );

        $response->assertOk();

        $response->assertJsonCount(1, 'data');

        $response->assertJsonFragment([
            'id' => $attendanceRecord1->id,
            'user_id' => $user1->id,
        ]);

        $response->assertJsonPath('meta.total', 1);
    }

    /**
     * 認証不要: dateで勤怠一覧を絞り込める
     */
    public function test_anyone_can_filter_attendance_records_by_date(): void
    {
        $user = User::factory()->create();

        $attendanceRecord1 = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?date=2026-12-16'
        );

        $response->assertOk();

        $response->assertJsonCount(1, 'data');

        $response->assertJsonFragment([
            'id' => $attendanceRecord1->id,
        ]);

        $response->assertJsonPath('meta.total', 1);
    }

    /**
     * 認証不要: monthで勤怠一覧を絞り込める
     */
    public function test_anyone_can_filter_attendance_records_by_month(): void
    {
        $user = User::factory()->create();

        $attendanceRecord1 = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records?month=2026-12'
        );

        $response->assertOk();

        $response->assertJsonCount(1, 'data');

        $response->assertJsonFragment([
            'id' => $attendanceRecord1->id,
        ]);

        $response->assertJsonPath('meta.total', 1);
    }

    /**
     * 認証不要: per_pageで1ページあたりの取得件数を指定できる
     */
    public function test_anyone_can_set_attendance_records_per_page(): void
    {
        $user = User::factory()->create();

        collect(range(1, 3))->each(function ($day) use ($user) {
            AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => sprintf('2026-12-%02d', $day),
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]);
        });

        $response = $this->getJson(
            '/api/v1/attendance-records?per_page=2'
        );

        $response->assertOk();

        $response->assertJsonCount(2, 'data');

        $response->assertJsonPath('meta.per_page', 2);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonPath('meta.last_page', 2);
    }

    /**
     * 認証不要：pageで取得するページを指定できる
     */
    public function test_anyone_can_get_attendance_records_by_page(): void
    {
        $user = User::factory()->create();

        collect(range(1, 3))->each(function ($day) use ($user) {
            AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => sprintf('2026-12-%02d', $day),
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]);
        });

        $response = $this->getJson(
            '/api/v1/attendance-records?per_page=2&page=2'
        );

        $response->assertOk();

        $response->assertJsonCount(1, 'data');

        $response->assertJsonPath('meta.current_page', 2);
        $response->assertJsonPath('meta.per_page', 2);
        $response->assertJsonPath('meta.total', 3);
    }

    /**
     * 認証不要：per_pageが100を超える場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_set_per_page_over_100(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?per_page=101'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.per_page.0',
            '1ページあたりの件数は100以下で指定してください。'
        );
    }

    /**
     * 認証不要：per_pageが1未満の場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_set_per_page_below_1(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?per_page=0'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.per_page.0',
            '1ページあたりの件数は1以上で指定してください。'
        );
    }

    /**
     * 認証不要：pageが1未満の場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_set_page_below_1(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?page=0'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.page.0',
            'ページ番号は1以上で指定してください。'
        );
    }

    /**
     * 認証不要：dateの形式が不正な場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_filter_attendance_records_by_invalid_date(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?date=2026/12/18'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.date.0',
            '日付は YYYY-MM-DD 形式で指定してください。'
        );
    }

    /**
     * 認証不要：monthの形式が不正な場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_filter_attendance_records_by_invalid_month(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?month=2026/12'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.month.0',
            '年月は YYYY-MM形式 で指定してください。'
        );
    }

    /**
     * 認証不要：user_idが整数以外の場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_filter_attendance_records_by_invalid_user_id(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?user_id=abc'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.user_id.0',
            'ユーザーIDは整数で指定してください。'
        );
    }

    /**
     * 認証不要：存在しないuser_idを指定した場合はバリデーションエラーになる
     */
    public function test_anyone_cannot_filter_attendance_records_by_nonexistent_user_id(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records?user_id=999999'
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.user_id.0',
            '指定されたユーザーが存在しません。'
        );
    }

    /**
     * 認証不要：指定した勤怠レコードの詳細を取得できる
     */
    public function test_anyone_can_get_attendance_record_detail(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records/' . $attendanceRecord->id
        );

        $response->assertOk();

        $response->assertJsonFragment([
            'id' => $attendanceRecord->id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * 認証不要：存在しない勤怠レコードを取得すると404になる
     */
    public function test_anyone_cannot_get_nonexistent_attendance_record(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records/999999'
        );

        $response->assertNotFound();

        $response->assertJson([
            'error' => '勤怠情報が見つかりませんでした。',
        ]);
    }

        /**
     * 認証済みユーザーが存在しない勤怠レコードを更新すると404になる
     */
    public function test_authenticated_user_cannot_update_nonexistent_attendance_record(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user, ['*']);

        $response = $this->putJson(
            '/api/v1/attendance-records/999999',
            [
                'clock_in' => '09:30:00',
            ]
        );

        $response->assertNotFound();

        $response->assertJson([
            'error' => '勤怠情報が見つかりませんでした。',
        ]);
    }

    /**
     * 認証済みユーザーが存在しない勤怠レコードを削除すると404になる
     */
    public function test_authenticated_user_cannot_delete_nonexistent_attendance_record(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/999999'
        );

        $response->assertNotFound();

        $response->assertJson([
            'error' => '勤怠情報が見つかりませんでした。',
        ]);
    }

    /**
     * 認証不要：詳細取得時に関連データも取得できる
     */
    public function test_anyone_can_get_attendance_record_with_related_data(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records/' . $attendanceRecord->id
        );

        $response->assertOk();

        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'breaks',
                'applications',
            ],
        ]);
    }

    /**
     * POST: バリデーションエラー
     * 認証済み: dateが未入力の場合はバリデーションエラーになる
     */
    public function test_authenticated_user_cannot_create_attendance_record_without_adte(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', [
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath(
            'errors.date.0',
            '勤怠日は必須です。'
        );
    }

    /**
     * 認証済み: clock_in が未入力の場合はバリデーションエラーになる
     */
    public function test_authenticated_user_cannot_create_attendance_record_without_clock_in(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-18',
            'clock_out' => '18:00:00',
        ]);

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.clock_in.0',
            '出勤時刻は必須です。'
        );
    }

    /**
     * 認証済み: dateの形式が不正な場合はバリデーションエラーになる
     */
    public function test_authenticated_user_cannot_create_attendance_record_with_invalid_date(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026/12/18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath(
            'errors.date.0',
            '勤怠日は YYYY-MM-DD 形式で指定してください。'
        );
    }

    /**
     * 認証済み: clock_inの形式が不正な場合はバリデーションエラーになる
     */
    public function test_authenticated_user_cannot_create_attendance_record_with_invalid_clock_in(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-18',
            'clock_in' => 'nine',
            'clock_out' => '18:00:00',
        ]);

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.clock_in.0',
            '出勤時刻は HH:MM:SS 形式で指定してください。'
        );
    }

    /**
     * 認証済み: clock_out が clock_inより前の場合はバリデーションエラーになる
     */
    public function test_authenticated_user_cannot_create_attendance_record_with_clock_out_before_clock_in(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-18',
            'clock_in' => '18:00:00',
            'clock_out' => '09:00:00',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath(
            'errors.clock_out.0',
            '退勤時刻は出勤時刻より後の時刻を指定してください。'
        );
    }

    /**
     * 認証済み: 同じユーザーが同じ日付の勤怠を重複登録できない
     */
    public function test_authenticated_user_cannot_create_duplicate_attendance_record_for_same_date(): void
    {
        $user = User::factory()->create();

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.date.0',
            'この日付の勤怠は既に登録されています。'
        );
    }

    /**
     * PUT/PATCH: バリデーションエラー
     * 認証済み: date が不正な形式な場合は更新できない
     */
    public function test_authenticated_user_cannot_update_attendance_record_with_invalid_date(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendanceRecord->id,
            [
                'date' => '2026/12/18',
            ]
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.date.0',
            '勤怠日は YYYY-MM-DD 形式で指定してください。'
        );
    }

    /**
     * 認証済み: clock_in が不正な形式の場合は更新できない
     */
    public function test_authenticated_user_cannot_update_attendance_record_with_invalid_clock_in(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendanceRecord->id,
            [
                'clock_in' => 'nine',
            ]
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.clock_in.0',
            '出勤時刻は HH:MM:SS 形式で指定してください。'
        );
    }

    /**
     * 認証済み: clock_out が clock_in より前の場合は更新できない
     */
    public function test_authenticated_user_cannot_update_attendance_record_with_clock_out_before_clock_in(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendanceRecord->id,
            [
                'clock_in' => '18:00:00',
                'clock_out' => '09:00:00',
            ]
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.clock_out.0',
            '退勤時刻は出勤時刻より後の時刻を指定してください。'
        );
    }

    /**
     * 認証済み: 他の勤怠と同じ日付にできない
     */
    public function test_authenticated_user_cannot_update_attendance_record_to_duplicate_date(): void
    {
        $user = User::factory()->create();

        $attendanceRecord1 = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendanceRecord1->id,
            [
                'date' => '2026-12-17',
            ]
        );

        $response->assertUnprocessable();

        $response->assertJsonPath(
            'errors.date.0',
            'この日付の勤怠は既に登録されています。'
        );
    }

    /**
     * 認証済み: 勤怠レコードを削除すると関連データも削除される
     */
    public function test_authenticated_user_can_delete_attendance_record_with_related_date(): void
    {
        $user = User::factory()->create();

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-18',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $breakRecord = BreakRecord::create([
            'attendance_record_id' => $attendanceRecord->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $correctRequest = AttendanceCorrectRequest::create([
            'attendance_record_id' => $attendanceRecord->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '勤怠の修正',
            'status' => 'pending',
        ]);

        $correctRequestBreak = AttendanceCorrectRequestBreak::create([
            'attendance_correct_request_id' => $correctRequest->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/' . $attendanceRecord->id
        );

        $response->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $attendanceRecord->id,
        ]);

        $this->assertDatabaseMissing('breaks', [
            'id' => $breakRecord->id,
        ]);

        $this->assertDatabaseMissing('attendance_correct_requests', [
            'id' => $correctRequest->id,
        ]);

        $this->assertDatabaseMissing('attendance_correct_request_breaks', [
            'id' => $correctRequestBreak->id,
        ]);
    }
}

