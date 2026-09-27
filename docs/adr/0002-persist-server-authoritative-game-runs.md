# ADR-0002: EOD のゲームランをサーバー側で永続化する

- Date: 2026-09-06
- Status: Accepted
- Supersedes: [ADR-0001: EOD を Laravel・Blade・MySQL 構成へ移行する](0001-laravel-blade-mysql-eod.md)
- Decision owners: EOD 開発者

## Context

EOD の元実装は、単一の `EOD.html` と `Eod_Item_Data.js` で動くクライアント完結型のサバイバルゲームである。ブラウザはアイテム抽選、空腹・体調の変化、致死判定、バッグ、調合、30 日ごとのボーナス、引き直し、行動ログ、作成実績、生存記録を保持している。

Laravel 側には認証、アイテム・レシピ・作成実績・生存記録のモデルと migration があるが、`/game` は実績と記録を表示するだけで、ゲーム操作の POST ルート、ゲームルールを実行するサービス、進行中ランの保存は未実装である。

ADR-0001 は進行中のランをセッションだけで管理し、ログアウトやブラウザ終了後の再開を対象外としていた。今回は、認証済みユーザーが途中ランを再開できること、およびゲームの状態と結果をブラウザから改ざんできないことを要件にする。

元データには同じ出力アイテムを生む別レシピがある。したがって、レシピは出力アイテムだけで一意に扱えず、入力素材の組み合わせごとに独立して保存・照合する必要がある。

## Decision

Laravel 12、Blade、Eloquent、MySQL を EOD の実行基盤として採用し、ブラウザは表示とフォーム送信だけを担う。ゲームの権威ある状態、乱数、アイテム能力値、レシピ照合、死亡判定、実績記録は PHP 側で決定する。フォームは CSRF 保護された POST と Redirect/GET を使い、クライアントからは行動種別、バッグ内の選択位置、選択したボーナス、表示時点のターン番号以外のゲーム値を受け取らない。

### 永続化境界

MySQL には、マスタデータとユーザーに紐付く次のデータを保存する。

- `items`: 元データのキー、旧 ID、表示名、説明、カテゴリ、空腹回復量、即死率、体調変化、特殊効果、フィールド出現重み
- `recipes` と `recipe_ingredients`: 素材の組み合わせ単位のレシピと、その入出力関係。複数レシピが同じ出力アイテムを持てるようにする
- `user_crafted_items`: ユーザーが一度でも作成した出力アイテム。`user_id` と `item_id` を一意にする
- `survival_records`: 終了したランの生存日数、終了理由、記録日時。個人ランキングは生存日数の降順で取得する
- `game_runs`: ユーザーごとに一つの現在ラン。日数、空腹・体調と上限、現在のアイテム、バッグ、連続スルー、胃薬バフ、取得済みボーナス、運補正、引き直し券、表示用ログ、終了状態、終了理由、ターン番号を保存する

バッグはアイテム ID の順序付き配列、取得済みボーナスと表示用ログは JSON としてランに保存する。ログは無制限に増やさず、表示に必要な最近分だけを保持する。実績と生存記録はラン終了後もユーザー単位で残す。ゲーム終了時は、ランの終了状態と `survival_records` を同一トランザクションで確定し、同じランから記録が重複して作成されないようにする。

### 状態遷移と整合性

ゲームルールは `app/Services` 配下の専用サービスに集約する。サービスは、アイテム取得、食べる、寝る、バッグ内アイテムの使用、2 素材または 3 素材の調合、日数ボーナスの選択、引き直し、再挑戦を処理する。入力されたアイテム ID・能力値・レシピ結果・空腹や体調の数値は信頼せず、永続化されたランとマスタデータから再計算する。

各ランには単調増加する `turn` を持たせ、ゲーム画面のフォームに表示時点の値を埋め込む。POST 時にはトランザクション内でランをロックし、`turn` が一致した場合だけ遷移を確定してインクリメントする。不一致の古い画面、二重送信、複数タブからの競合は状態を変更せず、最新のゲーム画面へ戻す。

フィールド抽選と致死判定の乱数は PHP 側で生成する。アイテムの危険・良品分類と運補正をサーバーで適用し、元実装と同じく危険アイテムは危険回避補正、食料・水・薬などの安全なアイテムは良品補正の対象とする。

### 画面移植

元 HTML のダークな情報設計を Blade へ移植する。ゲーム画面には、日数、空腹・体調、現在のアイテム、食べる・取得する・寝るの選択、バッグ、調合、日数ボーナス、引き直し、行動ログ、作成済みアイテム、生存記録を含める。JavaScript はモーダルの開閉や Escape キーによる表示補助に限定し、ゲーム結果を計算・保存しない。

`Eod_Item_Data.js` の `ITEMS`、`FIELD_POOL`、`RECIPES` は PHP のシーダー入力へ変換する。`FIELD_POOL` の重複は `items.field_spawn_weight` に集約する。シーダーは出力アイテムで既存レシピを上書きせず、素材組み合わせ単位でレシピを作成する。

本番・開発環境の永続ストアは MySQL とする。PHPUnit の高速な自動テストでは既存どおり SQLite のインメモリ DB を使い、MySQL と SQLite の両方で実行可能な migration とクエリにする。

## Alternatives Considered

### 途中ランを Laravel セッションだけに保存する

- Why it was considered: DB スキーマが小さく、初期実装は速い。
- Why it was not selected: ログアウト、セッション失効、ブラウザ終了で進行が失われる。今回求める途中ランの再開を満たせない。

