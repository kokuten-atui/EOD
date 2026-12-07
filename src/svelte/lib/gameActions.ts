import { getContext, setContext } from 'svelte';

const KEY = Symbol('game-actions');

/** ゲームの操作フォームの送信先。Pages/Game/Index.svelte が用意し、Components/Game/* が使う。 */
export type GameActions = {
    submit: (path: string, event: SubmitEvent) => void;
};

export function provideGameActions(actions: GameActions): void {
    setContext(KEY, actions);
}

export function useGameActions(): GameActions {
    return getContext<GameActions>(KEY);
}

const INTEGER_FIELDS = new Set(['turn', 'slot', 'slots']);

/**
 * フォームの入力を、API に送る JSON にする。`slots[]` は `slots` の配列にし、`turn`・`slot`・`slots` は整数にする。
 * （`form` 属性で関連づけた、フォームの外のチェックボックスも FormData に含まれる。）
 */
export function formToPayload(form: HTMLFormElement): Record<string, unknown> {
    const payload: Record<string, unknown> = {};

    for (const [rawKey, value] of new FormData(form)) {
        const isList = rawKey.endsWith('[]');
        const key = isList ? rawKey.slice(0, -2) : rawKey;
        const converted = typeof value === 'string' && INTEGER_FIELDS.has(key) ? Number(value) : value;

        if (isList) {
            ((payload[key] ??= []) as unknown[]).push(converted);
        } else {
            payload[key] = converted;
        }
    }

    return payload;
}
