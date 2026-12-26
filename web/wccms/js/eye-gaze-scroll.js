(function () {
    'use strict';
    var tools = document.querySelector('.site-scroll-tools');
    var header = document.querySelector('header.header');
    if (!tools || !header) return;
    function position() {
        tools.style.setProperty('--cms-scroll-top', Math.ceil(Math.max(0, header.getBoundingClientRect().bottom)) + 'px');
    }
    position();
    window.addEventListener('resize', position);
    if (window.ResizeObserver) new ResizeObserver(position).observe(header);
})();
