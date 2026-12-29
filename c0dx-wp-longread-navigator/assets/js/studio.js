(function () {
    'use strict';
    const panel = document.getElementById('c0dx-wln-appearance');
    const t = window.c0dxWlnStudio;
    const design = window.c0dxWlnDesign;
    if (!panel || !t || !design) return;

    const field = key => document.getElementById('c0dx-wln-' + key);
    const form = field('settings');
    const hidden = field('design-data');
    const fields = {};
    const initial = () => ({side:'right', offset:16, position:100});
    const draft = hidden.value ? JSON.parse(hidden.value) : {
        library:[], desktop:initial(), mobile:initial(), style:design.preset('classic')
    };
    const shared = ['bg_color','text_color','muted_color','active_color','border_color',
        'width','padding','radius','font_size'];
    let device = 'desktop';
    let selected = 4;
    let galleryScheme = draft.style.scheme;
    let editingName = false;

    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined) node.textContent = text;
        return node;
    }
    const root = el('div');
    root.id = 'c0dx-wln-designer';
    const line = () => el('div','c0dx-wln-line');
    function button(action, label, cls = 'button') {
        const b = el('button', cls, label);
        b.type = 'button';
        b.dataset.action = action;
        return b;
    }
    function select(keys, labels = keys.map(k => t[k])) {
        const node = el('select');
        keys.forEach((key, index) => node.add(new Option(labels[index], key)));
        return node;
    }
    function group(label, open = false) {
        const details = el('details');
        details.open = open;
        details.append(el('summary', '', label));
        controls.append(details);
        return details;
    }
    function row(parent, key, input, label = t[key]) {
        const holder = el('div','c0dx-wln-setting');
        input.id = 'wln-style-' + key;
        const caption = el('label','',label);
        caption.htmlFor = input.id;
        holder.append(caption, input);
        parent.append(holder);
        return holder;
    }
    function control(type, min, max) {
        const input = el('input');
        input.type = type;
        if (min !== undefined) Object.assign(input,{min,max,step:1});
        return input;
    }

    // Adapt the Ask AI designer shell, retaining the native Settings API fields.
    const scope = el('article','c0dx-wln-scope');
    const heading = line();
    heading.append(el('h2','',t.common),button('reset', t.reset),button('gallery', t.gallery + ' ↓','button button-primary'));
    scope.append(heading,el('p','description',t.about));
    const library = el('article','c0dx-wln-library');
    const libraryBar = line();
    const saved = el('select');
    saved.setAttribute('aria-label', t.mine);
    const notice = el('p','description');
    notice.setAttribute('role','status');
    libraryBar.append(el('strong','',t.mine),saved,...['apply','update','rename','remove','saveStyle'].map(k=>button(k,t[k])));
    library.append(libraryBar,notice);
    const dialog = el('dialog');
    const nameInput = control('text');
    nameInput.maxLength = 60;
    nameInput.autocomplete = 'off';
    dialog.setAttribute('aria-label',t.styleName);
    row(dialog,'styleName',nameInput);
    const dialogBar = line();
    dialogBar.append(button('cancel',t.cancel),button('save',t.save,'button button-primary'));
    dialog.append(dialogBar);
    const studio = el('div','c0dx-wln-studio');
    const controls = el('div');
    const preview = el('aside');
    const article = el('article');
    const toolbar = line();
    toolbar.append(el('strong','',t.preview),...['desktop','mobile','page','scroll'].map(k=>button(k,t[k])));
    const stage = el('div','wln-stage');
    const paper = el('div','wln-paper');
    const sampleNote = el('p','description');
    const cssNote = el('p','description');
    stage.append(paper);
    article.append(toolbar,stage,sampleNote,cssNote);
    preview.append(article);
    studio.append(controls, preview);
    const gallery = el('article');
    gallery.id = 'c0dx-wln-gallery';
    const galleryTop = line();
    galleryTop.append(el('h2','',t.gallery),button('light',t.light),button('dark',t.dark),button('back',t.back + ' ↑'));
    const cards = el('div','wln-cards');
    gallery.append(galleryTop,cards);
    root.append(scope,library,dialog,studio,gallery);
    panel.prepend(root);

    const main = group(t.styleGroup, true);
    function setting(parent, key, input, label) {
        fields[key] = input;
        const holder = row(parent,key,input,label);
        input.dataset.styleKey = key;
        return holder;
    }
    setting(main,'preset',select(design.keys,design.names));
    setting(main,'scheme',select(['light','dark']));
    setting(main,'marker',select(['auto','none','decimal','plain','roman','dot','square','dash','arrow']));
    for (const key of ['collapse','frame','shadow']) setting(main,key,control('checkbox'));

    function positioning(context) {
        const mode = field(context + '_display');
        const options = el('div','wln-placement');
        options.dataset.device = context;
        mode.closest('.c0dx-wln-field').after(options);
        const quick = line();
        quick.append(el('span','',t.corners));
        ['tl','tr','bl','br'].forEach((key,index) => {
            const b = button(key,['↖','↗','↙','↘'][index]);
            b.title = t[key];
            b.setAttribute('aria-label',t[key]);
            quick.append(b);
        });
        options.append(quick);
        const side = select(['left','right']);
        const offset = control('number',0,96);
        const position = control('range',0,100);
        row(options,context+'Side',side,t.side);
        const distance = row(options,context+'Offset',offset,t.offset + ' (px)');
        const slider = row(options,context+'Position',position,t.position);
        const percent = el('span');
        slider.append(percent);
        const pos = draft[context];
        function update() {
            options.hidden = !['drawer','floating'].includes(mode.value);
            distance.hidden = mode.value === 'drawer';
            quick.hidden = mode.value === 'drawer';
            side.value = pos.side;
            offset.value = pos.offset;
            position.value = pos.position;
            percent.textContent = pos.position + '%';
        }
        quick.addEventListener('click', event => {
            const action = event.target.dataset.action;
            if (!action) return;
            pos.side = action[1] === 'l' ? 'left' : 'right';
            pos.position = action[0] === 't' ? 0 : 100;
            device = context;
            update();
            commit();
        });
        options.addEventListener('input', () => {
            device = context;
            pos.side = side.value;
            pos.position = Number(position.value);
            if (offset.value && offset.validity.valid) pos.offset = Number(offset.value);
            percent.textContent = pos.position + '%';
            commit();
        });
        mode.addEventListener('change', () => {
            device = context;
            update();
            if (!options.hidden) commit();
            else render();
        });
        update();
    }
    const grid = panel.querySelector('.c0dx-wln-grid');
    const sections = [...grid.querySelectorAll('section')];
    const groups = sections.map((card, index) => {
        const title = card.querySelector('h2');
        const block = group(title.textContent, index === 0);
        title.remove();
        block.append(...card.childNodes);
        return block;
    });
    grid.remove();
    positioning('desktop');
    positioning('mobile');
    const dimensions = groups[2];
    const colors = groups[3];
    for (const key of shared) {
        fields[key] = field(key);
        fields[key].dataset.styleKey = key;
    }
    setting(dimensions,'indent',control('number',0,40), t.indent + ' (px)');
    setting(dimensions,'gap',control('number',0,30), t.gap + ' (px)');
    for (const key of ['heading','highlight','hover','bar','underline']) {
        setting(colors,key,control('color'));
    }
    const launch = group(t.launch);
    groups[0].after(launch);
    const images = t.images || {};
    const layouts = ['icon','text','both'];
    setting(launch,'button_layout',select(layouts));
    const labelInput = control('text');
    labelInput.maxLength = 40;
    labelInput.placeholder = t.fromPanel;
    setting(launch,'button_label',labelInput);
    setting(launch,'button_direction',select(['horizontal','vertical']));
    const iconChoice = control('hidden');
    const iconRow = setting(launch,'button_icon',iconChoice);
    const symbols = el('div','wln-symbols');
    symbols.setAttribute('role','group');
    symbols.setAttribute('aria-label',t.button_icon);
    iconRow.append(symbols);
    const media = control('hidden');
    media.value = 0;
    fields.button_media = media;
    iconRow.append(media);
    function chooseIcon(key,id = 0) {
        iconChoice.value = key;
        media.value = id;
        commit();
    }
    design.icons.forEach(key=>{
        const b = button('symbol','','button');
        b.dataset.symbol = key;
        b.title = t['icon_'+key];
        b.setAttribute('aria-label',b.title);
        b.append(design.icon(key));
        b.onclick = () => chooseIcon(key);
        symbols.append(b);
    });
    const upload = button('upload',t.upload);
    const missing = el('p','description',t.missingImage);
    iconRow.append(upload,missing);
    upload.disabled = !window.wp || !window.wp.media;
    upload.onclick = () => {
        const picker = window.wp.media({title:t.upload,button:{text:t.useImage},multiple:false,
            library:{type:['image/png','image/jpeg','image/webp','image/avif','image/gif']}});
        picker.on('select', () => {
            const item = picker.state().get('selection').first().toJSON();
            if (!['image/png','image/jpeg','image/webp','image/avif','image/gif'].includes(item.mime)) {
                window.alert(t.missingImage);
                return;
            }
            images[item.id] = item.sizes?.medium?.url || item.url;
            chooseIcon('custom',Number(item.id));
        });
        picker.open();
    };
    for (const [key,min,max] of [['button_size',32,96],['button_symbol',12,40],['button_font',10,24],
        ['button_padding',0,24],['button_radius',0,48],['button_stroke',0,6]]) {
        setting(launch,key,control('number',min,max),t[key]+' (px)');
    }
    for (const key of ['button_bg','button_ink','button_text','button_border']) setting(launch,key,control('color'));
    const palettes = {};
    for (const [key,input] of Object.entries(fields)) {
        if (input.type==='color') palettes[key] = window.c0dxWlnPalette.editor(input,key,t,commit);
    }

    function showLauncher(values) {
        const visible = k => ['drawer','floating'].includes(field(k+'_display').value);
        launch.hidden = !visible('desktop') && !visible('mobile');
        const icon = values.button_layout !== 'text';
        const text = values.button_layout !== 'icon';
        for (const [key,show] of Object.entries({
            button_direction:text, button_font:text, button_label:text, button_text:text,
            button_icon:icon, button_symbol:icon, button_ink:icon, button_border:values.button_stroke>0
        })) fields[key].parentElement.hidden = !show;
        for (const b of symbols.children) b.setAttribute('aria-pressed',String(b.dataset.symbol===values.button_icon));
        const src = images[values.button_media];
        missing.hidden = values.button_icon!=='custom' || !!src;
        upload.replaceChildren();
        if (values.button_icon==='custom' && src) upload.append(design.icon('custom',src));
        upload.append(document.createTextNode(t.upload));
    }
    launch.addEventListener('toggle',()=>{
        if (launch.open && !launch.hidden && !['drawer','floating'].includes(field(device+'_display').value)) {
            device = device==='mobile' ? 'desktop' : 'mobile';
            render();
        }
    });

    for (const [key,input] of Object.entries(fields)) {
        if (key === 'preset' || key === 'scheme' || key === 'button_media') continue;
        const holder = input.closest('.c0dx-wln-field,.c0dx-wln-setting');
        const reset = button('fieldReset',t.fieldReset,'button-link');
        reset.setAttribute('aria-label',t.fieldReset + ' — ' + holder.querySelector('label').textContent);
        reset.addEventListener('click', () => {
            if (key === 'button_icon') media.value = 0;
            write(input,defaults()[key]);
            commit();
        });
        if (input.type==='checkbox') holder.classList.add('wln-check-row');
        holder.append(reset);
    }

    const read = input => palettes[input.dataset.styleKey] ? palettes[input.dataset.styleKey].get() :
        input===media ? Number(input.value) : input===labelInput ? input.value.trim().replace(/\s+/g,' ') :
        input.type === 'checkbox' ? input.checked :
        input.type === 'number' ? Number(input.value) : input.value;
    function write(input,value) {
        if (palettes[input.dataset.styleKey]) palettes[input.dataset.styleKey].set(value);
        else if (input.type === 'checkbox') input.checked = value;
        else input.value = value;
    }
    const defaults = () => design.preset(fields.preset.value, fields.scheme.value);
    const style = () => Object.fromEntries(Object.entries(fields).map(([key,input]) =>
        [key, input.validity.valid && input.value !== '' ? read(input) : defaults()[key]]));
    function reflect(raw) {
        const values = design.resolve(raw);
        for (const [key,input] of Object.entries(fields)) write(input,values[key]);
        galleryScheme = values.scheme;
        drawGallery();
    }
    function commit() {
        draft.style = style();
        hidden.value = JSON.stringify(draft);
        hidden.dispatchEvent(new Event('input',{bubbles:true}));
        render();
    }
    function apply(values) {
        reflect(values);
        commit();
    }
    function libraryList(index = 0) {
        saved.replaceChildren();
        draft.library.forEach((entry,i) => saved.add(new Option(entry.name,String(i))));
        saved.disabled = !draft.library.length;
        if (saved.disabled) saved.add(new Option(t.empty,''));
        saved.selectedIndex = Math.max(0, Math.min(index,saved.options.length - 1));
        for (const b of libraryBar.querySelectorAll('button')) b.hidden = saved.disabled && b.dataset.action !== 'saveStyle';
    }
    function changedLibrary(index) {
        libraryList(index);
        notice.textContent = t.pending;
        commit();
    }
    function saveName() {
        const name = nameInput.value.trim();
        const index = editingName ? saved.selectedIndex : draft.library.length;
        if (!name || /[<>]|%[0-9a-f]{2}|\s{2}/i.test(name) ||
            draft.library.some((entry,i) => i !== index && entry.name.toLowerCase() === name.toLowerCase())) {
            nameInput.setCustomValidity(t.invalid);
            nameInput.reportValidity();
            return;
        }
        if (editingName) draft.library[index].name = name;
        else draft.library.push({name,style:style()});
        dialog.close();
        changedLibrary(index);
    }
    nameInput.addEventListener('input', () => nameInput.setCustomValidity(''));
    nameInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') { event.preventDefault(); saveName(); }
    });
    dialog.addEventListener('close', () => nameInput.setCustomValidity(''));

    const points = Array.from({length:8},(_,index) => ({
        title:t['section'+index],level:index >= 3 && index <= 5 ? 2 : 1
    }));
    function sample(values,mode = '',thumbnail = false) {
        const nav = el('div','c0dx-wln-nav');
        nav.dataset.c0dxWlnMode = mode;
        const toggle = button('toggle','','c0dx-wln-nav__toggle');
        toggle.setAttribute('aria-expanded','false');
        const inner = el('div','c0dx-wln-nav__inner');
        const title = thumbnail ? t.content : field('nav_title').value.trim() || t.content;
        const list = el('ol','c0dx-wln-nav__list');
        points.forEach(({title},i) => {
            const item = el('li','c0dx-wln-nav__item');
            const limit = Number(field('max_title_length').value);
            const shorten = !thumbnail && field('truncate_items').checked && limit && title.length > limit;
            const label = el(thumbnail ? 'span' : 'a','c0dx-wln-nav__link',shorten ? title.slice(0,limit-1) + '…' : title);
            if (!thumbnail) {
                label.href = '#section-' + i;
                label.addEventListener('click', event => {
                    event.preventDefault();
                    choose(i);
                    if (device === 'desktop' || field('close_mobile_click').checked) {
                        if (mode === 'drawer' || mode === 'floating') toggle.click();
                        if (mode === 'dropdown') inner.querySelector('button').click();
                    }
                });
            }
            item.classList.toggle('is-active', i === (thumbnail ? 4 : selected));
            item.append(label);
            list.append(item);
        });
        inner.append(el('div','c0dx-wln-nav__title',title),list);
        nav.append(toggle,inner);
        design.decorate(nav,{...values,button_src:images[values.button_media]},points,draft[device]);
        return nav;
    }

    // Scale thumbnails only. The live preview always uses the configured CSS size.
    const resize = new ResizeObserver(entries => {
        for (const {target,contentRect} of entries) {
            if (contentRect.width > 0) {
                const zoom = Math.min(1,contentRect.width/316);
                target.firstChild.style.transform = 'scale(' + zoom + ')';
                target.style.height = Math.ceil(target.firstChild.offsetHeight * zoom) + 'px';
            }
        }
    });
    function drawGallery() {
        resize.disconnect();
        cards.replaceChildren();
        gallery.dataset.scheme = galleryScheme;
        for (const b of galleryTop.querySelectorAll('button:not([data-action=back])')) {
            b.setAttribute('aria-pressed',String(b.dataset.action === galleryScheme));
        }
        design.keys.forEach((key,i) => {
            const tile = el('div','wln-tile');
            const miniature = el('div','wln-mini');
            const nav = sample(design.preset(key,galleryScheme),'',true);
            nav.inert = true;
            miniature.setAttribute('aria-hidden','true');
            miniature.append(nav);
            const selectStyle = button('choose',design.names[i],'wln-choice');
            selectStyle.append(el('span','',String(i+1).padStart(2,'0')));
            selectStyle.setAttribute('aria-pressed',String(fields.preset.value === key && fields.scheme.value === galleryScheme && !!hidden.value));
            selectStyle.addEventListener('click', () => {
                apply(design.preset(key,galleryScheme));
                showEditor();
            });
            tile.append(miniature,selectStyle);
            cards.append(tile);
            resize.observe(miniature);
        });
    }
    const reader = el('div','wln-reader');
    const body = el('div','wln-copy');
    for (const point of points) {
        const section = el('div','',point.title);
        section.append(el('div'));
        body.append(section);
    }
    reader.append(body);
    function choose(i) {
        selected = i;
        reader.scrollTop = body.children[i].offsetTop - body.offsetTop;
        highlight();
    }
    function highlight() {
        paper.querySelectorAll('.c0dx-wln-nav__item').forEach((item,i) => {
            item.classList.toggle('is-active',i === selected);
        });
    }
    reader.addEventListener('scroll', () => {
        const next = [...body.children].filter(s => s.offsetTop - body.offsetTop <= reader.scrollTop + 8).length - 1;
        if (next >= 0 && next !== selected) { selected = next; highlight(); }
    });
    const measure = new ResizeObserver(entries => {
        for (const {target} of entries) {
            paper.style.setProperty('--sample-height',(target.offsetHeight + 20) + 'px');
        }
    });
    function render() {
        const values = style();
        const key = values.preset;
        const mode = field(device + '_display').value;
        const conditional = {
            underline:key === 'minimal', bar:['accent','timeline'].includes(key),
            highlight:['soft','outline','accent'].includes(key)
        };
        fields.bar.previousElementSibling.textContent = key === 'timeline' ? t.node : t.bar;
        showLauncher(values);
        for (const [k,visible] of Object.entries(conditional)) fields[k].parentElement.hidden = !visible;
        const base = defaults();
        for (const [k,input] of Object.entries(fields)) {
            if (k==='button_media') continue;
            const reset = input.closest('.c0dx-wln-field,.c0dx-wln-setting').querySelector('[data-action=fieldReset]');
            if (reset && input.type==='checkbox') {
                reset.style.visibility = values[k]===base[k] ? 'hidden' : 'visible';
            } else if (reset) reset.hidden = values[k]===base[k];
        }
        for (const b of toolbar.querySelectorAll('button')) {
            const action = b.dataset.action;
            if (action !== 'scroll') b.setAttribute('aria-pressed',String(action === 'page' ? stage.classList.contains('night') : action === device));
        }
        paper.dataset.device = device;
        paper.dataset.mode = mode;
        paper.style.setProperty('--sample-width',values.width+'px');
        const old = paper.querySelector('.c0dx-wln-nav');
        const open = old && old.classList.contains('is-open');
        measure.disconnect();
        if (old) { design.release(old); old.remove(); }
        if (!reader.parentNode) paper.append(reader);
        if (mode !== 'disabled') {
            const nav = sample(values,mode);
            paper.append(nav);
            if (!nav.dataset.overlay) measure.observe(nav);
            if (open && nav.dataset.overlay) nav.querySelector('.c0dx-wln-nav__toggle').click();
        }
        sampleNote.textContent = mode === 'disabled' ? t.disabled : field('enable_levels').checked ? '' : t.sample;
        cssNote.textContent = !field('load_css').checked ? t.noCSS : !hidden.value ? t.legacy : '';
        choose(selected);
        cards.querySelectorAll('.wln-choice').forEach((b,i) => {
            b.setAttribute('aria-pressed',String(key === design.keys[i] && values.scheme === galleryScheme && !!hidden.value));
        });
    }
    function showEditor() {
        fields.preset.focus({preventScroll:true});
        root.scrollIntoView({block:'start'});
    }
    root.addEventListener('click', event => {
        const action = event.target.dataset.action;
        const index = saved.selectedIndex;
        const entry = draft.library[index];
        switch (action) {
            case 'gallery':
                galleryTop.querySelector('button').focus({preventScroll:true});
                gallery.scrollIntoView({block:'start'});
                break;
            case 'back': showEditor(); break;
            case 'light': case 'dark': galleryScheme = action; drawGallery(); break;
            case 'apply': apply(entry.style); break;
            case 'reset': apply(design.preset('classic')); break;
            case 'update':
                if (window.confirm(t.replace)) { entry.style = style(); changedLibrary(index); }
                break;
            case 'remove':
                if (window.confirm(t.confirm)) { draft.library.splice(index,1); changedLibrary(index); }
                break;
            case 'saveStyle': case 'rename':
                editingName = action === 'rename';
                if (!editingName && draft.library.length >= 50) { notice.textContent = t.limit; return; }
                nameInput.value = editingName ? entry.name : '';
                dialog.showModal();
                nameInput.focus();
                break;
            case 'cancel': dialog.close(); break;
            case 'save': saveName(); break;
            case 'page': stage.classList.toggle('night'); render(); break;
            case 'desktop': case 'mobile': device = action; render(); break;
            case 'scroll': choose((selected+1)%points.length); break;
        }
    });
    root.addEventListener('input', event => {
        const key = event.target.dataset.styleKey;
        if (event.target===labelInput) {
            labelInput.setCustomValidity(/[<>]|%[0-9a-f]{2}/i.test(labelInput.value) ? t.plainText : '');
        }
        if (key === 'preset' || key === 'scheme') {
            const next = defaults();
            if (key === 'scheme') {
                const previous = design.preset(next.preset,draft.style.scheme);
                for (const [k,value] of Object.entries(style())) {
                    if (k !== 'scheme' && previous[k] !== value) next[k] = value;
                }
            }
            apply(next);
        } else if (key) commit();
        else if (event.target.name) render();
    });
    form.addEventListener('wln:saved', () => {
        notice.textContent = '';
        if (hidden.value) Object.assign(draft,JSON.parse(hidden.value));
        render();
    });
    form.addEventListener('wln:tab', () => { if (!panel.hidden) render(); });
    const first = {...draft.style};
    shared.forEach(key => {
        if (!hidden.value || first[key] === undefined || !palettes[key]) {
            first[key] = palettes[key] ? fields[key].value : read(fields[key]);
        }
    });
    if (!hidden.value) {
        first.button_bg = first.bg_color;
        first.button_border = first.border_color;
    }
    reflect(first);
    libraryList();
    render();
})();
