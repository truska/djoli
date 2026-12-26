(function () {
    'use strict';
    var form = document.querySelector('.blog-index-search');
    if (!form || !window.fetch || !window.AbortController) return;
    var searchParam = form.dataset.searchParam || 'blog_search';
    var resultsId = form.dataset.resultsId || 'blog-results';
    var input = form.querySelector('[name="' + searchParam + '"]');
    var status = document.getElementById(form.dataset.statusId || 'blog-index-search-help');
    var root = form.closest('.blog-index');
    var applied = input.value.trim();
    var timer, controller, version = 0, composing = false;
    var hint = 'Filters automatically after 5 characters.';
    status.textContent = hint;

    function cancelPending() {
        clearTimeout(timer);
        version++;
        if (controller) controller.abort();
        var results = document.getElementById(resultsId);
        if (results) results.removeAttribute('aria-busy');
    }

    async function filter(search) {
        cancelPending();
        var current = version;
        controller = new AbortController();
        var results = document.getElementById(resultsId);
        var url = new URL(form.action);
        url.hash = '';
        url.search = '';
        if (search) url.searchParams.set(searchParam, search);
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Finding ' + (form.dataset.itemName || 'stories') + '…';
        try {
            var response = await fetch(url.href, { signal: controller.signal, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Search unavailable');
            var documentResult = new DOMParser().parseFromString(await response.text(), 'text/html');
            var replacement = documentResult.getElementById(resultsId);
            if (!replacement) throw new Error('Missing results');
            if (current !== version) return;
            results.replaceWith(replacement);
            applied = search;
            // Keep the input, caret and scroll position; share the current filter in the address.
            history.replaceState(null, '', url.pathname + url.search + location.hash);
            var count = replacement.querySelector('.blog-index-count');
            status.textContent = count ? count.textContent.replace('· Newest first', '').trim() : hint;
        } catch (error) {
            if (current !== version || error.name === 'AbortError') return;
            results.removeAttribute('aria-busy');
            status.textContent = 'Could not update the list. Try again or reload the page.';
        }
    }

    function schedule() {
        cancelPending();
        if (composing) return;
        var value = input.value.trim();
        var search = Array.from(value).length >= 5 ? value : '';
        status.textContent = hint;
        if (search === applied) return;
        timer = setTimeout(function () { filter(search); }, 400);
    }
    input.addEventListener('input', schedule);
    input.addEventListener('compositionstart', function () { composing = true; cancelPending(); });
    input.addEventListener('compositionend', function () { composing = false; schedule(); });
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        filter(input.value.trim());
    });
    root.addEventListener('click', function (event) {
        var clear = event.target.closest('.blog-index-clear, .blog-index-empty a');
        if (!clear || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button) return;
        event.preventDefault();
        input.value = '';
        input.focus({ preventScroll: true });
        filter('');
    });
})();
