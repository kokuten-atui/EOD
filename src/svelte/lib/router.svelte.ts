/** history API を使う小さなルーター。現在のパスを $state で持ち、画面の切り替えは App.svelte が行う。 */
export const route = $state({ path: window.location.pathname });

export function navigate(path: string, { replace = false }: { replace?: boolean } = {}): void {
    if (path !== window.location.pathname) {
        window.history[replace ? 'replaceState' : 'pushState'](null, '', path);
    }

    route.path = path;
}

window.addEventListener('popstate', () => {
    route.path = window.location.pathname;
});

const SPA_PATHS = ['/login', '/register', '/game'];

/** 同じオリジンの SPA 内リンク（<a>）のクリックを横取りして、ページ読み込みなしで移動する。 */
export function interceptLinkClick(event: MouseEvent): void {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const anchor = (event.target as Element | null)?.closest('a');

    if (!anchor || (anchor.target && anchor.target !== '_self') || anchor.hasAttribute('download')) {
        return;
    }

    const url = new URL(anchor.href, window.location.href);

    if (url.origin !== window.location.origin || !SPA_PATHS.includes(url.pathname)) {
        return;
    }

    event.preventDefault();
    navigate(url.pathname);
}