### ブラウザの localStorage を併用する

- Why it was considered: 元実装をそのまま活用でき、画面遷移を減らせる。
- Why it was not selected: 状態改ざん、ユーザー分離、複数端末・複数タブの整合性をサーバーだけで保証できない。ログインユーザーのデータ保存にも適さない。

### 単一の JSON カラムにすべてのゲーム状態を保存する

- Why it was considered: migration を最小化でき、元 JavaScript の状態オブジェクトに近い。
- Why it was not selected: ユーザー、現在アイテム、日数、ターン番号、終了状態といった運用・検証に重要な値を照会しづらく、制約やインデックスも適用しにくい。重要な状態は列として保存し、順序付きバッグと表示ログだけを JSON に限定する。

### Web API とクライアント側の部分更新で実装する

- Why it was considered: 元実装に近い即時操作感を保ちやすい。
- Why it was not selected: 今回は PHP のフォーム処理、CSRF、Redirect/GET、サーバー権威の状態遷移を学習・保守の中心に置く。将来の UI 改善はこの状態遷移 API を崩さない範囲で別途判断する。

## Consequences

- Benefits:
  - ログインユーザーは途中ランを再ログイン後やブラウザを閉じた後にも再開できる。
  - アイテム能力値、乱数、死亡、調合、実績、生存記録の改ざんをクライアントだけでは成立させられない。
  - 二重送信や複数タブの古いフォームによる進行の巻き戻し・重複記録を防げる。
  - 同一出力を持つ複数レシピを正しく保持・照合できる。
  - マスタデータ、進行状態、実績、ランキングの責務と寿命が明確になる。

- Trade-offs and risks:
  - 各操作で POST と画面再描画が発生し、クライアント完結版より通信と実装量が増える。
  - `game_runs` の状態スキーマ、トランザクション、古いターンの取り扱い、終了時の冪等性をテストする必要がある。
  - サーバー側で乱数を生成するため、テストでは乱数源を差し替えられる設計が必要になる。
  - 長い行動ログを保存し続けると一行のサイズが増えるため、保持件数をサービスで制限する必要がある。

- Operational or migration impact:
  - 元の HTML と JavaScript は仕様の参照元として残し、ブラウザの `localStorage` は移行しない。
  - 既存の `items`、`recipes`、`recipe_ingredients`、`user_crafted_items`、`survival_records` を活用し、ラン永続化用 migration とモデルを追加する。
  - 空の PHP マスタデータ配列を元 JavaScript から変換し、全アイテム・全レシピを seed する。
  - 実装時は、マスタデータの整合性、抽選、各行動、調合、ボーナス、死亡、記録の重複防止、ターン競合、ユーザー分離、ラン再開を自動テストする。

## Implementation History

### 2026-09-06

- Change: 進行中のランをセッション限定からユーザーごとの DB 永続化へ変更し、Blade フォームと PHP のサーバー権威で元 HTML の全ゲーム機能を実装する方針を決定した。
- Related files, PR, or commit: `docs/adr/0001-laravel-blade-mysql-eod.md`、`docs/adr/0002-persist-server-authoritative-game-runs.md`。
- Verification: `GameController` が現時点で記録表示のみであること、ゲーム操作用の POST ルートとゲームルールサービスが未実装であること、PHP シーダーのマスタ配列が空であることを確認した。
- Follow-up: `game_runs` の migration・モデル・関連付け、マスタデータ移植、ゲームルールサービス、POST ルート、Blade 画面、ダーク UI、ゲーム動作テストを実装する。

### 2026-09-06 実装開始

- Change: `game_runs` と `survival_records.game_run_id` の migration、`GameRun` モデル、ユーザーごとのラン再開、ターン番号による競合拒否、サーバー側のゲームルールサービス、乱数抽象化、ゲーム操作 POST ルートを追加した。アイテム・フィールドプール・レシピの PHP マスタデータを投入し、同じ出力を持つ別レシピを素材組み合わせ単位で保持できるよう `recipes.source_key` を追加した。
- Related files, PR, or commit: `app/Services/GameService.php`、`app/Services/GameRandomizer.php`、`app/Http/Controllers/GameController.php`、`routes/web.php`、`database/migrations/2026_09_06_000000_create_game_runs_table.php`、`database/migrations/2026_09_06_000001_add_source_key_to_recipes_table.php`、`database/migrations/2026_09_06_000002_add_game_run_id_to_survival_records_table.php`、`database/seeders/data/`、`resources/views/game/`、`public/css/eod.css`、`tests/Feature/GameTest.php`。
- Verification: `git diff --check` は成功した。変更対象の CSS、マスタ配列、乱数クラス、Feature テスト、ADR はエディタ診断で確認した。ゲーム開始、日次行動、途中ラン再開、古いターン拒否、バッグ使用、30 日ボーナス待ち、調合、死亡記録の重複防止、再挑戦制限を Feature テストへ追加した。PHPUnit、Artisan migration、seed、Pint は実行環境に PHP CLI が存在せず、テストランナーからもテストを検出できなかったため未実行である。
- Follow-up: PHP 8.2 以上と SQLite 拡張または MySQL を用意し、`php artisan migrate:fresh --seed`、`php artisan test`、Pint、ブラウザでのログイン・ゲーム操作・途中ラン再開を実行確認する。特にレシピ重複、ターン競合、死亡記録の冪等性、MySQL の JSON と外部キー挙動を確認する。