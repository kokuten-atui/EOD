@extends('layouts.app')

@section('title', 'ゲーム')

@section('content')
    <section class="game-intro">
        <div>
            <p class="kicker">SURVIVAL LOG / {{ now()->format('Y.m.d') }}</p>
            <h1>今日を越える準備。</h1>
            <p class="lede">ゲームエンジンを接続中です。作成記録と生存記録は、すでにあなたのアカウントに紐付いています。</p>
        </div>
        <span class="status-chip"><span></span> ENGINE STANDBY</span>
    </section>

    <section class="stat-row" aria-label="記録の概要">
        <div class="stat-block">
            <span class="stat-label">作成済みアイテム</span>
            <strong>{{ $craftedItems->count() }}</strong>
        </div>
        <div class="stat-block">
            <span class="stat-label">生存記録</span>
            <strong>{{ $survivalRecords->count() }}</strong>
        </div>
        <div class="stat-block accent-stat">
            <span class="stat-label">現在のラン</span>
            <strong>未開始</strong>
        </div>
    </section>

    <section class="record-grid">
        <article class="record-panel">
            <div class="panel-heading inline-heading">
                <div>
                    <p class="kicker">CRAFTED</p>
                    <h2>作成済みアイテム</h2>
                </div>
                <span class="panel-count">{{ $craftedItems->count() }}</span>
            </div>
            @if ($craftedItems->isEmpty())
                <p class="empty-state">まだ作成記録はありません。</p>
            @else
                <ul class="record-list">
                    @foreach ($craftedItems as $item)
                        <li>
                            <span>{{ $item->name }}</span>
                            <span class="muted">{{ $item->category }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>

        <article class="record-panel">
            <div class="panel-heading inline-heading">
                <div>
                    <p class="kicker">SURVIVAL</p>
                    <h2>生存記録</h2>
                </div>
                <span class="panel-count">{{ $survivalRecords->count() }}</span>
            </div>
            @if ($survivalRecords->isEmpty())
                <p class="empty-state">まだ生存記録はありません。</p>
            @else
                <ul class="record-list">
                    @foreach ($survivalRecords as $record)
                        <li>
                            <span>{{ $record->survival_days }} 日</span>
                            <span class="muted">{{ $record->end_reason }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
    </section>
@endsection