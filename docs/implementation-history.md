# Implementation History

ADR から切り出した実装履歴。各記述は ADR に記載されていた原文のまま残している。

## [Laravel・Blade・MySQL 構成への移行](adr/20260817-laravel-blade-mysql-eod.md)

### 2026-08-17

- Change: EOD の Laravel・Blade・PHP ゲームロジック・MySQL 永続化方針を決定し、初期データモデル、セッション境界、認証境界、移行範囲を記録した。
- Related files, PR, or commit: `composer.json`、添付資料 `EOD.html` と `Eod_Item_Data.js`。実装ファイル、PR、コミットはまだない。
- Verification: リポジトリの現状を確認し、Composer の最小構成でアプリケーションコード・DB・Blade・認証が未導入であることを確認した。静的ゲームのデータと処理範囲は添付資料から整理した。
- Follow-up: Laravel の導入、MySQL 接続、migration、seeder、認証、PHP ゲームエンジン、Blade 画面、テストを実装する。

### 2026-08-22

- Change: Laravel 12 と開発用テスト基盤を導入し、EOD の items、recipes、recipe_ingredients、user_crafted_items、survival_records の migration、Eloquent モデル、マスタシーダー入口を追加した。ログイン、登録、ログアウト、認証必須のゲーム画面と、ユーザー単位の記録表示も追加した。
- Related files, PR, or commit: `composer.json`、`composer.lock`、`app/`、`database/`、`routes/web.php`、`resources/views/`、`public/css/eod.css`、`tests/`。
- Verification: SQLite の `migrate:fresh --seed`、認証とユーザー分離を含む全 6 テスト（27 assertions）、PHP 構文チェック、対象 PHP ファイルの Pint チェックを実行し、すべて成功した。Laravel Framework は 12.67.0 で起動する。
- Follow-up: 添付された `EOD.html` と `Eod_Item_Data.js` の実ファイルを配置し、空のシーダー配列を実データへ変換する。続けて PHP ゲームエンジン、セッションのターン番号検証、MySQL 接続検証、ランキング画面とルールの自動テストを実装する。

## [ゲームランのサーバー側永続化](adr/20260906-persist-server-authoritative-game-runs.md)

### 2026-09-06

- Change: 進行中のランをセッション限定からユーザーごとの DB 永続化へ変更し、Blade フォームと PHP のサーバー権威で元 HTML の全ゲーム機能を実装する方針を決定した。
- Related files, PR, or commit: `docs/adr/20260817-laravel-blade-mysql-eod.md`、`docs/adr/20260906-persist-server-authoritative-game-runs.md`。
- Verification: `GameController` が現時点で記録表示のみであること、ゲーム操作用の POST ルートとゲームルールサービスが未実装であること、PHP シーダーのマスタ配列が空であることを確認した。
- Follow-up: `game_runs` の migration・モデル・関連付け、マスタデータ移植、ゲームルールサービス、POST ルート、Blade 画面、ダーク UI、ゲーム動作テストを実装する。

### 2026-09-06 実装開始

- Change: `game_runs` と `survival_records.game_run_id` の migration、`GameRun` モデル、ユーザーごとのラン再開、ターン番号による競合拒否、サーバー側のゲームルールサービス、乱数抽象化、ゲーム操作 POST ルートを追加した。アイテム・フィールドプール・レシピの PHP マスタデータを投入し、同じ出力を持つ別レシピを素材組み合わせ単位で保持できるよう `recipes.source_key` を追加した。
- Related files, PR, or commit: `app/Services/GameService.php`、`app/Services/GameRandomizer.php`、`app/Http/Controllers/GameController.php`、`routes/web.php`、`database/migrations/2026_09_06_000000_create_game_runs_table.php`、`database/migrations/2026_09_06_000001_add_source_key_to_recipes_table.php`、`database/migrations/2026_09_06_000002_add_game_run_id_to_survival_records_table.php`、`database/seeders/data/`、`resources/views/game/`、`public/css/eod.css`、`tests/Feature/GameTest.php`。
- Verification: `git diff --check` は成功した。変更対象の CSS、マスタ配列、乱数クラス、Feature テスト、ADR はエディタ診断で確認した。ゲーム開始、日次行動、途中ラン再開、古いターン拒否、バッグ使用、30 日ボーナス待ち、調合、死亡記録の重複防止、再挑戦制限を Feature テストへ追加した。PHPUnit、Artisan migration、seed、Pint は実行環境に PHP CLI が存在せず、テストランナーからもテストを検出できなかったため未実行である。
- Follow-up: PHP 8.2 以上と SQLite 拡張または MySQL を用意し、`php artisan migrate:fresh --seed`、`php artisan test`、Pint、ブラウザでのログイン・ゲーム操作・途中ラン再開を実行確認する。特にレシピ重複、ターン競合、死亡記録の冪等性、MySQL の JSON と外部キー挙動を確認する。

### 2026-11-17 MySQL 8.4 への移行後の確認

