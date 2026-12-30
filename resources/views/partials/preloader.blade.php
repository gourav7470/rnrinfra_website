@php
    $loaderLogo = asset($siteSettings['logo_white'] ?? 'uploads/brand/newlogo_white.png');
    $loaderBrand = $siteSettings['site_name'] ?? 'RNR Infra';
@endphp

<!-- Branded RNR Infra Logo Preloader (Instant non-blocking splash + slim navigation bar) -->
<div id="rnrPageLoader" aria-hidden="true">
    <div class="rnr-loader-emblem">
        <div class="rnr-loader-glow"></div>
        <div class="rnr-loader-ring-outer"></div>
        <div class="rnr-loader-ring-spin"></div>
        <img src="{{ $loaderLogo }}"
             alt="{{ $loaderBrand }}"
             width="68"
             height="48"
             decoding="sync"
             fetchpriority="high"
             class="rnr-loader-logo">
    </div>
    <div class="rnr-loader-title">{{ strtoupper($loaderBrand) }}</div>
    <div class="rnr-loader-track">
        <div class="rnr-loader-bar"></div>
    </div>
</div>

<!-- Slim Top Navigation Progress Bar -->
<div id="rnrTopBar" aria-hidden="true"></div>

<script>
(function () {
    const loader = document.getElementById('rnrPageLoader');
    const topBar = document.getElementById('rnrTopBar');
    if (!loader) return;

    const MIN_DISPLAY_MS = 120;
    const startTime = performance.now();
    let hidden = false;

    function hideLoader(instant = false) {
        if (hidden) return;
        hidden = true;
        const elapsed = performance.now() - startTime;
        const delay = instant ? 0 : Math.max(0, MIN_DISPLAY_MS - elapsed);
        setTimeout(() => {
            loader.classList.add('is-hidden');
            if (topBar) {
                topBar.style.width = '100%';
                setTimeout(() => {
                    topBar.style.opacity = '0';
                    topBar.style.width = '0%';
                }, 140);
            }
            setTimeout(() => {
                loader.style.display = 'none';
            }, 220);
        }, delay);
    }

    function showTopProgress() {
        if (!topBar) return;
        topBar.style.opacity = '1';
        topBar.style.width = '78%';
        setTimeout(() => {
            topBar.style.opacity = '0';
            topBar.style.width = '0%';
        }, 4000);
    }

    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        requestAnimationFrame(() => hideLoader(false));
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            requestAnimationFrame(() => hideLoader(false));
        }, { once: true });
    }

    // Fast failsafe so initial paint is never delayed
    setTimeout(() => hideLoader(true), 700);

    // Handle browser back/forward cache (bfcache)
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) hideLoader(true);
    });

    // Show non-blocking slim top progress bar on internal navigations (no fullscreen delay)
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return;
        try {
            const url = new URL(link.href, window.location.href);
            if (url.origin === window.location.origin && (url.pathname !== window.location.pathname || url.search !== window.location.search)) {
                showTopProgress();
            }
        } catch (_) {}
    });

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (form && form.tagName === 'FORM' && (!form.target || form.target === '_self')) {
            showTopProgress();
        }
    });
})();
</script>
