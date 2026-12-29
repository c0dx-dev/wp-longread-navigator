'use strict';
// Real DOM smoke tests; run Chromium headless, no runtime dependency in the plugin.
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const assert = require('node:assert/strict');
const root = path.join(__dirname, '..', 'c0dx-wp-longread-navigator');
const source = fs.readFileSync(path.join(root, 'assets/js/frontend.js'), 'utf8');
const chrome = process.env.CHROME_BIN || 'google-chrome';
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'wln-dom-'));
const start = '<template data-c0dx-wln-boundary="start"></template>';
const end = '<template data-c0dx-wln-boundary="end"></template>';
const nav = '<nav style="display:none" data-c0dx-wln-nav><ol data-c0dx-wln-list></ol></nav>';
function run(name, markup, checks, hash = '', width = 1280, config = {}) {
  const script = '<script>window.c0dxWlnConfig={scrollOffset:0,mobileScrollOffset:0,enableLevels:true,updateHashClick:true,updateHashScroll:true,highlightActive:true};Object.assign(window.c0dxWlnConfig,' + JSON.stringify(config) + ');var scrollCalls=[];window.scrollTo=function(arg){scrollCalls.push(arg);};</script>';
  const test = '<script>document.addEventListener("DOMContentLoaded",function(){try{const check=(condition,message)=>{if(!condition)throw Error(message);};' + checks + ';document.body.dataset.result="pass";}catch(e){document.body.dataset.result="fail";document.body.dataset.error=e.message;}});</script>';
  const filename = path.join(dir, name + '.html');
  fs.writeFileSync(filename, '<!doctype html><meta charset="utf-8"><body>' + markup + script + '<script>' + source + '</script>' + test);
  const result = spawnSync(chrome, ['--headless','--window-size='+width+',900', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage', '--no-first-run', '--dump-dom', '--virtual-time-budget=1000', 'file://' + filename + hash], { encoding: 'utf8', timeout: 30000 });
  assert.equal(result.status, 0, result.stderr || String(result.error));
  assert.ok(/<body data-result="pass"/.test(result.stdout), name + ': ' + (result.stdout.match(/data-error="[^"]*"/) || result.stdout.slice(0, 1000)));
  console.log('OK ' + name);
}
try {
  run('scoped mixed markup and anchors',
    '<h2 id="outside" class="c0dx-wln-point">Outside</h2><i id="c0dx-wln-repeat"></i>' + nav +
    '<main>' + start +
    '<h2 id="AbC" class="c0dx-wln-point" data-nav-title="Short">Long</h2>' +
    '<h2 class="c0dx-wln-point">Repeat</h2><div><h3 class="c0dx-wln-point" data-nav-level="3">Repeat</h3></div>' +
    '<h2 id="c0dx-wln-repeat-2" class="c0dx-wln-point">Reserved</h2>' +
    '<h2 id="AbC" class="c0dx-wln-point">Duplicate</h2>' +
    '<h2 id="outside" class="c0dx-wln-point">Collides outside</h2>' +
    '<h2 id="__proto__" class="c0dx-wln-point">Prototype</h2>' +
    '<h2 id="A%я" class="c0dx-wln-point">Encoded</h2><h2 class="c0dx-wln-point" data-nav-level="bad">Кириллица</h2>' +
    '<h2 class="not-c0dx-wln-point">Unmarked</h2>' + end +
    '<h2 class="c0dx-wln-point">After</h2></main>' + nav,
    `const lists=[...document.querySelectorAll('[data-c0dx-wln-list]')];
     const ids=lists.map(list=>[...list.children].map(li=>li.dataset.c0dxWlnTarget));
     const expected=['AbC','c0dx-wln-repeat-3','c0dx-wln-repeat-4','c0dx-wln-repeat-2','__proto__','A%я','c0dx-wln-kirillica'];
     check(ids.every(list=>JSON.stringify(list)===JSON.stringify(expected)),'same scoped list/order and globally unique generated IDs');
     check(lists[0].children[0].textContent==='Short','short title');
     check(lists[0].children[2].classList.contains('c0dx-wln-nav__item--level-3'),'nested level');
     check(lists[0].lastElementChild.classList.contains('c0dx-wln-nav__item--level-1'),'invalid level defaults to one');
     check(document.querySelectorAll('[id="AbC"]').length===2,'duplicate manual IDs unchanged');
     check(document.querySelector('main').lastElementChild.id==='','outside marker not mutated');
     check(location.hash==='#outside','unrelated initial hash untouched');
     const node=document.getElementById('A%я'); node.getBoundingClientRect=()=>({top:500});
     const link=lists[0].children[5].querySelector('a');
     check(link.hash==='#A%25%D1%8F','encoded URL');
     link.click();
     check(scrollCalls.length===1 && scrollCalls[0].top===500+window.pageYOffset,'zero offset preserved');
     check(decodeURIComponent(location.hash.slice(1))==='A%я','encoded click hash');
     check([...document.querySelectorAll('[data-c0dx-wln-nav]')].every(n=>n.style.display===''),'panels revealed');`,
    '#outside');
  run('missing boundaries fail closed', nav + '<h2 class="c0dx-wln-point">Outside</h2>',
    `check(document.querySelector('nav').style.display==='none','panel hidden');check(document.querySelector('h2').id==='','no global fallback');`);
  run('ambiguous boundaries fail closed', nav + start + '<h2 class="c0dx-wln-point">First</h2>' + end + start + '<h2 class="c0dx-wln-point">Second</h2>' + end,
    `check(document.querySelector('nav').style.display==='none','panel hidden');check([...document.querySelectorAll('h2')].every(n=>!n.id),'ambiguous content not mutated');`);
  run('empty article and malformed hash', nav + start + '<h2>Unmarked</h2>' + end,
    `check(document.querySelector('nav').style.display==='none','empty panel hidden');check(scrollCalls.length===0,'no scroll');`, '#%');
  const designer = fs.readFileSync(path.join(root,'assets/js/design.js'),'utf8');
  const css = ['frontend','design'].map(file => fs.readFileSync(path.join(root,'assets/css/'+file+'.css'),'utf8')).join('\n');
  for (const [mode,device,width] of [['floating','desktop',1440],['drawer','mobile',390],['dropdown','mobile',390]]) {
    const panel = '<nav data-c0dx-wln-nav data-c0dx-wln-context="'+device+'" data-c0dx-wln-mode="'+mode+
        '" class="c0dx-wln-nav c0dx-wln-nav--'+device+' c0dx-wln-nav--'+mode+'">'+
        '<button class="c0dx-wln-nav__toggle"></button><div class="c0dx-wln-nav__inner">'+
        '<div class="c0dx-wln-nav__title">Title</div><ol data-c0dx-wln-list class="c0dx-wln-nav__list"></ol></div></nav>';
    run('styled '+mode, '<style>'+css+'</style><script>'+designer+'</script>'+panel+start+
        '<h2 class="c0dx-wln-point">Start</h2><h3 class="c0dx-wln-point" data-nav-level="2">Next</h3>'+end,
        `const panel=document.querySelector('nav'), toggle=panel.querySelector('.c0dx-wln-nav__toggle'),
          title=panel.querySelector('.c0dx-wln-nav__title'), list=panel.querySelector('ol');
        check(panel.dataset.skin==='soft','designer active');
        check(list.lastChild.querySelector('.wln-mark').textContent==='1.1.','level number');
        if(panel.dataset.overlay) {
          check(toggle.offsetWidth===44 && toggle.getBoundingClientRect().left<30,'visible left trigger');
          toggle.click();
          check(panel.classList.contains('is-open') && toggle.getAttribute('aria-expanded')==='true','overlay opens once');
          document.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape'}));
          check(!panel.classList.contains('is-open'),'escape');
          toggle.click();
        } else {
          check(list.hidden && title.offsetWidth>0,'dropdown collapsed');
          title.click();
        }
        check(!list.hidden,'visible list');
        list.lastChild.querySelector('.wln-label').click();
        check(scrollCalls.length===1 && location.hash==='#c0dx-wln-next','nested click');
        check(panel.dataset.overlay ? !panel.classList.contains('is-open') : list.hidden,'closed after selection');
        check(document.documentElement.scrollWidth<=innerWidth,'no overflow');`, '',width,
        {closeMobileClick:true,design:{style:{preset:'soft',scheme:'dark',marker:'decimal'},
            [device]:{side:'left',position:50,offset:12}}});
  }
} finally { fs.rmSync(dir, { recursive: true, force: true }); }