- Change: ローカル開発環境を TiDB・TiFlash・Redis Cluster・WireMock から MySQL 8.4 1 台と Redis 1 台へ置き換えた（ADR「7. 開発環境と公開先の前提」の 2026-11-15 追記に対応）。2026-08-22 と 2026-09-06 の記述にある SQLite での検証は当時のもので、現在は開発・テストとも MySQL 8.4（テスト DB は `eod_test`）を使い、SQLite は使わない。あわせて、未使用の `database/database.sqlite` と `docker-data` の ignore 設定を削除し、既定のメーラーを `log` に変更した（Mailpit は `mail` プロファイル起動時に `MAIL_MAILER=smtp` で使う）。
- Related files, PR, or commit: `compose.yaml`、`.env.example`、`config/database.php`、`phpunit.xml`、`Dockerfile`、`Makefile`、`README.md`、`docker/mysql/initdb.d/01-create-databases.sh`。
- Verification: MySQL 8.4 上で全 migration の適用を確認し、`php artisan test` で全 16 テスト（82 assertions）が成功した。コード・設定に TiDB・Redis Cluster・SendGrid への参照が残っていないことを確認した。
- Follow-up: AWS（RDS・ElastiCache）での公開に向けた、信頼プロキシ、RDS の SSL 接続、ElastiCache の TLS・認証、本番用イメージの整備は未着手。

### 2026-11-18 Dusk による E2E テストと CI の追加

- Change: Laravel Dusk の E2E テストを追加した。compose の `e2e` profile に `app-e2e` と `selenium` を置き、専用 DB `eod_e2e` で実行する。確認する場面は、認証と途中のランの再開、日次の進行とバッグ、調合と 30 日ボーナス、死亡・生存記録・リセットの 4 つ（テスト 8 件）。乱数のシードは固定せず、局面は `game_runs` を直接更新して用意する。GitHub Actions に PHPUnit・PHPStan・Dusk のジョブを追加した。設計の判断は [EOD の E2E テストを Laravel Dusk で行い、CI は docker compose 上の GitHub Actions で実行する](adr/20261118-e2e-with-dusk-and-ci-on-compose.md) に記録した。
- Related files, PR, or commit: `compose.yaml`、`phpunit.dusk.xml`、`tests/DuskTestCase.php`、`tests/Browser/`、`.github/workflows/ci.yml`、`.github/actions/setup-stack/action.yml`、`Makefile`、`docker/mysql/initdb.d/01-create-databases.sh`、`README.md`。
- Verification: `php artisan dusk` を 2 回続けて実行し、どちらも 8 件（43 assertions）が成功した。ブラウザでのログイン・ゲーム操作・途中のランの再開に不具合は見つからなかった（2026-09-06 の Follow-up の確認）。`php artisan test`（16 件）、PHPStan（エラー 0）、Pint も成功した。2026-11-24 に PR #1 で GitHub Actions を初めて実行し、phpunit・phpstan・dusk の 3 ジョブとも成功した。Node.js 20 の非推奨警告が出たため、`actions/checkout` を v7.0.1、`actions/upload-artifact` を v7.0.2 に上げた。`make e2e` は WSL に make が無いため実行していない（同じ手順を docker compose で直接実行した）。
- Follow-up: 乱数で分岐する展開（毒死、引き直したあとのアイテムなど）は E2E の対象外なので、必要なら Feature テストで `GameRandomizer` を差し替えて確認する。

### 2026-11-25 CI のイメージビルドにレイヤーキャッシュを入れる

- Change: CI の app イメージのビルドが、pecl.php.net の `504 Gateway Timeout`（apcu のダウンロード）で失敗した。3 つのジョブがそれぞれ毎回イメージを最初からビルドしていたため、外部へのアクセスが多かった。setup-stack のビルドを docker/build-push-action に置き換え、GitHub Actions のキャッシュ（`type=gha`、scope `eod-app`）でレイヤーを使い回すようにした。起動時は `--no-build` を付け、compose が再ビルドしないようにした。あわせて、サービスの起動に失敗したときに `docker compose ps -a` と各サービスのログを出すステップを追加した。ADR「決めていないこと」の「CI の Docker レイヤーキャッシュ」は、これで決まった。
- Related files, PR, or commit: `.github/actions/setup-stack/action.yml`、PR #1。
- Verification: PR #1 の CI で確認する。
- Follow-up: 2026-11-24 から CI でときどき起きていた mysql の起動失敗（起動から約 6 秒で unhealthy）は、追加したログ出力で原因がわかった。`docker/mysql/initdb.d/01-create-databases.sh` が git に実行権限なし（100644）で登録されていたため、mysql の entrypoint がこのスクリプトを `source` し、スクリプトの `set -eu` が entrypoint 側にまで効いて `MYSQL_ONETIME_PASSWORD: unbound variable` で落ち、再起動を繰り返していた。ローカルでは `core.filemode=false` のため気づかなかった。git の登録を 100755 に直し、別のシェルで実行されるようにした。

## [Laravel 13 と PHPUnit 13 への更新](adr/20261207-upgrade-to-laravel-13.md)

### 2026-12-07

