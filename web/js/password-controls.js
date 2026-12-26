(function () {
    'use strict';
    const enhanced = new WeakSet();
    const fields = new Map();
    function enhance(input) {
        if (enhanced.has(input)) return;
        enhanced.add(input);
        const wrapper = document.createElement('div');
        wrapper.className = 'password-visibility-field';
        input.before(wrapper);
        wrapper.append(input);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-visibility-toggle';
        button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m3 3 18 18"/></svg>';
        function setVisible(visible) {
            input.type = visible ? 'text' : 'password';
            const action = visible ? 'Hide password' : 'Show password';
            button.title = action;
            button.dataset.visible = String(visible);
        }
        setVisible(false);
        button.disabled = input.disabled;
        button.addEventListener('click', function () { setVisible(input.type === 'password'); });
        if (input.form) input.form.addEventListener('reset', function () { setVisible(false); });
        fields.set(input, setVisible);
        wrapper.append(button);
    }
    function scan(root) {
        if (root.nodeType === 1 && root.matches('input[type="password"]')) enhance(root);
        if (root.querySelectorAll) root.querySelectorAll('input[type="password"]').forEach(enhance);
    }
    scan(document);
    // Generated CMS forms and dialogs can add password fields after page load.
    new MutationObserver(function (changes) {
        changes.forEach(function (change) {
            change.removedNodes.forEach(function (node) {
                if (node.nodeType !== 1) return;
                fields.forEach(function (reset, input) {
                    if (!input.isConnected) fields.delete(input);
                });
            });
            change.addedNodes.forEach(scan);
        });
    }).observe(document.body, { childList: true, subtree: true });
    window.addEventListener('pageshow', function () {
        fields.forEach(function (setVisible) { setVisible(false); });
    });
}());
