@php
    $currentItem = $run->currentItem;
    $logs = $run->logs ?? [];
    $bagIds = $run->bag_item_ids ?? [];
    $hungerPercent = min(100, ($run->hunger / max(1, $run->max_hunger)) * 100);
    $healthPercent = min(100, ($run->health / max(1, $run->max_health)) * 100);
    $recipesByCount = $recipes->groupBy(fn ($recipe) => $recipe->ingredients->sum('quantity'));
    $twoIngredientRecipeCount = $recipesByCount->has(2) ? $recipesByCount->get(2)->count() : 0;
    $threeIngredientRecipeCount = $recipesByCount->has(3) ? $recipesByCount->get(3)->count() : 0;
    $bonusOptions = [
        'hunger' => ['name' => '空腹の余裕', 'detail' => '空腹上限+10 / 現在値+15'],
        'health' => ['name' => '体調の余裕', 'detail' => '体調上限+10 / 現在値+15'],
        'bag' => ['name' => 'バッグ拡張', 'detail' => 'バッグ容量+1'],
        'dangerLuck' => ['name' => '危険回避', 'detail' => '危険アイテムの出現率-15%'],
        'goodLuck' => ['name' => '良品の引き寄せ', 'detail' => '安全な食料・水・薬の出現率+15%'],
        'reroll' => ['name' => '引き直し券', 'detail' => '日数を進めずアイテムを1回変更'],
    ];
@endphp

