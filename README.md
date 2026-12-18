# 勤怠管理アプリ

## 1. アプリケーション名

勤怠管理アプリ

## 2. 環境構築

### 2-1. リポジトリのクローン

```bash
git clone https://github.com/azusa-seko/attendance-app.git
cd attendance-app
```

### 2-2. 環境変数の設定

```bash
cp .env.example .env
```

`.env` のデータベース・メール設定を以下のように変更してください。

```dotenv
APP_URL=http://localhost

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

### 2-3. Composerパッケージのインストール

```bash
composer install
```

### 2-4. Dockerコンテナの起動

```bash
./vendor/bin/sail up -d --build
```

### 2-5. アプリケーションキーの生成

```bash
./vendor/bin/sail artisan key:generate
```

### 2-6. マイグレーション・初期データの登録

```bash
./vendor/bin/sail artisan migrate --seed
```

### 2-7. フロントエンドの依存パッケージのインストール

```bash
./vendor/bin/sail npm install
```

### 2-8. Viteの起動

```bash
./vendor/bin/sail npm run dev
```

### 2-9. Dockerコンテナの停止

```bash
./vendor/bin/sail down
```

## 3. 使用技術（実行環境）

| 技術 | バージョン |
|---|---|
| PHP | 8.5.13 |
| Laravel | 10.50.4 |
| Laravel Fortify | 1.36.2 |
| Laravel Sanctum | 3.x |
| MySQL | 8.4.13 |
| Composer | 2.10.1 |
| Docker | Laravel Sail |
| phpMyAdmin | latest |
| Mailpit | latest |
| Vite | プロジェクト設定に準拠 |

## 4. ER図

```mermaid
erDiagram
    users ||--o{ attendance_records : "has"
    users ||--o{ attendance_correction_requests : "makes"
    attendance_records ||--o{ breaks : "has"
    attendance_records ||--o{ attendance_correction_requests : "has"
    attendance_correction_requests ||--o{ attendance_correction_request_breaks : "has"

    users {
        unsigned_bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        text two_factor_secret
        text two_factor_recovery_codes
        timestamp two_factor_confirmed_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
        boolean is_admin
    }

    attendance_records {
        unsigned_bigint id PK
        unsigned_bigint user_id FK
        date date
        time clock_in
        time clock_out
        varchar comment
        timestamp created_at
        timestamp updated_at
        unsigned_integer total_time
        unsigned_integer total_break_time
    }

    breaks {
        unsigned_bigint id PK
        unsigned_bigint attendance_record_id FK
        time break_start
        time break_end
        timestamp created_at
        timestamp updated_at
    }

    attendance_correction_requests {
        unsigned_bigint id PK
        unsigned_bigint attendance_record_id FK
        unsigned_bigint user_id FK
        time new_clock_in
        time new_clock_out
        date new_date
        text comment
        varchar approval_status
        date approved_at
        timestamp application_date
        timestamp updated_at
    }

    attendance_correction_request_breaks {
        unsigned_bigint id PK
        unsigned_bigint attendance_correction_request_id FK
        time break_in
        time break_out
        timestamp created_at
        timestamp updated_at
    }

    password_reset_tokens {
        varchar email PK
        varchar token
        timestamp created_at
    }

    failed_jobs {
        unsigned_bigint id PK
        varchar uuid UK
        text connection
        text queue
        longtext payload
        longtext exception
        timestamp failed_at
    }

    personal_access_tokens {
        unsigned_bigint id PK
        varchar tokenable_type
        unsigned_bigint tokenable_id
        varchar name
        varchar token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
```

※ `attendance_records` は、`user_id` と `date` の組み合わせに複合ユニーク制約を設定しています。

## 5. URL

| 内容 | URL |
|---|---|
| アプリケーション | http://localhost |
| 一般ユーザーログイン | http://localhost/login |
| 管理者ログイン | http://localhost/admin/login |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

## 6. ログイン情報

### 一般ユーザー

| メールアドレス | パスワード |
|---|---|
| user1@example.com | password |
| user2@example.com | password |

### 管理者

| メールアドレス | パスワード |
|---|---|
| user3@example.com | password |

## 7. アプリケーションの機能

### 7-1. 一般ユーザー機能

- 会員登録・ログイン・ログアウト
- メール認証
- 勤怠打刻（出勤・休憩・退勤）
- 勤怠一覧の確認
- 勤怠詳細の確認
- 勤怠修正申請
- 修正申請一覧の確認
- マイ勤怠レポートの確認

### 7-2. 管理者機能

- 管理者ログイン・ログアウト
- 日次勤怠一覧の確認
- スタッフ一覧の確認
- スタッフ別月次勤怠一覧の確認
- 勤怠詳細の確認・修正
- 未打刻勤怠の確認
- スタッフ別勤怠CSV出力
- 勤怠修正申請の確認・承認

## 8. 画面・ルート構成

### 8-1. 一般ユーザー画面

| 画面・処理 | HTTPメソッド | URL |
|---|---|---|
| ログイン | GET | /login |
| ログイン処理 | POST | /login |
| 会員登録 | POST | /register |
| ログアウト | POST | /logout |
| 勤怠打刻画面 | GET | /attendance |
| 勤怠打刻処理 | POST | /attendance |
| 勤怠一覧 | GET | /attendance/list |
| 勤怠詳細 | GET | /attendance/{id} |
| 勤怠詳細 | GET | /attendance/detail/{id} |
| 未打刻勤怠詳細 | GET | /attendance/date/{date} |
| 勤怠修正申請 | POST | /attendance/{id} |
| 修正申請一覧 | GET | /application |
| 修正申請詳細 | GET | /application/{id} |
| マイ勤怠レポート | GET | /attendance/report |

### 8-2. 管理者画面

| 画面・処理 | HTTPメソッド | URL |
|---|---|---|
| 管理者ログイン | GET | /admin/login |
| 管理者ログイン処理 | POST | /admin/login |
| 管理者ログアウト | POST | /admin/logout |
| 日次勤怠一覧 | GET | /admin/attendance/list |
| スタッフ一覧 | GET | /admin/staff/list |
| スタッフ別月次勤怠一覧 | GET | /admin/attendance/staff/{id} |
| 勤怠詳細 | GET | /admin/attendance/{id} |
| 未打刻勤怠詳細 | GET | /admin/attendance/{userId}/{date} |
| スタッフ別勤怠CSV出力 | POST | /export |
| 修正申請詳細・承認画面 | GET | /stamp_correction_request/approve/{attendance_correct_request_id} |
| 修正申請承認処理 | POST | /stamp_correction_request/approve/{attendance_correct_request_id} |

### 8-3. 共通画面・処理

| 画面・処理 | HTTPメソッド | URL |
|---|---|---|
| 修正申請一覧 | GET | /stamp_correction_request/list |

### 8-4. 認証・メール認証関連

| 処理 | HTTPメソッド | URL |
|---|---|---|
| メール認証案内 | GET | /email/verify |
| メール認証完了 | GET | /email/verify/{id}/{hash} |

## 9. API仕様

APIのベースURLは `/api/v1/attendance-records` です。

### 9-1. エンドポイント一覧

| ID | HTTPメソッド | エンドポイント | 処理 |
|---|---|---|---|
| AP01 | GET | /api/v1/attendance-records | 勤怠一覧取得 |
| AP02 | GET | /api/v1/attendance-records/{attendanceRecord} | 勤怠詳細取得 |
| AP03 | POST | /api/v1/attendance-records | 勤怠新規登録 |
| AP04 | PUT / PATCH | /api/v1/attendance-records/{attendanceRecord} | 勤怠情報更新 |
| AP05 | DELETE | /api/v1/attendance-records/{attendanceRecord} | 勤怠情報削除 |

### 9-2. 各APIの処理内容

**AP01：勤怠一覧取得**
- ユーザーID・日付・年月による絞り込みに対応。
- 1ページあたりの取得件数を指定可能。
- 取得件数の初期値は20件。
- 勤怠データに紐づくユーザー情報を取得。
- 日付の降順で表示。

**AP02：勤怠詳細取得**
- 指定された勤怠データを取得。
- ユーザー情報・休憩情報・修正申請情報を取得。

**AP03：勤怠新規登録**
- 認証ユーザーに紐づけて勤怠データを登録。
- 登録後、ユーザー情報・休憩情報を取得。
- 登録成功時はHTTPステータス201を返却。

**AP04：勤怠情報更新**
- Policyによる更新権限の確認。
- 入力値を検証して勤怠データを更新。
- 更新後、勤務時間・休憩時間の合計を再計算。
- 更新後の勤怠情報を返却。

**AP05：勤怠情報削除**
- Policyによる削除権限の確認。
- 指定された勤怠データを削除。
- 削除成功時はHTTPステータス204を返却。

### 9-3. API認証・認可

- AP01・AP02：ルート上で認証ミドルウェアの指定なし。
- AP03・AP04・AP05：Laravel Sanctumによる認証が必要。
- AP01・AP03・AP04ではFormRequestによる入力値検証を実施。
- AP04・AP05ではPolicyによる操作権限の確認を実施。
- APIレスポンスにはAttendanceRecordResourceを使用。
- 管理者はPolicyのbeforeメソッドにより、認可処理で許可される。
- 一般ユーザーは、自分に紐づく勤怠データのみ更新・削除できる。
- UserモデルにSanctumのHasApiTokensを設定。

### 9-4. APIバリデーション

APIの入力値検証にはFormRequestを使用する。

**AP01：勤怠一覧取得**
- user_id：整数、usersテーブルに存在するID
- date：YYYY-MM-DD形式
- month：YYYY-MM形式
- page：1以上の整数
- per_page：1〜100の整数

**AP03：勤怠新規登録**
- date：必須、YYYY-MM-DD形式。同一ユーザーの同一日付は登録不可
- clock_in：必須、HH:MM:SS形式
- clock_out：任意、HH:MM:SS形式。入力時は出勤時刻より後
- comment：任意、255文字以内

**AP04：勤怠情報更新**
- date：指定時は必須、YYYY-MM-DD形式。同一ユーザー内で重複不可
- clock_in：指定時は必須、HH:MM:SS形式
- clock_out：任意、HH:MM:SS形式
- comment：任意、255文字以内
- 出勤時刻と退勤時刻の前後関係を検証する

バリデーションエラーには日本語メッセージを設定している。

### 9-5. APIレスポンス

勤怠情報のレスポンスには、以下の項目を含む。

- 勤怠ID、ユーザーID、ユーザー名
- ユーザー情報
- 勤怠日、出勤時刻、退勤時刻
- 勤務時間合計、休憩時間合計
- 備考
- 休憩情報
- 修正申請情報

勤務時間合計と休憩時間合計は、秒数からHH:MM形式に変換して返却する。
ユーザー情報・休憩情報・修正申請情報は、各リレーションが読み込まれている場合に返却する。
ユーザー情報には、ユーザーIDとユーザー名を含む。
休憩情報には、休憩ID・休憩開始時刻・休憩終了時刻を含む。
変更後の日付はYYYY-MM-DD形式で返却する。

### 9-6. Sanctum設定

API認証にはLaravel Sanctumを使用する。

- 認証ガード：web
- Stateful Domains：ローカル開発用ドメインなどを設定
- トークン有効期限：分数による一律の有効期限指定なし
- トークンプレフィックス：環境変数で設定可能
- セッション認証、Cookie暗号化、CSRF検証のミドルウェアを設定

## 10. 共通機能

### 一般ユーザー

- Laravel Fortifyを使用した認証機能。
- メール認証完了後に一般ユーザー向け機能を利用可能。
- 一般ユーザー専用ルートには認証・メール認証・roleミドルウェアを適用。

### 管理者

- 管理者専用ログイン画面を用意。
- `users.is_admin` によって管理者権限を判定。
- 管理者専用ルートには認証・roleミドルウェアを適用。
- 一般ユーザーが管理者専用画面へアクセスした場合はアクセスを拒否。

### 共通機能

- 修正申請一覧など、管理者・一般ユーザー共通で利用するルートを用意。
- ログイン・ログアウトにはLaravel Fortifyおよび独自コントローラーを使用。
- Fortifyの認証処理で、一般ユーザーと管理者のログイン対象を区別。
- メールアドレス・パスワードによる認証を実施。
- ログイン試行回数を1分間に5回までに制限。

## 11. データベース・Model構成

### 主なModel

- User
- AttendanceRecord
- AttendanceBreak
- AttendanceCorrectionRequest
- AttendanceCorrectionRequestBreak

### Userモデル

- メール認証のため、`MustVerifyEmail`を実装。
- パスワードは`hashed`キャストでハッシュ化。
- `password`と`remember_token`はシリアライズ時に非表示。
- ユーザーは勤怠データと修正申請データを複数保持する。
- 管理者状態と当日の勤怠状態をアクセサで取得できる。

### AttendanceRecordモデル

- ユーザーに紐づく勤怠データを管理する。
- 休憩データと修正申請データを複数保持する。
- 勤務時間合計・休憩時間合計は整数（秒数）として管理する。
- 出勤・退勤時刻と終了済みの休憩時間から、勤務時間・休憩時間を再計算して保存する。
- 退勤時刻が登録されている場合に実働時間を計算する。

### AttendanceBreakモデル

- 勤怠データに紐づく休憩データを管理する。
- テーブル名は`breaks`を指定。
- 休憩開始時刻・休憩終了時刻を管理する。
- 勤怠データに対する所属関係を`BelongsTo`で定義する。

### AttendanceCorrectionRequestモデル

- 勤怠データと申請ユーザーに紐づく修正申請データを管理する。
- 申請日時のカラム名に`application_date`を使用する。
- 変更後の日付は`date`型にキャストする。
- 承認状態はアクセサで日本語表示に変換する（pending：承認待ち、approved：承認済み）。
- 申請に紐づく休憩データを複数保持する。
- `breaks`と`proposalBreaks`の2つのリレーションを定義する。

### AttendanceCorrectionRequestBreakモデル

- 勤怠修正申請に紐づく休憩データを管理する。
- 申請ID・変更後の休憩開始時刻・変更後の休憩終了時刻を保持する。
- 修正申請データに対する所属関係を`BelongsTo`で定義する。

### 主なデータ管理

- ユーザーと勤怠データを関連付けて管理。
- 勤怠データと休憩データを関連付けて管理。
- 勤怠修正申請と申請対象の勤怠データを関連付けて管理。
- 勤怠データには勤務時間・休憩時間の合計値を保持。
- 勤怠の登録・修正時に合計時間を再計算。

### 勤怠時間の集計

- 勤務時間は出勤時刻から退勤時刻までの時間から休憩時間を差し引いて算出。
- 休憩時間は休憩開始・終了時刻から算出。
- 合計勤務時間と合計休憩時間は秒数で管理。

## 12. バリデーション

### FormRequestによる入力値の検証

以下の処理でLaravel FormRequestを使用しています。

- **会員登録（RegisterRequest）**
  - name：必須、文字列、255文字以内
  - email：必須、メール形式、255文字以内、登録済みメールアドレスは使用不可
  - password：必須、文字列、8文字以上、確認用パスワードとの一致
  - バリデーションエラーには日本語メッセージを設定

- **管理者ログイン（AdminLoginRequest）**
  - email：必須、メール形式
  - password：必須
  - バリデーションエラーには日本語メッセージを設定

- **勤怠修正申請・管理者による勤怠修正（AttendanceCorrectionRequest）**
  - new_clock_in・new_clock_out：必須、HH:MM形式
  - new_break_in・new_break_out：任意、配列形式。各要素はHH:MM形式
  - comment：必須、文字列
  - 出勤時刻と退勤時刻の前後関係を検証
  - 休憩開始時刻・終了時刻について時間範囲を検証
  - 管理者による勤怠修正でも同じFormRequestを使用
  - 管理者の更新処理はトランザクションで実行し、更新後に勤務時間・休憩時間を再計算

- **APIによる勤怠登録・更新**
  - 詳細は「9-4. APIバリデーション」を参照

### 勤怠打刻時の状態判定

勤怠打刻ではFormRequestを使用せず、操作ごとに条件分岐で登録可能な状態かを判定しています。

- 出勤：当日の勤怠データを作成
- 休憩開始：出勤済み・退勤前・休憩中でないことを確認
- 休憩終了：未終了の休憩があることを確認
- 退勤：退勤前・休憩中でないことを確認

## 13. マイ勤怠レポートの集計仕様

### 集計期間

過去6か月とは、当月を含む6か月間を指します。

例：2026年12月の場合

- 2026年7月
- 2026年8月
- 2026年9月
- 2026年10月
- 2026年11月
- 2026年12月

集計開始日は対象期間の最初の月の1日とし、集計終了日は当月の現在日までとします。

### 集計項目

- 合計勤務時間
- 合計残業時間
- 平均勤務時間
- 遅刻回数
- 早退回数
- 長時間勤務回数
- 月別勤務時間の推移

### 集計方法

- 合計勤務時間：対象期間内の勤怠データの勤務時間を合計。
- 残業時間：1日の勤務時間が8時間を超えた分を集計。
- 平均勤務時間：勤怠データが存在する日を対象に平均を算出。
- 遅刻回数：出勤時刻が09:00を超えた日を集計。
- 早退回数：退勤時刻が18:00より前の日を集計。
- 長時間勤務回数：勤務時間が10時間を超えた日を集計。

## 14. 初期データ（Seeder）

`DatabaseSeeder` により、テスト用ユーザーと勤怠データを登録します。

### ユーザー

- 一般ユーザー1：user1@example.com
- 一般ユーザー2：user2@example.com
- 管理者：user3@example.com

全ユーザーの初期パスワードは `password` です。

### 勤怠データ

- 過去5か月分：各月の平日から最大15日分を登録。
- 当月分：1日から17日までの勤怠データを登録。
- 各勤怠データに12:00〜13:00の休憩データを登録。
- 勤務時間・休憩時間の合計値を再計算して保存。

### 一般ユーザー1の当月データ

| 勤務パターン | 件数 |
|---|---:|
| 通常勤務（09:00〜18:00） | 10件 |
| 残業（09:00〜20:00） | 3件 |
| 遅刻（09:30〜18:00） | 2件 |
| 早退（09:00〜17:00） | 1件 |
| 長時間勤務（08:00〜21:00） | 1件 |
| 合計 | 17件 |

## 15. 実装上の補足

- 基本設計書には主要14画面を記載し、画面に直接紐づかない追加ルートやAPIなどの実装詳細は本READMEに記載しています。
- 画面の表示・操作は提供されたBlade・CSS・JavaScriptを使用しています。
- 実際の実装と課題チェックリストの記載に差異がある場合は、実際のアプリケーションの動作・実装を基準として説明しています。
