define([], function() {
    const icon = name => {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('class', 'lqa-glyph');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('width', '1em');
        svg.setAttribute('height', '1em');
        svg.setAttribute('fill', 'none');
        const use = document.createElementNS(ns, 'use');
        use.setAttribute('href', M.cfg.wwwroot + '/local/quickaccess/pix/library.svg?v=2026123003#qa-' + name);
        svg.append(use);
        return svg;
    };
    const decorate = root => {
        root.querySelectorAll('i.fa').forEach(el => {
            const cls = [...el.classList].find(c => c.startsWith('fa-'));
            if (cls) {
                const glyph = icon(cls.slice(3));
                glyph.style.color = el.style.color;
                el.replaceWith(glyph);
            }
        });
    };
    const theme = id => {
        const root = document.getElementById(id);
        if (!root || root.dataset.themeBound) {
            return;
        }
        root.dataset.themeBound = '1';
        const sync = () => {
            const ink = getComputedStyle(root.parentElement).color.match(/[0-9.]+/g).map(Number);
            const dark = .2126 * ink[0] + .7152 * ink[1] + .0722 * ink[2] > 140;
            root.classList.toggle('lqa-dark', dark);
        };
        sync();
        const observer = new MutationObserver(sync);
        for (const el of [document.documentElement, document.body]) {
            observer.observe(el, {attributes: true});
        }
        root.addEventListener('close', () => observer.disconnect(), {once: true});
    };
    const grid = (container, filter, select, onpick) => {
        container.classList.add('lqa-grid');
        container.replaceChildren();
        for (const option of select.options) {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'lqa-choice';
            b.title = option.value;
            b.setAttribute('aria-label', option.value);
            b.append(icon(option.value));
            b.onclick = () => {
                select.value = option.value;
                select.dispatchEvent(new Event('input', {bubbles: true}));
                onpick();
            };
            container.append(b);
        }
        filter.oninput = () => {
            for (const b of container.children) {
                b.hidden = !b.title.includes(filter.value.trim().toLowerCase());
            }
        };
    };
    return {icon, grid, theme, decorate};
});
