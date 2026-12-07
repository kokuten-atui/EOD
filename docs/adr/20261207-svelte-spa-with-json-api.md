---
title: フロントエンドを Svelte の SPA にし、Laravel は JSON API にする
task: svelte-spa-with-json-api
status: Accepted
date: 2026-12-07
summary: 3 画面（ログイン・登録・ゲーム）を Blade から Svelte 5（TypeScript、SvelteKit なし）の SPA に置き換え、Laravel は routes/api.php の JSON API と SPA のルートテンプレートだけを返す。アプリのコードは src/laravel（名前空間 App）と src/svelte に置き、見た目と操作は変えずに既存の Dusk テストで挙動を確かめる。
paths:
  - routes/api.php
  - routes/web.php
  - src/svelte/App.svelte
  - src/svelte/lib/router.svelte.ts
  - src/laravel/Services/GamePageProps.php
tags:
  - laravel
  - frontend
  - svelte
---

## コンテキスト

EOD の画面は、Blade のサーバーレンダリングで作っていた（[EOD を Laravel・Blade・MySQL 構成へ移行する](20260817-laravel-blade-mysql-eod.md)）。画面はログイン・登録・ゲームの 3 つで、ゲーム画面の `play.blade.php` は 322 行あり、冒頭の `@php` でゲージの %・レシピのグループ化・ボーナスの選択肢を計算していた。見た目は手書きの `public/css/eod.css`（1182 行、`.game-*` クラス）が担い、Vite と Tailwind は Laravel の初期ファイルが残っているだけで、画面では使っていなかった。JS はほぼ空だった。

ゲームの判定・乱数・状態遷移はサーバー側の `GameService` に集めている（[EOD のゲームランをサーバー側で永続化する](20260906-persist-server-authoritative-game-runs.md)）。フロントは表示と送信だけを受け持つ。

Dusk の E2E テスト（[EOD の E2E テストを Laravel Dusk で行い、CI は docker compose 上の GitHub Actions で実行する](20261118-e2e-with-dusk-and-ci-on-compose.md)）は、ボタンとフラッシュの文言、`.game-*` のセレクタ、`label` と radio の入れ子、`/login`・`/game` の URL に依存している。

フロントエンドを Svelte で書くことにした。SvelteKit は使わない。Laravel とのつなぎ方は、最初に Inertia.js を選んで実装までしたが、その後、画面とゲームの操作を JSON API に分ける形に変えた。Laravel 11 以降は `routes/api.php` が既定では作られないので、自分で足す。

## 決定

**3 画面を Svelte 5 の SPA に置き換え、Laravel は JSON API と SPA のルートテンプレートだけを返す。**

