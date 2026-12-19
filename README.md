# COACHTECH 勤怠管理アプリ

## 概要

Laravelを使用して開発した勤怠管理アプリケーションです。

一般ユーザー向けの勤怠登録・管理機能に加え、管理者向けの勤怠管理機能を実装しています。

また、REST APIによる勤怠情報の取得・登録・更新・削除にも対応しています。

## 使用技術

| 項目                       | 技術                     |
| -------------------------- | ------------------------ |
| OS                         | Docker対応OS             |
| 言語                       | PHP 8.2                  |
| フレームワーク             | Laravel 10.x             |
| データベース               | MySQL 8.4                |
| Webサーバー                | PHPビルトインWebサーバー |
| フロントエンドビルドツール | Vite 5.4.21              |
| CSSフレームワーク          | Tailwind CSS             |
| 認証                       | Laravel Fortify          |
| API認証                    | Laravel Sanctum          |
| コンテナ管理               | Docker / Laravel Sail    |
| DB管理ツール               | phpMyAdmin               |
| メール確認ツール           | Mailpit                  |
| テスト                     | PHPUnit                  |

## 主な機能

### 一般ユーザー機能

- ユーザー登録
- ログイン・ログアウト
- 出勤・退勤の打刻
- 休憩開始・終了の登録
- 勤怠一覧表示
- 勤怠詳細表示
- 勤怠修正申請
- 修正申請一覧表示
- 勤怠レポート表示

### 管理者機能

- 管理者ログイン
- 全ユーザーの勤怠一覧表示
- ユーザー一覧表示
- ユーザーごとの勤怠一覧表示
- 勤怠詳細表示
- 勤怠情報の修正
- 勤怠修正申請の確認
- 勤怠修正申請の承認
- 勤怠データのCSVエクスポート

### API機能

- 勤怠一覧取得
- 勤怠詳細取得
- 勤怠情報登録
- 勤怠情報更新
- 勤怠情報削除
- リクエストデータのバリデーション
- エラーレスポンスの返却
- 検索・絞り込み・ページネーション

## ディレクトリ構成

