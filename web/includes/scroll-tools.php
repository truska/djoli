<nav class="site-scroll-tools" aria-label="Page scrolling">
    <button type="button" class="site-scroll-button site-scroll-top" aria-label="Go to top of page" title="Go to top of page">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="m7 16 9-9 9 9M7 25l9-9 9 9"/></svg><span>Top</span>
    </button>
    <button type="button" class="site-scroll-button site-scroll-side" aria-label="Move scroll controls to the left" title="Move scroll controls to the left">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="m20 7-9 9 9 9"/></svg><span>Left</span>
    </button>
    <button type="button" class="site-scroll-button site-scroll-up" aria-label="Scroll up one screen" title="Scroll up one screen">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="m7 20 9-9 9 9"/></svg><span>Up</span>
    </button>
    <button type="button" class="site-scroll-button site-scroll-down" aria-label="Scroll down one screen" title="Scroll down one screen">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="m7 12 9 9 9-9"/></svg><span>Down</span>
    </button>
    <button type="button" class="site-scroll-button site-scroll-bottom" aria-label="Go to bottom of page" title="Go to bottom of page">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="m7 7 9 9 9-9M7 16l9 9 9-9"/></svg><span>Bottom</span>
    </button>
</nav>
<script src="<?= htmlspecialchars(rtrim($scrollToolsAssetBase ?? $baseURL, '/'), ENT_QUOTES, 'UTF-8') ?>/js/eye-gaze-scroll.js?v=<?= filemtime(__DIR__.'/../js/eye-gaze-scroll.js') ?>" defer></script>
