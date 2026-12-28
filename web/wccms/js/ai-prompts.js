'use strict';
(() => {
    function fallbackCopy(text) {
        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        try {
            field.select();
            if (!document.execCommand('copy')) throw new Error('Copy unavailable');
        } finally {
            field.remove();
        }
    }
    document.querySelectorAll('.prompt-copy').forEach(button => {
        button.addEventListener('click', async () => {
            const text = document.getElementById(button.dataset.copyTarget).textContent;
            const status = button.parentElement.querySelector('.prompt-copy-status');
            button.disabled = true;
            status.textContent = '';
            try {
                try {
                    if (!navigator.clipboard || !window.isSecureContext) throw new Error('Clipboard unavailable');
                    await navigator.clipboard.writeText(text);
                } catch (_) {
                    fallbackCopy(text);
                }
                status.textContent = 'Copied';
            } catch (_) {
                status.textContent = 'Copy failed. Please try again.';
            } finally {
                button.disabled = false;
                button.focus({preventScroll:true});
            }
        });
    });
})();
