// Hand-drawn vector replacements for the legacy TORI icons. No runtime dependencies.
// Run from the repository root: node scripts/build-icon-sprite.mjs
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const inventory = JSON.parse(fs.readFileSync(path.join(root, 'scripts/icon-originals.json'), 'utf8').replace(/^\uFEFF/, ''));
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const p = (d, fill = 'none', extra = '') => `<path d="${d}" fill="${fill}"${extra ? ' '+extra : ''}/>`;
const rect = (x,y,w,h,fill,extra='') => `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="${fill}" ${extra}/>`;
const circle = (cx,cy,r,fill,extra='') => `<circle cx="${cx}" cy="${cy}" r="${r}" fill="${fill}" ${extra}/>`;
const line = (d,color='#7f8587',width=1.5) => p(d,'none',`stroke="${color}" stroke-width="${width}" stroke-linecap="round" stroke-linejoin="round"`);
const shapes = new Map();
const define = (name, body) => { if(shapes.has(name)) throw Error('Duplicate shape '+name); shapes.set(name, body); };
const use = (name, extra='') => `<use href="#shape-${name}" ${extra}/>`;
const back = color => rect(0,0,24,24,color);
const state = name => /Bad/.test(name) ? '#fdd' : /Good/.test(name) ? '#dfd' : '#def';

