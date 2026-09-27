# ADR-0001: EOD を Laravel・Blade・MySQL 構成へ移行する

- Date: 2026-08-17
- Status: Superseded by ADR-0002
- Superseded by: [ADR-0002: EOD のゲームランをサーバー側で永続化する](0002-persist-server-authoritative-game-runs.md)
- Decision owners: EOD 開発者

## Context

EOD は、`EOD.html` と `Eod_Item_Data.js` で構成されたクライアント完結型のサバイバルゲームである。現在のワークスペースは Composer の最小構成だけで、フレームワーク、ルーティング、ビュー、データベース、認証は未導入である。

今後は、アイテムとレシピの定義をデータベースで管理し、画面を Blade で表示し、ゲームの判定とデータ保存を PHP 側で行う必要がある。ブラウザ側だけで判定・保存すると、フォーム値の改ざん、複数タブによる二重進行、ユーザー間のデータ分離が難しくなる。

今回、永続化する対象は次のとおりとする。

- アイテム・レシピのマスタデータ
- ログインユーザーごとの作成済みアイテム実績
- ログインユーザーごとの生存記録と個人ランキング

現在プレイ中のラン、バッグ、当日のアイテム、行動ログ、一時的なバフは、永続化対象から除外する。既存ブラウザの `localStorage` データも移行しない。

## Decision

Laravel をアプリケーション基盤として導入し、Blade と Eloquent、migration、認証、テスト基盤を利用する。

ゲームの操作は通常のフォームによる `POST` と、処理後の `Redirect/GET` で実装する。ゲームルールは PHP のサービス層に集約し、ブラウザの JavaScript はモーダル表示や Escape キー処理などの表示補助に限定する。アイテムの能力値やレシピ判定などの権威ある値をブラウザから受け取らず、PHP がセッション状態とデータベースのマスタデータから再計算する。

データベースには MySQL Community Server を採用する。開発環境では無料で利用できる MySQL を使い、Laravel の接続設定は `.env` で管理する。Oracle Cloud Always Free は、ローカル開発と検証が完了した後の任意の公開先として扱い、開発の前提にはしない。

### データモデル

- `items`: 元キー、旧 ID、名前、説明、カテゴリ、空腹回復量、即死率、体調変化、特殊効果、フィールド出現重み
- `recipes`: 出力アイテムと素材数
- `recipe_ingredients`: レシピと入力アイテムの対応。2 素材または 3 素材を扱う
- `user_crafted_items`: ユーザーと作成済みアイテムの対応。`user_id` と `item_id` の組み合わせを一意にする
- `survival_records`: ユーザー、生存日数、終了理由、記録日時。個人ランキングは生存日数の降順で取得する

`Eod_Item_Data.js` の `ITEMS`、`FIELD_POOL`、`RECIPES` は PHP のシーダー用データへ変換する。`FIELD_POOL` の重複は、同一アイテムの出現重みとして集約する。

現在プレイ中の状態は Laravel セッションで管理する。セッションには日数、空腹・体調、現在のアイテム、バッグ、連続スルー、胃薬バフ、ボーナス、運補正、引き直し券、ログ、ゲーム終了状態を保持する。各操作にはセッションのターン番号を付け、古い画面からの二重送信を拒否する。

ゲーム画面と操作は、認証済みユーザーだけが利用できる。作成済み実績と生存記録は必ずログインユーザーに紐付け、ユーザー間で共有しない。

## Alternatives Considered

### 素の PHP に Blade と DB ライブラリを個別導入する

- Why it was considered: 現在の Composer 構成を最小限に保てる。
- Why it was not selected: ルーティング、認証、CSRF、migration、ORM、テスト基盤を個別に設計・保守する必要があり、今回の実装範囲に対して初期コードが増える。

### Slim などの軽量フレームワークを使う

- Why it was considered: Laravel より依存が少なく、HTTP 層を軽くできる。
- Why it was not selected: Blade、認証、ORM、migration、セッション、テストの統合を追加実装する必要がある。今回の要件では Laravel の標準機能を利用する方が一貫する。

### SQLite を使う

- Why it was considered: セットアップが軽く、無料でローカル開発できる。
- Why it was not selected: MySQL を学習・利用する方針があり、将来の公開環境と同じデータベースを開発時から使うため、MySQL Community Server を選ぶ。

### ゲーム状態もデータベースへ保存する

- Why it was considered: ブラウザを閉じても途中のランを再開できる。
- Why it was not selected: 今回の要件では永続化対象をマスタ、実績、ランキングに限定する。バッグや一時バフまで保存すると、セーブ競合、途中ランのライフサイクル、再開時の整合性を追加で設計する必要がある。

### JavaScript から API を呼び出して画面を更新する

- Why it was considered: ページ遷移を減らし、現在の操作感を保ちやすい。
- Why it was not selected: 「中身は PHP」を優先し、ゲーム判定の流れを通常の POST と Blade の再描画で明確にする。JavaScript は表示補助に限定する。

## Consequences

- Benefits:
  - Blade、Eloquent、migration、認証、CSRF、テストを Laravel の標準機能で統一できる。
  - ゲームルールを PHP に集約でき、ブラウザ上の値改ざんに依存しない。
  - アイテムとレシピを DB から管理でき、データ追加や変更がしやすい。
  - 作成済み実績と生存記録をユーザー単位で安全に保持できる。
  - MySQL Community Server を無料で利用でき、将来の公開環境への移行方針を立てやすい。

- Trade-offs and risks:
  - 現在の単一 HTML と JavaScript より、Laravel のディレクトリ、migration、モデル、サービス、認証、テストが増える。
  - POST 後の Blade 再描画になるため、クライアント完結版より操作時の通信が増える。
  - セッションが切れると、進行中のラン、バッグ、一時状態は失われる。
  - MySQL の起動、接続設定、バックアップ、文字コードなどの運用が必要になる。
  - Oracle Cloud の無料枠はリージョンの容量や利用条件に左右されるため、公開先として確約しない。

- Operational or migration impact:
  - `Eod_Item_Data.js` のマスタデータを PHP の seeder 用データへ変換し、migration 後に投入する。
  - `EOD.html` の構造と CSS を Blade のレイアウト、ゲーム画面、partial/component、アセットへ分割する。
  - 既存 `localStorage` の作成済みアイテムとランキングは移行せず、新しいログインユーザーの DB データとして開始する。
  - 実装時は、アイテム・レシピの整合性、ゲームルール、認証境界、ユーザー分離、ランキングを自動テストする。
  - 公開時に Oracle Cloud を選ぶ場合は、MySQL を外部公開せず、HTTPS、ファイアウォール、バックアップ、無料枠の利用状況を別途設定・確認する。

## Implementation History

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
