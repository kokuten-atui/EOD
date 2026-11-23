---
title: EOD の E2E テストを Laravel Dusk で行い、CI は docker compose 上の GitHub Actions で実行する
task: e2e-with-dusk-and-ci-on-compose
status: Proposed
date: 2026-11-18
summary: ブラウザ操作の E2E テストに Laravel Dusk を使い、compose の e2e profile（app-e2e と selenium、専用 DB eod_e2e）で実行する。乱数のシードは固定せず、乱数に左右されない値だけを確認し、特定局面は game_runs を直接更新して用意する。CI は GitHub Actions でローカルと同じ docker compose を起動し、PHPUnit・PHPStan・Dusk を実行する。
paths:
  - compose.yaml
  - phpunit.dusk.xml
  - tests/DuskTestCase.php
  - .github/workflows/ci.yml
  - .github/actions/setup-stack/action.yml
tags:
  - testing
  - ci
  - docker
  - laravel
---

# EOD の E2E テストを Laravel Dusk で行い、CI は docker compose 上の GitHub Actions で実行する

## まとめ

ブラウザでの操作（ログイン、ゲーム操作、途中のランの再開）を、Laravel Dusk の E2E テストで確認する。
Dusk の実行環境は compose の `e2e` profile に置く。`app-e2e` と `selenium` の 2 サービスを使い、DB は専用の `eod_e2e` にする。
ゲームの乱数はサーバー権威の `GameRandomizer` が決める。アプリ本体にシード固定の入口は作らない。テストでは乱数に左右されない値だけを確認し、特定の局面は `game_runs` を直接更新して用意する。
CI は GitHub Actions で、ローカルと同じ docker compose を起動し、PHPUnit・PHPStan・Dusk を実行する。
選んだ主な理由は 3 つある。テストを PHP だけで書けること、本番コードにテスト用の分岐を入れないこと、ローカルと CI の環境差をなくすこと。

## コンテキスト

EOD は Laravel 12 + Blade + MySQL 8.4 の構成で、ゲームの判定と乱数を PHP のサーバー権威で行う。進行中のランは `game_runs` に保存する（[EOD のゲームランをサーバー側で永続化する](20260906-persist-server-authoritative-game-runs.md)）。
画面はフォームの送信だけで構成していて、JavaScript はほぼ使っていない。
これまでのテストは PHPUnit の Feature テストと Unit テストだけで、ブラウザでの動作は確認した記録がなかった。CI も無かった。

### 解決したい課題

- ログイン、ゲーム操作、途中のランの再開が、実際のブラウザで動くことを繰り返し確認したい
- ゲームの結果は乱数で変わる。それでもテストは毎回同じ結果にしたい
- app サービスは compose の `environment` で `DB_DATABASE` を直接指定している。`phpunit.xml` も `eod_test` と `SESSION_DRIVER=array` を強制している。このままでは、E2E 用に DB とセッションを切り替えられない
- ローカルと CI で、PHP 拡張やミドルウェアの構成がずれないようにしたい

## 決定

**E2E は Laravel Dusk で書き、compose の e2e profile で実行する。乱数は固定せず、局面は DB で用意する。CI は docker compose を使う GitHub Actions で、PHPUnit・PHPStan・Dusk を実行する。**

### 1. Dusk の実行環境

```
┌────────────── compose（profile: e2e）──────────────┐
│  app-e2e (Apache :8080, DB=eod_e2e)  ◀── http ──┐  │
│     │  php artisan dusk（テストのプロセス）     │  │
│     └──── WebDriver ────▶ selenium (chromium) ──┘  │
│  mysql (eod / eod_test / eod_e2e)   redis (DB 2)   │
└────────────────────────────────────────────────────┘
```

- `app-e2e` は app と同じイメージとボリュームを使う。違うのは環境変数だけ（`DB_DATABASE=eod_e2e`、セッションは redis の別の DB 番号）
- テストのプロセスと、ブラウザがアクセスする Apache は、どちらも `app-e2e` の中で動く。そのため同じ `eod_e2e` を見る。`phpunit.dusk.xml` で env をこれにそろえる
- DB の初期化は `DatabaseTruncation` とシーダーで行う。ブラウザ経由のリクエストには `RefreshDatabase` のトランザクションが効かないため
- profile を指定しない `docker compose up` の動作は変えない

### 2. 乱数と局面の用意

- 確認するのは、乱数に左右されない値だけにする（日数、バッグの中身、`bonus_days`、`survival_records` の件数など）
- 調合、30 日ボーナス、死亡などの局面は、`game_runs` を直接更新して作る。既存の Feature テストと同じ方法である
- `current_item_id` も DB で固定する

