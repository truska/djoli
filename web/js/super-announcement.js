(function () {
    'use strict';
    const element = document.getElementById('super-announcement');
    if (!element || !window.bootstrap || !window.bootstrap.Modal) return;
    const key = 'super-announcement-hidden-until-' + element.dataset.announcementId;
    try {
        const until = Number(localStorage.getItem(key));
        if (Number.isFinite(until) && until > Date.now()) return;
        localStorage.removeItem(key);
    } catch (error) { /* Show and close still work when browser storage is unavailable. */ }
    const modal = new window.bootstrap.Modal(element);
    document.getElementById('super-announcement-hide').addEventListener('click', function () {
        try { localStorage.setItem(key, String(Date.now() + 10 * 24 * 60 * 60 * 1000)); }
        catch (error) { /* Closing must remain available when storage is blocked. */ }
        modal.hide();
    });
    modal.show();
}());
