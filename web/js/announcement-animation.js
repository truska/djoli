(function () {
    'use strict';
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    document.querySelectorAll('.announcement-animation').forEach(function (container) {
        var img = container.querySelector('img');
        var button = container.querySelector('button');
        var collapse = container.closest('.collapse');
        var playing = false;
        function setPlaying(value) {
            playing = value;
            img.src = value ? img.dataset.animationSrc : img.dataset.animationPoster;
            button.textContent = value ? 'Pause animation' : 'Play animation';
            button.setAttribute('aria-pressed', String(value));
        }
        button.hidden = false;
        button.addEventListener('click', function () { setPlaying(!playing); });
        if (collapse) {
            collapse.addEventListener('shown.bs.collapse', function () { if (!reduced.matches) setPlaying(true); });
            collapse.addEventListener('hidden.bs.collapse', function () { setPlaying(false); });
        }
        reduced.addEventListener('change', function () { if (reduced.matches) setPlaying(false); });
    });
})();
