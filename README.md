# お問い合わせフォーム

## 概要

お問い合わせフォームおよび管理者向けのお問い合わせ管理機能を備えたWebアプリケーションです。

利用者はお問い合わせ内容を入力・確認して送信できます。管理者はログイン後、お問い合わせの検索・詳細確認・削除、CSVエクスポート、タグ管理を行えます。

また、お問い合わせ情報を取得・登録・更新・削除できるREST APIを実装しています。

## 作成者

五味 孝興

## リポジトリ

https://github.com/53535taka/contact-form-app

## 使用技術

| 技術                  | バージョン |
| --------------------- | ---------- |
| PHP                   | 8.2.36     |
| Laravel               | 10.50.5    |
| MySQL                 | 8.0        |
| Laravel Fortify       | 1.36.2     |
| Tailwind CSS          | 3.4.19     |
| Vite                  | 5.4.21     |
| Node.js               | 24.24.0    |
| npm                   | 12.2.3     |
| Docker / Laravel Sail | 使用       |

## ER図

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        timestamps timestamps
    }

    categories {
        bigint id PK
        string content
        timestamps timestamps
    }

    contacts {
        bigint id PK
        bigint category_id FK
        string first_name
        string last_name
        tinyint gender
        string email
        string tel
        string address
        string building
        string detail
        timestamps timestamps
    }

    tags {
        bigint id PK
        string name UK
        timestamps timestamps
    }

    contact_tag {
        bigint id PK
        bigint contact_id FK
        bigint tag_id FK
        timestamps timestamps
    }

    categories ||--o{ contacts : has
    contacts ||--o{ contact_tag : has
    tags ||--o{ contact_tag : has
```

## URL

| 内容                 | URL                       |
| -------------------- | ------------------------- |
| お問い合わせフォーム | http://localhost          |
| 管理画面             | http://localhost/admin    |
| ログイン画面         | http://localhost/login    |
| 会員登録画面         | http://localhost/register |
| phpMyAdmin           | http://localhost:8080     |

## 環境構築

### 1. リポジトリをクローン

```bash
git clone git@github.com:53535taka/contact-form-app.git
cd contact-form-app
```

### 2. 環境変数ファイルを作成

```bash
cp .env.example .env
```

`.env.example` のデータベース設定を確認します。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 3. Composerパッケージをインストール

```bash
composer install
```

### 4. Dockerコンテナを起動

```bash
./vendor/bin/sail up -d
```

### 5. アプリケーションキーを生成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. データベースのマイグレーション

```bash
./vendor/bin/sail artisan migrate
```

### 7. 初期データを登録

```bash
./vendor/bin/sail artisan db:seed
```

### 8. npmパッケージをインストール

```bash
./vendor/bin/sail npm install
```

### 9. フロントエンドをビルド

```bash
./vendor/bin/sail npm run build
```

### 10. アプリケーションにアクセス

ブラウザで http://localhost にアクセスしてください。

## 初期ログイン情報

シーディングで登録される管理者アカウントです。

| 項目           | 内容             |
| -------------- | ---------------- |
| メールアドレス | test@example.com |
| パスワード     | password         |

※学習用の初期データです。

## 主な機能

### お問い合わせ機能

- お問い合わせフォーム表示
- 入力内容のバリデーション
- 確認画面表示
- お問い合わせ内容の保存
- 送信完了画面表示

### 認証機能

- 会員登録
- ログイン・ログアウト
- ログイン試行回数制限
- 管理画面へのアクセス制御

### 管理画面

- お問い合わせ一覧表示
- キーワード検索
- 性別・お問い合わせ種類・日付による絞り込み
- 1ページあたり7件のページネーション
- お問い合わせ詳細表示
- お問い合わせ削除

### CSVエクスポート機能

- お問い合わせ一覧のCSVダウンロード
- キーワード・性別・お問い合わせ種類・日付による絞り込み
- UTF-8 BOM付きCSV出力

CSV出力項目：

- ID
- 氏名
- 性別
- メールアドレス
- 電話番号
- 住所
- 建物名
- お問い合わせの種類
- 内容
- 作成日時

### タグ管理機能

- タグ登録
- タグ編集
- タグ削除
- お問い合わせとタグの関連付け

## API仕様

ベースURL：

`http://localhost/api/v1`

お問い合わせ情報を操作するREST APIです。

| HTTPメソッド | エンドポイント        | 機能                 |
| ------------ | --------------------- | -------------------- |
| GET          | `/contacts`           | お問い合わせ一覧取得 |
| POST         | `/contacts`           | お問い合わせ登録     |
| GET          | `/contacts/{contact}` | お問い合わせ詳細取得 |
| PUT / PATCH  | `/contacts/{contact}` | お問い合わせ更新     |
| DELETE       | `/contacts/{contact}` | お問い合わせ削除     |

### APIの主な機能

- お問い合わせ一覧取得
- キーワード・性別・お問い合わせ種類・日付による絞り込み
- ページネーション
- お問い合わせ詳細取得
- お問い合わせ登録・更新・削除
- 入力値のバリデーション
- 関連するカテゴリ・タグ情報の取得

### レスポンス

JSON形式でレスポンスを返します。

主なステータスコード：

| ステータスコード | 内容                 |
| ---------------- | -------------------- |
| 200              | 正常終了             |
| 201              | 登録成功             |
| 204              | 削除成功             |
| 404              | 対象データなし       |
| 422              | バリデーションエラー |

## テスト

テスト用データベースにマイグレーションを実行します。

```bash
./vendor/bin/sail exec laravel.test sh -c 'DB_DATABASE=testing php artisan migrate --force'
```

テストを実行します。

```bash
./vendor/bin/sail artisan test
```

コードのフォーマットを確認します。

```bash
./vendor/bin/sail bin pint --test
```
