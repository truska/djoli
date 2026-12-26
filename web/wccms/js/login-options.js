(function () {
    'use strict';
    const username = document.querySelector('.form-signin input[name="username"]');
    const options = document.querySelector('.remember-login-option');
    if (!username || !options) return;
    const checkbox = options.querySelector('input[name="stay_logged_in"]');
    function update() {
        options.hidden = username.value.trim() === '';
        if (options.hidden && checkbox) checkbox.checked = false;
    }
    username.addEventListener('input', update);
    username.addEventListener('change', update);
    username.addEventListener('focus', update);
    window.addEventListener('pageshow', update);
    document.addEventListener('visibilitychange', update);
    update();
    // Some password managers fill saved usernames just after the page loads.
    window.setTimeout(update, 100);
    window.setTimeout(update, 1000);
}());
