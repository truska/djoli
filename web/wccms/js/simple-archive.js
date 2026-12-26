(function () {
    'use strict';
    var dialog = document.getElementById('cms-archive-dialog');
    if (!dialog) return;
    var pending = null;
    var cancel = document.getElementById('cms-archive-cancel');
    document.querySelectorAll('.cms-archive-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            pending = form;
            document.getElementById('cms-archive-name').textContent = form.dataset.archiveName;
            dialog.showModal();
            cancel.focus();
        });
    });
    cancel.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('close', function () {
        if (pending) pending.querySelector('button').focus();
        pending = null;
    });
    document.getElementById('cms-archive-confirm').addEventListener('click', function () {
        if (!pending) return;
        this.disabled = true;
        pending.submit();
    });
})();