define('cross', line('M5 5 19 19M19 5 5 19','currentColor',3));
define('plus', p('M10 4h4v6h6v4h-6v6h-4v-6H4v-4h6Z','currentColor'));
define('minus', rect(5,10,14,4,'currentColor'));
define('power', line('M12 3v9M7 5.5a8 8 0 1 0 10 0','currentColor',2.6));
define('button', rect(1.8,1.8,20.4,20.4,'url(#button-face)','rx="3" stroke="#85898a" stroke-width="1.2"')+line('M4 18V5q0-1 1-1h13','#e6e8e8',1.4)+line('M6 20h13q1 0 1-1V6','#8c8f90',1.4));
define('hourglass', p('M5 3h14v2c0 3-2.5 4.5-5 7 2.5 2.5 5 4 5 7v2H5v-2c0-3 2.5-4.5 5-7C7.5 9.5 5 8 5 5Z','#f4f9fa','stroke="#80949a" stroke-width="1.4" stroke-linejoin="round"')+p('M7 5h10l-5 5Z','#d4a25e')+p('m12 13 5 6H7Z','#bfdfec')+rect(3,1,18,3,'#c09b6b','rx=".7"')+rect(3,20,18,3,'#93a5ae','rx=".7"')+line('M5 2h14','#f4d6ab',1));
define('double-chevron', line('M3 4 12 13 21 4M3 11l9 9 9-9','#27343a',2));
define('document', p('M3 1h13l5 5v17H3Z','#f5eeb0','stroke="#828879" stroke-width="1.4"')+p('M16 1v6h5','none','stroke="#828879" stroke-width="1.4"')+line('M6 7h6M6 11h12M6 15h12M6 19h8','#94966d',1.5));
define('arrow-right', p('M1 9h11L7 3h5l8 9-8 9H7l5-6H1Z','#34b266','stroke="#7f8784" stroke-width="1.2" stroke-linejoin="round"')+line('m16 3 7 9-7 9','#7f8784',1));
define('home', p('M3 11 12 2l9 9M6 9v12h12V9','none','stroke="#4e5050" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"')+rect(10,15,4,7,'#4e5050'));
define('person', p('M8 15c-4 1-6 3.5-6 7h20c0-3.5-2-6-6-7Z','#04b632')+p('M8 15v2q4 4 8 0v-2','#e1f4dd')+p('M7 7c0-8 10-8 10 0v4c0 4-2 6-5 6s-5-2-5-6Z','#e7f7e4','stroke="#5dc16b" stroke-width=".8"')+p('M6.5 9C5 3 8 1 12 1c5 0 7 3 5.5 9L15 5l-7 1Z','#09b627'));
define('remote-home', p('M3 11 12 2l9 9M6 9v12h12V9','none','stroke="#898b84" stroke-width="2.3" stroke-linecap="square" stroke-linejoin="miter"')+p('M8 7h8v4H8Z','#ed9254')+rect(7,12,10,10,'#ed9254')+rect(10,16,4,6,'#48a1cc')+line('M6 12h12','#7b827f',1.3));
define('wrench', p('M18.5 2.5a6 6 0 0 0-7.3 7.3L3 18a2.1 2.1 0 0 0 3 3l8.2-8.2a6 6 0 0 0 7.3-7.3L17 10l-3-3Z','#080b0c'));
define('trip', p('M12 1a9 9 0 0 0-9 9c0 5 9 13 9 13s9-8 9-13a9 9 0 0 0-9-9Z','#1bc825','stroke="#37443c" stroke-width=".9"')+circle(12,10,7.3,'#fff','stroke="#353c37" stroke-width=".8"')+`<g transform="translate(5 2.7) scale(.6)">${use('wrench')}</g>`+circle(12,19,1,'#329642','stroke="#286a32" stroke-width=".5"'));
define('palm', p('M8 22C13 16 15 10 14 5l3-1c1 8-1 14-4 19Z','#84634c')+p('M15 5C11 0 5 1 3 6c5-3 7-2 10-1C7 3 4 8 4 12c4-5 6-6 10-6-4 2-6 7-4 11 2-6 3-8 5-10-1 4 1 8 4 10 0-5-1-8-3-11 4 1 5 4 7 6 1-5-2-9-7-8 4-2 6 0 8 1-2-5-6-6-9-1Z','#55b45b')+p('M0 19c6 0 10 3 14 4 4-1 7-1 10-1v2H0Z','#f8be16')+p('M13 23q3-3 6-1 3-2 5-1v3H14Z','#43a9df'));
define('pen', p('M4 17 6 11 16 1q2-2 4 0t0 4L10 15Z','none','stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"')+line('m6 11 4 4M15 2l4 4M4 17l4-1','currentColor',1.1));
define('edit', line('M10 3H4Q2 3 2 5v16q0 1 2 1h16q2 0 2-2v-6','currentColor',1.2)+`<g transform="translate(3 0)">${use('pen')}</g>`);
define('pause', rect(6,3,4,18,'currentColor','stroke="#8f9383" stroke-width="1.4"')+rect(14,3,4,18,'currentColor','stroke="#8f9383" stroke-width="1.4"'));
define('cutlery', line('M3 2v5q0 3 4 3v12M7 2v8M11 2v5q0 3-4 3M17 2c-4 3-4 9 0 10v10M20 2v20','#818785',1.7));
define('walking', circle(14.4,3.6,2.2,'#c6a23c')+line('M12.7 7.8 10.9 13.3','#c6a23c',3.2)+line('m12.4 8.6-3.5 1.6-2 3.1M12.8 8.2l3 3.3 3.2.8M10.9 13.3l3.6 3.4 1 5M10.9 13.3l-2.7 5-3.1 3.4','#c6a23c',2.3));
define('sick', circle(12,12,9.5,'#fff','stroke="#909696" stroke-width="1.2"')+`<g color="#fa292b">${use('plus')}</g>`);
define('dumbbell', line('M5 4v16M2 7v10M19 4v16M22 7v10','currentColor',3)+rect(6,9,12,6,'currentColor','stroke="#838685" stroke-width="1.4"'));
define('face', circle(12,12,10,'currentColor','stroke="#1a1a1a" stroke-width="1.2"')+p('M7 6h2v5H7ZM15 6h2v5h-2Z','#121212'));
define('digit-1', p('m6 7 5-5h3v20h-4V7L6 10Z','currentColor'));
define('digit-2', p('M4 8C4-1 20-1 20 7c0 4-5 7-10 11h10v4H3v-4C8 13 16 9 16 7s-7-4-8 1Z','currentColor'));
define('digit-3', p('M4 4c5-6 17-3 16 3 0 3-2 4-4 5 8 4 4 12-4 12-4 0-7-2-9-5l4-2c2 5 10 4 9 0 0-3-4-3-7-3v-4c3 0 7 0 7-3 0-4-7-4-9 0Z','currentColor'));
define('admin', p('M6 6q0-5 6-5t6 5v5l-3 4 1 2 7 4v3H1v-3l7-4 1-2-3-4Z','#080b0c')+p('M8 2h8v3h-3v3h-3V5H8Z','#ff2327')+p('m10 15 2 2 2-2v7h-4Z','#333a3e'));

