(function () {
    'use strict';
    const tools = document.querySelector('.site-scroll-tools');
    if (!tools) return;
    const up = tools.querySelector('.site-scroll-up');
    const down = tools.querySelector('.site-scroll-down');
    const top = tools.querySelector('.site-scroll-top');
    const bottom = tools.querySelector('.site-scroll-bottom');
    if (!up || !down || !top || !bottom) return;
    const side = tools.querySelector('.site-scroll-side');
    const sideStorageKey = 'site-scroll-side';
    function setSide(value) {
        const left = value === 'left';
        document.documentElement.dataset.scrollSide = left ? 'left' : 'right';
        if (side) {
            const label = 'Move scroll controls to the ' + (left ? 'right' : 'left');
            side.setAttribute('aria-label', label);
            side.title = label;
            side.querySelector('span').textContent = left ? 'Right' : 'Left';
        }
    }
    let savedSide;
    try { savedSide = window.localStorage.getItem(sideStorageKey); } catch (error) { /* Storage may be blocked. */ }
    setSide(savedSide);
    if (side) side.addEventListener('click', function () {
        const next = document.documentElement.dataset.scrollSide === 'left' ? 'right' : 'left';
        setSide(next);
        try { window.localStorage.setItem(sideStorageKey, next); } catch (error) { /* The switch still works without storage. */ }
        scheduleUpdate();
    });
    let scheduled = false;
    function update() {
        const page = document.scrollingElement || document.documentElement;
        top.disabled = up.disabled = page.scrollTop <= 1;
        bottom.disabled = down.disabled = page.scrollTop + window.innerHeight >= page.scrollHeight - 2;
        scheduled = false;
    }
    function scheduleUpdate() {
        if (!scheduled) { scheduled = true; window.requestAnimationFrame(update); }
    }
    function behavior() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
    }
    function move(direction) {
        // A little overlap keeps the reader's place between screens.
        const distance = Math.max(100, Math.round(window.innerHeight * 0.85));
        window.scrollBy({ top: direction * distance, behavior: behavior() });
    }
    up.addEventListener('click', function () { move(-1); });
    down.addEventListener('click', function () { move(1); });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: behavior() }); });
    bottom.addEventListener('click', function () {
        const page = document.scrollingElement || document.documentElement;
        window.scrollTo({ top: page.scrollHeight, behavior: behavior() });
    });
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate);
    window.addEventListener('load', scheduleUpdate);
    if (window.ResizeObserver) new ResizeObserver(scheduleUpdate).observe(document.body);
    update();
}());
