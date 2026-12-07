---
title: Laravel 13 と PHPUnit 13 に上げ、PHP の依存をサポート中の版にそろえる
task: upgrade-to-laravel-13
status: Accepted
date: 2026-12-07
summary: laravel/framework を ^13.0、laravel/tinker を ^3.0、phpunit/phpunit を ^13.5、nunomaduro/collision を ^8.9.6 に上げ、pail・pint・sail も最新のマイナーにそろえる。Laravel と PHPUnit の更新は PHP 側の 1 つの PR にまとめ、npm 側の更新はフロントエンドの移行と一緒に行う。
paths:
  - composer.json
  - composer.lock
  - phpunit.xml
tags:
  - laravel
  - testing
---

## コンテキスト

EOD は Laravel 12.67.0 と PHPUnit 11.5 で動いていた。2026-12 の時点で、Laravel 12 のバグ修正は終わってセキュリティ修正だけ（2027-02-24 まで）になり、PHPUnit 11 のバグ修正も 2026-02-06 に終わっていた。

Laravel には LTS がなく、どのメジャーもバグ修正 18 か月・セキュリティ修正 2 年で一律にサポートされる。今出ている中でサポートが一番長いのは Laravel 13（バグ修正は 2027 年 Q3、セキュリティ修正は 2028-03-17 まで）。PHPUnit も LTS はなく、各メジャーのバグ修正はリリースから約 2 年で、13 は 2028-02-04 まで。

Laravel 13 は PHP ^8.3 を求める。app コンテナは PHP 8.4.13 で、`composer.json` は `php ^8.4` なので満たしている。ホストの PHP は 8.3 で `^8.4` を満たさないため、composer は app コンテナで実行する。

依存の対応状況は次のとおりだった。

- laravel/tinker 2.x は Laravel 13 に対応していない。3.x が必要
- PHPUnit 13 は Laravel 13・collision 8.9.6・Dusk 8.9 と組み合わせられる。collision が `phpunit >=14` と衝突するので、上限は 13.x
- pail・sail・Dusk・howyi/conv-laravel は、今の版のままでも Laravel 13 に対応している
- アップグレードガイドの破壊的変更のうち、`VerifyCsrfToken`・Cache・upsert・session の serialization は、このプロジェクトでは直接使っていない

同じ時期に、フロントエンドを Svelte に移す判断もした（[フロントエンドを Svelte の SPA にし、Laravel は JSON API にする](20261207-svelte-spa-with-json-api.md)）。npm 側の更新（vite 8・laravel-vite-plugin 3）は、Svelte の Vite プラグインが vite 8 を前提にしているので、そちらと一緒に行う。

## 決定

**Laravel 13 と PHPUnit 13 に上げ、PHP の開発用の依存も最新のマイナーにそろえる。**

1. `laravel/framework` を ^13.0、`laravel/tinker` を ^3.0 にする
2. `phpunit/phpunit` を ^13.5、`nunomaduro/collision` を ^8.9.6 にする。`phpunit.xml` と `phpunit.dusk.xml` は PHPUnit 13 でも移行が不要だったので、そのままにする
3. `laravel/pail`・`laravel/pint`・`laravel/sail` を最新のマイナー（^1.3・^1.32・^1.71）にする
4. マイグレーションの生成に使う `howyi/conv-laravel`（^3.1）を require-dev に入れる。Laravel 用の連携パッケージで、本体の `howyi/conv` はその依存として入る
5. Laravel と PHPUnit の更新は、PHP 側の 1 つの PR にまとめる。npm 側の更新は、フロントエンドの移行の PR で行う
6. 今回決めないこと: PHP 8.5 への更新。PHP 8.4 は通常のサポートが 2026 年末で終わり、その後はセキュリティ修正だけになる見込み（未確認）なので、別に判断する。conv-laravel をマイグレーションの作り方の標準にするかも、使い始めてから決める

## 検討した選択肢

**PR の分け方**

### 選択肢A: PHP 側を 1 つ、npm はフロントエンドの移行と一緒（採用）

Laravel 13 と PHPUnit 13 を 1 つの PR にし、vite 8 などはフロントエンドの移行の PR に含める。PR が 2 つで済み、今は vite でビルドしている画面がないので、npm の更新を単独で確かめても得られるものが少ない。PHPUnit 13 で壊れたときに切り分けにくいが、移行コマンドで変更不要と確認でき、テストもすべて通った。

### 選択肢B: PHP・PHPUnit・npm の 3 つに分ける（不採用）

壊れたときの原因は絞りやすいが、PR が増える。PHPUnit 13 で設定もテストも変える必要がなかったので、分ける利点が小さかった。

### 選択肢C: PHPUnit は 11 のまま（不採用）

PHPUnit 11 も Laravel 13 で動くが、バグ修正がすでに終わっていて、いずれ上げる作業が残る。

**howyi/conv の入れ方**

### 選択肢A: howyi/conv-laravel を入れる（採用）

Laravel の artisan コマンド（`conv:generate`・`conv:reflect`）として使える。Laravel 5.5〜13 に対応している。

### 選択肢B: howyi/conv（本体）を直接入れる（不採用）

本体は Laravel に依存しない CLI のライブラリで、README に「howyi/conv-laravel のコアパッケージ」とある。Laravel から使うなら連携パッケージの方が素直。
