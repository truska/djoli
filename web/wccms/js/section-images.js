(function () {
    'use strict';
    var dataElement = document.getElementById('section-image-data');
    if (!dataElement) return;
    var config = JSON.parse(dataElement.textContent);
    var items = config.items.map(function (item) { item.state = 'ready'; return item; });
    var list = document.getElementById('section-image-list');
    var input = document.getElementById('section-image-files');
    var drop = document.getElementById('image-drop-area');
    var message = document.getElementById('image-upload-status');
    var manifest = document.getElementById('images-manifest');
    var undo = document.getElementById('undo-image-remove');
    var removed = [];
    var queue = [];
    var active = false;
    var counter = 0;
    var selectionNotices = [];
    var state = window.cmsSectionImages = { busy: false, hasErrors: false };
    function element(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }
    function button(text, icon, action, disabled) {
        var node = element('button', 'simple-button'); node.type = 'button';
        var symbol = element('i', 'fa ' + icon); symbol.setAttribute('aria-hidden', 'true');
        node.append(symbol, document.createTextNode(' ' + text));
        node.disabled = !!disabled; node.addEventListener('click', action); return node;
    }
    function sync(changed) {
        manifest.value = JSON.stringify(items.filter(function (item) { return item.state === 'ready'; }).map(function (item) {
            var entry={ id: item.id, alt: item.alt, caption: item.caption, published: item.published };
            if(config.allowCover){entry.cover=!!item.cover;entry.coverOnly=!!item.coverOnly;}
            return entry;
        }));
        state.busy = active || items.some(function (item) { return item.state === 'queued' || item.state === 'uploading'; });
        state.hasErrors = items.some(function (item) { return item.state === 'error'; });
        document.dispatchEvent(new CustomEvent('cms-images-state', { detail: { busy: state.busy, hasErrors: state.hasErrors, changed: !!changed } }));
        undo.hidden = removed.length === 0;
        document.getElementById('no-section-images').hidden = items.length !== 0;
    }
    function move(item, amount) {
        var position = items.indexOf(item), next = position + amount;
        if (next < 0 || next >= items.length) return;
        items.splice(position, 1); items.splice(next, 0, item); render(); sync(true);
        var card = list.children[next]; card.querySelector(amount < 0 ? '[data-earlier]' : '[data-later]').focus();
    }
    function render() {
        var focused=list.contains(document.activeElement) && document.activeElement.tagName==='INPUT' ? {id:document.activeElement.id,start:document.activeElement.selectionStart,end:document.activeElement.selectionEnd} : null;
        list.replaceChildren();
        items.forEach(function (item, index) {
            var card = element('article', 'section-image-card');
            var preview = element('div', 'section-image-preview');
            if (item.url) { var image = element('img'); image.src = item.url; image.alt = item.alt || item.filename; preview.append(image); }
            else preview.append(element('span', '', 'Preview unavailable'));
            var details = element('div', 'section-image-details');
            details.append(element('h3', '', (index + 1) + '. ' + item.filename));
            var stateLabel = element('p', 'image-state', item.state === 'ready' ? (item.id.startsWith('u:') ? 'Prepared — press Save to add' : '') : item.state === 'error' ? item.error : 'Preparing image…');
            item.stateNode = stateLabel; details.append(stateLabel);
            if (item.state === 'uploading' || item.state === 'queued') {
                var progress = element('progress'); progress.max = 100; progress.value = item.progress || 0;
                progress.setAttribute('aria-label', 'Uploading ' + item.filename); item.progressNode = progress; details.append(progress);
            }
            (config.maxImages===1?['alt']:['alt','caption']).forEach(function (field) {
                var label = element('label', '', field === 'alt' ? 'Image description' : 'Caption (optional)');
                var fieldInput = element('input'); fieldInput.type = 'text'; fieldInput.maxLength = 255; fieldInput.value = item[field];
                fieldInput.id = 'image-' + (item.key || item.id).replace(/[^a-zA-Z0-9_-]/g, '-') + '-' + field;
                label.htmlFor = fieldInput.id; details.append(label, fieldInput);
                fieldInput.addEventListener('input', function () { item[field] = fieldInput.value; sync(true); });
            });
            var actions = element('div', 'section-image-actions');
            var earlier = button('Move earlier', 'fa-arrow-up', function () { move(item, -1); }, index === 0); earlier.dataset.earlier = '';
            var later = button('Move later', 'fa-arrow-down', function () { move(item, 1); }, index === items.length - 1); later.dataset.later = '';
            if(config.maxImages>1)actions.append(earlier, later);
            var publication = button(item.published ? 'Published' : 'Not published', item.published ? 'fa-eye' : 'fa-eye-slash', function () { item.published = !item.published; render(); sync(true); });
            publication.classList.add(item.published ? 'image-published' : 'image-unpublished'); publication.setAttribute('aria-label', (item.published ? 'Unpublish ' : 'Publish ') + item.filename); actions.append(publication);
            if(config.allowCover){
                var cover=button(item.cover?'Cover image':'Use as cover','fa-star',function(){var selected=!item.cover;items.forEach(function(other){other.cover=false;});item.cover=selected;render();sync(true);});
                if(item.cover)cover.classList.add('primary');cover.setAttribute('aria-pressed',String(!!item.cover));actions.append(cover);
                var article=button(item.coverOnly?'Cover only':'In blog','fa-book-open',function(){item.coverOnly=!item.coverOnly;if(item.coverOnly){items.forEach(function(other){other.cover=false;});item.cover=true;}render();sync(true);});
                article.setAttribute('aria-label',item.coverOnly?'Show '+item.filename+' in the article':'Use '+item.filename+' only as cover');actions.append(article);
            }
            if (item.state === 'error') actions.append(button('Retry', 'fa-rotate-right', function () { item.state = 'queued'; item.error = ''; queue.push(item); render(); processQueue(); }));
            actions.append(button('Remove', 'fa-xmark', function () {
                var position = items.indexOf(item); removed.push({ item: item, position: position }); items.splice(position, 1); render(); sync(true);
                message.textContent = 'Image removed from the selection. Press Save to apply, or Undo last removal.';
            }));
            details.append(actions); card.append(preview, details); list.append(card);
        });
        if(focused){var field=document.getElementById(focused.id);if(field){field.focus({preventScroll:true});field.setSelectionRange(focused.start,focused.end);}}
    }
    function upload(item) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest(); xhr.open('POST', 'image-upload.php'); xhr.responseType = 'json'; xhr.timeout = 120000;
            xhr.upload.addEventListener('progress', function (event) {
                if (event.lengthComputable) { item.progress = Math.round(event.loaded * 100 / event.total); if (item.progressNode) item.progressNode.value = item.progress; }
            });
            xhr.onload = function () {
                var response = xhr.response;
                if (xhr.status >= 200 && xhr.status < 300 && response && response.image) resolve(response.image);
                else reject(new Error(response && response.error ? response.error : 'The upload failed. Check the file size and try again.'));
            };
            xhr.onerror = function () { reject(new Error('The connection was interrupted. Please retry.')); };
            xhr.ontimeout = function () { reject(new Error('The upload took too long. Please retry.')); };
            var form = new FormData(); form.append('csrf', config.csrf); form.append('draft', config.draft); form.append('image', item.file); xhr.send(form);
        });
    }
    async function processQueue() {
        if (active) return;
        active = true; sync(true);
        while (queue.length) {
            var item = queue.shift(); if (!items.includes(item)) continue;
            item.state = 'uploading'; render(); sync(false);
            try {
                var result = await upload(item);
                if (item.localUrl) { URL.revokeObjectURL(item.localUrl); item.localUrl = null; }
                var alt = item.alt, caption = item.caption, published = item.published;
                Object.assign(item, result, { alt: alt, caption: caption, published: published, state: 'ready', file: null });
            } catch (error) { item.state = 'error'; item.error = error.message; }
            render(); sync(false);
        }
        active = false; render(); sync(false);
        message.textContent = selectionNotices.join(' ') + ' ' + (state.hasErrors ? 'Some images could not be prepared. Retry or remove them before saving.' : 'Images prepared. Press Save to apply your changes.');
    }
    function addFiles(files) {
        var notices = [];
        var selected=Array.from(files);
        if(config.maxImages===1 && selected.length>1){selected=selected.slice(0,1);notices.push('Only one artwork image is used for a mix.');}
        selected.forEach(function (file) {
            if (config.maxImages!==1 && items.length >= config.maxImages) { notices.push('This section can have up to ' + config.maxImages + ' images.'); return; }
            if (!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type)) { notices.push(file.name + ': choose a JPEG, PNG, WebP or still GIF image.'); return; }
            if (file.size > config.maxBytes) { notices.push(file.name + ': exceeds the upload limit.'); return; }
            var key = 'pending-' + (++counter), url = URL.createObjectURL(file);
            if(config.maxImages===1 && items.length){removed.push({item:items.pop(),position:0,replacement:true,replacedBy:key});}
            var item = { id: key, key: key, url: url, localUrl: url, filename: file.name, file: file, state: 'queued', alt: '', caption: '', published: true, cover:!!(config.allowCover && items.length===0),coverOnly:false };
            items.push(item); queue.push(item);
        });
        input.value = ''; render(); sync(queue.length > 0);
        selectionNotices = notices; message.textContent = notices.join(' ');
        if (queue.length) processQueue();
    }
    document.getElementById('select-section-images').addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () { addFiles(input.files); });
    drop.addEventListener('dragover', function (event) { event.preventDefault(); drop.classList.add('drag-active'); });
    drop.addEventListener('dragleave', function () { drop.classList.remove('drag-active'); });
    drop.addEventListener('drop', function (event) { event.preventDefault(); drop.classList.remove('drag-active'); addFiles(event.dataTransfer.files); });
    undo.addEventListener('click', function () {
        var pendingUndo=removed[removed.length-1];
        if (items.length >= config.maxImages && !(pendingUndo && pendingUndo.replacement)) { message.textContent = 'Remove another image before restoring this one.'; return; }
        var entry = removed.pop(); if (!entry) return;
        if(entry.replacement){items=items.filter(function(item){return (item.key || item.id)!==entry.replacedBy;});}
        if(config.allowCover && entry.item.cover && items.some(function(item){return item.cover;}))entry.item.cover=false;
        items.splice(Math.min(entry.position, items.length), 0, entry.item);
        if(entry.item.state==='queued' && !queue.includes(entry.item))queue.push(entry.item);
        render(); sync(true); message.textContent='Image restored to the selection. Press Save to apply.'; if(queue.length)processQueue();
    });
    render(); sync(false);
})();
