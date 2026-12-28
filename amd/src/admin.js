define([], function() {
    return {init: function(confirmText, invalid, reset) {
        const root = document.querySelector('#lqa-admin');
        const get = selector => root.querySelector(selector);
        const catalog = get('#lqa-catalog');
        const icon = get('#id_icon, #id_symbol');
        const title = get('#id_title, #id_heading');
        const colour = get('#id_color');
        const preview = get('#lqa-preview');
        if (catalog) {
            catalog.oninput = () => {
                const choice = [...catalog.list.options].find(o => o.value === catalog.value);
                if (choice) {
                    title.value = choice.dataset.name;
                    get('#id_url').value = choice.dataset.url;
                    get('#id_kind').value = choice.dataset.url.startsWith('/local/') ? 'plugin' : 'page';
                }
            };
        }
        if (icon) {
            const render = () => {
                const i = document.createElement('i');
                i.className = 'fa fa-' + icon.value;
                i.style.color = colour ? colour.value : '';
                preview.replaceChildren(i, ' ' + title.value);
            };
            if (colour) {
                const picker = document.createElement('input');
                picker.type = 'color';
                picker.value = colour.value || '#3267ab';
                picker.oninput = () => {
                    colour.value = picker.value;
                    render();
                };
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-link';
                btn.textContent = reset;
                btn.onclick = () => {
                    colour.value = '';
                    render();
                };
                colour.after(picker, btn);
            }
            const dialog = get('dialog');
            get('#lqa-icons').onclick = () => dialog.showModal();
            get('dialog > button').onclick = () => dialog.close();
            for (const option of icon.options) {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-outline-secondary fa fa-' + option.value;
                b.title = option.value;
                b.setAttribute('aria-label', option.value);
                b.onclick = () => {
                    icon.value = option.value;
                    render();
                    dialog.close();
                };
                get('dialog div').append(b);
            }
            get('dialog input').oninput = e => {
                get('dialog div').querySelectorAll('button').forEach(b => {
                    b.hidden = !b.title.includes(e.target.value.toLowerCase());
                });
            };
            root.addEventListener('input', render);
            render();
        } else if (preview) {
            preview.parentNode.hidden = true;
        }
        const table = get('#lqa-list');
        if (!table) {
            return;
        }
        const form = table.closest('form');
        const wrapper = get('#lqa-table-wrap');
        if (wrapper && !wrapper.dataset.bound) {
            wrapper.dataset.bound = '1';
            let latest = '';
            document.addEventListener('lqa:changed', async e => {
                latest = e.detail.revision;
                wrapper.inert = true;
                try {
                    const response = await fetch(location.href);
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    if (latest !== e.detail.revision) {
                        return;
                    }
                    wrapper.replaceChildren(...page.querySelector('#lqa-table-wrap').childNodes);
                    require(['local_quickaccess/admin'], module => module.init(confirmText, invalid, reset));
                } catch (error) {
                    location.reload();
                } finally {
                    wrapper.inert = false;
                }
            });
        }
        const body = table.tBodies[0];
        const rows = () => [...body.rows];
        const filter = get('#lqa-filter');
        const matches = (r, f) => f.value === '*' || (f.name === 'roles' ?
            JSON.parse(r.dataset.roles).includes(f.value) : r.dataset[f.name] === f.value);
        filter.oninput = () => {
            rows().forEach(r => {
                r.hidden = !r.textContent.toLowerCase().includes(filter.firstChild.value.toLowerCase()) ||
                    ![...filter.querySelectorAll('select')].every(f => matches(r, f));
                if (r.hidden) {
                    r.querySelector('input').checked = false;
                }
            });
            get('thead input').checked = false;
        };
        get('thead input').onchange = e => rows().forEach(r => {
            r.querySelector('input').checked = !r.hidden && e.target.checked;
        });
        form.onsubmit = e => {
            if (e.submitter.value === 'delete') {
                if (!window.confirm(confirmText)) {
                    e.preventDefault();
                } else {
                    form.elements.confirmed.value = '1';
                }
            }
        };
        form.querySelector('button[value=delete]').disabled = false;
        let asc = 1;
        table.querySelectorAll('th button').forEach((b, i) => {
            b.onclick = () => {
                const value = r => i === 1 ? r.cells[2].firstChild.className : r.cells[i + 1].textContent;
                body.append(...rows().sort((a, b) => asc * value(a).localeCompare(value(b), undefined, {numeric: true})));
                asc *= -1;
            };
        });
        let busy = false;
        const move = async(r, target, after) => {
            if (busy || !r || !target || r === target) {
                return;
            }
            busy = true;
            form.inert = true;
            target.insertAdjacentElement(after ? 'afterend' : 'beforebegin', r);
            const data = new FormData(form);
            data.delete('ids[]');
            data.set('operation', 'order');
            rows().forEach((row, i) => {
                data.append('ids[]', row.dataset.id);
                row.querySelector('span').textContent = i + 1;
            });
            try {
                const response = await fetch(form.action, {method: 'POST', body: data});
                const result = await response.json();
                if (!result.revision) {
                    throw Error();
                }
                form.elements.revision.value = result.revision;
                document.dispatchEvent(new CustomEvent('lqa:ordered', {detail: result}));
            } catch (e) {
                window.alert(invalid);
                location.reload();
            } finally {
                form.inert = false;
                busy = false;
            }
        };
        let dragged;
        rows().forEach(r => {
            r.ondragstart = e => {
                dragged = r;
                e.dataTransfer.setData('text/plain', r.dataset.id);
            };
            r.ondragover = e => e.preventDefault();
            r.ondrop = e => {
                e.preventDefault();
                if (dragged) {
                    move(dragged, r, dragged.rowIndex < r.rowIndex);
                }
            };
            r.ondragend = () => { dragged = null; };
            r.querySelectorAll('[data-dir]').forEach(b => {
                b.onclick = async() => {
                    const down = b.dataset.dir === 'down';
                    const visible = rows().filter(row => !row.hidden);
                    await move(r, visible[visible.indexOf(r) + (down ? 1 : -1)], down);
                    b.focus();
                };
            });
        });
    }};
});