```text
attendance-app/
├── app/
│   ├── Actions/
│   │   └── Fortify/
│   │       ├── CreateNewUser.php
│   │       ├── PasswordValidationRules.php
│   │       ├── ResetUserPassword.php
│   │       ├── UpdateUserPassword.php
│   │       └── UpdateUserProfileInformation.php
│   ├── Exceptions/
│   │   └── Handler.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   └── AdminAttendanceController.php
│   │   │   ├── Api/
│   │   │   │   └── V1/
│   │   │   │       └── AttendanceRecordController.php
│   │   │   ├── AttendanceController.php
│   │   │   ├── AttendanceUpdateController.php
│   │   │   └── ReportController.php
│   │   ├── Middleware/
│   │   │   └── AdminMiddleware.php
│   │   ├── Requests/
│   │   │   ├── Api/
│   │   │   │   └── V1/
│   │   │   │       ├── IndexAttendanceRecordRequest.php
│   │   │   │       ├── StoreAttendanceRecordRequest.php
│   │   │   │       └── UpdateAttendanceRecordRequest.php
│   │   │   ├── AdminAttendanceRequest.php
│   │   │   └── AttendanceCorrectionRequest.php
│   │   ├── Resources/
│   │   │   ├── ApplicationResource.php
│   │   │   ├── AttendanceBreakResource.php
│   │   │   ├── AttendanceRecordResource.php
│   │   │   └── UserResource.php
│   │   └── Responses/
│   │       └── LogoutResponse.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── AttendanceRecord.php
│   │   ├── BreakRecord.php
│   │   ├── AttendanceCorrectRequest.php
│   │   └── AttendanceCorrectRequestBreak.php
│   ├── Policies/
│   │   └── AttendanceRecordPolicy.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   ├── AuthServiceProvider.php
│   │   ├── FortifyServiceProvider.php
│   │   └── RouteServiceProvider.php
│   └── Services/
│       ├── AttendanceCalculationService.php
│       ├── AttendanceCorrectionService.php
│       └── AttendanceService.php
├── database/
│   ├── factories/
│   │   └── UserFactory.php
│   ├── migrations/
│   └── seeders/
│       ├── AttendanceRecordsSeeder.php
│       └── DatabaseSeeder.php
├── resources/
│   └── views/
│       ├── admin/
│       │   ├── admin-application-detail.blade.php
│       │   ├── admin-application-list.blade.php
│       │   ├── admin-attendance-list.blade.php
│       │   ├── admin-detail.blade.php
│       │   ├── admin-login.blade.php
│       │   ├── staff-attendance-list.blade.php
│       │   └── staff-list.blade.php
│       ├── auth/
│       │   └── verify-email.blade.php
│       ├── layouts/
│       │   ├── admin-app.blade.php
│       │   └── app.blade.php
│       ├── reports/
│       │   └── index.blade.php
│       ├── user/
│       │   ├── attendance-register.blade.php
│       │   ├── register.blade.php
│       │   ├── user-application-list.blade.php
│       │   ├── user-attendance-list.blade.php
│       │   ├── user-detail.blade.php
│       │   └── user-login.blade.php
│       └── welcome.blade.php
├── routes/
│   ├── api.php
│   ├── channels.php
│   ├── console.php
│   └── web.php
├── tests/
│   ├── Feature/
│   │   ├── Api/
│   │   │   └── V1/
│   │   │       └── AttendanceRecordApiTest.php
│   │   ├── AdminAttendanceDetailTest.php
│   │   ├── AdminAttendanceListTest.php
│   │   ├── AdminLoginTest.php
│   │   ├── AdminStaffListTest.php
│   │   ├── AttendanceApplicationDetailTest.php
│   │   ├── AttendanceApplicationListTest.php
│   │   ├── AttendanceBasicFunctionTest.php
│   │   ├── AttendanceCommentTest.php
│   │   ├── AttendanceCorrectionFlowTest.php
│   │   ├── AttendanceDetailTest.php
│   │   ├── AttendanceListTest.php
│   │   ├── AttendanceReportTest.php
│   │   ├── EmailVerificationTest.php
│   │   ├── LoginTest.php
│   │   ├── RegisterTest.php
│   │   └── RequiredAuthenticationValidationTest.php
│   ├── Unit/
│   │   └── ExampleTest.php
│   ├── CreatesApplication.php
│   └── TestCase.php
├── compose.yaml
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
└── vite.config.js
```

## ER図

```mermaid
erDiagram
    users ||--o{ attendance_records : "has"
    attendance_records ||--o{ breaks : "has"
    attendance_records ||--o{ attendance_correct_requests : "has"
    attendance_correct_requests ||--o{ attendance_correct_request_breaks : "has"
    users ||--o{ attendance_correct_requests : "approves"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        boolean admin_status
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    attendance_records {
        bigint id PK
        bigint user_id FK
        date date
        time clock_in
        time clock_out
        text admin_comment
        timestamp created_at
        timestamp updated_at
    }

    breaks {
        bigint id PK
        bigint attendance_record_id FK
        time break_start
        time break_end
        timestamp created_at
        timestamp updated_at
    }

    attendance_correct_requests {
        bigint id PK
        bigint attendance_record_id FK
        time clock_in
        time clock_out
        text comment
        string status
        bigint approved_by FK
        timestamp created_at
        timestamp updated_at
    }

    attendance_correct_request_breaks {
        bigint id PK
        bigint attendance_correct_request_id FK
        time break_start
        time break_end
        timestamp created_at
        timestamp updated_at
    }
```

## テーブル説明

