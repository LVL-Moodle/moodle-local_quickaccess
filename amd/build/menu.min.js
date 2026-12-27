define([], function() {
    return {init: function(below, key) {
        const nav = document.getElementById('local-quickaccess');
        if (!nav || nav.dataset.ready) {
            return;
        }
        nav.dataset.ready = '1';
        const courses = document.querySelector('#nav-drawer .rui-sidebar-mycourses');
        const drawer = document.querySelector('#nav-drawer .nav-drawer-container, #theme_boost-drawers-courseindex .drawercontent, #theme_boost-drawers-blocks .drawercontent, #nav-drawer');
        if (courses) {
            courses.insertAdjacentElement(below ? 'afterend' : 'beforebegin', nav);
        } else if (drawer) {
            drawer.prepend(nav);
        } else {
            document.body.append(nav);
            nav.classList.add('lqa-float');
            if (!nav.querySelector('summary').hidden) {
                nav.querySelector('details').open = false;
            }
        }
        const groups = [...nav.querySelectorAll('details details')];
        const search = nav.querySelector('input');
        nav.querySelectorAll('details').forEach(d => {
            if (key && !d.querySelector('summary').hidden) {
                const id = key + ':' + d.dataset.key;
                try {
                    const value = localStorage.getItem(id);
                    if (value !== null) {
                        d.open = value === '1';
                    }
                } catch (e) { /* Storage disabled. */ }
                d.addEventListener('toggle', () => {
                    if (search && search.value) {
                        return;
                    }
                    try {
                        localStorage.setItem(id, Number(d.open));
                    } catch (e) { /* Storage disabled. */ }
                });
            }
        });
        const media = matchMedia('(max-width:767.98px)');
        const filter = () => {
            const q = search ? search.value.trim().toLowerCase() : '';
            const seen = new Set();
            nav.querySelectorAll('[data-entry]').forEach(a => {
                a.hidden = a.classList.contains(media.matches ? 'lqa-desktop' : 'lqa-phone') ||
                    !a.textContent.toLowerCase().includes(q) || seen.has(a.href);
                if (!a.hidden) {
                    seen.add(a.href);
                }
            });
            groups.forEach(d => {
                d.hidden = !d.querySelector('a:not([hidden])');
                if (q) {
                    if (!d.dataset.was) {
                        d.dataset.was = d.open ? 'yes' : 'no';
                    }
                    d.open = true;
                } else if (d.dataset.was) {
                    d.open = d.dataset.was === 'yes';
                    delete d.dataset.was;
                }
            });
            nav.hidden = !q && !nav.querySelector('a:not([hidden])');
        };
        if (search) {
            search.addEventListener('input', filter);
        }
        media.addEventListener('change', filter);
        filter();
    }};
});
