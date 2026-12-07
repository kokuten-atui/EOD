import { clearSession, getAccessToken, refresh } from './auth.svelte';

export type ApiResponse<T> = { ok: boolean; status: number; data: T };

type RequestOptions = {
    method?: 'GET' | 'POST';
    body?: unknown;
    /** false にすると Authorization を付けず、401 でもリフレッシュしない（ログイン・登録用）。 */
    authenticated?: boolean;
};

async function send(path: string, { method = 'GET', body, authenticated = true }: RequestOptions): Promise<Response> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const token = getAccessToken();

    if (authenticated && token) {
        headers.Authorization = `Bearer ${token}`;
    }

    return fetch(path, {
        method,
        headers,
        credentials: 'same-origin',
        body: body === undefined ? undefined : JSON.stringify(body),
    });
}

/** JSON API を呼ぶ。401 を受けたら 1 回だけリフレッシュして再送し、それでも 401 ならログアウト状態にする。 */
export async function api<T>(path: string, options: RequestOptions = {}): Promise<ApiResponse<T>> {
    let response = await send(path, options);

    if (response.status === 401 && options.authenticated !== false) {
        if (await refresh()) {
            response = await send(path, options);
        }

        if (response.status === 401) {
            clearSession();
        }
    }

    const text = await response.text();

    return { ok: response.ok, status: response.status, data: (text ? JSON.parse(text) : null) as T };
}