function button(glyph, color, background='#def') {
  return back(background)+use('button')+`<g color="${color}" transform="translate(2 2) scale(.833333)">${use(glyph)}</g>`;
}
function numbered(body, digit) {
  return body+`<g color="#ff1019" transform="translate(10 9) scale(.6)">${use('digit-'+digit)}</g>`;
}
function draw(file) {
  const name = file.replace(/\.[^.]+$/, '');
  if (/^AddworkTimeList/.test(name)) return back(state(name))+use('double-chevron');
  if (/^AddworkTime/.test(name)) return back(state(name))+use('hourglass')+`<g color="#ff1726" transform="translate(10 10) scale(.65)">${use('plus')}</g>`;
  if (/^workTime/.test(name)) return back(state(name))+use('hourglass');
  if (/^PauseTime/.test(name)) return back(name==='PauseTimeGood'?'#82ff82':state(name))+use('hourglass')+rect(12,13,10,4,'#4142d0');
  if (/^lunchTime/.test(name)) return back(state(name))+use('cutlery');
  if (/^Penalty/.test(name)) return back(state(name))+p('M9 2h6l1 14h-8Z','#000')+rect(9,19,6,4,'#000');
  if (/^Norm/.test(name)) return back(state(name))+p('M2 0h4v10h12V0h4v24h-4V14H6v10H2Z','#000');
  if (/^Overload/.test(name)) {const good=/Good/.test(name);return back(good?'#ddffdd':'#ffdddd')+rect(1,1,22,22,'none',`stroke="${good?'#22b14c':'#ed1c24'}" stroke-width="2"`)+line(good?'M3 15l3 3 3-6 3 3 3-6 3 3 3-6':'M3 8l3 3 3-2 3 5 3-3 3 6 3-2','#111',1.4);}
  if (/^remoteWork(?:Bad|Cur|Good)$/.test(name)) return back(state(name))+use('remote-home');
  if (/^delaySUExpl2/.test(name)) return back(/Bad/.test(name)?'#fdd':/Good/.test(name)?'#dfd':'#fff')+use('document');
  if (/^business_trip/.test(name)) return /[123]$/.test(name)?numbered(use('trip'),name.at(-1)):use('trip');
  if (/^vacation/.test(name)) return /[123]$/.test(name)?numbered(use('palm'),name.at(-1)):use('palm');
  switch(file) {
    case 'accept_small.bmp': return button('plus','#42ce61','#e7fdff');
    case 'acceptDis_small.bmp': return button('plus','#545857','#e7fdff');
    case 'refuse_small.bmp': return button('minus','#fff326','#e7fdff');
    case 'refuseDis_small.bmp': return button('minus','#545857','#e7fdff');
    case 'delete_small.bmp': return button('cross','#f32729','#e7fdff');
    case 'restore_small.bmp': return button('power','#3b3bd3','#e7fdff');
    case 'plus.bmp': return button('plus','#fff');
    case 'minus.bmp': return button('minus','#fff');
    case 'dva.bmp': return button('digit-2','#fff529');
    case 'close.png': case 'closeSmall.png': return button('cross','#e7f4fa','#e1e1e1');
    case 'delete.png': return use('cross','color="#ff4f50"');
    case 'plus.png': return rect(2,2,20,20,'none','rx="1" stroke="#000" stroke-width="2"')+`<g transform="translate(3 3) scale(.75)" color="#000">${use('plus')}</g>`;
    case 'attention.png': return p('M12 2 23 22H1Z','#ffc51a','stroke="#686a62" stroke-width="1.4" stroke-linejoin="round"')+p('M11 8h2l-.3 8h-1.4Z','#676343')+circle(12,19,1.1,'#676343');
    case 'birthday.png': return line('M9 12l3 11M16 13l-4 10M13 10l-1 13','#b4c6b7',.65)+`<ellipse cx="7" cy="9" rx="4.7" ry="6" fill="#38db0d"/><ellipse cx="16" cy="8" rx="5" ry="6.4" fill="#ff3438"/><ellipse cx="11" cy="6.6" rx="5.1" ry="6.5" fill="#ffd31a"/>`+p('M8 2q2-2 4-1v1q-3 0-4 2Z','#fff176');
    case 'din.png': return p('M4.2 2.5C2.1 4.1 1 7.7 1 11.4q0 1.5 1.5 1.5h.2v8.6h1.5Z','#8eacd0')+circle(12,12,6.6,'#fff','stroke="#8eacd0" stroke-width="1.4"')+line('M12 7.8V12l3.2 1.8','#8eacd0',1.5)+circle(12,12,.7,'#8eacd0')+line('M19.7 2.5v4.8q0 2 1.7 2t1.7-2V2.5M21.4 2.5v19','#8eacd0',1.4);
    case 'go_home.png': return p('M14 2h7v20h-7l3-3V5Z','#ff6569')+p('M2 8h6V4l8 8-8 8v-4H2Z','#ff6569')+line('M13 2q-4 0-4 4M13 22q-4 0-4-4','#ff6569',1.8);
    case 'go1.png': case 'go2.png': return back(file==='go1.png'?'#dff':'#fff')+use('arrow-right');
    case 'rollbackState.png': return back('#f8d888')+`<g transform="translate(24 0) scale(-1 1)">${use('arrow-back')}</g>`;
    case 'home.png': return use('home');
    case 'in_work2.png': return use('person');
    case 'remoteWorkIcon2.png': return use('home')+`<g transform="translate(5 8) scale(.58)">${use('person')}</g>`;
    case 'logout3.png': return rect(1,1,22,22,'#ff331c','rx="6"')+`<g color="#fff" transform="translate(3 2) scale(.75)">${use('power')}</g>`;
    case 'news.png': return rect(1,1,22,22,'#1479f6','rx="6"')+p('M7 8c0-7 12-7 12 0 0 4-5 4-5 8h-4c0-6 5-5 5-8 0-3-4-3-4 0Z','#fff')+rect(10,18,4,4,'#fff');
    case 'pause_time.png': return use('walking');
    case 'pause.png': case 'pauseDisabled.png': return back('#f8d888')+`<g transform="translate(0 1) scale(1 .91)" color="${file==='pause.png'?'#21b24a':'#c6c6c6'}">${use('pause')}</g>`;
    case 'red.png': case 'red2.png': return use('edit',file==='red.png'?'color="#7f7f7f"':'');
    case 'report_small.png': return rect(2,1,20,22,'#e0eaf3','stroke="#829bb1" stroke-width="1"')+rect(2,1,3,22,'#75a9d8')+line('M8 5h10M8 9h10M8 13h8M8 17h5','#a3c4db',1)+`<g transform="translate(5 8) scale(.7)" color="#e4a344">${use('pen')}</g>`;
    case 'report_head_left.png': return rect(0,0,100,53,'#eee')+line('M0 .5 100 52.5','#999',1)+'<g fill="#111" font-family="Arial, sans-serif"><text x="37" y="14" font-size="12">Сотрудник</text><text x="4" y="37" font-size="9">Дата,</text><text x="4" y="49" font-size="9">отчетный период</text></g>';
    case 'sick.png': return use('sick');
    case 'sport.png': case 'sport_disabled.png': return use('dumbbell',`color="${file==='sport.png'?'#26b65a':'#bcbcbc'}"`);
    case 'superuser.png': return back('#def')+use('admin');
    case 'superuserBad.png': return back('#ffaec9')+use('face','color="#ff1748"')+p('M6 19q6-10 12 0h-2q-4-5-8 0Z','#151515');
    case 'superuserGood.png': return back('#afa')+use('face','color="#22b14c"')+line('M6 14q6 10 12 0','#111',1.3);
    default: throw Error('Missing vector for '+file);
  }
}
// Back arrow uses the same geometry and a red fill.
define('arrow-back', shapes.get('arrow-right').replace('#34b266','#dd3434'));
const gradient = '<linearGradient id="button-face" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#d6d8d8"/><stop offset=".5" stop-color="#b9bbbb"/><stop offset="1" stop-color="#9ea2a3"/></linearGradient>';
const symbols = [];
const standaloneIcons = [];
const manifest = inventory.map(original => {
  const id = 'icon-'+original.file.replace(/\./g,'-');
  let content;
  if(original.file==='excel.svg') {
    const source = fs.readFileSync(path.join(root,'img',original.file),'utf8');
    content = source.replace(/^.*?<svg\b[^>]*>/s,'').replace(/<\/svg>\s*$/,'');
  } else {
    const body = draw(original.file);
    // The report heading is a rectangular composition, so keep its native coordinates.
    content = original.file==='report_head_left.png' ? body : `<g transform="scale(${original.width/24} ${original.height/24})">${body}</g>`;
  }
  symbols.push(`<symbol id="${id}" viewBox="0 0 ${original.width} ${original.height}">${content}</symbol>`);
  if (/\.(png|bmp)$/i.test(original.file) && !/^(vacation|business_trip)[123]\.png$/.test(original.file)) {
    standaloneIcons.push({original, content});
  }
  return {...original,id,viewBox:`0 0 ${original.width} ${original.height}`};
});