1. Svelte 5（runes）と TypeScript で書き、SvelteKit は使わない。SSR もしない
2. Laravel は `routes/api.php` に JSON API を置く。`routes/web.php` は `/`・`/login`・`/register`・`/game` で、ルートテンプレート `resources/views/app.blade.php` を返すだけにする。API の URL にバージョンは入れない（`/api/game` など）
3. ゲームの操作の API は、メッセージ（`tone` と文言）と、`GET /api/game` と同じ形のゲームの状態をまとめて返す。古い画面からの操作は 409、ゲームのルール上できない操作は 422 で、どちらも状態を一緒に返す。入力の検証エラーは Laravel 標準の 422
4. 表示用の計算は PHP 側の `GamePageProps` で行い、計算済みの値を返す。Svelte 側では計算せず、表示の分岐だけにする。API の応答の型は `src/svelte/types/` に手で書く
5. 画面の切り替えは、history API を使う自前の小さなルーターで行う。URL は今と同じにし、ログインしていないときの振り分けは SPA 側で行う
6. 見た目と操作は変えない。文言・クラス名・フォームの項目名・DOM 構造を Blade と同じにし、既存の Dusk テストが、画面の切り替えを待つ処理を足すだけで通ることで、挙動が変わっていないことを確かめる
7. CSS は `eod.css` を `resources/css/` に移して Vite で読み込む。クラス名は変えない。使っていなかった Tailwind は外す
8. アプリのコードは、PHP を `src/laravel/`（名前空間は `App\` のまま、`useAppPath()` で app のパスにする）、Svelte と TypeScript を `src/svelte/` に置く。Laravel の骨格（config・routes・database・tests・public・resources/views・resources/css）はルートに残す
9. ビルドは compose の node コンテナ（node 24 + pnpm 11）で `pnpm build` を実行し、ローカルと CI で同じ手順にする。`pnpm-lock.yaml` をコミットし、`--frozen-lockfile` で入れる。CI には型チェック（svelte-check）とビルドのジョブを足し、Dusk の前にビルドする
10. 今回決めないこと: フロント単体のテストの仕組み（Vitest など）、PHP から TypeScript の型を作る仕組み、CSS のコンポーネントごとの分割。画面や API が増えて手書きの型や Dusk だけでは足りなくなったときに決める

API の認証は [JSON API の認証に JWT を使い、リフレッシュトークンは httpOnly cookie に置く](20261207-jwt-auth-for-json-api.md) で決める。

## 検討した選択肢

**Laravel と Svelte のつなぎ方**

### 選択肢A: Svelte の SPA + JSON API（採用）

画面と API を分け、Svelte が `routes/api.php` の API を呼ぶ。ブラウザ以外のクライアントにも同じ API を出せる形になる。ルーティング・認証・エラーの受け渡しをフロントで持つ必要があり、作業は一番多いが、ゲームの判定は今の `GameService` のままで済む。

### 選択肢B: Inertia.js + Svelte（不採用）

ルーティング・認証・バリデーション・CSRF を Laravel のまま使え、API を作らずに済む。一度この形で実装し、テストもすべて通ったが、画面と API を分ける形にしたいという判断で外した。

### 選択肢C: Blade に Svelte を部分的に埋め込む（不採用）

変更は小さいが、画面の大半が Blade のまま残り、フロントを Svelte にするという目的に合わない。

### 選択肢D: SvelteKit（不採用）

ルーティングと SSR を SvelteKit が持つので、Laravel との役割が重なる。最初から使わないと決めていた。

**画面の切り替え**

### 選択肢A: 自前の小さなルーター（採用）

3 画面を history API で切り替えるだけなら数十行で書け、依存も増えない。画面が増えたり、URL のパラメータが必要になったりしたら、ライブラリに乗り換える。

### 選択肢B: ルーターのライブラリ（不採用）

画面が増えても使えるが、Svelte 5 に対応した定番が少なく、保守が止まる危険がある。

### 選択肢C: ハッシュ式のルーター（不採用）

URL が `/#/game` になり、Dusk の `waitForLocation('/game')` などがそのままでは通らない。

**表示用の計算の置き場所**

### 選択肢A: PHP 側で計算して返す（採用）

ゲームの判定をサーバーに集める既存の方針と合い、Feature テストで「61%」などの値を JSON で確かめられる。見た目のためだけの値も PHP に置くことになる。

### 選択肢B: Svelte 側で計算する（不採用）

表示の都合はフロントで閉じるが、計算を確かめるためにフロント単体のテストの仕組みが要る。

**CSS**

### 選択肢A: eod.css をそのまま Vite で読み込む（採用）

見た目もクラス名も変わらず、Dusk のセレクタもそのまま使える。Svelte のスコープ付き CSS の利点は、当面使わない。

### 選択肢B: コンポーネントごとに分割する（不採用）

作業量と見た目が崩れる危険が増える。移行とは別の段階でやる方が安全。

### 選択肢C: Tailwind で書き直す（不採用）

作業量が一番多く、`.game-*` のクラスがなくなるので Dusk のセレクタも書き直しになる。

**ディレクトリの構成**

### 選択肢A: アプリのコードだけを src/laravel と src/svelte に置く（採用）

PHP とフロントのコードの置き場所が分かれて見通しがよい。変えるのはパスの設定だけで、Docker と CI はほぼそのまま。Laravel の標準の `app/` から外れるので、`useAppPath()` で app のパスを合わせ、`make:*` の出力先も新しい場所にする。

### 選択肢B: Laravel のプロジェクトを丸ごと src/laravel に置く（不採用）

バックとフロントが完全に分かれるが、Dockerfile・compose のマウント・CI・Makefile・README をすべて直すことになり、変更が一番大きい。

**ビルドの場所**

### 選択肢A: compose の node コンテナ（採用）

ローカルと CI で同じコマンドになり、ホストに node がなくても動く。CI で node のイメージをビルドする時間が少し増える。

### 選択肢B: CI だけ setup-node（不採用）

簡単で速いが、ローカルと CI で node のバージョンの管理が分かれる。

### 選択肢C: app のイメージで多段ビルド（不採用）

将来の本番のイメージにそのまま使えるが、ローカルではソースをマウントしているのでイメージ内のビルド結果が隠れ、開発中は別の手順が要る。