```php
// Good: 局面を DB で作り、結果が毎回同じになる値だけを確認する
$this->runOf($user)->update(['hunger' => 5, 'health' => 80]);
$browser->visit('/game');
$this->chooseOption($browser, 'rest');
$browser->press('次の日へ進む')
    ->waitFor('.game-over-panel')
    ->assertSeeIn('.game-over-panel', '餓死');

// Bad: アプリにテスト用のシード入口を作る
if (app()->environment('testing')) { mt_srand((int) env('GAME_SEED')); }
```

### 3. CI

- GitHub Actions のトリガーは `pull_request` と、main への `push`
- 各ジョブで `.env.example` から `.env` を作り、`docker compose build app` と `up --wait` を実行する。そのあと composer install を実行する。この準備は共通の composite action（`.github/actions/setup-stack`）にまとめる
- ジョブは phpunit、phpstan、dusk の 3 つ。Dusk が失敗したときは、スクリーンショット、コンソールログ、サービスのログを残す
- Pint は CI に入れない。整形は手元の `make pre-commit` で行う

## 影響・トレードオフ

### Positive

- E2E テストを PHP で書ける。既存のファクトリ、シーダー、モデルをそのまま使える
- アプリ本体にテスト用の分岐が入らない
- ローカルと CI が同じ compose 構成で動くので、片方だけで失敗する状況が起きにくい
- 途中のランの再開など、セッションと DB をまたぐ動きをブラウザで確認できる

### Negative

- 乱数で分岐する細かい展開（毒死の確率、引き直したあとのアイテムなど）は E2E で確認できない
  - → 乱数の分岐は、Feature テストか Unit テストで `GameRandomizer` を差し替えて確認する
- CI のジョブごとにイメージをビルドするので、setup-php を使う場合より時間がかかる
  - → 必要になったら buildx の gha キャッシュを入れる
- 既存の mysql ボリュームでは initdb が再実行されないため、`eod_e2e` を手動で作る必要がある
  - → 手順は README に書く
- 局面を `game_runs` の直接更新で作るので、カラムを変えたときに E2E も直す必要がある
  - → 局面の作成は `tests/Browser/Concerns/InteractsWithGame.php` にまとめる

### Risks

- selenium のイメージや Chrome の更新で、テストが不安定になることがある
  - → イメージのタグを固定し、更新はまとめて行う
- JavaScript を多く使う画面が増えると、Dusk では確認の手段が足りなくなることがある
  - → その時点で Playwright への移行を新しい ADR で検討する

## 検討した選択肢

### Laravel Dusk（採用）

PHP で書け、PHPUnit、ファクトリ、シーダーを共有できる。画面はフォームの送信が中心なので、Dusk の機能で足りる。

### Playwright（不採用）

トレースなどの調査用の機能は充実している。ただし、テストを TypeScript で書くことになり、DB の初期化や局面の用意で PHP との橋渡しが必要になる。2 つの言語の依存を管理する手間に見合わないと判断した。

### HTTP レベルの Feature テストで代用（不採用）

軽く書けるが、実際のブラウザでの表示や操作（CSS で隠したラジオボタンを選ぶことなど）を確認できない。

### テスト環境で乱数のシードを固定（不採用）

細かい展開まで再現できる。ただし本番コードにテスト用の入口が増え、本番で誤って有効にならない対策も必要になる。

### CI で setup-php とサービスコンテナを使う（不採用）

実行は速い。ただし PHP 拡張などの構成を Dockerfile と workflow の 2 か所で管理することになり、ずれやすい。

### 各選択肢の評価

| 観点 | Laravel Dusk | Playwright | Feature テストで代用 |
|------|------|------|------|
| 実際のブラウザでの確認 | できる | できる | できない |
| 書く言語 | PHP | TypeScript | PHP |
| DB の局面の用意 | 直接できる | 橋渡しが必要 | 直接できる |
| 失敗したときの調査 | スクリーンショット | トレース・動画 | ログ |

## 決めていないこと

| 項目 | 決めない理由 | いつ決めるか |
|------|------------|------------|
| CI の Docker レイヤーキャッシュ | まず実行時間を測ってから決めたい | CI を実際に動かし、時間が問題になったとき |
| アクションをコミット SHA で固定するか | 今はタグで固定している | AWS 公開準備でセキュリティ方針を決めるとき |
| ブランチ保護で CI を必須にするか | GitHub 側の設定で、まだ push していない | PR を運用し始めるとき |

## 参考資料

- [EOD のゲームランをサーバー側で永続化する](20260906-persist-server-authoritative-game-runs.md)
- Laravel Dusk: https://laravel.com/docs/12.x/dusk
