'use strict';
const fs = require('node:fs');
const {spawnSync} = require('node:child_process');
const path = require('node:path');
const assert = require('node:assert/strict');
const {markup,labels,plugin,wp} = JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
const temp = process.env.RUNNER_TEMP;
const screens = path.join(temp,'designer-screens');
fs.mkdirSync(screens,{recursive:true});
const assets = plugin + 'assets/';
const link = file => '<link rel="stylesheet" href="file://' + file + '.css">';
const scripts = ['design','palette','studio','admin'].map(file => '<script src="file://' + assets + 'js/' + file + '.js"></script>').join('');
const doc = '<!doctype html><meta charset="utf-8">' +
    ['wp-includes/css/dashicons','wp-includes/css/buttons','wp-admin/css/common','wp-admin/css/forms'].map(file => link(wp + file)).join('') +
    ['design','studio','admin'].map(file => link(assets+'css/'+file)).join('') +
    '<style>body{padding:0 12px}#wpbody-content{float:none}</style><body class="wp-admin wp-core-ui"><div id="wpbody-content">' + markup + '</div>' +
    '<script>window.c0dxWlnStudio=' + JSON.stringify(labels) + ';window.c0dxWlnAdmin={};window.confirm=()=>true;</script>' + scripts;
async function exercise(view) {
    const check = (v,m) => {if(!v) throw Error(m);};
    const q = sel => document.querySelector(sel);
    const action = key => q('[data-action="'+key+'"]').click();
    const field = key => q('#c0dx-wln-'+key);
    const saved = () => JSON.parse(field('design-data').value);
    const set = (node,value) => {
        node.value = value;
        for (const type of ['input','change']) node.dispatchEvent(new Event(type,{bubbles:true}));
    };
    try {
        check(!field('appearance').hidden && !field('design-data').value,'legacy draft preserved');
        check(document.querySelectorAll('.wln-choice').length===8,'eight styles');
        check(document.documentElement.scrollWidth <= innerWidth,'initial page overflow');
        const title = field('nav_title').value;
        for (const scheme of ['dark','light']) {
            action(scheme);
            for (let i=0;i<8;i++) {
                document.querySelectorAll('.wln-choice')[i].click();
                const style = saved().style;
                check(style.preset===window.c0dxWlnDesign.keys[i] && style.scheme===scheme,'apply preset');
                check(q('.wln-paper [data-skin]').dataset.skin===style.preset,'preview style');
                check(field('nav_title').value===title,'title retained');
            }
        }
        set(field('desktop_display'),'drawer');
        set(q('#wln-style-desktopPosition'),'50');
        set(q('#wln-style-desktopSide'),'left');
        check(saved().desktop.position===50 && saved().desktop.side==='left','drawer placement');
        q('.wln-paper .c0dx-wln-nav__toggle').click();
        check(q('.wln-paper [data-overlay]').classList.contains('is-open'),'preview overlay open');
        set(field('mobile_display'),'floating');
        q('[data-device="mobile"].wln-placement [data-action="tr"]').click();
        check(saved().mobile.position===0 && saved().mobile.side==='right' && saved().desktop.position===50,'independent placement');
        const setStyle = (key,value) => set(q('#wln-style-'+key),value);
        const box = q('#wln-style-shadow');
        const rect = box.getBoundingClientRect();
        box.click();
        const moved = box.getBoundingClientRect();
        check(moved.left===rect.left && moved.top===rect.top && rect.width>0,'reset moves checkbox');
        box.click();
        check(!q('input[type=color]'),'no native color dialogs');
        const bg = field('bg_color');
        const row = bg.closest('.wln-color-row');
        row.closest('details').open = true;
        row.querySelector('.wln-swatch').click();
        row.querySelector('.wln-paint-mode button').click();
        set(bg,'rgba(12, 34, 56, 0.5)');
        check(saved().style.bg_color==='#0c223880','RGBA to hex with alpha');
        set(bg,'#3698');
        check(saved().style.bg_color==='#33669988','short hex with alpha');
        set(bg,'rgba(999,0,1,1)');
        check(!bg.validity.valid,'invalid color');
        set(bg,'#f3edff');
        row.querySelector('.wln-paint-mode button:last-child').click();
        row.querySelector('.wln-stops button:nth-child(2)').click();
        set(bg,'#c9eeff');
        set(row.querySelector('input[type=number]'),'75');
        check(saved().style.bg_color==='linear-gradient(75deg,#f3edff,#c9eeff)','gradient stops and angle');
        check(!field('text_color').closest('.wln-color-row').querySelector('.wln-paint-mode'),'solid text');
        check(document.documentElement.scrollWidth <= innerWidth,'color editor overflow');
        row.closest('details').open = false;
        const launch = q('#wln-style-button_layout').closest('details');
        launch.open = true;
        const centered = () => {
            const trigger = q('.wln-paper .c0dx-wln-nav__toggle');
            const glyph = [...trigger.querySelectorAll('svg')].find(el=>el.getBoundingClientRect().width);
            const a = trigger.getBoundingClientRect(), b = glyph.getBoundingClientRect();
            check(Math.abs(a.x+a.width/2-b.x-b.width/2)<1 && Math.abs(a.y+a.height/2-b.y-b.height/2)<1,'centered SVG');
        };
        centered();
        q('.wln-paper .c0dx-wln-nav__toggle').click();
        centered();
        // Emulate the WordPress selection event. The server-side test uses a real attachment.
        const upload = q('[data-action=upload]');
        const realWP = window.wp;
        const item = {id:123,mime:'image/png',url:'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='};
        window.wp = {media:()=>({
            on(name,callback) { this.callback=callback; },
            open() { this.callback(); },
            state:()=>({get:()=>({first:()=>({toJSON:()=>item})})})
        })};
        upload.disabled=false;
        upload.click();
        check(saved().style.button_media===123 && saved().style.button_icon==='custom' &&
            q('.wln-paper .wln-symbol img').src===item.url && !field('design-data').value.includes('data:image/'),'custom image by ID');
        window.wp=realWP;
        upload.disabled=true;
        setStyle('button_layout','both');
        setStyle('button_direction','vertical');
        setStyle('button_label','Разделы');
        q('[data-symbol="book"]').click();
        check(q('.wln-paper .wln-button-caption').textContent==='Разделы','label');
        check(document.documentElement.scrollWidth <= innerWidth,'launcher overflow');
        launch.open = false;
        action('saveStyle');
        set(q('#wln-style-styleName'),'My style');
        action('save');
        check(saved().library[0].name==='My style','library add');
        action('rename');
        set(q('#wln-style-styleName'),'Updated');
        action('save');
        set(q('#wln-style-marker'),'roman');
        action('update');
        action('reset');
        action('apply');
        check(saved().library[0].name==='Updated' && saved().style.marker==='roman','library rename, edit and reuse');
        check(saved().style.button_icon==='book' && saved().style.button_label==='Разделы'
            && saved().style.bg_color==='linear-gradient(75deg,#f3edff,#c9eeff)','reapply style with button and gradient');
        action('remove');
        check(!saved().library.length && saved().desktop.position===50,'delete and retain position');
        set(field('desktop_display'),'before');
        action('desktop');
        document.querySelectorAll('.wln-choice')[2].click();
        check(!q('.c0dx-wln-savebar .button-primary').disabled,'dirty state');
        check(document.documentElement.scrollWidth<=innerWidth,'designer overflow');
        field('load_css').checked=true;
        field('enable_levels').checked=true;
        set(field('nav_title'),window.c0dxWlnStudio.content);
        check(q('#wln-style-collapse').checked && saved().style.collapse,'Soft collapsible by default');
        // Echo the combined request and check the admin form reconciles its saved state.
        let posted;
        window.fetch = async (url,options) => {
            posted = JSON.parse(options.body.get('settings'));
            return {ok:true,json:async()=>({success:true,data:posted})};
        };
        field('settings').requestSubmit();
        await new Promise(resolve=>setTimeout(resolve,10));
        check(posted && JSON.parse(posted.design).style.preset==='soft' && posted.nav_title===window.c0dxWlnStudio.content,'combined AJAX body');
        check(q('.c0dx-wln-savebar .button-primary').disabled && !field('settings').inert,'saved and unlocked');
        if (view==='gallery' || view==='dark') {
            if(view==='dark') action('dark');
            const root = field('designer');
            root.replaceChildren(field('gallery'));
            document.body.replaceChildren(root);
            document.body.style.padding='12px';
        }
        if (view==='button' || view==='palette') {
            document.querySelectorAll('#c0dx-wln-designer details').forEach(section=>{section.open=false;});
            document.querySelectorAll('.wln-choice')[6].click();
            set(field('desktop_display'),'drawer');
            setStyle('button_layout','both');
            setStyle('button_direction','vertical');
            setStyle('button_label','Разделы');
            q('[data-symbol="book"]').click();
            setStyle('button_bg','#fff7f5');
            launch.open=true;
            const trigger=q('.wln-paper .c0dx-wln-nav__toggle');
            if ((trigger.getAttribute('aria-expanded')==='true') !== (view==='palette')) trigger.click();
            if(view==='palette'){
                launch.open=false;
                row.closest('details').open=true;
                row.querySelector('.wln-paint-mode button:last-child').click();
                row.querySelector('.wln-stops button:nth-child(2)').click();
                set(bg,'rgba(247, 211, 199, 0.85)');
                set(row.querySelector('input[type=number]'),'135');
            }
            await new Promise(resolve=>setTimeout(resolve,300));
            // Capture the active section at the top of the viewport, keeping the live sidebar.
            const active = view==='button' ? launch : row.closest('details');
            const designer = field('designer');
            const studio = q('.c0dx-wln-studio');
            active.parentElement.replaceChildren(active);
            designer.replaceChildren(studio);
            document.body.replaceChildren(designer);
            document.body.classList.add('c0dx-wln-admin');
            scrollTo(0,0);
        } else scrollTo(0,0);

        document.body.dataset.result='pass';
    } catch (e) { document.body.dataset.error=e.message; }
}
for (const [view,size] of [['desktop','1500,1100'],['mobile','390,900'],['gallery','1480,1000'],['dark','1480,1000'],['button','1500,1100'],['palette','1500,1100']]) {
    const file = path.join(temp,view+'.html');
    fs.writeFileSync(file,doc+'<script>('+exercise+')("'+view+'");</script>');
    const result = spawnSync('google-chrome',['--headless','--no-sandbox','--disable-gpu','--disable-dev-shm-usage',
        '--window-size='+size,'--screenshot='+path.join(screens,view+'.png'),'--dump-dom','--virtual-time-budget=2000',
        'file://'+file],{encoding:'utf8',timeout:30000,maxBuffer:5000000});
    fs.unlinkSync(file);
    assert.equal(result.status,0,result.stderr);
    assert.ok(/<body [^>]*data-result="pass"/.test(result.stdout),view+': '+(result.stdout.match(/data-error="[^"]*"/)?.[0] || 'script error'));
    console.log('OK designer '+view);
}
