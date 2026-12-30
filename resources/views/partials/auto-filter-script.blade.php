@once
<script>
window.rnrBindAutoFilter = function(config) {
    const form = document.getElementById(config.formId);
    if (!form) return;

    const targetIds = config.targets || [];
    const loadingId = config.loadingTarget || targetIds[targetIds.length - 1];
    const debounceMs = config.debounceMs ?? 250;
    let timer = null;
    let controller = null;

    function buildUrl() {
        const params = new URLSearchParams();
        for (const [k, v] of new FormData(form).entries()) {
            const val = String(v).trim();
            if (val !== '') params.append(k, val);
        }
        const qs = params.toString();
        const base = form.getAttribute('action') || window.location.pathname;
        return qs ? `${base}?${qs}` : base;
    }

    async function applyFilter(pushHistory = true) {
        clearTimeout(timer);
        if (controller) controller.abort();
        controller = new AbortController();

        const url = buildUrl();
        const loadingEl = loadingId ? document.getElementById(loadingId) : null;
        if (loadingEl) {
            loadingEl.style.transition = 'opacity 0.15s ease';
            loadingEl.style.opacity = '0.55';
        }

        try {
            const res = await fetch(url, {
                signal: controller.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) {
                window.location.href = url;
                return;
            }
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            if (doc.title) document.title = doc.title;

            targetIds.forEach(id => {
                const cur = document.getElementById(id);
                const fresh = doc.getElementById(id);
                if (cur && fresh) cur.innerHTML = fresh.innerHTML;
            });

            if (typeof window.updateSavedUI === 'function') {
                window.updateSavedUI();
            }

            if (pushHistory) {
                window.history.replaceState({}, '', url);
            }
            document.dispatchEvent(new CustomEvent('rnr:filtered', {detail: {empty: !!doc.querySelector('[data-rnr-no-results]')}}));
        } catch (err) {
            if (err.name !== 'AbortError') {
                window.location.href = url;
            }
        } finally {
            const curLoading = loadingId ? document.getElementById(loadingId) : null;
            if (curLoading) curLoading.style.opacity = '1';
        }
    }

    form.querySelectorAll('input[type="text"], input[type="search"]').forEach(inp => {
        inp.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => applyFilter(), debounceMs);
        });
    });

    form.querySelectorAll('select, input[type="checkbox"], input[type="radio"]').forEach(el => {
        el.addEventListener('change', () => applyFilter());
    });

    form.addEventListener('submit', e => {
        e.preventDefault();
        applyFilter();
    });
};
</script>
@endonce
<script>
window.rnrBindAutoFilter({
    formId: @json($formId),
    targets: @json($targets),
    loadingTarget: @json($loadingTarget ?? null),
    debounceMs: {{ (int) ($debounceMs ?? 250) }},
});
</script>
