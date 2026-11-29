(function () {
    const CONTENT_SELECTOR = '#app-content';
    const BYPASS_PREFIXES = ['/admin', '/auth', '/api', '/sitemap.xml'];
    let activeController = null;

    function shouldIntercept(anchor, event) {
        if (!anchor || event.defaultPrevented) return false;
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
        if (anchor.hasAttribute('download') || anchor.getAttribute('target') === '_blank' || anchor.dataset.noSpa !== undefined) return false;

        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return false;

        let url;
        try {
            url = new URL(anchor.href, window.location.origin);
        } catch {
            return false;
        }

        if (url.origin !== window.location.origin) return false;
        if (BYPASS_PREFIXES.some(prefix => url.pathname === prefix || url.pathname.startsWith(prefix + '/'))) return false;

        return true;
    }

    async function navigate(url, { pushState = true } = {}) {
        const container = document.querySelector(CONTENT_SELECTOR);
        if (!container) {
            window.location.href = url;
            return;
        }

        if (activeController) activeController.abort();
        activeController = new AbortController();

        container.style.opacity = '0.55';
        container.style.transition = 'opacity 140ms ease';

        try {
            const res = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                signal: activeController.signal,
                headers: {
                    'X-Partial': '1',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
            });

            if (!res.ok) {
                window.location.href = url;
                return;
            }

            const html = await res.text();
            const temp = document.createElement('div');
            temp.innerHTML = html;

            const metaEl = temp.querySelector('#partial-meta');
            if (metaEl) {
                if (metaEl.dataset.title) document.title = metaEl.dataset.title;
                const descMeta = document.querySelector('meta[name="description"]');
                if (descMeta && metaEl.dataset.description) {
                    descMeta.setAttribute('content', metaEl.dataset.description);
                }
                metaEl.remove();
            }

            container.innerHTML = temp.innerHTML;
            container.style.opacity = '1';

            // اسکرول به بالای بخش محتوا
            const scrollHost = container.closest('[data-scroll-container]') || window;
            if (scrollHost === window) {
                window.scrollTo({ top: 0, behavior: 'instant' });
            } else {
                scrollHost.scrollTop = 0;
            }

            if (pushState) {
                const finalUrl = res.url || url;
                window.history.pushState({ url: finalUrl }, '', finalUrl);
            }

            // اطلاع به پلیر و بخش کامنت‌ها برای مقداردهی مجدد بدون دست زدن به تگ audio
            window.dispatchEvent(new CustomEvent('sehpatify:navigated', {
                detail: { url: window.location.href }
            }));
        } catch (err) {
            if (err.name === 'AbortError') return;
            window.location.href = url;
        } finally {
            container.style.opacity = '1';
        }
    }

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');
        if (!shouldIntercept(anchor, event)) return;

        event.preventDefault();
        navigate(anchor.href, { pushState: true });
    });

    // پشتیبانی از فرم جستجو بدون رفرش و بدون قطع صدا
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-spa-form]');
        if (!form || (form.method && form.method.toUpperCase() !== 'GET')) return;

        event.preventDefault();
        const url = new URL(form.action || window.location.href, window.location.origin);
        const params = new URLSearchParams(new FormData(form));
        url.search = params.toString();
        navigate(url.toString(), { pushState: true });
    });

    window.addEventListener('popstate', () => {
        navigate(window.location.href, { pushState: false });
    });

    window.SehpatifyRouter = { navigate };
})();