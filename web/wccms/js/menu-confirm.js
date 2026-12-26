(function () {
    'use strict';
    var button = document.getElementById('open-menu-confirm');
    var modal = document.getElementById('menu-confirm');
    var no = document.getElementById('menu-confirm-no');
    if (!button || !modal || !no) return;
    button.addEventListener('click', function () {
        modal.showModal();
        no.focus();
    });
    no.addEventListener('click', function () { modal.close(); });
    modal.addEventListener('close', function () { button.focus(); });
})();
