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
        const style = {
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
            button_layout:'icon', button_direction:'horizontal', button_icon:'list', button_media:0,
            button_label:'', button_size:44, button_padding:8, button_radius:10, button_stroke:1,
            button_font:14, button_symbol:20
        };
        if (key==='gradient') {
            style.bg_color='linear-gradient(135deg,'+style.bg_color+','+tone('#f7f6ff','#26233d')+','+style.highlight+')';
            style.border_color='linear-gradient(45deg,#1cbaa2,#8072fa,#ed77af)';
        }
        style.button_ink = style.button_text = style.heading;
        style.button_bg = style.bg_color;
        style.button_border = style.border_color;
        return style;
    }

    const paths = {
        list:'M3 5h1m4 0h13M3 12h1m4 0h13M3 19h1m4 0h13',
        numbers:'M2 4l2-1v6M2 15a2 2 0 1 1 4 0l-4 5h4M10 6h12M10 17h12',
        menu:'M3 5h18M3 12h18M3 19h18',
        book:'M12 6Q8 3 2 4v15q6-1 10 2 4-3 10-2V4q-6-1-10 2v15',
        bookmark:'M5 3h14v18l-7-5-7 5z',
        lines:'M3 4h18M8 9h12M8 15h12M3 20h18',
        grid:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        arrow:'M4 12h16M13 5l7 7-7 7',
        close:'M5 5l14 14M19 5L5 19'
    };
    function icon(key,src) {
        if (key === 'custom' && src) {
            const img = document.createElement('img');
            img.alt = '';
            img.src = src;
            return img;
        }
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns,'svg');
        if (key === 'arrow') svg.dataset.arrow = '';
        svg.setAttribute('viewBox','0 0 24 24');
        svg.setAttribute('aria-hidden','true');
        const path = document.createElementNS(ns,'path');
        path.setAttribute('d',paths[key] || paths.list);
        path.setAttribute('fill','none');
        path.setAttribute('stroke','currentColor');
        path.setAttribute('stroke-width','2');
        path.setAttribute('stroke-linecap','round');
        path.setAttribute('stroke-linejoin','round');
        svg.append(path);
        return svg;
    }

    // Fill in button settings for saved styles from the original designer.
    function resolve(values) {
        const s = {...preset(values.preset,values.scheme), ...values};
        if (!values.button_layout) {
            if (s.preset === 'gradient') {
                const mid = s.scheme==='dark' ? '#26233d' : '#f7f6ff';
                if (values.bg_color && !values.bg_color.startsWith('linear-gradient')) {
                    s.bg_color = 'linear-gradient(135deg,'+values.bg_color+','+mid+','+s.highlight+')';
                }
                if (values.border_color && !values.border_color.startsWith('linear-gradient')) {
                    s.border_color = 'linear-gradient(45deg,'+values.border_color+',#8072fa,#ed77af)';
                }
            }
            s.button_bg = s.bg_color;
            s.button_border = s.border_color;
            s.button_ink = s.button_text = s.heading;
        }
        return s;
    }

    const widths = new ResizeObserver(entries => {
        for (const {target} of entries) {
            if (target.offsetWidth) target.parentElement.style.setProperty('--wln-room',(target.offsetWidth+8)+'px');
        }
    });
    function release(nav) {
        const button = nav.querySelector('.c0dx-wln-nav__toggle');
        if (button) widths.unobserve(button);
    }
    function launcher(button,s,label) {
        const text = s.button_label.trim() || label;
        button.setAttribute('aria-label',s.button_layout==='icon' ? label : text);
        button.dataset.layout = s.button_layout;
        button.dataset.direction = s.button_direction;
        button.replaceChildren();
        const symbol = document.createElement('span');
        symbol.className = 'wln-symbol';
        symbol.append(icon(s.button_icon,s.button_src),icon('close'));
        const caption = document.createElement('span');
        caption.className = 'wln-button-caption';
        caption.textContent = text;
        button.append(symbol,caption);
        widths.observe(button);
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
        const s = resolve(values);
        const i = keys.indexOf(skin);
        const marker = s.marker === 'auto' ? (['classic','minimal','timeline'].includes(skin) ? 'none' : 'decimal') : s.marker;
        const variable = (key, value) => nav.style.setProperty('--wln-' + key, value);
        nav.dataset.skin = skin;
        nav.dataset.scheme = s.scheme;
        nav.dataset.marker = marker;
        for (const [key, value] of Object.entries(s)) {
            if (typeof value === 'number') variable(key, value + 'px');
            if (typeof value === 'string' && (value.startsWith('#') || value.startsWith('linear-gradient('))) {
                variable(key, value);
            }
        }
        for (const k of ['border_color','button_border','highlight']) {
            const paint = s[k];
            variable(k+'-fill',paint.startsWith('#') ? 'linear-gradient('+paint+','+paint+')' : paint);
        }
        variable('ring',s.highlight.match(/#[a-f0-9]{6,8}/i)[0]);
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
        if (mode === 'drawer' || mode === 'floating') {
            const pos = placement || {side:'right', offset:16, position:100};
            nav.dataset.overlay = mode;
            nav.dataset.side = pos.side;
            variable('offset', pos.offset + 'px');
            variable('position', pos.position + '%');
            launcher(toggle,s,title.textContent);
            toggle.addEventListener('click', () => {
                const open = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', String(open));
            });
        }
    }

    window.c0dxWlnDesign = {names, keys, preset, resolve, decorate, release, icon, icons:Object.keys(paths).filter(k=>k!=='close')};
})();
