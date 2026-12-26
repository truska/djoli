(function () {
    'use strict';
    var group = document.getElementById('section-layout-group');
    var layout = document.getElementById('section-layout');
    var data = document.getElementById('section-layout-choices');
    if (!group || !layout || !data) return;
    var groups = JSON.parse(data.textContent);
    group.addEventListener('change', function () {
        layout.replaceChildren();
        (groups[group.value].layouts || []).forEach(function (item) {
            var option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.name;
            layout.appendChild(option);
        });
        layout.dispatchEvent(new Event('change', {bubbles:true}));
    });
})();