const sprite = `<svg xmlns="http://www.w3.org/2000/svg"><defs>${gradient}${[...shapes].map(([name,body])=>`<g id="shape-${name}">${body}</g>`).join('')}</defs>\n${symbols.join('\n')}\n</svg>\n`;
const title='Сравнение иконок TORI';
const cards=manifest.map(item=>`<article data-name="${esc(item.file.toLowerCase())}"><h2>${esc(item.file)}</h2><p class="meta">${item.width} × ${item.height} · ${esc(item.id)}</p><div class="comparison"><div><span>Оригинал</span><div class="tile"><img src="${esc(item.file)}" width="${item.width}" height="${item.height}" alt="Оригинал ${esc(item.file)}"></div></div><div><span>SVG</span><div class="tile"><svg viewBox="${item.viewBox}" width="${item.width}" height="${item.height}" role="img" aria-label="Вектор ${esc(item.file)}"><use href="#${item.id}"/></svg></div></div></div></article>`).join('\n');
const html=`<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${title}</title><style>
*{box-sizing:border-box}body{margin:0;background:#f2f4f7;color:#1c2938;font:15px/1.5 system-ui,sans-serif}header{padding:28px 32px;background:#fff;border-bottom:1px solid #dfe4eb}h1{font-size:26px;margin:0 0 8px}header p{margin:4px 0;max-width:950px;color:#516174}a{color:#145ac4}.controls{display:flex;flex-wrap:wrap;gap:18px;align-items:center;margin-top:22px}input[type=search]{padding:10px 12px;width:300px;max-width:100%;border:1px solid #c5ceda;border-radius:7px;font:inherit}select{font:inherit;padding:5px}main{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:16px;padding:24px 32px}article{background:#fff;border:1px solid #dfe4eb;border-radius:10px;padding:16px;overflow:hidden}article[hidden]{display:none}h2{font-size:15px;margin:0;font-weight:650;word-break:break-all}.meta{font-size:11px;color:#728093;margin:3px 0 14px;word-break:break-all}.comparison{display:grid;grid-template-columns:1fr 1fr;gap:12px}.comparison span{font-size:12px;color:#617083}.tile{height:150px;overflow:auto;display:flex;align-items:safe center;justify-content:safe center;margin-top:6px;border:1px solid #e4e8ee;border-radius:5px;background-color:var(--tile,#fff);background-image:var(--checks,linear-gradient(45deg,#e9edf0 25%,transparent 25%),linear-gradient(-45deg,#e9edf0 25%,transparent 25%),linear-gradient(45deg,transparent 75%,#e9edf0 75%),linear-gradient(-45deg,transparent 75%,#e9edf0 75%));background-size:16px 16px;background-position:0 0,0 8px,8px -8px,-8px 0}img,svg{flex-shrink:0}body.pixel img{image-rendering:pixelated}.sprite-definitions{position:absolute;width:0;height:0;overflow:hidden}#count{color:#617083;font-size:13px}footer{padding:8px 32px 32px;color:#617083;font-size:13px}code{font-size:12px}@media(max-width:500px){header{padding:20px}main{padding:16px;grid-template-columns:1fr}}
</style></head><body><header><h1>${title}</h1><p>75 значков: исходные PNG/BMP слева, перерисованный вектор справа. Сохранены размеры, смысл и цвета состояний. Сложные растровые детали перерисованы; это не побитовое совпадение.</p><p><a href="icons.svg">SVG-спрайт</a> · <a href="icons-manifest.json">Соответствие имён и ID</a>. Подключение новых SVG временно отключено: интерфейс использует исходные картинки.</p><div class="controls"><input id="search" type="search" placeholder="Поиск по имени файла" aria-label="Поиск иконок"><label>Масштаб <select id="zoom"><option value="1">1× — исходный размер</option><option value="2" selected>2×</option><option value="4">4×</option><option value="8">8×</option></select></label><label>Фон <select id="background"><option value="checker">Шахматный</option><option value="#fff">Белый</option><option value="#202630">Тёмный</option></select></label><label><input id="pixel" type="checkbox"> Пиксели оригинала</label><span id="count" aria-live="polite">75 / 75</span></div></header>
${sprite.replace('<svg xmlns="http://www.w3.org/2000/svg">','<svg xmlns="http://www.w3.org/2000/svg" class="sprite-definitions" aria-hidden="true">')}
<main>${cards}</main><footer>На этой странице спрайт встроен, поэтому сравнение работает и при открытии HTML с диска. В приложении используйте внешний файл <code>icons.svg#icon-имя-расширение</code> через SVG &lt;use&gt;. Прямое открытие файла спрайта даёт пустую страницу: значки хранятся в &lt;symbol&gt;.</footer><script>
const cards=[...document.querySelectorAll('article')];const zoom=document.querySelector('#zoom');function resize(){document.querySelectorAll('.tile img,.tile svg').forEach(el=>{if(!el.dataset.w){el.dataset.w=el.getAttribute('width');el.dataset.h=el.getAttribute('height')}el.setAttribute('width',Number(el.dataset.w)*Number(zoom.value));el.setAttribute('height',Number(el.dataset.h)*Number(zoom.value))})}zoom.addEventListener('change',resize);resize();document.querySelector('#search').addEventListener('input',e=>{const q=e.target.value.toLowerCase();cards.forEach(c=>c.hidden=!c.dataset.name.includes(q));document.querySelector('#count').textContent=cards.filter(c=>!c.hidden).length+' / '+cards.length});document.querySelector('#pixel').addEventListener('change',e=>document.body.classList.toggle('pixel',e.target.checked));document.querySelector('#background').addEventListener('change',e=>{document.body.style.setProperty('--tile',e.target.value==='checker'?'#fff':e.target.value);if(e.target.value==='checker')document.body.style.removeProperty('--checks');else document.body.style.setProperty('--checks','none')});
</script></body></html>\n`;
// Refuse to build from a different set of raster sources or silently change originals.
const sources = fs.readdirSync(path.join(root,'img')).filter(f=>/\.(png|bmp)$/i.test(f)).sort();
const expected = inventory.filter(i=>/\.(png|bmp)$/i.test(i.file)).map(i=>i.file).sort();
if(JSON.stringify(sources)!==JSON.stringify(expected)) throw Error('Source inventory differs; review the new originals first.');
for(const item of inventory) {
  const hash=crypto.createHash('sha256').update(fs.readFileSync(path.join(root,'img',item.file))).digest('hex');
  if(hash!==item.sha256.toLowerCase()) throw Error('Original changed: '+item.file);
}
for(const [file,content] of [['icons.svg',sprite],['icons-manifest.json',JSON.stringify(manifest,null,2)+'\n'],['icons-preview.html',html]]) fs.writeFileSync(path.join(root,'img',file),content,'utf8');
const vectorDirectory = path.join(root, 'img', 'vector');
fs.mkdirSync(vectorDirectory, {recursive: true});
const definitions = `<defs>${gradient}${[...shapes].map(([name,body])=>`<g id="shape-${name}">${body}</g>`).join('')}</defs>`;
for (const {original, content} of standaloneIcons) {
  const standalone = `<svg xmlns="http://www.w3.org/2000/svg" width="${original.width}" height="${original.height}" viewBox="0 0 ${original.width} ${original.height}">${definitions}${content}</svg>\n`;
  fs.writeFileSync(path.join(vectorDirectory, original.file + '.svg'), standalone, 'utf8');
}
console.log(`Built ${manifest.length} symbols and ${standaloneIcons.length} standalone icons, ${shapes.size} shared shapes; sprite ${Buffer.byteLength(sprite)} bytes. All original hashes match.`);
