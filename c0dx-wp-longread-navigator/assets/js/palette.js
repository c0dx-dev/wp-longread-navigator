// Local color editor. Only canonical hex stops and a numeric angle leave this module.
(function () {
    'use strict';
    const byte = value => Math.round(value).toString(16).padStart(2,'0');
    function parseColor(raw) {
        const value = raw.trim().toLowerCase();
        if (/^#?(?:[\da-f]{3,4}|[\da-f]{6}|[\da-f]{8})$/.test(value)) {
            const hex = value.replace('#','');
            return '#' + (hex.length < 5 ? [...hex].map(ch=>ch+ch).join('') : hex);
        }
        const match = /^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*((?:\d+(?:\.\d*)?|\.\d+)%?))?\s*\)$/.exec(value);
        if (!match) return null;
        const rgb = match.slice(1,4).map(Number);
        const alpha = match[4] || '1';
        const opacity = parseFloat(alpha) / (alpha.endsWith('%') ? 100 : 1);
        if (rgb.some(n=>n>255) || !(opacity >= 0 && opacity <= 1)) return null;
        return '#' + rgb.map(byte).join('') + (opacity < 1 ? byte(opacity*255) : '');
    }
    function hsv(hex, previousHue) {
        const [r,g,b] = hex.slice(1,7).match(/../g).map(pair=>parseInt(pair,16)/255);
        const v = Math.max(r,g,b);
        const d = v-Math.min(r,g,b);
        const h = !d ? previousHue : ((v===r ? (g-b)/d : v===g ? 2+(b-r)/d : 4+(r-g)/d)*60+360)%360;
        return [h,v ? d/v : 0,v];
    }
    function hexOf(h,s,v) {
        return '#' + [5,3,1].map(n=>{
            const k = (n+h/60)%6;
            return byte(255*v*(1-s*Math.max(0,Math.min(k,4-k,1))));
        }).join('');
    }
    const node = (tag,cls,label) => {
        const el = document.createElement(tag);
        el.className = cls;
        if (label) el.textContent = label;
        if (tag==='button') el.type='button';
        return el;
    };
    function editor(source,key,t,changed) {
        const holder = source.parentNode;
        const caption = holder.querySelector('label');
        const label = caption.textContent;
        const fills = ['bg_color','border_color','highlight','button_bg','button_border'];
        const field = node('div','wln-color-entry');
        const swatch = node('button','wln-swatch');
        const input = node('input','wln-hex');
        const panel = node('div','wln-picker');
        const id = source.id;
        source.type='hidden';
        source.id += '-value';
        input.id = id;
        input.type = 'text';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.placeholder = 'HEX / RGBA';
        input.title = t.colorHint;
        input.setAttribute('aria-label',label + ' · HEX / RGBA');
        panel.id = id+'-picker';
        swatch.setAttribute('aria-label',t.pick+' · '+label);
        swatch.setAttribute('aria-controls',panel.id);
        field.append(swatch,input);
        holder.append(field,panel);
        holder.classList.add('wln-color-row');
        let colors, degree, index, hue = 0, sat, value;
        const buttons = node('div','wln-paint-mode');
        const flat = node('button','button',t.solid);
        const gradient = node('button','button',t.gradient);
        buttons.append(flat,gradient);
        const stops = node('div','wln-stops');
        const chips = [0,1,2].map(n=>{
            const chip = node('button','wln-swatch');
            chip.setAttribute('aria-label',t.stop+' '+(n+1));
            chip.onclick = () => { index=n; refresh(); input.focus(); };
            stops.append(chip);
            return chip;
        });
        const count = node('button','button-link');
        stops.append(count);
        const angleRow = node('div','wln-slider');
        const directions = node('select','');
        directions.setAttribute('aria-label',t.direction);
        directions.add(new Option(t.direction,''));
        ['↑','↗','→','↘','↓','↙','←','↖'].forEach((arrow,i)=>directions.add(new Option(arrow+' '+i*45+'°',i*45)));
        const angle = node('input','');
        Object.assign(angle,{type:'number',min:0,max:360,step:1});
        angle.setAttribute('aria-label',t.angle);
        angleRow.append(directions,angle,document.createTextNode('°'));
        const pad = node('div','wln-sv');
        pad.tabIndex=0;
        pad.setAttribute('role','group');
        pad.setAttribute('aria-label',t.saturation);
        pad.append(node('span',''));
        const slider = (title,cls,max)=>{
            const row = node('label','wln-slider');
            const range = node('input',cls);
            Object.assign(range,{type:'range',min:0,max,step:1});
            row.append(node('span','',title),range);
            panel.append(row);
            return range;
        };
        if (fills.includes(key)) panel.append(buttons,stops,angleRow);
        panel.append(pad);
        const rainbow = slider(t.hue,'wln-hue',360);
        const alpha = slider(t.opacity,'wln-opacity',100);
        const percent = node('span','');
        alpha.parentNode.append(percent);
        panel.append(node('small','',t.colorHint));
        const get = () => colors.length === 1 ? colors[0] :
            'linear-gradient('+degree+'deg,'+colors.join(',')+')';
        function refresh(typing = false, dragging = false) {
            const color = colors[index];
            if (!typing) {
                input.value = color;
                input.setCustomValidity('');
            }
            if (!dragging) [hue,sat,value] = hsv(color,hue);
            source.value = colors[0].slice(0,7);
            swatch.style.setProperty('--paint',get());
            flat.setAttribute('aria-pressed',String(colors.length===1));
            gradient.setAttribute('aria-pressed',String(colors.length>1));
            stops.hidden = angleRow.hidden = colors.length===1;
            angle.value = degree;
            directions.value = degree%45 ? '' : String(degree%360);
            chips.forEach((chip,n)=>{
                chip.hidden = n>=colors.length;
                chip.setAttribute('aria-pressed',String(index===n));
                chip.style.setProperty('--paint',colors[n] || 'transparent');
            });
            count.textContent = colors.length===2 ? t.addStop : t.dropStop;
            pad.style.backgroundColor = 'hsl('+hue+',100%,50%)';
            pad.firstChild.style.left = sat*100+'%';
            pad.firstChild.style.top = (1-value)*100+'%';
            rainbow.value = hue;
            alpha.value = Math.round(parseInt(color.slice(7)||'ff',16)*100/255);
            alpha.style.setProperty('--rgb',color.slice(0,7));
            percent.textContent = alpha.value+'%';
        }
        function set(raw) {
            const parts = /^linear-gradient\((\d+)deg,(.+)\)$/.exec(raw);
            colors = parts ? parts[2].split(',') : [parseColor(raw)||'#000000'];
            degree = parts ? Number(parts[1]) : 135;
            index = 0;
            refresh();
        }
        function expand(open) {
            panel.hidden = !open;
            swatch.setAttribute('aria-expanded',String(open));
        }
        expand(false);
        swatch.onclick = () => expand(panel.hidden);
        holder.addEventListener('keydown',e=>{
            if (e.key==='Escape' && !panel.hidden) { expand(false); swatch.focus(); }
        });
        input.oninput = () => {
            const parsed = parseColor(input.value);
            input.setCustomValidity(parsed ? '' : t.invalidColor);
            if (parsed) { colors[index] = parsed; refresh(true); changed(); }
        };
        input.onblur = () => { if (input.validity.valid) input.value = colors[index]; };
        flat.onclick = () => { set(colors[index]); changed(); };
        gradient.onclick = () => {
            if (colors.length===1) colors.push(colors[0].slice(0,7)+'00');
            refresh(); changed();
        };
        count.onclick = () => {
            if (colors.length===2) colors.splice(1,0,colors[0]);
            else colors.splice(1,1);
            index = 1;
            refresh(); changed();
        };
        angle.oninput = () => {
            if (angle.value!=='' && angle.validity.valid) {
                degree = Number(angle.value);
                directions.value = degree%45 ? '' : String(degree%360);
                swatch.style.setProperty('--paint',get());
                changed();
            }
        };
        angle.onblur = () => { angle.value = degree; };
        directions.onchange = () => {
            if (directions.value==='') return;
            degree = Number(directions.value);
            refresh(); changed();
        };
        alpha.oninput = () => {
            colors[index] = colors[index].slice(0,7) + (Number(alpha.value)===100 ? '' : byte(Number(alpha.value)*255/100));
            refresh(false,true); changed();
        };
        function repaint() {
            colors[index] = hexOf(hue,sat,value)+colors[index].slice(7);
            refresh(false,true); changed();
        }
        rainbow.oninput = () => { hue=Number(rainbow.value); repaint(); };
        const clamp = n=>Math.min(1,Math.max(0,n));
        function move(e) {
            const rect = pad.getBoundingClientRect();
            sat=clamp((e.clientX-rect.left)/rect.width);
            value=clamp(1-(e.clientY-rect.top)/rect.height);
            repaint();
        }
        pad.onpointerdown = e=>{ pad.setPointerCapture(e.pointerId); move(e); };
        pad.onpointermove = e=>{ if (pad.hasPointerCapture(e.pointerId)) move(e); };
        pad.onkeydown = e=>{
            const step = e.shiftKey ? .1 : .01;
            if (!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(e.key)) return;
            e.preventDefault();
            sat=clamp(sat + (e.key==='ArrowRight' ? step : e.key==='ArrowLeft' ? -step : 0));
            value=clamp(value + (e.key==='ArrowUp' ? step : e.key==='ArrowDown' ? -step : 0));
            repaint();
        };
        return {get,set};
    }
    window.c0dxWlnPalette = {editor,parseColor};
})();
