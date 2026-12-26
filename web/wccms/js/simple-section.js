(function () {
    'use strict';
    var toggle = document.querySelector('.dashboard-menu-toggle');
    function updateMenu() {
        var collapsed = window.matchMedia('(min-width: 769px)').matches ? document.body.classList.contains('is-sidebar-nav-open') : !document.body.classList.contains('is-sidebar-nav-open');
        toggle.setAttribute('aria-expanded', String(!collapsed));
        toggle.querySelector('span').textContent = collapsed ? 'Show menu' : 'Hide menu';
    }
    if (toggle) {
        toggle.addEventListener('click', updateMenu);
        window.addEventListener('resize', updateMenu);
        updateMenu();
    }
    var tabs = Array.from(document.querySelectorAll('.editor-tab'));
    function selectTab(tab, focus) {
        tabs.forEach(function (item) {
            var selected = item === tab;
            item.setAttribute('aria-selected', String(selected));
            item.tabIndex = selected ? 0 : -1;
            document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
        });
        if (focus) tab.focus();
    }
    tabs.forEach(function(tab,index){
        tab.addEventListener('click',function(){selectTab(tab,false);});
        tab.addEventListener('keydown',function(event){
            var next;
            if(event.key==='ArrowRight') next=(index+1)%tabs.length;
            if(event.key==='ArrowLeft') next=(index+tabs.length-1)%tabs.length;
            if(event.key==='Home') next=0;
            if(event.key==='End') next=tabs.length-1;
            if(next!==undefined){event.preventDefault();selectTab(tabs[next],true);}
        });
    });
    var form = document.getElementById('section-edit-form');
    form.addEventListener('invalid',function(event){
        var panel=event.target.closest('.editor-tab-panel');
        if(panel){var tab=tabs.find(function(item){return item.getAttribute('aria-controls')===panel.id;});if(tab)selectTab(tab,false);}
    },true);
    var save = document.getElementById('section-save');
    var status = document.getElementById('editor-save-status');
    var changed = false;
    var submitting = false;
    var originals = {};
    var ready = false;
    function markChanged() { changed = true; status.textContent = 'Changes not saved'; }
    document.addEventListener('cms-images-state',function(event){
        if(event.detail.changed)markChanged();
        var blocked=!ready || event.detail.busy || event.detail.hasErrors;
        save.disabled=blocked;document.querySelectorAll('.editor-submit').forEach(function(button){button.disabled=blocked;});
        if(event.detail.busy)status.textContent='Preparing images…';
        else if(event.detail.hasErrors)status.textContent='Retry or remove failed images before saving';
    });
    form.addEventListener('input', markChanged);
    form.addEventListener('change', markChanged);
    window.addEventListener('beforeunload', function (event) {
        if (changed && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    document.querySelectorAll('.section-richtext').forEach(function (field) { originals[field.id] = field.value; });
    form.addEventListener('submit', function (event) {
        if (!ready || submitting || (window.cmsSectionImages && (window.cmsSectionImages.busy || window.cmsSectionImages.hasErrors))) { event.preventDefault(); return; }
        document.querySelectorAll('.section-richtext').forEach(function (field) {
            var editor = tinymce.get(field.id);
            // Preserve untouched HTML rather than rewriting it through the editor.
            field.value = editor.isDirty() ? editor.getContent() : originals[field.id];
        });
        if (event.submitter && event.submitter.name) {
            var operation = document.createElement('input'); operation.type='hidden'; operation.name=event.submitter.name; operation.value=event.submitter.value; form.appendChild(operation);
        }
        submitting = true;
        save.disabled = true;
        document.querySelectorAll('.editor-submit').forEach(function(button){button.disabled=true;});
        status.textContent = 'Saving…';
    });
    if(Object.keys(originals).length===0){
        ready=true;var blocked=window.cmsSectionImages && (window.cmsSectionImages.busy || window.cmsSectionImages.hasErrors);
        save.disabled=!!blocked;document.querySelectorAll('.editor-submit').forEach(function(button){button.disabled=!!blocked;});
        status.textContent='';return;
    }
    function editorFailed() { status.textContent = 'Text editor could not load. Please reload this page.'; }
    if (!window.tinymce) { editorFailed(); return; }
    tinymce.init({
        selector: '.section-richtext',
        add_form_submit_trigger: false,
        menubar: false,
        plugins: 'lists link',
        toolbar: 'undo redo | blocks | bold italic | bullist numlist | link unlink',
        toolbar_mode: 'wrap',
        height: 330,
        resize: false,
        branding: false,
        promotion: false,
        convert_urls: false,
        content_style: 'body { font-family: Arial, sans-serif; font-size: 18px; line-height: 1.6; }',
        setup: function (editor) { editor.on('change input undo redo', markChanged); }
    }).then(function (editors) {
        if (editors.length !== Object.keys(originals).length) { editorFailed(); return; }
        ready = true; var imageBlocked=window.cmsSectionImages && (window.cmsSectionImages.busy || window.cmsSectionImages.hasErrors); save.disabled = !!imageBlocked;
        document.querySelectorAll('.editor-submit').forEach(function(button){button.disabled=!!imageBlocked;}); status.textContent = changed ? 'Changes not saved' : '';
    }).catch(editorFailed);
})();
