import type { AuthResponse, AuthUser } from '../types';

/** アクセストークンはこのモジュールの変数（メモリ）にだけ持つ。ストレージや cookie には書かない。 */
let accessToken: string | null = null;

export const session = $state<{ user: AuthUser | null; ready: boolean }>({ user: null, ready: false });

let refreshing: Promise<boolean> | null = null;

export function getAccessToken(): string | null {
    return accessToken;
}

export function setSession(response: AuthResponse): void {
    accessToken = response.access_token;
    session.user = response.user;
}

export function clearSession(): void {
    accessToken = null;
    session.user = null;
}

/** リフレッシュ用の cookie（httpOnly）でトークンを取り直す。同時に走るのは 1 本だけで、呼び出し側は同じ結果を待つ。 */
export function refresh(): Promise<boolean> {
    refreshing ??= requestRefresh().finally(() => {
        refreshing = null;
    });

    return refreshing;
}

async function requestRefresh(): Promise<boolean> {
    try {
        const response = await fetch('/api/auth/refresh', {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            clearSession();

            return false;
        }

        setSession((await response.json()) as AuthResponse);

        return true;
    } catch {
        clearSession();

        return false;
    }
}

/** 起動時に 1 回だけ呼び、ログイン状態を復元する。 */
export async function initAuth(): Promise<void> {
    await refresh();
    session.ready = true;
}

export async function logout(): Promise<void> {
    try {
        await fetch('/api/auth/logout', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(accessToken ? { Authorization: `Bearer ${accessToken}` } : {}),
            },
            credentials: 'same-origin',
        });
    } finally {
        clearSession();
    }
}
