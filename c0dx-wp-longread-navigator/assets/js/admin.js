(function () {
    'use strict';
    const form = document.getElementById('c0dx-wln-settings');
    const config = window.c0dxWlnAdmin;
    if (!form || !config) return;
    const reset = document.getElementById('c0dx-wln-reset');
    const tabs = [...document.querySelectorAll('.c0dx-wln-tabs a')];
    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
    const save = form.querySelector('.c0dx-wln-savebar .button-primary');
    const status = form.querySelector('output');
    const keys = new Map();
    for (const field of form.elements) {
        const match = /^c0dx_wln_options\[(\w+)\]/.exec(field.name);
        if (match) keys.set(field, match[1]);
    }

    // Fixed field order keeps layout changes out of the dirty state.
    function values(panel = form) {
        const result = {};
        if (panel === form) result.enabled_post_types = [];
        keys.forEach((key, field) => {
            if (!panel.contains(field)) return;
            if (key === 'enabled_post_types') {
                if (!result[key]) result[key] = [];
                if (field.checked) result[key].push(field.value);
            } else {
                result[key] = field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value;
            }
        });
        return result;
    }

    const snapshots = () => panels.map(panel => JSON.stringify(values(panel)));
    let baseline = snapshots();
    let busy = false;
    let discard = false;
    function dirty() {
        return snapshots().some((value, i) => value !== baseline[i]);
    }
    function sync(message = '', tone = '') {
        const current = snapshots();
        tabs.forEach((tab, i) => tab.classList.toggle('is-changed', current[i] !== baseline[i]));
        const pending = dirty();
        save.disabled = busy || !pending;
        status.textContent = message || (pending ? config.dirty : '');
        status.dataset.state = tone || (pending ? 'warning' : '');
    }
    function activate(index) {
        panels.forEach((panel, i) => {
            panel.hidden = index !== i;
            tabs[i].classList.toggle('nav-tab-active', i === index);
            if (i === index) tabs[i].setAttribute('aria-current', 'page');
            else tabs[i].removeAttribute('aria-current');
        });
    }
    function navigate(index) {
        activate(index);
        history.replaceState(null, '', tabs[index].href);
        form.dispatchEvent(new Event('wln:tab'));
    }
    tabs.forEach((tab, i) => tab.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button) return;
        event.preventDefault();
        navigate(i);
    }));
    activate(tabs.findIndex(tab => tab.hasAttribute('aria-current')) === 1 ? 1 : 0);

    // Keep visual and keyboard order identical on narrow screens.
    const mobile = window.matchMedia('(max-width: 782px)');
    const columns = panels.slice(0, 1).map(panel => {
        const [left, right] = panel.querySelector('.c0dx-wln-grid').children;
        return {left, right, card: left.children[1], next: left.children[2], last: right.lastElementChild};
    });
    function arrange() {
        for (const {left, right, card, next, last} of columns) {
            const target = mobile.matches ? left : right;
            if (card.parentElement === target) continue;
            const active = card.contains(document.activeElement) ? document.activeElement : null;
            target.insertBefore(card, mobile.matches ? next : last);
            if (active) active.focus({preventScroll: true});
        }
    }
    arrange();
    mobile.addEventListener('change', arrange);

    const dialog = document.getElementById('c0dx-wln-dialog');
    const guide = document.getElementById('c0dx-wln-guide');
    guide.addEventListener('click', () => {
        dialog.showModal();
        dialog.querySelector('.c0dx-wln-modal-body').scrollTop = 0;
    });
    dialog.querySelectorAll('button').forEach(button => button.addEventListener('click', () => dialog.close()));
    function outside(event) {
        const rect = dialog.getBoundingClientRect();
        return event.target === dialog && (event.clientX < rect.left || event.clientX >= rect.right ||
            event.clientY < rect.top || event.clientY >= rect.bottom);
    }
    let backdrop = false;
    dialog.addEventListener('pointerdown', e => { backdrop = e.isPrimary && e.button === 0 && outside(e); });
    dialog.addEventListener('pointerup', e => { backdrop = backdrop && e.isPrimary && outside(e); });
    dialog.addEventListener('pointercancel', () => { backdrop = false; });
    dialog.addEventListener('click', e => {
        if (backdrop && outside(e)) dialog.close();
        backdrop = false;
    });
    dialog.addEventListener('close', () => { backdrop = false; guide.focus(); });

    window.addEventListener('beforeunload', event => {
        if (!discard && dirty()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    reset.addEventListener('submit', event => {
        if (busy || !window.confirm(config.reset)) event.preventDefault();
        else discard = true;
    });
    form.addEventListener('input', () => sync());
    form.addEventListener('change', () => sync());
    form.noValidate = true;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !dirty()) return;
        const invalid = form.querySelector('input:invalid, select:invalid');
        if (invalid) {
            navigate(panels.findIndex(panel => panel.contains(invalid)));
            const group = invalid.closest('details');
            if (group) group.open = true;
            invalid.reportValidity();
            return;
        }
        const payload = values();
        busy = true;
        form.inert = true;
        sync(config.busy, 'busy');
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 30000);
        let message = config.error;
        let tone = 'error';
        try {
            const response = await fetch(config.url, {
                method: 'POST', credentials: 'same-origin', signal: controller.signal,
                body: new URLSearchParams({action: 'c0dx_wln_save', nonce: config.nonce, settings: JSON.stringify(payload)})
            });
            const {success, data} = await response.json();
            if (response.ok && success && data && Array.isArray(data.enabled_post_types) &&
                Object.keys(payload).every(key => Object.prototype.hasOwnProperty.call(data, key))) {
                keys.forEach((key, field) => {
                    if (key === 'enabled_post_types') field.checked = data[key].includes(field.value);
                    else if (field.type === 'checkbox') field.checked = Number(data[key]) === 1;
                    else field.value = data[key];
                });
                form.dispatchEvent(new Event('wln:saved'));
                baseline = snapshots();
                message = config.saved;
                tone = 'success';
            } else if (typeof data === 'string') message = data;
        } catch {
            // A timeout or expired login must leave both drafts intact.
        } finally {
            clearTimeout(timer);
            busy = false;
            form.inert = false;
            sync(message, tone);
        }
    });
    sync();
})();
