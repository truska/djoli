(function () {
    'use strict';
    const warning = document.getElementById('settings-last-image');
    const removal = document.getElementById('settings-remove-image');
    const upload = document.getElementById('settings-image-upload');
    if (!warning || !removal || !upload) return;
    let pendingRemoval = null;
    document.querySelectorAll('[data-settings-dialog-close]').forEach(function (button) {
        button.addEventListener('click', function () { button.closest('dialog').close(); });
    });
    document.getElementById('settings-add-replacement').addEventListener('click', function () {
        warning.close();
        const files = document.getElementById('settings-image-files');
        files.scrollIntoView({ block: 'center' }); files.focus(); files.click();
    });
    document.querySelectorAll('[data-protect-last-image], [data-remove-image]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === 'true') return;
            event.preventDefault();
            if (form.dataset.protectLastImage === 'true') warning.showModal();
            else { pendingRemoval = form; removal.showModal(); }
        });
    });
    document.getElementById('settings-confirm-remove').addEventListener('click', function () {
        if (!pendingRemoval) return;
        pendingRemoval.dataset.confirmed = 'true'; removal.close(); pendingRemoval.requestSubmit();
    });
    if (warning.dataset.open === 'true') warning.showModal();
    upload.addEventListener('submit', async function (event) {
        if (!window.fetch || !window.FormData) return;
        event.preventDefault();
        const files = Array.from(document.getElementById('settings-image-files').files);
        const button = upload.querySelector('button[type="submit"]');
        const status = document.getElementById('settings-upload-status');
        let revision = upload.elements.revision.value;
        let completed = 0;
        button.disabled = true;
        try {
            for (const file of files) {
                status.textContent = 'Uploading image ' + (completed + 1) + ' of ' + files.length + '…';
                const data = new FormData();
                data.append('csrf', upload.elements.csrf.value);
                data.append('revision', revision); data.append('action', 'upload'); data.append('images[]', file);
                const response = await fetch(upload.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                let result;
                try { result = await response.json(); } catch (error) { throw new Error('The upload could not finish. Please reopen Global Design and try again.'); }
                if (!response.ok || result.error) throw new Error(result.error || 'This image could not be uploaded.');
                revision = result.revision; completed++;
            }
            window.location.href = upload.getAttribute('action');
        } catch (error) {
            status.textContent = (completed ? completed + ' image(s) uploaded. ' : '') + error.message;
            if (completed) {
                const link = document.createElement('a'); link.href = upload.getAttribute('action');
                link.className = 'simple-button'; link.textContent = 'Refresh image list'; status.append(' ', link);
            }
        } finally { button.disabled = false; }
    });
}());
