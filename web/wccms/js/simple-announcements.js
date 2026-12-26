(function () {
    'use strict';
    const form = document.getElementById('announcement-form');
    const field = document.getElementById('announcement-text');
    const save = document.getElementById('announcement-save');
    const status = document.getElementById('editor-save-status');
    const original = field.value;
    let ready = false, changed = false, submitting = false;
    function markChanged() { changed = true; status.textContent = 'Changes not saved'; }
    form.addEventListener('input', markChanged);
    form.addEventListener('change', markChanged);
    window.addEventListener('beforeunload', function (event) {
        if (changed && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    form.addEventListener('submit', function (event) {
        if (!ready || submitting) { event.preventDefault(); return; }
        const editor = tinymce.get(field.id);
        field.value = editor.isDirty() ? editor.getContent() : original;
        submitting = true; save.disabled = true; status.textContent = 'Saving…';
    });
    function failed() { status.textContent = 'Text editor could not load. Please reload this page.'; }
    if (!window.tinymce) { failed(); return; }
    tinymce.init({
        selector: '#announcement-text', menubar: false,
        plugins: 'lists link', toolbar: 'undo redo | blocks | bold italic | bullist numlist | link unlink',
        toolbar_mode: 'wrap', height: 330, resize: false, branding: false,
        promotion: false, convert_urls: false,
        content_style: 'body { font-family: Arial, sans-serif; font-size: 18px; line-height: 1.6; }',
        setup: function (editor) { editor.on('change input undo redo', markChanged); }
    }).then(function (editors) {
        if (editors.length !== 1) { failed(); return; }
        ready = true; save.disabled = false; status.textContent = changed ? 'Changes not saved' : '';
    }).catch(failed);
}());
