<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::preference() }}" data-resolved="{{ \App\Support\Theme::resolved() }}">

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <script>
        (() => {
            const root = document.documentElement;
            const media = window.matchMedia('(prefers-color-scheme: dark)');

            const apply = () => {
                const preference = root.getAttribute('data-theme') || 'system';
                const resolved = preference === 'system' ? (media.matches ? 'dark' : 'light') : preference;

                root.setAttribute('data-resolved', resolved);
                document.cookie = `cl_resolved=${resolved}; path=/; max-age=31536000; SameSite=Lax`;
                syncBible();
            };

            const syncBible = () => {
                const resolved = root.getAttribute('data-resolved') || 'light';

                document.querySelectorAll('[data-yv-sdk]').forEach((element) => {
                    if (element.getAttribute('data-yv-theme') !== resolved) {
                        element.setAttribute('data-yv-theme', resolved);
                    }
                });
            };

            apply();
            new MutationObserver(syncBible).observe(root, { childList: true, subtree: true });
            media.addEventListener?.('change', apply);
            document.addEventListener('livewire:navigated', apply);
            window.addEventListener('theme-changed', (event) => {
                root.setAttribute('data-theme', event.detail?.theme ?? event.detail?.[0]?.theme ?? 'system');
                apply();
            });
        })();
    </script>
    <title>{{ $title ?? 'City Life' }}</title>
    <link rel="stylesheet" href="{{ \App\Support\Stylesheet::url('css/app-screens.css') }}">
</head>