| テーブル名                        | 説明                       |
| --------------------------------- | -------------------------- |
| users                             | 一般ユーザー・管理者情報   |
| attendance_records                | 勤怠情報                   |
| breaks                            | 休憩情報                   |
| attendance_correct_requests       | 勤怠修正申請情報           |
| attendance_correct_request_breaks | 修正申請に含まれる休憩情報 |

## テーブル間のリレーション

- users と attendance_records：1対多
- attendance_records と breaks：1対多
- attendance_records と attendance_correct_requests：1対多
- attendance_correct_requests と attendance_correct_request_breaks：1対多
- users と attendance_correct_requests：1対多（承認者としての関係）

※ 勤怠修正申請は attendance_record_id を通じて対象ユーザーの勤怠情報と紐付きます。

## API仕様

### ベースURL

```text
/api/v1
```

### エンドポイント一覧

| HTTPメソッド | エンドポイント                                | 機能         |
| ------------ | --------------------------------------------- | ------------ |
| GET          | /api/v1/attendance-records                    | 勤怠一覧取得 |
| GET          | /api/v1/attendance-records/{attendanceRecord} | 勤怠詳細取得 |
| POST         | /api/v1/attendance-records                    | 勤怠登録     |
| PUT / PATCH  | /api/v1/attendance-records/{attendanceRecord} | 勤怠更新     |
| DELETE       | /api/v1/attendance-records/{attendanceRecord} | 勤怠削除     |

### HTTPステータスコード

| ステータスコード | 内容                   |
| ---------------- | ---------------------- |
| 200              | リクエスト成功         |
| 201              | リソース作成成功       |
| 204              | 削除成功               |
| 401              | 認証エラー             |
| 403              | 権限エラー             |
| 404              | 対象データが存在しない |
| 422              | バリデーションエラー   |

## 環境構築

### 動作環境・必要なソフトウェア

- Git
- Docker Desktop
- Docker Compose

### 1. リポジトリのクローン

```bash
git clone https://github.com/ken19-18/attendance-app.git
cd attendance-app
```

### 2.　Composerパッケージのインストール

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install
```

### 3. 環境変数ファイルの作成

```bash
cp .env.example .env
```

`.env` のデータベース・メール設定を確認してください。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

※ DB_PASSWORDはcompose.yamlのMySQL設定と一致させてください。

### 4. Dockerイメージのビルド

```bash
docker compose build laravel.test
```

### 5. Dockerコンテナの起動

```bash
./vendor/bin/sail up -d
```

### 6. アプリケーションキーの生成

```bash
./vendor/bin/sail artisan key:generate
```

### 7. マイグレーション・初期データ登録

```bash
./vendor/bin/sail artisan migrate --seed
```

### 8. npmパッケージのインストール

```bash
./vendor/bin/sail npm install
```

### 9. Viteの起動

```bash
./vendor/bin/sail npm run dev
```

※ Viteを使用する間は、起動したターミナルを開いたままにしてください。

## テストユーザー

初期データ登録時にSeederによってテストユーザーが登録されます。

| 権限                 | メールアドレス    | パスワード |
| -------------------- | ----------------- | ---------- |
| ユーザー1 (一般)     | user1@example.com | password   |
| 一般ユーザー2 (一般) | user2@example.com | password   |
| ユーザー (管理者)    | admin@example.com | password   |

※ 上記はローカル環境での動作確認専用アカウントです。本番環境では使用しないでください。

## アクセス先

| サービス             | URL                          |
| -------------------- | ---------------------------- |
| 一般ユーザーログイン | http://localhost/login       |
| 管理者ログイン       | http://localhost/admin/login |
| phpMyAdmin           | http://localhost:8080        |
| Mailpit              | http://localhost:8025        |

## テスト

### PHPUnitによるテスト

```bash
./vendor/bin/sail artisan test
```

## Dockerコンテナの停止

```bash
./vendor/bin/sail down
```

## 作成者

後藤 健介
