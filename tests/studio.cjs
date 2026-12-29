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
const scripts = ['design','studio','admin'].map(file => '<script src="file://' + assets + 'js/' + file + '.js"></script>').join('');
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
        scrollTo(0,0);
        document.body.dataset.result='pass';
    } catch (e) { document.body.dataset.error=e.message; }
}
for (const [view,size] of [['desktop','1500,1100'],['mobile','390,900'],['gallery','1480,1000'],['dark','1480,1000']]) {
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