<body x-data="{ more: false }" @keydown.escape.window="more = false"@if (\App\Support\ContentApi::hasPending()) data-revalidate="{{ route('app.revalidate', absolute: false) }}"@endif>
    <div class="screen">{{ $slot }}</div>

    <aside class="more-panel" :class="{ open: more }" :aria-hidden="!more" x-cloak>
        <livewire:more />
    </aside>

    <div id="page-skeleton" class="page-skeleton" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

    <x-navbar />

    <script>
        (() => {
            if (window.cityLifeNavigationInitialized) {
                return;
            }

            window.cityLifeNavigationInitialized = true;


            const showOpenFailure = (url, detail) => {
                document.getElementById('open-external-notice')?.remove();

                const notice = document.createElement('div');
                notice.id = 'open-external-notice';
                notice.setAttribute('role', 'alert');
                notice.style.cssText = 'position:fixed;left:16px;right:16px;bottom:calc(96px + env(safe-area-inset-bottom));z-index:60;padding:14px 16px;border-radius:14px;background:#1c1c1e;color:#fff;font-size:14px;line-height:1.4;box-shadow:0 8px 24px rgba(0,0,0,.3)';

                const message = document.createElement('div');
                message.textContent = "We couldn't open the page automatically.";

                const link = document.createElement('a');
                link.href = url;
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = 'Tap here to open it';
                link.style.cssText = 'display:inline-block;margin-top:8px;color:#ffb18f;font-weight:600;text-decoration:underline';

                const info = document.createElement('div');
                info.textContent = detail;
                info.style.cssText = 'margin-top:6px;font-size:11px;opacity:.6;word-break:break-all';

                const close = document.createElement('button');
                close.type = 'button';
                close.textContent = 'Dismiss';
                close.style.cssText = 'display:block;margin-top:8px;border:0;background:none;color:#fff;opacity:.7;font:inherit;font-size:12px';
                close.addEventListener('click', () => notice.remove());

                notice.append(message, link, info, close);
                document.body.appendChild(notice);
            };

            window.addEventListener('open-external', async (event) => {
                const url = event.detail?.url ?? event.detail?.[0]?.url;

                if (!url) {
                    return;
                }

                let detail = '';

                try {
                    const response = await fetch('/_native/api/call', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        body: JSON.stringify({ method: 'Browser.OpenInApp', params: { url } }),
                    });
                    const text = await response.text();
                    detail = `Browser.OpenInApp ${response.status}: ${text.slice(0, 160)}`;

                    let result = null;
                    try {
                        result = JSON.parse(text);
                    } catch (error) {
                        //
                    }

                    if (response.ok && result?.status !== 'error' && result?.data?.success !== false) {
                        return;
                    }
                } catch (error) {
                    detail = `Browser.OpenInApp failed: ${error.message}`;
                }

                showOpenFailure(url, detail);
            });

            const pullState = { startY: null, triggered: false };

            const refreshContent = () => {
                if (document.getElementById('pull-refresh-indicator')) {
                    return;
                }

                const indicator = document.createElement('div');
                indicator.id = 'pull-refresh-indicator';
                indicator.setAttribute('role', 'status');
                indicator.textContent = 'Refreshing…';
                document.body.appendChild(indicator);

                const url = new URL(window.location.href);
                url.searchParams.set('refresh', '1');

                window.Livewire.navigate(url.pathname + url.search);
            };

            document.addEventListener('touchstart', (event) => {
                const blocked = event.target.closest?.('input, textarea, select, iframe, video, audio, .home-series, .more-panel.open, [contenteditable]');

                pullState.triggered = false;
                pullState.startY = event.touches.length === 1 && window.scrollY <= 0 && !blocked && !document.querySelector('.more-panel.open')
                    ? event.touches[0].clientY
                    : null;
            }, { passive: true });

            document.addEventListener('touchmove', (event) => {
                if (pullState.startY === null || pullState.triggered) {
                    return;
                }

                if (event.touches[0].clientY - pullState.startY > 120 && window.scrollY <= 0) {
                    pullState.triggered = true;
                    refreshContent();
                }
            }, { passive: true });

            document.addEventListener('touchend', () => {
                pullState.startY = null;
            }, { passive: true });

            document.addEventListener('livewire:navigated', () => {
                document.getElementById('pull-refresh-indicator')?.remove();

                const url = new URL(window.location.href);

                if (url.searchParams.has('refresh')) {
                    url.searchParams.delete('refresh');
                    window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
                }
            });

            const currentPath = () => {
                const url = new URL(window.location.href);
                url.searchParams.delete('refresh');

                return url.pathname + url.search;
            };
            const storageKey = 'cityLifeNavigationStack';
            let reopenMore = false;
            let direction = 'forward';

            const readStack = () => {
                try {
                    const stack = JSON.parse(window.sessionStorage.getItem(storageKey) ?? '[]');

                    return Array.isArray(stack) ? stack : [];
                } catch (error) {
                    return [];
                }
            };

            const writeStack = (stack) => {
                try {
                    window.sessionStorage.setItem(storageKey, JSON.stringify(stack.slice(-50)));
                } catch (error) {
                    //
                }
            };

            const recordVisit = () => {
                const path = currentPath();
                const stack = readStack();
                const top = stack[stack.length - 1];

                if (top?.path === path) {
                    return;
                }

                const earlier = stack.findLastIndex((entry) => entry.path === path);

                if (earlier !== -1) {
                    stack.length = earlier + 1;
                } else {
                    stack.push({ path, more: false });
                }

                writeStack(stack);
            };

            const animateScreen = () => {
                const screen = document.querySelector('.screen');

                if (!screen || !screen.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }

                const frames = {
                    forward: [{ opacity: 0, transform: 'translateX(36px)' }, { opacity: 1, transform: 'translateX(0)' }],
                    back: [{ opacity: 0, transform: 'translateX(-36px)' }, { opacity: 1, transform: 'translateX(0)' }],
                    tab: [{ opacity: 0 }, { opacity: 1 }],
                }[direction];

                screen.animate(frames, { duration: direction === 'tab' ? 180 : 300, easing: 'cubic-bezier(.32, .72, 0, 1)' });
            };

            document.addEventListener('livewire:navigate', (event) => {
                if (event.detail.history) {
                    direction = 'back';
                }
            });

            // Start loading a screen as the finger lands, not when it lifts. Livewire's hover prefetch does the loading.
            let touched = null;

            const cancelPrefetch = () => {
                touched?.link.dispatchEvent(new MouseEvent('mouseleave'));
                touched = null;
            };

            document.addEventListener('touchstart', (event) => {
                const link = event.target instanceof Element ? event.target.closest('a') : null;

                if (!link || !link.hasAttribute('wire:navigate.hover')) {
                    return;
                }

                touched = { link, x: event.touches[0].clientX, y: event.touches[0].clientY };
                link.dispatchEvent(new MouseEvent('mouseenter'));
            }, { passive: true });

            document.addEventListener('touchmove', (event) => {
                if (touched && Math.hypot(event.touches[0].clientX - touched.x, event.touches[0].clientY - touched.y) > 10) {
                    cancelPrefetch();
                }
            }, { passive: true });

            document.addEventListener('touchcancel', cancelPrefetch, { passive: true });

            // Grey placeholder cards, only when a screen takes long enough to be noticed.
            let skeletonTimer = null;

            const hideSkeleton = () => {
                window.clearTimeout(skeletonTimer);
                document.getElementById('page-skeleton')?.classList.remove('is-visible');
            };

            document.addEventListener('livewire:navigate', () => {
                hideSkeleton();
                skeletonTimer = window.setTimeout(() => document.getElementById('page-skeleton')?.classList.add('is-visible'), 180);
            });

            document.addEventListener('livewire:navigated', hideSkeleton);

            // This screen was shown from a saved copy: bring the copy up to date now that nobody is waiting for it.
            let revalidateTimer = null;

            const revalidate = () => {
                window.clearTimeout(revalidateTimer);

                const url = document.body.dataset.revalidate;

                if (url) {
                    revalidateTimer = window.setTimeout(() => window.fetch(url).catch(() => {}), 700);
                }
            };

            document.addEventListener('livewire:navigated', revalidate);

            document.addEventListener('livewire:navigated', () => {
                recordVisit();
                animateScreen();
                direction = 'forward';

                if (reopenMore) {
                    reopenMore = false;

                    const appData = window.Alpine?.$data(document.body);

                    if (appData) {
                        appData.more = true;
                    }
                }
            });

            document.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                direction = event.target.closest('.navbar a') ? 'tab' : 'forward';

                const moreLink = event.target.closest('a[data-app-more-navigation]');

                if (moreLink) {
                    const stack = readStack();

                    if (stack.length) {
                        stack[stack.length - 1].more = true;
                        writeStack(stack);
                    }

                    return;
                }

                const backLink = event.target.closest('a[data-app-back]');

                if (!backLink) {
                    return;
                }

                const stack = readStack();
                const path = currentPath();

                if (stack[stack.length - 1]?.path === path) {
                    stack.pop();
                }

                const previous = stack[stack.length - 1];

                if (!previous || previous.path === path) {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                direction = 'back';
                reopenMore = previous.more === true;
                previous.more = false;
                writeStack(stack);

                window.Livewire.navigate(previous.path);
            }, true);

            recordVisit();
        })();
    </script>
</body>

</html>