- Change: laravel/framework を v12.67.0 から v13.45.0 に、laravel/tinker を v2.11.1 から v3.2.0 に、phpunit/phpunit を 11.5.56 から 13.5.1 に、nunomaduro/collision を v8.9.5 から v8.9.6 に上げた。laravel/pail（v1.3.0）・laravel/pint（v1.32.3）・laravel/sail（v1.71.0）を最新のマイナーにし、howyi/conv-laravel v3.1.0 を require-dev に追加した。`phpunit.xml` と `phpunit.dusk.xml` は PHPUnit 13 の移行コマンドで移行不要と出たので変えていない。アプリのコードとテストも変えていない。
- Related files, PR, or commit: `composer.json`、`composer.lock`、ブランチ `t-okayama/laravel-13`（コミット `0602f04`）。
- Verification: app コンテナで PHPUnit 16 件、PHPStan、Pint、Dusk 8 件がすべて成功した。`php artisan list` に `conv:generate` と `conv:reflect` が出ることを確かめた。
- Follow-up: Laravel 13 でキャッシュの prefix とセッションの cookie 名の既定値が変わる。`config/cache.php` と `config/session.php` は `APP_NAME` から値を作っていて、値は変わらないと推定しているが、実際には確かめていない。conv-laravel の `vendor:publish` と `conv:reflect` はまだ実行していない。

## [フロントエンドの Svelte の SPA と JSON API](adr/20261207-svelte-spa-with-json-api.md)

### 2026-12-07

- Change: ログイン・登録・ゲームの 3 画面を Blade から Svelte 5（TypeScript）に置き換えた。いったん Inertia.js でつないで実装し、テストもすべて通ったが、その後 Inertia を外して、Svelte の SPA が `routes/api.php` の JSON API を呼ぶ形にした。表示用の計算は `GamePageProps` に移し、画面の切り替えは自前のルーター（`src/svelte/lib/router.svelte.ts`）で行う。`eod.css` を `resources/css/` に移して Vite で読み込み、Tailwind を外した。アプリのコードを `src/laravel`（名前空間は `App`、`useAppPath()` で app のパスにする）と `src/svelte` に置いた。vite 8.4.1・laravel-vite-plugin 3.2.1・svelte 5.60.2・TypeScript 6.0.3 を入れ、`pnpm-lock.yaml` をコミットした。CI に frontend ジョブ（svelte-check とビルド）を足し、Dusk の前にビルドするようにした。
- Related files, PR, or commit: `routes/api.php`、`routes/web.php`、`src/laravel/Http/Controllers/Api/GameController.php`、`src/laravel/Services/GamePageProps.php`、`src/svelte/`、`resources/views/app.blade.php`、`vite.config.ts`、`.github/workflows/ci.yml`、ブランチ `t-okayama/svelte`。
- Verification: svelte-check（エラー 0）、`pnpm build`、PHPUnit 25 件、PHPStan、Pint、Dusk 8 件がすべて成功した。Dusk はセレクタと文言を変えず、SPA の描画を待つ処理だけを足した。
- Follow-up: `pnpm check` が `vendor/` の中の vite 設定を読み、`@tailwindcss/vite` がないというログを出す（結果と終了コードには影響しない）。ゲームの操作に成功するとフォームをリセットするので、Inertia のときと同じ動きかは確かめていない。Vite の開発サーバー（HMR）は起動して確かめていない。

## [JSON API の JWT 認証](adr/20261207-jwt-auth-for-json-api.md)

### 2026-12-07

- Change: php-open-source-saver/jwt-auth v2.10.0 を入れ、`api` ガード（driver `jwt`）と `User` の `JWTSubject` を足した。トークンの発行・検証・無効化と cookie は `JwtTokenIssuer` に、`typ=access` の確認は `EnsureAccessToken` にまとめた。トークンは `Authorization` ヘッダからだけ読む。リフレッシュトークンの同時の使い回しを `Cache::add()` で 1 回に絞り、`X-Requested-With` のないリフレッシュの要求は cookie に触れずに断るようにした。CI の setup-stack で `jwt:secret` を生成し、`.env.example` と `phpunit.xml` に `JWT_SECRET` を足した。
- Related files, PR, or commit: `src/laravel/Services/JwtTokenIssuer.php`、`src/laravel/Http/Middleware/EnsureAccessToken.php`、`src/laravel/Http/Controllers/Api/AuthController.php`、`src/svelte/lib/auth.svelte.ts`、`config/jwt.php`、`config/auth.php`、ブランチ `t-okayama/svelte`。
- Verification: 認証の Feature テストを 6 件足した（cookie の属性、ログイン失敗の文言、リフレッシュ後の旧トークンの拒否、`typ` の取り違えの拒否、ヘッダのない要求の拒否、ログアウト後の拒否）。PHPUnit 25 件と Dusk 8 件がすべて成功した。
- Follow-up: 同じリフレッシュトークンが同時に使われる状況を再現するテストはない。https のときに cookie に `Secure` が付くかは実際には確かめていない。ログインの試行回数の制限はまだない。
