---
title: JSON API の認証に JWT を使い、リフレッシュトークンは httpOnly cookie に置く
task: jwt-auth-for-json-api
status: Accepted
date: 2026-12-07
summary: JSON API の認証を php-open-source-saver/jwt-auth の JWT にする。アクセストークン（typ=access、15 分）は SPA のメモリにだけ持って Authorization ヘッダで送り、リフレッシュトークン（typ=refresh、14 日）は httpOnly・SameSite=Strict・Path=/api/auth の cookie に置いて、使うたびに取り替え、使ったものはブラックリストで無効にする。
paths:
  - src/laravel/Services/JwtTokenIssuer.php
  - src/laravel/Http/Middleware/EnsureAccessToken.php
  - src/laravel/Http/Controllers/Api/AuthController.php
  - src/svelte/lib/auth.svelte.ts
  - config/jwt.php
tags:
  - laravel
  - auth
  - security
---

## コンテキスト

フロントエンドを Svelte の SPA にし、Laravel を JSON API にした（[フロントエンドを Svelte の SPA にし、Laravel は JSON API にする](20261207-svelte-spa-with-json-api.md)）。それまでは自前の `AuthController` によるセッション認証で、Breeze・Fortify・Sanctum は使っていなかった。

API の認証は JWT にすることにした。Laravel には JWT の仕組みが入っていないので、パッケージを入れる必要がある。2026-12 の時点の候補は次のとおりだった。

- php-open-source-saver/jwt-auth: v2.10.0（2026-11-05）、Laravel 12・13 に対応。ブラックリスト・リフレッシュ・cookie からの読み取りの機能がある。保守も続いている
- tymon/jwt-auth: Laravel 13 に対応しているが、7 か月ほどリリースが止まっていた時期があり、issue が 600 件以上たまっている
- firebase/php-jwt・lcobucci/jwt: JWT の作成と検証だけ。ガード・無効化・リフレッシュは自分で書く

ブラウザでのトークンの置き場所によって、XSS と CSRF への強さが変わる。localStorage に置くと、XSS が 1 つあればトークンを盗まれ、期限まで悪用される。cookie に置くと、自動で送られるので CSRF の対策が要る。

SPA と API は同じオリジンで動く。今のところ、ブラウザ以外のクライアントはない。

## 決定

**php-open-source-saver/jwt-auth の JWT で認証し、短い期限のアクセストークンはメモリに、使い捨てのリフレッシュトークンは httpOnly cookie に置く。**

1. `config/auth.php` に `api` ガード（driver `jwt`）を足し、`User` に `JWTSubject` を実装する。ゲームの API は `auth:api` で守る
2. トークンは 2 種類とも JWT にし、カスタムクレーム `typ` で区別する。アクセストークンは `typ=access`・15 分、リフレッシュトークンは `typ=refresh`・14 日。発行・検証・無効化は `JwtTokenIssuer` にまとめる
3. アクセストークンは SPA の JS のメモリにだけ持ち、`Authorization: Bearer` で送る。localStorage・sessionStorage・JS から読める cookie には置かない。サーバーはトークンを `Authorization` ヘッダからだけ読む
4. リフレッシュトークンは `refresh_token` という cookie に置く。属性は `HttpOnly`・`SameSite=Strict`・`Path=/api/auth`、https のときだけ `Secure`
5. リフレッシュするたびに、アクセストークンとリフレッシュトークンを両方新しくし、使ったリフレッシュトークンは jwt-auth のブラックリスト（Redis）で無効にする。同じトークンが同時に使われても通すのは 1 回だけにする
6. `typ` の取り違えはサーバーで拒否する。ゲームの API は `EnsureAccessToken` でアクセストークン以外を 401 にし、リフレッシュの API はリフレッシュトークン以外を 401 にする
7. リフレッシュの API は、`SameSite=Strict` に加えて、`X-Requested-With: XMLHttpRequest` ヘッダのない要求を断る。断るときは cookie に触れない
8. SPA は起動時にリフレッシュの API を 1 回呼んでログイン状態を戻し、401 を受けたら 1 回だけリフレッシュして送り直す。リフレッシュは同時に 1 本だけ走らせる
9. ログアウトでは、cookie のリフレッシュトークンと、あればアクセストークンをブラックリストに入れ、cookie を消す。登録に成功したら、そのままログインした状態にする
10. 今回決めないこと: ブラウザ以外のクライアント（スマホアプリなど）への対応、ユーザーの全端末をログアウトさせる機能、ログインの試行回数の制限。必要になったときに決める

将来のリスク: リフレッシュトークンが使い捨てなので、同じブラウザで複数のタブを同時に開き直すと、あとのタブはログイン画面に戻る。困るようになったら、短い猶予期間（jwt-auth の `blacklist_grace_period`）を検討する。

## 検討した選択肢

**認証の方式**

### 選択肢A: JWT（採用）

サーバーが DB を見ずにトークンを確かめられ、複数のサービスで認証を共有するときにも使える。発行済みのトークンを途中で無効にしにくいので、アクセストークンの期限を 15 分と短くし、リフレッシュトークンはブラックリストで無効にする。

### 選択肢B: Sanctum の SPA 認証（不採用）

Laravel 公式で、今と同じセッション cookie と XSRF-TOKEN で守れ、今の `AuthController` の作りもほぼ使える。同じオリジンの SPA には一番素直だったが、JWT を使うと決めたので採らなかった。

### 選択肢C: Sanctum の API トークン（不採用）

Laravel 公式で、DB に保存するランダムな文字列のトークン。ログアウトですぐ無効にできるが、JWT ではない。

**ブラウザでのトークンの置き場所**

### 選択肢A: アクセスはメモリ、リフレッシュは httpOnly cookie（採用）

XSS があっても長い期限のトークンは盗まれない。リフレッシュの仕組みと、その入口の CSRF 対策が要り、作りは一番多い。

### 選択肢B: JWT を httpOnly cookie に入れる（不採用）

XSS で盗まれず、リロードしてもログインが続くが、cookie で自動送信されるので、すべての API に CSRF 対策が要る。ブラウザでは実質セッションと同じ使い方になる。

### 選択肢C: localStorage（不採用）

一番簡単だが、XSS が 1 つでもあるとトークンを盗まれ、期限まで悪用される。

**JWT のライブラリとリフレッシュトークンの作り方**

### 選択肢A: jwt-auth で、リフレッシュトークンも JWT（採用）

php-open-source-saver/jwt-auth のブラックリストとガードをそのまま使え、DB のテーブルを足さずに済む。ユーザーの全端末をログアウトさせることは、発行済みのトークンを追えないのでできない。

### 選択肢B: jwt-auth で、リフレッシュトークンは DB に保存（不採用）

端末ごとのログアウトや全端末のログアウトができ、盗まれたトークンの再利用も検知できるが、マイグレーションとモデルが増える。

### 選択肢C: firebase/php-jwt で自前（不採用）

仕組みをすべて把握でき、ライブラリの保守も活発だが、認証のコードを自分で持つことになり、書き方を間違えるとそのまま脆弱性になる。

### 選択肢D: tymon/jwt-auth（不採用）

機能は選択肢A とほぼ同じだが、リリースが長く止まっていた時期があり、issue も多くたまっている。
