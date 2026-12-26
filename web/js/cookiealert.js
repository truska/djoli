(function () {
    'use strict';
    var banner = document.getElementById('site-cookie-banner');
    var settings = document.getElementById('site-cookie-settings');
    if (!banner || !settings) return;
    var cookieName = 'djoli_cookie_choice_v1';
    var status = document.getElementById('site-cookie-status');
    var storageMessage = document.getElementById('site-cookie-storage-message');
    var analyticsId = null;
    var analyticsStarted = false;
    var config = document.getElementById('site-analytics-config');
    try { analyticsId = config ? JSON.parse(config.textContent).id : null; } catch (error) {}

    function readChoice() {
        try {
            var entry = document.cookie.split(';').map(function (part) { return part.trim(); }).find(function (part) { return part.indexOf(cookieName + '=') === 0; });
            var value = entry ? entry.slice(cookieName.length + 1) : '';
            return value === 'accepted' || value === 'rejected' ? value : null;
        } catch (error) { return null; }
    }
    function writeCookie(name, value, maxAge, domain) {
        document.cookie = name + '=' + value + '; Path=/; Max-Age=' + maxAge + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '') + (domain ? '; Domain=' + domain : '');
    }
    function clearAnalyticsCookies() {
        try {
            var domains = [null];
            var parts = location.hostname.split('.');
            for (var i = 0; i < parts.length - 1; i++) domains.push(parts.slice(i).join('.'));
            document.cookie.split(';').forEach(function (entry) {
                var name = entry.trim().split('=')[0];
                if (/^(?:_ga(?:_|$)|_gid$|_gat(?:_|$))/.test(name)) domains.forEach(function (domain) { writeCookie(name, '', 0, domain); });
            });
        } catch (error) {}
    }
    function applyChoice(choice) {
        if (!analyticsId) return;
        window['ga-disable-' + analyticsId] = choice !== 'accepted';
        if (choice !== 'accepted') {
            if (window.gtag) window.gtag('consent', 'update', {analytics_storage:'denied'});
            clearAnalyticsCookies();
            return;
        }
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
        window.gtag('consent', 'update', {analytics_storage:'granted'});
        if (analyticsStarted) return;
        analyticsStarted = true;
        window.gtag('js', new Date());
        window.gtag('config', analyticsId);
        var script = document.createElement('script');
        script.async = true;
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(analyticsId);
        document.head.appendChild(script);
    }
    function show(focus) {
        banner.hidden = false;
        settings.setAttribute('aria-expanded', 'true');
        var choice = readChoice();
        status.textContent = '';
        storageMessage.textContent = choice ? 'Current choice: optional cookies ' + choice + '.' : '';
        if (focus) document.getElementById('site-cookie-title').focus();
    }
    settings.hidden = false;
    settings.addEventListener('click', function () { show(true); });
    banner.addEventListener('click', function (event) {
        var button = event.target.closest('[data-cookie-choice]');
        if (!button) return;
        var choice = button.getAttribute('data-cookie-choice');
        try { writeCookie(cookieName, choice, 60 * 60 * 24 * 365); } catch (error) {}
        applyChoice(choice);
        if (readChoice() !== choice) {
            storageMessage.textContent = 'Your browser could not save this choice. It applies to this page only. Please allow essential cookies to remember it.';
            return;
        }
        banner.hidden = true;
        settings.setAttribute('aria-expanded', 'false');
        settings.focus({preventScroll:true});
        status.textContent = choice === 'accepted' ? 'Optional cookies accepted.' : 'Optional cookies rejected.';
    });
    var initialChoice = readChoice();
    applyChoice(initialChoice);
    if (!initialChoice) show(false);
})();
