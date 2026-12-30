define(['local_quickaccess/ui'], function(ui) {
    const node = (tag, cls = '', value = '') => {
        const el = document.createElement(tag);
        el.className = cls;
        el.textContent = value;
        return el;
    };
    const icon = ui.icon;
    const button = (name, title, action) => {
        const b = node('button', 'lqa-tool');
        b.type = 'button';
        b.title = title;
        b.setAttribute('aria-label', title);
        b.append(icon(name));
        b.onclick = action;
        return b;
    };
    const branch = item => item.kind === 'category';
    // Read only presentation classes from the site's own drawer, never its state or links.
    let sequence = 0;
    const disclosure = (toggle, body, initial, remember) => {
        let motion;
        body.id = 'lqa-contents-' + (++sequence);
        toggle.setAttribute('aria-controls', body.id);
        toggle.setAttribute('aria-expanded', String(initial));
        body.hidden = !initial;
        toggle.onclick = () => {
            const open = toggle.getAttribute('aria-expanded') !== 'true';
            const start = body.hidden ? 0 : body.getBoundingClientRect().height;
            motion?.cancel();
            toggle.setAttribute('aria-expanded', String(open));
            remember('main', open);
            body.hidden = false;
            body.inert = !open;
            if (!body.animate || matchMedia('(prefers-reduced-motion: reduce)').matches) {
                body.hidden = !open;
                return;
            }
            const end = open ? body.scrollHeight : 0;
            motion = body.animate([
                {height: start + 'px', overflow: 'hidden'},
                {height: end + 'px', overflow: 'hidden'}
            ], {duration: 260, easing: 'cubic-bezier(.22,.61,.36,1)'});
            motion.onfinish = () => { body.hidden = !open; };
        };
    };
    const drawerTheme = (root, courses, expanded, remember) => {
        const previous = courses.previousElementSibling;
        const list = previous?.matches('ul') ? previous :
            courses.parentElement.querySelector('ul.rui-flatnavigation:not(#myCoursesList)');
        const sample = list?.querySelector('a:not(.active):not([aria-current])') || list?.querySelector('a');
        const classes = (el, fallback) => {
            const names = [...(el?.classList || [])].filter(name => /^rui-[a-z0-9-]+$/i.test(name) &&
                !/active|current|hidden|disabled|collapsed/.test(name));
            return names.length ? names : fallback;
        };
        const link = classes(sample, ['rui-sidebar-nav-item-link']);
        const button = classes(courses.querySelector('#myCoursesBtn'), ['rui-sidebar-abtn', ...link]);
        const item = classes(sample?.closest('li'), ['rui-sidebar-nav-item']);
        const decorate = control => {
            control.classList.add(...(control.tagName === 'A' ? link : button));
            const i = control.querySelector('.lqa-glyph');
            const wrap = node('span', 'rui-sidebar-nav-icon');
            i.before(wrap);
            wrap.append(i);
            const text = control.lastChild;
            if (text.nodeType === Node.TEXT_NODE) {
                text.replaceWith(node('span', 'rui-sidebar-nav-text', text.textContent));
            } else {
                text.classList.add('rui-sidebar-nav-text');
            }
        };
        root.classList.add('lqa-themed');
        const main = root.querySelector('details');
        const summary = main.querySelector('summary');
        const group = node('ul', classes(list, ['rui-flatnavigation']).join(' '));
        const title = node('li', item.join(' ') + ' lqa-title');
        const toggle = node('button', 'lqa-toggle');
        toggle.type = 'button';
        toggle.append(...summary.childNodes);
        decorate(toggle);
        title.append(toggle);
        title.hidden = summary.hidden;
        summary.remove();
        const body = node('li', 'lqa-body');
        body.append(...main.childNodes);
        const manage = body.querySelector('.lqa-manage');
        if (manage) {
            decorate(manage);
        }
        disclosure(toggle, body, title.hidden || expanded('main', main.open), remember);
        group.append(title, body);
        root.replaceChildren(group);
        if (sample) {
            root.style.setProperty('--qa-ink', getComputedStyle(sample).color);
        }
        return (line, control) => {
            line.classList.add(...item);
            decorate(control);
        };
    };
    const init = panel => {
        const source = document.querySelector(panel ? '#lqa-panel' : '#local-quickaccess');
        if (!source || source.dataset.ready) {
            return;
        }
        const host = node('div');
        host.id = source.id;
        host.dataset.ready = '1';
        source.removeAttribute('id');
        source.classList.add(panel ? 'lqa-preview-box' : 'lqa-box');
        const tree = source.querySelector('.lqa-tree');
        const cfg = JSON.parse(tree.dataset.config);
        delete tree.dataset.config;
        source.replaceWith(host);
        const courses = !panel && document.querySelector('#nav-drawer .rui-sidebar-mycourses');
        const drawer = !panel && document.querySelector('#nav-drawer .nav-drawer-container, #theme_boost-drawers-courseindex .drawercontent, #theme_boost-drawers-blocks .drawercontent, #nav-drawer');
        if (courses) {
            host.className = 'lqa-themed d-print-none';
            courses.insertAdjacentElement(cfg.below ? 'afterend' : 'beforebegin', host);
        } else if (drawer) {
            drawer.prepend(host);
        } else if (!panel) {
            host.className = 'lqa-float d-print-none';
            document.body.append(host);
        }
        const media = matchMedia('(max-width:767.98px)');
        const states = new Map();
        let renders = [];
        const refresh = () => {
            host.replaceChildren();
            renders = [];
            cfg.boxes.forEach((box, index) => {
                const root = source.cloneNode(true);
                root.setAttribute('aria-label', box.title);
                root.dataset.box = box.id;
                if (!panel) {
                    root.querySelector('summary i').className = 'fa fa-' + box.icon;
                    if (index) {
                        root.querySelector('.lqa-manage')?.remove();
                    }
                    if (cfg.boxes.length > 1) {
                        root.querySelector('summary').hidden = false;
                    }
                    ui.decorate(root);
                }
                host.append(root);
                if (!states.has(box.id)) {
                    states.set(box.id, new Map());
                }
                const local = {...cfg, box, items: box.items, heading: box.title,
                    key: cfg.key && box.id ? cfg.key + ':' + box.id : cfg.key};
                renders.push(mount(root, local, media, states.get(box.id), courses, index === cfg.boxes.length - 1));
            });
            host.hidden = !renders.length;
        };
        const update = e => {
            cfg.revision = e.detail.revision;
            cfg.boxes = cfg.edit ? e.detail.items : e.detail.visible;
            refresh();
        };
        document.addEventListener('lqa:changed', update);
        document.addEventListener('lqa:ordered', update);
        media.addEventListener('change', () => renders.forEach(render => render()));
        refresh();
    };
    const mount = (root, cfg, media, state, courses, last) => {
        const tree = root.querySelector('.lqa-tree');
        const search = root.querySelector('input[type=search]');
        const labels = cfg.labels || {};
        const expanded = (id, fallback) => {
            if (!state.has(id)) {
                let saved;
                try {
                    saved = cfg.key && localStorage.getItem(cfg.key + ':' + id);
                } catch (e) { /* Optional browser storage. */ }
                state.set(id, saved ? saved === '1' : !!fallback);
            }
            return state.get(id);
        };
        const remember = (id, value) => {
            state.set(id, value);
            if (cfg.key) {
                try {
                    localStorage.setItem(cfg.key + ':' + id, Number(value));
                } catch (e) { /* Optional browser storage. */ }
            }
        };
        let theme;
        if (!cfg.panel) {
            const main = root.querySelector('details');
            if (courses) {
                theme = drawerTheme(root, courses, expanded, remember);
            } else if (root.parentElement.classList.contains('lqa-float')) {
                main.open = false;
            }
            if (main.isConnected) {
                const summary = main.querySelector('summary');
                const title = node('div', 'lqa-title');
                const toggle = node('button', 'lqa-toggle');
                toggle.type = 'button';
                toggle.append(...summary.childNodes);
                title.hidden = summary.hidden;
                title.append(toggle);
                summary.remove();
                const body = node('div', 'lqa-body');
                body.append(...main.childNodes);
                disclosure(toggle, body, title.hidden || expanded('main', main.open), remember);
                main.replaceWith(title, body);
            }
        }
        let busy = false;
        let dragged = '';
        const save = async(payload, dialog) => {
            if (busy) {
                return;
            }
            busy = true;
            try {
                if (payload.op === 'save' && !payload.item.parent) {
                    payload.item.parent = cfg.box.id;
                }
                if (payload.op === 'move' && !payload.parent) {
                    payload.parent = cfg.box.id;
                }
                const body = new URLSearchParams({sesskey: M.cfg.sesskey, revision: cfg.revision, payload: JSON.stringify(payload)});
                const res = await fetch(M.cfg.wwwroot + '/local/quickaccess/tree.php', {method: 'POST', body});
                const result = await res.json();
                if (!res.ok || !result.revision) {
                    throw Error();
                }
                if (dialog) {
                    dialog.close();
                }
                if (payload.op === 'save' && !payload.id && !cfg.panel) {
                    root.querySelector('.lqa-toggle[aria-expanded=false]')?.click();
                }
                document.dispatchEvent(new CustomEvent('lqa:changed', {detail: result}));
            } catch (e) {
                window.alert(labels.invalid);
            } finally {
                busy = false;
            }
        };
        const openEditor = (original, parent = '', kind = '') => {
            const creating = kind === 'newbox';
            const box = creating || kind === 'heading';
            const row = original || {id: '', parent, kind, title: '', hint: '', url: '', roles: [],
                active: 1, open: 0, phone: 1, desktop: 1, icon: kind === 'category' ? 'folder' : 'link',
                color: '', inherit: 1};
            if (box) {
                row.icon = creating ? 'bolt' : cfg.box.icon;
                row.roles = creating ? [] : cfg.box.roles;
            }
            const dialog = node('dialog', 'lqa-editor');
            const form = node('form');
            const close = button('times', labels.cancel, () => dialog.close());
            const head = node('header');
            head.append(node('strong', '', box ? (creating ? labels.addbox : labels.boxsettings) : original ? labels.settings :
                labels.additem), close);
            form.append(head);
            const fields = {};
            const field = (name, type, value, caption = labels[name]) => {
                const label = node('label');
                const el = node(type === 'select' ? 'select' : 'input');
                el.name = name;
                if (type === 'checkbox') {
                    el.type = type;
                    el.checked = !!value;
                    label.append(el, ' ' + caption);
                } else {
                    if (type !== 'select') {
                        el.type = type;
                        el.value = value;
                    }
                    el.className = 'form-control';
                    label.append(caption, el);
                }
                fields[name] = el;
                form.append(label);
                return el;
            };
            const title = field('title', 'text', box && !creating ? cfg.heading : row.title);
            title.required = true;
            title.maxLength = box ? 100 : 255;
            let parents;
            if (!box) {
                if (!branch(row)) {
                    field('url', 'text', row.url, original ? labels.url : labels.optionalurl).required = !!original;
                    field('hint', 'text', row.hint);
                }
                parents = field('parent', 'select');
                parents.add(new Option(cfg.heading, ''));
                const excluded = new Set(row.id ? [row.id] : []);
                ordered().forEach(({item, depth}) => {
                    if (excluded.has(item.parent)) {
                        excluded.add(item.id);
                    }
                    if (!excluded.has(item.id)) {
                        parents.add(new Option('—'.repeat(Math.min(depth, 14)) + ' ' + item.title, item.id));
                    }
                });
                parents.value = row.parent;
            }
            {
                const symbol = field('icon', 'select');
                cfg.icons.forEach(name => symbol.add(new Option(name, name)));
                symbol.value = row.icon;
                const library = node('details', 'lqa-library');
                const iconFilter = node('input', 'form-control');
                iconFilter.type = 'search';
                iconFilter.placeholder = labels.search;
                const grid = node('div');
                library.append(node('summary', '', labels.icon), iconFilter, grid);
                library.ontoggle = () => {
                    if (library.open && !grid.childElementCount) {
                        ui.grid(grid, iconFilter, symbol, () => { library.open = false; });
                    }
                };
                form.append(library);
                const color = box ? node('input') : field('color', 'text', row.color);
                color.placeholder = '#3574ba';
                color.pattern = '#[0-9a-fA-F]{6}';
                const picker = node('input');
                picker.type = 'color';
                picker.value = row.color || '#3574ba';
                color.after(picker);
                const preview = node('div', 'lqa-sample');
                form.append(preview);
                const refresh = () => {
                    const i = icon(symbol.value);
                    i.style.color = color.value;
                    preview.replaceChildren(i, node('span', '', title.value));
                };
                form.oninput = refresh;
                picker.oninput = () => { color.value = picker.value; };
                refresh();
                const inherit = box ? null : field('inherit', 'checkbox', row.inherit);
                if (box) {
                    field('showadmin', 'checkbox', !creating && cfg.box.showadmin);
                }
                const roles = node('fieldset');
                roles.append(node('legend', '', labels.roles));
                const filter = node('input', 'form-control');
                filter.type = 'search';
                filter.placeholder = labels.search;
                roles.append(filter);
                const list = node('div', 'lqa-roles');
                for (const [key, name] of Object.entries(cfg.roles)) {
                    const check = node('input');
                    check.type = 'checkbox';
                    check.value = key;
                    check.checked = row.roles.includes(key);
                    const label = node('label');
                    label.append(check, ' ' + name + ' (' + key + ')');
                    list.append(label);
                }
                filter.oninput = () => [...list.children].forEach(el => {
                    el.hidden = !el.textContent.toLowerCase().includes(filter.value.toLowerCase());
                });
                roles.append(list, node('small', '', box ? labels.boxpolicy : labels.policy));
                form.append(roles);
                if (!box) {
                    inherit.onchange = () => { roles.hidden = inherit.checked; };
                    inherit.onchange();
                }
            }
            if (!box) {
                field('active', 'checkbox', row.active);
                field('open', 'checkbox', row.open, branch(row) ? labels.expanded : labels.open);
                if (!branch(row)) {
                    field('desktop', 'checkbox', row.desktop);
                    field('phone', 'checkbox', row.phone);
                }
            }
            const foot = node('footer');
            const submit = node('button', 'btn btn-primary', labels.savechanges);
            foot.append(submit);
            if (box && !creating && cfg.box.id && !cfg.items.length) {
                foot.append(button('trash', labels.delete, () => {
                    if (window.confirm(labels.delete + ' «' + cfg.heading + '»؟')) {
                        save({op: 'removebox', box: cfg.box.id}, dialog);
                    }
                }));
            }
            if (original && !cfg.items.some(i => i.parent === row.id)) {
                const del = button('trash', labels.delete, () => {
                    if (window.confirm(labels.delete + ' «' + row.title + '»؟')) {
                        save({op: 'delete', id: row.id, confirmed: true}, dialog);
                    }
                });
                foot.append(del);
            }
            form.append(foot);
            form.onsubmit = e => {
                e.preventDefault();
                if (box) {
                    const roles = [...form.querySelectorAll('.lqa-roles input:checked')].map(el => el.value);
                    save({op: 'box', box: creating ? 'new' : cfg.box.id, title: title.value,
                        icon: fields.icon.value, roles, showadmin: Number(fields.showadmin.checked)}, dialog);
                    return;
                }
                const item = {...row};
                delete item.href;
                for (const [key, el] of Object.entries(fields)) {
                    item[key] = el.type === 'checkbox' ? Number(el.checked) : el.value.trim();
                }
                if (!original && !item.url) {
                    item.kind = 'category';
                    if (item.icon === 'link') {
                        item.icon = 'folder';
                    }
                } else if (!branch(item)) {
                    item.kind = item.url.startsWith('https://') && !item.url.startsWith(M.cfg.wwwroot + '/') ?
                        'external' : row.kind === 'external' ? 'internal' : row.kind;
                }
                item.roles = [...form.querySelectorAll('.lqa-roles input:checked')].map(el => el.value);
                if (item.parent) {
                    remember(item.parent, true);
                }
                save({op: 'save', id: row.id, item}, dialog);
            };
            dialog.append(form);
            dialog.id = 'lqa-tree-editor';
            document.body.append(dialog);
            ui.theme(dialog.id);
            dialog.onclose = () => dialog.remove();
            dialog.showModal();
            title.focus();
        };
        const ordered = () => {
            const groups = new Map();
            cfg.items.forEach(item => {
                if (!groups.has(item.parent)) {
                    groups.set(item.parent, []);
                }
                groups.get(item.parent).push(item);
            });
            const stack = [{id: '', depth: 0}];
            const rows = [];
            while (stack.length) {
                const {id, depth, item} = stack.pop();
                if (item) {
                    rows.push({item, depth: depth - 1});
                }
                const children = groups.get(id) || [];
                for (let n = children.length - 1; n >= 0; n--) {
                    stack.push({item: children[n], id: children[n].id, depth: depth + 1});
                }
            }
            return rows;
        };
        const drop = (target, item) => {
            const before = e => item && e.clientY < target.getBoundingClientRect().top + target.offsetHeight * .28;
            target.ondragover = e => {
                if (!dragged || dragged === item?.id) {
                    return;
                }
                e.preventDefault();
                target.dataset.drop = before(e) ? 'before' : 'inside';
            };
            target.ondragleave = () => { delete target.dataset.drop; };
            target.ondrop = e => {
                e.preventDefault();
                delete target.dataset.drop;
                if (dragged && dragged !== item?.id) {
                    const parent = before(e) ? item.parent : item?.id || '';
                    if (parent) {
                        remember(parent, true);
                    }
                    save({op: 'move', id: dragged, parent, before: before(e) ? item.id : ''});
                }
            };
        };
        const tools = (line, item) => {
            line.append(button('plus', labels.additem + ' · ' + (item?.title || labels.root),
                () => openEditor(null, item?.id, 'internal')));
            line.append(button('cog', item ? labels.settings + ' · ' + item.title : labels.heading,
                () => openEditor(item, '', item ? '' : 'heading')));
            drop(line, item);
            if (item) {
                line.draggable = true;
                line.ondragstart = e => {
                    dragged = item.id;
                    e.dataTransfer.setData('text/plain', dragged);
                    e.dataTransfer.effectAllowed = 'move';
                };
                line.ondragend = () => {
                    dragged = '';
                    tree.querySelectorAll('[data-drop]').forEach(el => { delete el.dataset.drop; });
                };
            }
        };
        if (cfg.edit) {
            if (cfg.panel) {
                const heading = root.querySelector('.lqa-heading');
                heading.className = 'lqa-title';
                heading.replaceChildren(node('span', 'lqa-heading', cfg.heading));
            }
            const title = root.querySelector('.lqa-title');
            tools(title);
        }
        const render = () => {
            tree.replaceChildren();
            root.querySelector('.lqa-heading').textContent = cfg.heading;
            if (cfg.edit && cfg.panel) {
                tree.append(node('small', '', labels.drag));
            }
            const q = search ? search.value.trim().toLowerCase() : '';
            const rows = ordered();
            const nearest = new Map();
            const depths = new Map();
            const parents = new Set();
            for (const row of rows) {
                const item = row.item;
                const parent = nearest.get(item.parent) || '';
                if (!cfg.edit && !branch(item) && !(media.matches ? item.phone : item.desktop)) {
                    nearest.set(item.id, parent);
                    row.omit = true;
                    continue;
                }
                nearest.set(item.id, item.id);
                depths.set(item.id, (depths.get(parent) ?? -1) + 1);
                row.depth = depths.get(item.id);
                row.item = {...item, parent};
            }
            const keep = new Set();
            const urls = new Set();
            const matched = new Set();
            rows.forEach(({item, omit}) => {
                if (omit) {
                    return;
                }
                if (q && (matched.has(item.parent) || item.title.toLowerCase().includes(q))) {
                    matched.add(item.id);
                }
                if (q && !matched.has(item.id)) {
                    return;
                }
                if (cfg.edit || (!branch(item) && (media.matches ? item.phone : item.desktop) && !urls.has(item.href))) {
                    keep.add(item.id);
                    urls.add(item.href);
                }
            });
            for (let n = rows.length - 1; n >= 0; n--) {
                const item = rows[n].item;
                if (keep.has(item.id) && item.parent) {
                    parents.add(item.parent);
                    keep.add(item.parent);
                }
            }
            const shown = new Set(['']);
            rows.forEach(({item, depth}) => {
                if (!keep.has(item.id) || !shown.has(item.parent)) {
                    return;
                }
                const line = node('div', 'lqa-line');
                line.dataset.id = item.id;
                line.style.setProperty('--level', depth);
                const control = node(branch(item) ? 'button' : 'a', 'lqa-label');
                const symbol = icon(item.icon);
                symbol.style.color = item.color;
                control.append(symbol, node('span', '', item.title));
                control.title = item.hint;
                let expand;
                if (branch(item) || parents.has(item.id)) {
                    expand = branch(item) ? control : node('button', 'lqa-expand');
                    expand.setAttribute('aria-label', item.title);
                    const open = !!q || expanded(item.id, cfg.panel || (branch(item) && item.open));
                    if (open) {
                        shown.add(item.id);
                    }
                    expand.type = 'button';
                    expand.setAttribute('aria-expanded', open);
                    expand.onclick = () => {
                        if (search) {
                            search.value = '';
                        }
                        remember(item.id, !open);
                        render();
                        tree.querySelector('[data-id="' + item.id + '"] button')?.focus();
                    };
                }
                if (!branch(item)) {
                    control.href = item.href || (item.url.startsWith('/') ? M.cfg.wwwroot + item.url : item.url);
                    control.draggable = false;
                    if (item.open || cfg.panel) {
                        control.target = '_blank';
                        control.rel = 'noopener noreferrer';
                    }
                }
                if (theme) {
                    theme(line, control);
                }
                line.append(control);
                if (expand && expand !== control) {
                    line.append(expand);
                }
                if (cfg.edit) {
                    if (!item.active) {
                        control.style.opacity = '.55';
                    }
                    tools(line, item);
                }
                tree.append(line);
            });
            root.hidden = !cfg.edit && !q && !keep.size && !root.querySelector('.lqa-manage');
        };
        if (last && cfg.edit) {
            const add = button('plus', labels.addbox, () => openEditor(null, '', 'newbox'));
            add.classList.add('lqa-addbox');
            root.after(add);
        }
        if (search) {
            search.oninput = render;
        }
        render();
        return render;
    };
    return {init};
});
