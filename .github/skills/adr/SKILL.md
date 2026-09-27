---
name: adr
description: 'アーキテクチャ判断記録（ADR）を作成・更新し、実装履歴を残す。Use when recording a technical decision, rationale, alternatives, consequences, implementation progress, or a superseding decision.'
argument-hint: '記録する技術的な判断または実装内容'
user-invocable: true
---

# ADR

技術的な判断、その理由、実装への反映を、チームで追跡できる ADR として記録する。

## 使う場面

- 技術方針、設計、依存関係、データモデル、運用方法を決定するとき
- 既存の判断に基づく実装・検証・ロールアウトの履歴を残すとき
- 既存の判断を変更し、以前の判断を置き換えるとき

小規模なリファクタリングや自明なバグ修正には使わない。影響範囲、選択肢、将来の保守に意味のある判断を対象にする。

## 手順

1. リポジトリ内の `docs/adr/`、`docs/decisions/`、既存の ADR、`README` を確認し、既存の保存先・連番・書式を優先する。規約がなければ `docs/adr/` を使う。
2. 新しい判断なら、既存番号の最大値に続く 4 桁連番で `docs/adr/NNNN-kebab-case-title.md` を作成する。最初の記録は `0001` とする。
3. [ADR テンプレート](./assets/adr-template.md) を基に、決定時点で分かる事実だけを記載する。具体的なファイル、外部制約、却下した選択肢と理由を明確にする。
4. 実装後や実装中の進捗は、同じ ADR の `## Implementation History` に日付順で追記する。各項目には、変更内容、関連ファイルまたは PR/コミット、検証結果、未解決事項を残す。
5. 判断自体が変わった場合は、既存 ADR の `Decision` を書き換えない。新しい ADR を作り、旧 ADR の `Status` を `Superseded by ADR-NNNN` に更新して相互にリンクする。
6. ADR 一覧や目次がある場合だけ更新する。なければ、一覧のためだけに無関係な文書構造を増やさない。

## 記述ルール

- `Status` は `Proposed`、`Accepted`、`Deprecated`、`Superseded by ADR-NNNN` のいずれかを使う。
- `Context` は問題と制約を、`Decision` は選んだ内容を、`Consequences` は利点・欠点・運用上の影響を分けて書く。
- 実装履歴は事実を簡潔に追記し、過去の記録を削除・改変しない。
- 日付は `YYYY-MM-DD`、パスはリポジトリルートからの相対パスを使う。
- 秘密情報、アクセストークン、個人情報、推測だけの結論は記録しない。

## 完了条件

- 判断、背景、代替案、影響が第三者にも追える。
- 実装した内容と検証結果が `Implementation History` に追記されている。
- 判断が置き換わる場合は、旧新 ADR 間の関係が明記されている。