<div class="game-screen">
    <header class="game-topbar">
        <div>
            <p class="game-eyebrow">ENDLESS SURVIVAL / FIELD MANUAL 01</p>
            <p class="game-brand-title">EOD</p>
        </div>
        <div class="game-topbar-tools">
            <div class="game-counter">
                <span>DAYS ALIVE</span>
                <strong>{{ str_pad($run->day, 3, '0', STR_PAD_LEFT) }}</strong>
            </div>
            <div class="game-counter game-counter-bag">
                <span>BAG / MAX {{ str_pad($run->max_bag, 2, '0', STR_PAD_LEFT) }}</span>
                <strong>{{ count($bagIds) }}<small>/ {{ $run->max_bag }}</small></strong>
            </div>
        </div>
    </header>

    @if (session('game_success') || session('game_message'))
        <div class="game-flash game-flash-success" role="status">{{ session('game_success') ?? session('game_message') }}</div>
    @endif
    @if (session('game_warning'))
        <div class="game-flash game-flash-warning" role="alert">{{ session('game_warning') }}</div>
    @endif
    @if (session('game_danger'))
        <div class="game-flash game-flash-danger" role="alert">{{ session('game_danger') }}</div>
    @endif

    <main class="game-grid">
        <aside class="game-rail game-status-rail" aria-label="ステータス">
            <div class="game-rail-heading">
                <strong>STATUS</strong>
                <span>02 GAUGES</span>
            </div>
            <section class="game-status-card">
                <div class="game-status-header">
                    <span>HUNGER</span>
                    <strong>{{ $run->hunger }}% / {{ $run->max_hunger }}%</strong>
                </div>
                <div class="game-gauge"><span style="width: {{ $hungerPercent }}%"></span></div>
                <p>0%で餓死。食事の量が、明日の余白になる。</p>
            </section>
            <section class="game-status-card">
                <div class="game-status-header">
                    <span>HEALTH</span>
                    <strong>{{ $run->health }}% / {{ $run->max_health }}%</strong>
                </div>
                <div class="game-gauge"><span style="width: {{ $healthPercent }}%"></span></div>
                <p>0%で衰弱死。毒と無理は、静かに積み上がる。</p>
            </section>
            <div class="game-badge {{ $run->medicine_turns > 0 ? 'game-badge-active' : '' }}">
                胃薬バフ：{{ $run->medicine_turns > 0 ? '残り'.$run->medicine_turns.'日' : 'なし' }}
            </div>
            <div class="game-badge">
                @if ($pendingBonusDay)
                    ボーナス選択待ち：DAY {{ str_pad($pendingBonusDay, 3, '0', STR_PAD_LEFT) }}
                @else
                    次のボーナス：DAY {{ str_pad($nextBonusDay, 3, '0', STR_PAD_LEFT) }}
                @endif
            </div>
        </aside>

        <section class="game-play-zone" aria-label="ゲームフィールド">
            <div class="game-section-heading">
                <span>FIELD / TODAY'S FIND</span>
                <strong>DAY {{ str_pad($run->day + 1, 3, '0', STR_PAD_LEFT) }}</strong>
            </div>

            <article class="game-field-panel">
                <p class="game-item-kicker">CURRENT FIND</p>
                <h1>{{ $currentItem?->name ?? 'アイテムなし' }}</h1>
                <p>{{ $currentItem?->description ?? 'フィールドにアイテムがありません。' }}</p>
                <div class="game-field-meta">
                    <span>引き直し券 {{ $run->reroll_tickets }}枚</span>
                    <form method="POST" action="{{ route('game.reroll') }}">
                        @csrf
                        <input type="hidden" name="turn" value="{{ $run->turn }}">
                        <button class="game-secondary-button" type="submit" @disabled($run->game_over || $run->reroll_tickets < 1)>引き直す / {{ $run->reroll_tickets }}</button>
                    </form>
                </div>
            </article>

            @if ($pendingBonusDay)
                <section class="game-bonus-panel" aria-label="日数ボーナス">
                    <div class="game-panel-heading">
                        <div>
                            <p class="game-panel-kicker">MILESTONE / CHOOSE ONE</p>
                            <h2>日数ボーナス</h2>
                        </div>
                        <span>DAY {{ str_pad($pendingBonusDay, 3, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <p class="game-panel-copy">次の行動を始める前に、ひとつだけボーナスを選んでください。</p>
                    <form method="POST" action="{{ route('game.bonus') }}">
                        @csrf
                        <input type="hidden" name="turn" value="{{ $run->turn }}">
                        <div class="game-bonus-options">
                            @foreach ($bonusOptions as $key => $option)
                                <label class="game-bonus-option">
                                    <input type="radio" name="bonus" value="{{ $key }}" required>
                                    <strong>{{ $option['name'] }}</strong>
                                    <span>{{ $option['detail'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button class="game-primary-button" type="submit">このボーナスを選ぶ</button>
                    </form>
                </section>
            @endif

            <section class="game-action-panel" aria-label="行動選択">
                <div class="game-panel-heading">
                    <div>
                        <p class="game-panel-kicker">ONE ACTION / ONE DAY</p>
                        <h2>今日の行動を選ぶ</h2>
                    </div>
                    <span>{{ $run->game_over ? 'RUN ENDED' : 'RUN LIVE' }}</span>
                </div>
                <form method="POST" action="{{ route('game.advance') }}">
                    @csrf
                    <input type="hidden" name="turn" value="{{ $run->turn }}">
                    <div class="game-action-options">
                        <label>
                            <input type="radio" name="action" value="eat" checked>
                            <strong>食べる</strong>
                            <span>目の前のアイテムを消費。空腹と体調に効果。</span>
                        </label>
                        <label>
                            <input type="radio" name="action" value="get">
                            <strong>取得する</strong>
                            <span>{{ count($bagIds) >= $run->max_bag ? 'カバン満杯。取得しても破棄されます。' : 'カバンへ保管。空腹度は基本5〜10%減少。' }}</span>
                        </label>
                        <label>
                            <input type="radio" name="action" value="rest">
                            <strong>寝る</strong>
                            <span>体調+25%。空腹度は15〜25%減少。</span>
                        </label>
                    </div>
                    <div class="game-action-footer">
                        <p>食べるか取得するか寝ると、1日が進みます。連続スルー：{{ $run->passes }}回。</p>
                        <button class="game-primary-button" type="submit" @disabled($run->game_over || $pendingBonusDay)>次の日へ進む</button>
                    </div>
                </form>
            </section>

            <section class="game-bag-panel" aria-label="カバン">
                <div class="game-panel-heading">
                    <div>
                        <p class="game-panel-kicker">INVENTORY / {{ str_pad($run->max_bag, 2, '0', STR_PAD_LEFT) }} SLOTS</p>
                        <h2>カバン</h2>
                    </div>
                    <span>{{ count($bagIds) }} / {{ $run->max_bag }}</span>
                </div>
                <form id="combine-form" method="POST" action="{{ route('game.combine') }}">
                    @csrf
                    <input type="hidden" name="turn" value="{{ $run->turn }}">
                </form>
                @if (count($bagIds) === 0)
                    <p class="game-empty-state">カバンは空です。まずは何かを取得してください。</p>
                @else
                    <div class="game-bag-grid">
                        @foreach ($bagItems as $slot => $bagItem)
                            @if ($bagItem)
                                <article class="game-bag-item">
                                    <div class="game-bag-item-head">
                                        <span>{{ $bagItem->category }}</span>
                                        <label class="game-select-item">
                                            <input type="checkbox" name="slots[]" value="{{ $slot }}" form="combine-form">
                                            調合
                                        </label>
                                    </div>
                                    <h3>{{ $bagItem->name }}</h3>
                                    <p>{{ $bagItem->description }}</p>
                                    <div class="game-bag-meta">空腹 +{{ $bagItem->hunger_recovery }} / 体調 {{ $bagItem->condition_change <= 0 ? '+' : '-' }}{{ abs($bagItem->condition_change) }}%</div>
                                    <form method="POST" action="{{ route('game.bag.use') }}">
                                        @csrf
                                        <input type="hidden" name="slot" value="{{ $slot }}">
                                        <input type="hidden" name="turn" value="{{ $run->turn }}">
                                        <button class="game-secondary-button" type="submit" @disabled($run->game_over)>使用する</button>
                                    </form>
                                </article>
                            @endif
                        @endforeach
                    </div>
                    <div class="game-combine-footer">
                        <span>調合する素材を2つまたは3つ選択してください。</span>
                        <button class="game-secondary-button" type="submit" form="combine-form" @disabled($run->game_over)>調合する</button>
                    </div>
                    <div class="game-recipe-directory">
                        <div class="game-recipe-heading">
                            <strong>レシピ一覧</strong>
                            <span>2素材 {{ $twoIngredientRecipeCount }} / 3素材 {{ $threeIngredientRecipeCount }}</span>
                        </div>
                        @foreach ($recipesByCount as $ingredientCount => $recipeGroup)
                            <section class="game-recipe-group">
                                <div class="game-recipe-group-heading">
                                    <strong>{{ $ingredientCount }}素材レシピ</strong>
                                    <span>{{ $recipeGroup->count() }} PATTERNS</span>
                                </div>
                                @foreach ($recipeGroup as $recipe)
                                    <div class="game-recipe-entry">
                                        <span>{{ $recipe->ingredients->map(fn ($ingredient) => $ingredient->item->name)->join(' + ') }} → {{ $recipe->outputItem->name }}</span>
                                        @if ($craftedItems->contains('id', $recipe->outputItem->id))
                                            <small>作成済み</small>
                                        @endif
                                    </div>
                                @endforeach
                            </section>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="game-record-grid">
                <article class="game-record-panel">
                    <div class="game-panel-heading">
                        <div>
                            <p class="game-panel-kicker">CRAFTED</p>
                            <h2>作成済みアイテム</h2>
                        </div>
                        <span>{{ $craftedItems->count() }}</span>
                    </div>
                    @if ($craftedItems->isEmpty())
                        <p class="game-empty-state">まだ作成記録はありません。</p>
                    @else
                        <ul class="game-record-list">
                            @foreach ($craftedItems as $item)
                                <li><span>{{ $item->name }}</span><small>{{ $item->category }}</small></li>
                            @endforeach
                        </ul>
                    @endif
                </article>
                <article class="game-record-panel">
                    <div class="game-panel-heading">
                        <div>
                            <p class="game-panel-kicker">SURVIVAL</p>
                            <h2>生存記録</h2>
                        </div>
                        <span>{{ $survivalRecords->count() }}</span>
                    </div>
                    @if ($survivalRecords->isEmpty())
                        <p class="game-empty-state">まだ生存記録はありません。</p>
                    @else
                        <ul class="game-record-list">
                            @foreach ($survivalRecords as $record)
                                <li><span>{{ $record->survival_days }} 日</span><small>{{ $record->end_reason }}</small></li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            </section>
        </section>

        <aside class="game-rail game-insight-rail" aria-label="サバイバル情報">
            <section class="game-log-panel">
                <div class="game-rail-heading"><strong>LAST REPORT</strong><span>newest first</span></div>
                <div class="game-log-list">
                    @foreach ($logs as $index => $log)
                        <div class="game-log-entry game-log-{{ $log['tone'] ?? 'neutral' }}">
                            <span>{{ str_pad((string) (count($logs) - $index), 2, '0', STR_PAD_LEFT) }}</span>
                            <p>{{ $log['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
            <div class="game-rail-heading"><strong>RUN STATUS</strong><span>MONO / LIVE</span></div>
            <section class="game-insight-block">
                <p class="game-insight-title">CONSECUTIVE PASSES</p>
                <strong class="game-pass-count">{{ $run->passes }}</strong>
                <p>食べるか寝るとリセット。増えるほど一日の空腹消費が重くなる。</p>
            </section>
            <section class="game-insight-block">
                <p class="game-insight-title">FIELD PROCEDURE</p>
                <ol>
                    <li>目の前のアイテムを読む</li>
                    <li>食べる / 取得 / 寝るを決める</li>
                    <li>夜を越えて次の品へ進む</li>
                </ol>
            </section>
            <section class="game-insight-block game-luck-block">
                <p class="game-insight-title">FIELD LUCK</p>
                <p>危険 -{{ round($run->danger_luck * 100) }}% / 良品 +{{ round($run->good_luck * 100) }}%</p>
                <p>引き直し券 {{ $run->reroll_tickets }}枚</p>
            </section>
            @if ($run->game_over)
                <section class="game-over-panel">
                    <span>RUN TERMINATED</span>
                    <strong>{{ $run->end_reason }}</strong>
                    <p>{{ $run->end_description }}</p>
                    <form method="POST" action="{{ route('game.reset') }}">
                        @csrf
                        <input type="hidden" name="turn" value="{{ $run->turn }}">
                        <button class="game-primary-button" type="submit">もう一度はじめる</button>
                    </form>
                </section>
            @endif
        </aside>
    </main>

    <footer class="game-footer">
        <span>EAT / GET / REST — SURVIVE ONE MORE DAY</span>
        <span>SERVER RUN / v1.0</span>
    </footer>
</div>
