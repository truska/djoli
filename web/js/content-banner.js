(function () {
    'use strict';
    document.querySelectorAll('.content-banner-section .carousel').forEach(function (carousel) {
        carousel.addEventListener('slid.bs.carousel', function (event) {
            carousel.querySelectorAll('[data-bs-slide-to]').forEach(function (button) {
                var active = Number(button.getAttribute('data-bs-slide-to')) === event.to;
                button.classList.toggle('active', active);
                if (active) button.setAttribute('aria-current', 'true');
                else button.removeAttribute('aria-current');
            });
        });
    });
})();
