(function(){'use strict';var toggle=document.querySelector('.dashboard-menu-toggle');if(!toggle)return;function update(){var collapsed=window.matchMedia('(min-width: 769px)').matches?document.body.classList.contains('is-sidebar-nav-open'):!document.body.classList.contains('is-sidebar-nav-open');toggle.setAttribute('aria-expanded',String(!collapsed));toggle.querySelector('span').textContent=collapsed?'Show menu':'Hide menu';}toggle.addEventListener('click',update);window.addEventListener('resize',update);update();})();

(function(){
    'use strict';
    document.querySelectorAll('.blog-preview-toggle').forEach(function(button){
        button.addEventListener('click',function(){
            var preview=document.getElementById(button.getAttribute('aria-controls'));
            if(!preview)return;
            var expanded=button.getAttribute('aria-expanded')!=='true';
            button.setAttribute('aria-expanded',String(expanded));
            button.querySelector('span').textContent=expanded?'Collapse':'Expand';
            button.querySelector('i').className='fa '+(expanded?'fa-chevron-up':'fa-chevron-down');
            preview.hidden=!expanded;
        });
    });
})();

