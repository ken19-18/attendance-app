<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequiredAuthenticationValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員登録：パスワードが8文字未満の場合は登録できない
     */
    public function test_user_cannot_register_with_password_less_than_8_characters(): void
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]);

        $response->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com',
        ]);
    }

    /**
     * 管理者ログイン：メールアドレス未入力の場合はエラーになる
     */
    public function test_admin_login_requires_email(): void
    {
        $response = $this->post('/admin/login', [
            'email' => '',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    /**
     * 管理者ログイン：パスワード未入力の場合はエラーになる
     */
    public function test_admin_login_requires_password(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['password']);
    }
}
