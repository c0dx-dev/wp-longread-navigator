// The site, gallery and live preview use identical style tokens and list markup.
(function () {
    'use strict';
    const names = ['Classic', 'Minimal', 'Soft', 'Outline', 'Line', 'Timeline', 'Accent', 'Gradient'];
    const keys = names.map(name => name.toLowerCase());

    function preset(key, scheme = 'light') {
        const i = keys.indexOf(key);
        const tone = (light, dark) => scheme === 'dark' ? dark : light;
        const base = tone('#ffffff', '#202733');
        const head = tone('#18202d', '#f6f7fa');
        const active = [tone('#0ea5e9','#59caff'), head, tone('#5b3eb6','#d4c7ff'),
            tone('#6840cc','#bb9cff'), tone('#087d72','#4cdec9'), tone('#265bcc','#87b4ff'),
            tone('#ffffff','#ffffff'), tone('#056d80','#54e3d3')][i];
        const text = tone('#273244','#e6eaf2');
        const muted = tone('#667186','#a6b0c2');
        const edge = tone('#dce2eb','#3e4858');
        return {
            preset: key, scheme, marker: 'auto', width: 316, padding: [16,19,20,16,18,19,14,21][i],
            indent: i ? 18 : 14, gap: 12, radius: [14,0,19,10,0,0,5,14][i], font_size: 14,
            frame: [0,3,7].includes(i), shadow: i === 0, collapse: i !== 0,
            text_color: i ? text : tone('#6b7280','#b1bbc9'),
            heading: i === 3 || i === 7 ? active : head, active_color: active,
            muted_color: i === 6 ? tone('#ffe6e2','#ffd1cf') : muted,
            hover: i === 6 || !i ? head : active, underline: active,
            bg_color: [base,base,tone('#f4f2fc','#2b2740'),base,base,base,
                tone('#fff7f5','#332529'),tone('#effcf9','#163333')][i],
            border_color: [edge,edge,edge,tone('#d8ccee','#665282'),tone('#ddebe9','#364948'),
                tone('#cfdcef','#465871'),edge,'#1cbaa2'][i],
            highlight: [base,base,tone('#ded6fa','#504277'),tone('#f2edfc','#38314e'),base,
                tone('#e3edff','#374c71'),tone('#c73f35','#b73b36'),tone('#fff2f8','#382338')][i],
            bar: i === 5 ? tone('#9bb1d7','#8196b7') : tone('#c73f35','#922f32'),
            middle: tone('#5f3dcc','#b6a4ff'), end: tone('#b32173','#ff99cb')
        };
    }

    function roman(n) {
        let result = '';
        for (const [value, letter] of [[1000,'M'],[900,'CM'],[500,'D'],[400,'CD'],[100,'C'],[90,'XC'],
            [50,'L'],[40,'XL'],[10,'X'],[9,'IX'],[5,'V'],[4,'IV'],[1,'I']]) {
            while (n >= value) { n -= value; result += letter; }
        }
        return result;
    }

    function decorate(nav, values, points, placement) {
        const skin = values.preset;
        const s = {...preset(skin, values.scheme), ...values};
        const i = keys.indexOf(skin);
        const marker = s.marker === 'auto' ? (['classic','minimal','timeline'].includes(skin) ? 'none' : 'decimal') : s.marker;
        const variable = (key, value) => nav.style.setProperty('--wln-' + key, value);
        nav.dataset.skin = skin;
        nav.dataset.scheme = s.scheme;
        nav.dataset.marker = marker;
        for (const [key, value] of Object.entries(s)) {
            if (typeof value === 'number') variable(key, value + 'px');
            if (typeof value === 'string' && value.startsWith('#')) variable(key, value);
        }
        variable('head-size', (s.font_size + [1,4,3,2,4,3,3,4][i]) + 'px');
        variable('stroke', s.frame ? (i === 7 ? 2.5 : 1) + 'px' : '0px');
        variable('shadow', s.shadow ? '0 4px 12px rgba(16,36,72,.13)' : 'none');
        const symbols = {dot:'●',square:'■',dash:'—',arrow:'❯'};
        const levels = [];
        let longest = 0;
        nav.querySelectorAll('.c0dx-wln-nav__item').forEach((item, index) => {
            const level = Number(points[index].level) || 1;
            // Do not invent missing parents when manual heading levels skip a number.
            while (levels.length && levels[levels.length - 1].level > level) levels.pop();
            if (!levels.length || levels[levels.length - 1].level !== level) levels.push({level, n:0});
            levels[levels.length - 1].n++;
            item.style.setProperty('--wln-depth', level - 1);
            const link = item.querySelector('.c0dx-wln-nav__link');
            const label = document.createElement('span');
            label.className = 'wln-label';
            label.textContent = link.textContent;
            link.replaceChildren(label);
            if (marker === 'none') return;
            const badge = document.createElement('span');
            badge.className = 'wln-mark';
            badge.setAttribute('aria-hidden', 'true');
            const number = marker === 'plain' ? String(index + 1) :
                levels.map(entry => marker === 'roman' ? roman(entry.n) : entry.n).join('.');
            longest = Math.max(longest, number.length);
            badge.textContent = symbols[marker] || number + (i === 3 || i === 6 ? '' : '.');
            link.prepend(badge);
        });
        const min = marker === 'roman' ? 48 : symbols[marker] ? 20 : 32;
        const width = Math.max(min, symbols[marker] ? 0 : longest * 8 + 8);
        variable('mark', marker === 'none' ? '0px' : width + 'px');
        variable('cut', i === 6 && marker !== 'none' ? Math.max(44, width + 8) + 'px' : '0px');

        const mode = nav.dataset.c0dxWlnMode;
        const title = nav.querySelector('.c0dx-wln-nav__title');
        const list = nav.querySelector('.c0dx-wln-nav__list');
        const toggle = nav.querySelector('.c0dx-wln-nav__toggle');
        if (mode === 'dropdown' || s.collapse) {
            const fold = document.createElement('button');
            fold.type = 'button';
            fold.className = title.className;
            fold.textContent = title.textContent;
            function expand(open) {
                list.hidden = !open;
                fold.setAttribute('aria-expanded', String(open));
                nav.classList.toggle('wln-folded', !open);
            }
            expand(mode !== 'dropdown');
            fold.addEventListener('click', () => expand(list.hidden));
            title.replaceWith(fold);
        }
        if (skin === 'gradient') {
            const heading = nav.querySelector('.c0dx-wln-nav__title');
            const ink = document.createElement('span');
            ink.className = 'wln-heading';
            ink.textContent = heading.textContent;
            heading.replaceChildren(ink);
        }
        if (mode === 'drawer' || mode === 'floating') {
            const pos = placement || {side:'right', offset:16, position:100};
            nav.dataset.overlay = mode;
            nav.dataset.side = pos.side;
            variable('offset', pos.offset + 'px');
            variable('position', pos.position + '%');
            toggle.setAttribute('aria-label', title.textContent);
            toggle.addEventListener('click', () => {
                const open = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', String(open));
            });
        }
    }

    window.c0dxWlnDesign = {names, keys, preset, decorate};
})();
