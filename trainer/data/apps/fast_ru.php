<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Быстрый счёт и скорочтение</title>
<style>
:root{
  --bg1:#1e2a4a; --bg2:#33407a; --card:#fbfaf6; --ink:#1c2233; --muted:#6a7186;
  --accent:#ffb84d; --accent-ink:#3a2500; --ok:#2fa36b; --bad:#e2574c; --chip:#eceef4; --line:#dfe2ea;
  --blue:#4c6ef5; --red:#d6453b;
}
*{box-sizing:border-box}
html,body{margin:0}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);
  background:radial-gradient(circle at 85% 0%,var(--bg2) 0,var(--bg1) 60%) fixed;min-height:100vh}
button{font:inherit;cursor:pointer;border:0}
select,input{font:inherit}
.wrap{max-width:1060px;margin:0 auto;padding:22px 16px 48px}
header{display:flex;align-items:center;justify-content:space-between;color:#fff;margin-bottom:20px;gap:12px;flex-wrap:wrap}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;cursor:pointer}
.logo b{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:10px;background:var(--accent);color:var(--accent-ink);font-size:18px}
.hright{display:flex;gap:8px;align-items:center}
.hright select{background:rgba(255,255,255,.14);color:#fff;border:0;border-radius:10px;padding:8px 10px}
.hright select option{color:#000}
.iconbtn{background:rgba(255,255,255,.14);color:#fff;border-radius:10px;padding:8px 12px}
.iconbtn:hover{background:rgba(255,255,255,.24)}
.addp{display:none;gap:6px}
.addp.on{display:flex}
.addp input{border:0;border-radius:10px;padding:8px 10px;width:130px}
.card{background:var(--card);border-radius:18px;padding:22px;box-shadow:0 12px 40px rgba(0,0,0,.25)}
.screen{display:none}.screen.on{display:block}
h1{color:#fff;font-size:32px;margin:6px 0 4px}
.sub{color:#cfd5ec;margin:0 0 22px}
.groupt{color:#fff;font-size:20px;margin:22px 0 12px;display:flex;align-items:center;gap:8px}
.tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px}
.tile{background:var(--card);border-radius:16px;padding:16px;text-align:left;display:flex;flex-direction:column;gap:6px;transition:.15s;min-height:150px}
.tile:hover{transform:translateY(-3px);box-shadow:0 10px 26px rgba(0,0,0,.3)}
.tile .ic{font-size:30px}
.tile b{font-size:17px}
.tile span{font-size:13.5px;color:var(--muted);line-height:1.4}
.tile em{margin-top:auto;font-style:normal;font-size:12.5px;color:#7a5200;background:#fff2d6;border-radius:8px;padding:3px 8px;align-self:flex-start}
.hist{margin-top:22px}
.hist table{width:100%;border-collapse:collapse;font-size:14px}
.hist th,.hist td{text-align:left;padding:7px 6px;border-bottom:1px solid var(--line)}
.hist th{color:var(--muted);font-weight:600}
.muted{color:var(--muted)}
.row{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.link{background:none;color:var(--muted);text-decoration:underline;font-size:13px;padding:0}

/* экран упражнения */
.extop{display:flex;align-items:center;gap:12px;margin-bottom:14px;color:#fff}
.back{background:rgba(255,255,255,.14);color:#fff;border-radius:10px;padding:8px 12px}
.extop h2{margin:0;font-size:24px}
.stage{min-height:420px}
.howto{background:#eef2ff;border-radius:12px;padding:12px 14px;font-size:14.5px;line-height:1.5;margin-bottom:18px}
.form{display:grid;gap:16px;margin-bottom:20px}
.f .lbl{font-weight:700;font-size:14px;margin-bottom:8px}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{background:var(--chip);border-radius:999px;min-width:44px;height:40px;padding:0 14px;font-weight:700;color:var(--ink)}
.chip.on{background:var(--accent);color:var(--accent-ink)}
.chip:disabled{opacity:.4;cursor:default}
.big-btn{background:var(--accent);color:var(--accent-ink);font-weight:800;font-size:18px;border-radius:12px;padding:14px 26px;box-shadow:0 4px 0 #d18d1c}
.big-btn:active{transform:translateY(2px);box-shadow:0 2px 0 #d18d1c}
.ghost{background:var(--chip);color:var(--ink);font-weight:700;border-radius:12px;padding:12px 20px}
.btns{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
.center{text-align:center}
.huge{font-size:96px;font-weight:800;line-height:1.1;min-height:120px;display:grid;place-items:center;font-variant-numeric:tabular-nums}
.hud{display:flex;justify-content:space-between;font-size:15px;color:var(--muted);margin-bottom:8px;font-variant-numeric:tabular-nums}
.hud b{color:var(--ink)}
.bar{height:8px;border-radius:999px;background:#e6e8ef;overflow:hidden;margin-bottom:12px}
.bar i{display:block;height:100%;background:var(--accent);width:100%}
.q{font-size:48px;font-weight:700;margin:26px 0 10px;min-height:64px;font-variant-numeric:tabular-nums}
.ansline{font-size:40px;font-weight:700;min-height:56px;color:var(--ink);border-bottom:3px solid var(--accent);display:inline-block;min-width:120px;padding:0 10px;margin-bottom:10px}
.fb{min-height:26px;font-weight:700;margin-bottom:10px}
.fb.ok{color:var(--ok)}.fb.bad{color:var(--bad)}
.shake{animation:shake .35s}
@keyframes shake{20%,60%{transform:translateX(-8px)}40%,80%{transform:translateX(8px)}}
.pad{display:grid;grid-template-columns:repeat(3,70px);gap:9px;justify-content:center}
.key{height:58px;border-radius:50%;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.12);font-size:23px;color:var(--bg2);font-weight:600}
.key:active{transform:scale(.94)}
.key.fn{font-size:19px;color:var(--muted)}
.key.okk{background:var(--accent);color:var(--accent-ink);font-size:18px}
.tf{display:flex;gap:14px;justify-content:center;margin-top:10px}
.tf button{width:150px;height:76px;border-radius:16px;font-size:30px;font-weight:800;color:#fff}
.tf .no{background:var(--bad)}.tf .yes{background:var(--ok)}
.result{text-align:center}
.result .score{font-size:56px;font-weight:800;margin:6px 0}
.result .rec{color:#c07a00;font-weight:800;min-height:22px}
.stats{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin:14px 0}
.stat{background:var(--chip);border-radius:12px;padding:10px 16px;min-width:110px}
.stat b{display:block;font-size:24px}
.stat span{font-size:12.5px;color:var(--muted)}
.seq{font-size:18px;color:var(--muted);margin:8px 0;word-break:break-word}

/* Шульте */
.sgrid{display:grid;gap:6px;margin:0 auto;position:relative;user-select:none}
.scell{background:#fff;border-radius:10px;display:grid;place-items:center;font-weight:700;box-shadow:0 1px 4px rgba(0,0,0,.1);aspect-ratio:1}
.scell.red{color:var(--red)}
.scell.done{background:#e9f6ef;color:#9ccbb2}
.scell.err{background:#fde3e1}
.sgrid .dot{position:absolute;left:50%;top:50%;width:10px;height:10px;margin:-5px;border-radius:50%;background:var(--bad);pointer-events:none;opacity:.8}
.find{font-size:22px;margin-bottom:10px}
.find b{font-size:30px}

/* чтение */
.text{font-size:20px;line-height:1.7;max-width:720px;margin:0 auto;text-align:left}
.text h3{margin-top:0}
.rsvp{height:150px;display:grid;place-items:center;font-size:46px;font-weight:600;border-top:2px solid var(--line);border-bottom:2px solid var(--line);margin:20px 0;position:relative;font-family:Georgia,"Times New Roman",serif}
.rsvp .orp{color:var(--red)}
.rsvp::before,.rsvp::after{content:"";position:absolute;left:50%;width:2px;height:14px;background:var(--line)}
.rsvp::before{top:0}.rsvp::after{bottom:0}
.qs{max-width:640px;margin:0 auto;text-align:left}
.qs .qq{margin-bottom:16px}
.qs .qq b{display:block;margin-bottom:8px}
.opt{display:block;width:100%;text-align:left;background:var(--chip);border-radius:10px;padding:10px 12px;margin-bottom:6px;color:var(--ink)}
.opt.sel{background:#dfe5ff;outline:2px solid var(--blue)}
.opt.right{background:#d6f2e3;outline:2px solid var(--ok)}
.opt.wrong{background:#fde3e1;outline:2px solid var(--bad)}
textarea{width:100%;min-height:140px;border:2px solid var(--line);border-radius:12px;padding:10px;font:inherit}
.wedge{font-family:"Courier New",monospace;font-size:26px;font-weight:700;max-width:760px;margin:0 auto}
.wrow{display:flex;justify-content:center;align-items:center;white-space:nowrap;padding:7px 0;border-radius:8px;transition:.2s;color:#b8bccb}
.wrow.on{background:#fff6e2;color:var(--ink)}
.wrow .c{color:var(--red);min-width:1.4em;text-align:center}
.fixcross{font-size:40px;color:var(--muted);height:110px;display:grid;place-items:center;font-weight:300}
.flashw{font-size:44px;font-weight:700;letter-spacing:2px;height:110px;display:grid;place-items:center;font-family:Georgia,serif}
.choices{display:grid;grid-template-columns:1fr 1fr;gap:10px;max-width:520px;margin:10px auto}
.choices button{background:var(--chip);border-radius:12px;padding:16px;font-size:21px;font-weight:700;color:var(--ink)}
.choices button:hover{background:#dfe5ff}
.rule{background:#fff6e2;border-radius:12px;padding:14px 16px;margin-bottom:16px;line-height:1.55}
.rule b{display:block;font-size:17px;margin-bottom:4px}
.ex{color:var(--muted);font-size:14px}
.norms{font-size:13.5px;color:var(--muted);margin-top:12px;line-height:1.5}
@media(max-width:600px){.huge{font-size:72px}.q{font-size:38px}.wedge{font-size:18px}.rsvp{font-size:34px}}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div class="logo" id="home"><b>⚡</b>Быстрый счёт и скорочтение</div>
    <div class="hright">
      <span>👤</span>
      <select id="profSel" title="Кто занимается"></select>
      <button class="iconbtn" id="addPBtn" title="Добавить ребёнка">+</button>
      <span class="addp" id="addP"><input id="newName" placeholder="Имя" maxlength="20"><button class="iconbtn" id="addPOk">OK</button></span>
    </div>
  </header>

  <section class="screen on" id="scrHome">
    <h1>Тренировки</h1>
    <p class="sub">5–10 минут в день дают больше, чем час раз в неделю. Выберите упражнение.</p>
    <div class="groupt">🧮 Быстрый счёт</div>
    <div class="tiles" id="tilesCount"></div>
    <div class="groupt">📖 Скорочтение</div>
    <div class="tiles" id="tilesRead"></div>
    <div class="card hist">
      <div class="row"><b>Последние занятия</b><button class="link" id="clearHist">очистить</button></div>
      <div id="histBox"></div>
    </div>
  </section>

  <section class="screen" id="scrEx">
    <div class="extop"><button class="back" id="backBtn">← Назад</button><h2 id="exTitle"></h2></div>
    <div class="card stage" id="stage"></div>
  </section>
</div>

<script>
/* ================= общее ================= */
const $ = id => document.getElementById(id);
const rand = (a,b) => a + Math.floor(Math.random()*(b-a+1));
const pick = a => a[Math.floor(Math.random()*a.length)];
const shuffle = a => { for(let i=a.length-1;i>0;i--){ const j=Math.floor(Math.random()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; } return a; };
const MINUS = '−';
const fmt = n => n < 0 ? MINUS+(-n) : String(n);
const fmtTime = ms => { const s = ms/1000; return s < 60 ? s.toFixed(1).replace('.',',')+' с' : Math.floor(s/60)+' мин '+Math.round(s%60)+' с'; };
const esc = s => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const store = {
  get(k,d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } },
  set(k,v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }
};

/* звук */
let actx = null;
function beep(freqs, dur, vol){
  try{
    actx = actx || new (window.AudioContext || window.webkitAudioContext)();
    freqs.forEach((f,i) => {
      const o = actx.createOscillator(), g = actx.createGain(), t = actx.currentTime + i*dur;
      o.frequency.value = f; g.gain.setValueAtTime(.0001,t);
      g.gain.exponentialRampToValueAtTime(vol||.12, t+.015); g.gain.exponentialRampToValueAtTime(.0001, t+dur);
      o.connect(g).connect(actx.destination); o.start(t); o.stop(t+dur+.02);
    });
  }catch(e){}
}
const sOk = () => beep([660,880],.08), sBad = () => beep([220,170],.13), sTick = () => beep([1200],.04,.06), sEnd = () => beep([523,659,784,1046],.1);

/* ---- профили (общие с «Тренажёром устного счёта», если открыть в том же браузере) ---- */
let profiles = store.get('mmt.profiles', null);
if(!profiles || !profiles.length){
  const id = 'p'+Date.now(); profiles = [{id, name:'Ученик'}];
  store.set('mmt.profiles', profiles); store.set('mmt.cur', id);
}
let curId = store.get('mmt.cur', profiles[0].id);
if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let D;
function loadData(){ D = Object.assign({best:{}, history:[], opts:{}}, store.get('fr.data.'+curId, {})); }
function saveD(){ store.set('fr.data.'+curId, D); }
loadData();

function renderProfiles(){
  profiles = store.get('mmt.profiles', profiles);
  $('profSel').innerHTML = profiles.map(p => '<option value="'+p.id+'"'+(p.id===curId?' selected':'')+'>'+esc(p.name)+'</option>').join('');
  // вошли в личный кабинет — детей добавляют там
  let managed = false; try{ managed = localStorage.getItem('hub.managed') === '1'; }catch(e){}
  $('addPBtn').style.display = managed ? 'none' : '';
}
$('profSel').onchange = e => { curId = e.target.value; store.set('mmt.cur', curId); loadData(); goHome(); };
$('addPBtn').onclick = () => { $('addP').classList.toggle('on'); $('newName').focus(); };
function addProfile(){
  const n = $('newName').value.trim(); if(!n) return;
  const id = 'p'+Date.now(); profiles.push({id, name:n}); store.set('mmt.profiles', profiles);
  curId = id; store.set('mmt.cur', id); $('newName').value = ''; $('addP').classList.remove('on');
  loadData(); renderProfiles(); goHome();
}
$('addPOk').onclick = addProfile;
$('newName').onkeydown = e => { if(e.key === 'Enter') addProfile(); e.stopPropagation(); };

/* ---- результаты и рекорды ---- */
// save(exId, key, value, higherIsBetter, label) → возвращает текст рекорда или ''
function saveResult(ex, key, value, higher, label){
  const k = ex+'|'+key, prev = D.best[k];
  let rec = '';
  if(prev === undefined || (higher ? value > prev : value < prev)){
    if(prev !== undefined) rec = '🏆 Новый рекорд! Было: '+(higher ? prev : fmtTime(prev));
    else rec = '🏁 Первый результат в этом режиме записан';
    D.best[k] = value;
  }
  D.history.unshift({date: Date.now(), ex, label});
  D.history = D.history.slice(0, 150);
  saveD();
  return rec;
}
function bestFor(ex){
  const ks = Object.keys(D.best).filter(k => k.startsWith(ex+'|'));
  return ks.length;
}

/* ---- навигация ---- */
let cur = null;          // текущее упражнение
let keyHandler = null;   // обработчик клавиатуры текущего упражнения
let timers = [];
function later(fn, ms){ const t = setTimeout(fn, ms); timers.push(t); return t; }
function every(fn, ms){ const t = setInterval(fn, ms); timers.push(t); return t; }
function stopAll(){ timers.forEach(t => { clearTimeout(t); clearInterval(t); }); timers = []; keyHandler = null; }
function show(id){ document.querySelectorAll('.screen').forEach(s => s.classList.toggle('on', s.id === id)); window.scrollTo(0,0); }
function goHome(){ stopAll(); cur = null; renderProfiles(); renderHome(); show('scrHome'); }
function openEx(id){ stopAll(); cur = EX.find(e => e.id === id); $('exTitle').textContent = cur.icon+' '+cur.title; show('scrEx'); cur.setup(); }
$('home').onclick = goHome; $('backBtn').onclick = () => { if(cur && $('stage').dataset.mode === 'run') openEx(cur.id); else goHome(); };
document.addEventListener('keydown', e => {
  if(e.target.tagName === 'TEXTAREA' || e.target.tagName === 'INPUT') return;
  if(keyHandler && keyHandler(e) !== false) e.preventDefault();
});
const stage = () => $('stage');
function setStage(html, mode){ stage().innerHTML = html; stage().dataset.mode = mode || 'setup'; }

/* ---- элементы форм ---- */
// chipsField(name, label, options[[value,text]], current)
function chipsField(name, label, options, curv, note){
  return '<div class="f"><div class="lbl">'+label+'</div><div class="chips" data-field="'+name+'">'+
    options.map(([v,t]) => '<button class="chip'+(String(v)===String(curv)?' on':'')+'" data-v="'+v+'">'+t+'</button>').join('')+
    '</div>'+(note?'<div class="ex" style="margin-top:6px">'+note+'</div>':'')+'</div>';
}
function bindChips(opts, onChange){
  stage().querySelectorAll('[data-field]').forEach(box => {
    box.onclick = e => {
      const b = e.target.closest('[data-v]'); if(!b || b.disabled) return;
      const f = box.dataset.field, v = b.dataset.v;
      opts[f] = isNaN(+v) ? v : +v;
      box.querySelectorAll('.chip').forEach(c => c.classList.toggle('on', c === b));
      D.opts[cur.id] = opts; saveD();
      if(onChange) onChange(f);
    };
  });
}
function getOpts(defaults){ return Object.assign({}, defaults, D.opts[cur.id] || {}); }

/* ---- цифровой ввод ---- */
function padHTML(withOk){
  const keys = ['1','2','3','4','5','6','7','8','9','minus','0','back'];
  const lbl = {minus:'±', back:'⌫'};
  return '<div class="pad" id="pad">'+keys.map(k => '<button class="key'+(lbl[k]?' fn':'')+'" data-k="'+k+'">'+(lbl[k]||k)+'</button>').join('')+
    (withOk ? '<span></span><button class="key okk" data-k="ok">OK</button><span></span>' : '')+'</div>';
}
// numInput: управляет набором числа; onSubmit(value) ; autoLen() → длина для автопроверки или 0
function numInput(target, onSubmit, autoLen){
  const st = {s:'', neg:false, locked:false};
  const draw = () => { $(target).textContent = (st.neg?MINUS:'') + st.s || ' '; };
  const press = k => {
    if(st.locked) return;
    if(k === 'back'){ if(st.s) st.s = st.s.slice(0,-1); else st.neg = false; }
    else if(k === 'minus') st.neg = !st.neg;
    else if(k === 'ok'){ if(st.s) submit(); return; }
    else { if(st.s.length >= 7) return; st.s = (st.s==='0'?'':st.s) + k; }
    draw();
    const L = autoLen ? autoLen() : 0;
    if(L && st.s.length >= L) submit();
  };
  const submit = () => { st.locked = true; onSubmit((st.neg?-1:1)*parseInt(st.s,10)); };
  $('pad').onclick = e => { const b = e.target.closest('[data-k]'); if(b) press(b.dataset.k); };
  keyHandler = e => {
    if(/^[0-9]$/.test(e.key)) press(e.key);
    else if(e.key === '-' || e.key === 'Subtract') press('minus');
    else if(e.key === 'Backspace') press('back');
    else if(e.key === 'Enter') press('ok');
    else return false;
  };
  draw();
  return { reset(){ st.s=''; st.neg=false; st.locked=false; draw(); }, unlock(){ st.locked=false; } };
}

/* ---- экран результата ---- */
function resultScreen(o){
  // o: {title, big, stats:[[val,label]], rec, extra, again}
  setStage('<div class="result"><h2 style="margin:0">'+o.title+'</h2>'+
    '<div class="score">'+o.big+'</div><div class="rec">'+(o.rec||'')+'</div>'+
    '<div class="stats">'+(o.stats||[]).map(([v,l]) => '<div class="stat"><b>'+v+'</b><span>'+l+'</span></div>').join('')+'</div>'+
    (o.extra||'')+
    '<div class="btns" style="justify-content:center"><button class="big-btn" id="againBtn">Ещё раз</button>'+
    '<button class="ghost" id="setBtn">Настройки</button><button class="ghost" id="homeBtn">К упражнениям</button></div></div>', 'result');
  sEnd();
  $('againBtn').onclick = o.again; $('setBtn').onclick = () => openEx(cur.id); $('homeBtn').onclick = goHome;
  keyHandler = e => { if(e.key === 'Enter'){ o.again(); } else return false; };
}

/* ================= генераторы примеров ================= */
function genExample(ops, max){
  const op = pick(ops);
  let a, b, c;
  if(op === '+'){ a = rand(1, max-1); b = rand(1, max-a); c = a+b; }
  else if(op === '−'){ a = rand(2, max); b = rand(1, a); c = a-b; }
  else if(op === '×'){ const m = max > 20 ? 12 : 10; a = rand(2, max > 20 ? 12 : 9); b = rand(2, m); c = a*b; }
  else { b = rand(2, max > 20 ? 12 : 9); c = rand(2, max > 20 ? 12 : 10); a = b*c; }
  return {text: a+' '+op+' '+b, a, b, op, c};
}

/* ================= УПРАЖНЕНИЯ ================= */
const EX = [];

/* ---------- 1. Флеш-счёт ---------- */
EX.push({id:'flash', group:'count', icon:'⚡', title:'Флеш-счёт', desc:'Числа появляются на экране одно за другим — сложите их в уме.',
  setup(){
    const o = getOpts({count:5, digits:1, speed:1000, mixed:0});
    setStage('<div class="howto">Смотрите в центр экрана. Числа будут мелькать по одному — складывайте их в уме и в конце введите сумму. 5 заданий в серии. Когда получается 5 из 5 — увеличьте скорость или количество чисел.</div>'+
      '<div class="form">'+
      chipsField('count','Сколько чисел',[[3,'3'],[5,'5'],[7,'7'],[10,'10'],[15,'15']],o.count)+
      chipsField('digits','Разрядность',[[1,'однозначные'],[2,'двузначные'],[3,'трёхзначные']],o.digits)+
      chipsField('speed','Скорость показа',[[2000,'2 с'],[1500,'1,5 с'],[1000,'1 с'],[700,'0,7 с'],[500,'0,5 с'],[300,'0,3 с']],o.speed)+
      chipsField('mixed','Действия',[[0,'только +'],[1,'+ и −']],o.mixed)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const total = 5; let round = 0, right = 0; const log = [];
    const next = () => {
      if(round >= total){
        const rec = saveResult('flash', o.count+'x'+o.digits+'@'+o.speed+(o.mixed?'±':''), right, true, 'Флеш-счёт: '+right+' из '+total+' ('+o.count+' чисел, '+o.digits+'-знач., '+(o.speed/1000).toString().replace('.',',')+' с)');
        resultScreen({title:'Серия завершена', big: right+' из '+total, rec,
          stats:[[o.count,'чисел в задании'],[(o.speed/1000).toString().replace('.',',')+' с','на число']],
          extra:'<div class="seq">'+log.join('<br>')+'</div>'+(right===total?'<p><b>Отлично! Попробуйте скорость быстрее.</b></p>':''),
          again:() => this.run(o)});
        return;
      }
      round++;
      // генерация чисел
      const lo = o.digits===1 ? 1 : Math.pow(10,o.digits-1), hi = Math.pow(10,o.digits)-1;
      const nums = []; let sum = 0;
      for(let i=0;i<o.count;i++){
        let n = rand(lo,hi);
        if(o.mixed && i>0 && sum >= n && Math.random() < .4) n = -n;
        if(i>0 && Math.abs(n) === Math.abs(nums[i-1])) n = n>0 ? (n<hi?n+1:n-1) : n;
        nums.push(n); sum += n;
      }
      setStage('<div class="hud"><span>Задание <b>'+round+'</b> из '+total+'</span><span>Верно: <b>'+right+'</b></span></div><div class="huge" id="fl"></div>', 'run');
      let i = -3;
      const step = () => {
        if(!$('fl')) return;
        if(i < 0){ $('fl').innerHTML = '<span style="color:var(--muted);font-size:60px">'+(-i)+'</span>'; i++; later(step, 600); return; }
        if(i >= nums.length){ ask(); return; }
        const n = nums[i];
        $('fl').textContent = (i>0 && n>0 && o.mixed ? '+' : '') + fmt(n);
        sTick(); i++;
        later(() => { if($('fl')) $('fl').textContent = ''; }, o.speed*0.8);
        later(step, o.speed);
      };
      const ask = () => {
        setStage('<div class="hud"><span>Задание <b>'+round+'</b> из '+total+'</span><span>Верно: <b>'+right+'</b></span></div>'+
          '<div class="center"><div class="q">Сумма = ?</div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(true)+'</div>', 'run');
        numInput('ans', v => {
          const ok = v === sum;
          if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='Верно!'; }
          else { sBad(); $('fb').className='fb bad'; $('fb').textContent='Правильно: '+fmt(sum); $('ans').classList.add('shake'); }
          log.push((ok?'✅ ':'❌ ')+nums.map((n,j)=> j===0?fmt(n):(n<0?' − '+(-n):' + '+n)).join('')+' = '+sum);
          later(next, ok ? 700 : 2000);
        });
      };
      step();
    };
    next();
  }
});

/* ---------- 2. Минута счёта ---------- */
EX.push({id:'blitz', group:'count', icon:'⏱', title:'Минута счёта', desc:'Сколько примеров успеете решить за 60 секунд?',
  setup(){
    const o = getOpts({ops:'+−', level:20, time:60});
    setStage('<div class="howto">Решайте примеры как можно быстрее. Ответ проверяется сам, как только набрано нужное количество цифр. Ошибка не останавливает игру, но в зачёт идут только верные ответы.</div><div class="form">'+
      chipsField('ops','Действия',[['+','+'],['−','−'],['+−','+ и −'],['×÷','× и ÷'],['+−×÷','все четыре']],o.ops)+
      chipsField('level','Сложность',[[20,'до 20'],[100,'до 100']],o.level,'Для × и ÷: «до 20» — таблица умножения, «до 100» — до 12 × 12')+
      chipsField('time','Время',[[30,'30 с'],[60,'60 с'],[120,'2 мин']],o.time)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const ops = o.ops.split('');
    let right = 0, wrong = 0, ex = null, t0 = Date.now(), over = false;
    const mistakes = [];
    setStage('<div class="hud"><span>Верно: <b id="r">0</b> · Ошибок: <b id="w">0</b></span><span>Осталось: <b id="tl"></b></span></div><div class="bar"><i id="bar"></i></div>'+
      '<div class="center"><div class="q" id="q"></div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(false)+'</div>', 'run');
    const inp = numInput('ans', v => {
      if(over) return;
      if(v === ex.c){ right++; sOk(); $('r').textContent = right; nextQ(); }
      else { wrong++; sBad(); mistakes.push(ex.text+' = '+ex.c+' (ответ: '+fmt(v)+')'); $('w').textContent = wrong;
        $('fb').className='fb bad'; $('fb').textContent = ex.text+' = '+ex.c; $('ans').classList.add('shake');
        later(() => { $('ans') && $('ans').classList.remove('shake'); nextQ(); }, 700); }
    }, () => ex ? String(ex.c).length : 0);
    const nextQ = () => { if(over) return; let e2; do{ e2 = genExample(ops, o.level); }while(ex && e2.text === ex.text); ex = e2; $('q').textContent = ex.text+' = ?'; inp.reset(); if($('fb').className!=='fb bad') $('fb').textContent=''; later(()=>{ if($('fb')) $('fb').textContent=''; }, 650); };
    nextQ();
    every(() => {
      const left = o.time*1000 - (Date.now()-t0);
      if(!$('tl')) return;
      $('tl').textContent = Math.max(0, Math.ceil(left/1000))+' с';
      $('bar').style.width = Math.max(0, left/(o.time*10))+'%';
      if(left <= 0 && !over){
        over = true; stopAll();
        const rec = saveResult('blitz', o.ops+'/'+o.level+'/'+o.time, right, true, 'Минута счёта ('+o.ops+', до '+o.level+', '+o.time+' с): '+right+' верно, '+wrong+' ошибок');
        resultScreen({title:'Время вышло!', big: right+' <span style="font-size:22px">верно</span>', rec,
          stats:[[wrong,'ошибок'],[right? (o.time/right).toFixed(1).replace('.',',')+' с' : '—','на пример']],
          extra: mistakes.length ? '<div class="seq">Ошибки:<br>'+mistakes.join('<br>')+'</div>' : '',
          again:() => this.run(o)});
      }
    }, 100);
  }
});

/* ---------- 3. Верно или неверно ---------- */
EX.push({id:'tf', group:'count', icon:'✅', title:'Верно или неверно', desc:'Быстро оцените, правильно ли решён пример.',
  setup(){
    const o = getOpts({ops:'+−×÷', level:20});
    setStage('<div class="howto">На экране пример с ответом. Решите в уме и нажмите <b>✓ Верно</b> или <b>✗ Неверно</b>. Клавиши: стрелка вправо — верно, стрелка влево — неверно. За ошибку снимается 1 очко. 60 секунд.</div><div class="form">'+
      chipsField('ops','Действия',[['+−','+ и −'],['×÷','× и ÷'],['+−×÷','все четыре']],o.ops)+
      chipsField('level','Сложность',[[20,'до 20'],[100,'до 100']],o.level)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const ops = o.ops.split(''); let right=0, wrong=0, ex, shown, isTrue, t0=Date.now(), over=false, locked=false;
    setStage('<div class="hud"><span>Очки: <b id="sc">0</b></span><span>Осталось: <b id="tl"></b></span></div><div class="bar"><i id="bar"></i></div>'+
      '<div class="center"><div class="q" id="q"></div><div class="fb" id="fb"></div><div class="tf"><button class="no" id="no">✗</button><button class="yes" id="yes">✓</button></div></div>', 'run');
    const nextQ = () => {
      ex = genExample(ops, o.level); isTrue = Math.random() < .5; shown = ex.c;
      if(!isTrue){
        const d = ex.op==='×' ? pick([ex.a, -ex.a, ex.b, 1, -1, 10]) : pick([1,-1,2,-2,10,-10]);
        shown = ex.c + d; if(shown < 0 || shown === ex.c) shown = ex.c + 1;
      }
      $('q').textContent = ex.text+' = '+shown; locked = false;
    };
    const answer = yes => {
      if(over || locked) return; locked = true;
      const ok = yes === isTrue;
      if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='✓'; }
      else { wrong++; sBad(); $('fb').className='fb bad'; $('fb').textContent = ex.text+' = '+ex.c; }
      $('sc').textContent = right - wrong;
      later(() => { if($('fb')) $('fb').textContent=''; nextQ(); }, ok ? 250 : 900);
    };
    $('yes').onclick = () => answer(true); $('no').onclick = () => answer(false);
    keyHandler = e => { if(e.key==='ArrowRight') answer(true); else if(e.key==='ArrowLeft') answer(false); else return false; };
    nextQ();
    every(() => {
      const left = 60000 - (Date.now()-t0); if(!$('tl')) return;
      $('tl').textContent = Math.max(0,Math.ceil(left/1000))+' с'; $('bar').style.width = Math.max(0,left/600)+'%';
      if(left <= 0 && !over){
        over = true; stopAll(); const score = right - wrong;
        const rec = saveResult('tf', o.ops+'/'+o.level, score, true, 'Верно/неверно ('+o.ops+', до '+o.level+'): '+score+' очков');
        resultScreen({title:'Время вышло!', big: score+' <span style="font-size:22px">очков</span>', rec,
          stats:[[right,'верных'],[wrong,'ошибок']], again:() => this.run(o)});
      }
    }, 100);
  }
});

/* ---------- 4. Цепочка ---------- */
EX.push({id:'chain', group:'count', icon:'🔗', title:'Цепочка', desc:'Действия показываются по одному — держите результат в уме.',
  setup(){
    const o = getOpts({len:5, speed:2000, level:1});
    setStage('<div class="howto">Сначала появляется число, потом действия: «+ 4», «× 2», «− 7»… Выполняйте их по порядку в уме и в конце введите результат. Тренирует внимание и рабочую память. 5 заданий в серии.</div><div class="form">'+
      chipsField('len','Длина цепочки',[[3,'3'],[5,'5'],[7,'7'],[10,'10']],o.len)+
      chipsField('speed','Скорость',[[3000,'3 с'],[2000,'2 с'],[1500,'1,5 с'],[1000,'1 с'],[700,'0,7 с']],o.speed)+
      chipsField('level','Сложность',[[1,'+ и − до 20'],[2,'+ − × ÷ до 50'],[3,'+ − × ÷ до 100']],o.level)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const total = 5; let round = 0, right = 0; const log = [];
    const max = o.level===1 ? 20 : o.level===2 ? 50 : 100;
    const makeChain = () => {
      let v = rand(2, o.level===1 ? 10 : 20); const steps = [String(v)];
      for(let i=0;i<o.len;i++){
        const opts = [];
        if(v < max-1) opts.push('+'); if(v > 1) opts.push('−');
        if(o.level > 1){ if(v*2 <= max && v <= 12) opts.push('×'); if(v > 3 && [2,3,4,5].some(d => v%d===0)) opts.push('÷'); }
        const op = pick(opts);
        let n;
        if(op==='+') n = rand(1, Math.min(o.level===1?9:15, max-v)), v += n;
        else if(op==='−') n = rand(1, Math.min(o.level===1?9:15, v-1)), v -= n;
        else if(op==='×'){ n = rand(2, Math.max(2, Math.min(9, Math.floor(max/v)))); v *= n; }
        else { n = pick([2,3,4,5].filter(d => v%d===0)); v /= n; }
        steps.push(op+' '+n);
      }
      return {steps, v};
    };
    const next = () => {
      if(round >= total){
        const rec = saveResult('chain', o.len+'@'+o.speed+'/'+o.level, right, true, 'Цепочка: '+right+' из '+total+' (длина '+o.len+')');
        resultScreen({title:'Серия завершена', big: right+' из '+total, rec, extra:'<div class="seq">'+log.join('<br>')+'</div>', again:() => this.run(o)});
        return;
      }
      round++; const ch = makeChain();
      setStage('<div class="hud"><span>Задание <b>'+round+'</b> из '+total+'</span><span>Верно: <b>'+right+'</b></span></div><div class="huge" id="fl"></div>', 'run');
      let i = -3;
      const step = () => {
        if(!$('fl')) return;
        if(i < 0){ $('fl').innerHTML = '<span style="color:var(--muted);font-size:60px">'+(-i)+'</span>'; i++; later(step, 600); return; }
        if(i >= ch.steps.length){ ask(); return; }
        $('fl').textContent = ch.steps[i]; sTick(); i++;
        later(() => { if($('fl')) $('fl').textContent=''; }, o.speed*0.8); later(step, o.speed);
      };
      const ask = () => {
        setStage('<div class="hud"><span>Задание <b>'+round+'</b> из '+total+'</span><span>Верно: <b>'+right+'</b></span></div>'+
          '<div class="center"><div class="q">Результат = ?</div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(true)+'</div>', 'run');
        numInput('ans', v => {
          const ok = v === ch.v;
          if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='Верно!'; }
          else { sBad(); $('fb').className='fb bad'; $('fb').textContent='Правильно: '+ch.v; }
          log.push((ok?'✅ ':'❌ ')+ch.steps.join(' → ')+' = '+ch.v);
          later(next, ok ? 700 : 2200);
        });
      };
      step();
    };
    next();
  }
});

/* ---------- 5. Приёмы быстрого счёта ---------- */
const TRICKS = [
  {id:'x11', name:'Умножение на 11', rule:'Раздвиньте цифры двузначного числа и впишите между ними их сумму. Если сумма больше 9 — единицу добавьте к первой цифре.',
   ex:'36 × 11 → 3_(3+6)_6 = 396 · 78 × 11 → 7_(15)_8 → 858',
   gen(){ const a = rand(12,99); return {text:a+' × 11', c:a*11}; }},
  {id:'x5', name:'Умножение на 5', rule:'Умножить на 5 — то же, что умножить на 10 и разделить пополам.',
   ex:'46 × 5 = 460 : 2 = 230 · 37 × 5 = 370 : 2 = 185',
   gen(){ const a = rand(12,98); return {text:a+' × 5', c:a*5}; }},
  {id:'x9', name:'Умножение на 9', rule:'Умножьте на 10 и вычтите само число.',
   ex:'27 × 9 = 270 − 27 = 243',
   gen(){ const a = rand(12,59); return {text:a+' × 9', c:a*9}; }},
  {id:'x25', name:'Умножение на 25', rule:'25 — это 100 : 4. Разделите число на 4 и припишите два нуля.',
   ex:'48 × 25 = (48 : 4) × 100 = 1200 · 36 × 25 = 900',
   gen(){ const a = 4*rand(3,24); return {text:a+' × 25', c:a*25}; }},
  {id:'sq5', name:'Квадрат числа на 5', rule:'Число десятков умножьте на следующее за ним число и припишите 25.',
   ex:'35² → 3 × 4 = 12 → 1225 · 75² → 7 × 8 = 56 → 5625',
   gen(){ const d = rand(1,9); const a = d*10+5; return {text:a+'²', c:a*a}; }},
  {id:'round', name:'Сложение через круглое', rule:'Дополните одно слагаемое до круглого числа, а потом вычтите добавленное.',
   ex:'47 + 38 = 47 + 40 − 2 = 85 · 156 + 99 = 156 + 100 − 1 = 255',
   gen(){ const b = rand(1,9)*10 - rand(1,3); const a = rand(15,160); return {text:a+' + '+b, c:a+b}; }},
  {id:'sub', name:'Вычитание через круглое', rule:'Вычтите круглое число, а потом добавьте лишнее.',
   ex:'83 − 29 = 83 − 30 + 1 = 54 · 245 − 98 = 245 − 100 + 2 = 147',
   gen(){ const b = rand(2,9)*10 - rand(1,3); const a = rand(b+5, b+150); return {text:a+' − '+b, c:a-b}; }}
];
EX.push({id:'tricks', group:'count', icon:'🎩', title:'Приёмы быстрого счёта', desc:'Хитрости: ×11, ×5, ×9, ×25, квадрат числа на 5 и другие.',
  setup(){
    const o = getOpts({trick:'x11'});
    const t = TRICKS.find(x => x.id === o.trick) || TRICKS[0];
    setStage('<div class="form">'+chipsField('trick','Приём', TRICKS.map(x => [x.id, x.name]), o.trick)+'</div>'+
      '<div class="rule"><b>'+t.name+'</b>'+t.rule+'<div class="ex" style="margin-top:6px">Пример: '+t.ex+'</div></div>'+
      '<p class="muted" style="font-size:14px">10 примеров на этот приём. Время засекается — со временем старайтесь решать быстрее.</p>'+
      '<button class="big-btn" id="go">Тренировать</button>');
    bindChips(o, () => this.setup()); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const t = TRICKS.find(x => x.id === o.trick); const total = 10; let i = 0, right = 0, ex; const t0 = Date.now(); const mist = [];
    setStage('<div class="hud"><span>Пример <b id="n"></b> из '+total+'</span><span>Верно: <b id="r">0</b></span></div>'+
      '<div class="rule" style="font-size:14px"><b style="font-size:15px">'+t.name+'</b>'+t.rule+'</div>'+
      '<div class="center"><div class="q" id="q"></div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(false)+'</div>', 'run');
    const inp = numInput('ans', v => {
      const ok = v === ex.c;
      if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='Верно!'; $('r').textContent = right; }
      else { sBad(); mist.push(ex.text+' = '+ex.c); $('fb').className='fb bad'; $('fb').textContent='Правильно: '+ex.c; }
      later(nextQ, ok ? 500 : 1800);
    }, () => ex ? String(ex.c).length : 0);
    const nextQ = () => {
      if(i >= total){
        const time = Date.now() - t0;
        const rec = right === total ? saveResult('tricks', t.id, time, false, 'Приём «'+t.name+'»: 10 из 10 за '+fmtTime(time)) :
          (saveResult('tricks', t.id+'-try', right, true, 'Приём «'+t.name+'»: '+right+' из 10'), '');
        resultScreen({title:t.name, big: right+' из '+total, rec: right===total ? rec : 'Рекорд времени записывается при 10 из 10',
          stats:[[fmtTime(time),'время'],[(time/total/1000).toFixed(1).replace('.',',')+' с','на пример']],
          extra: mist.length ? '<div class="seq">Ошибки: '+mist.join(' · ')+'</div>' : '', again:() => this.run(o)});
        return;
      }
      i++; ex = t.gen(); $('n').textContent = i; $('q').textContent = ex.text+' = ?'; $('fb').textContent=''; inp.reset();
    };
    nextQ();
  }
});

/* ---------- 6. Таблицы Шульте ---------- */
const LETTERS = 'АБВГДЕЖЗИКЛМНОПРСТУФХЦЧШЭЮЯ'.split('');
EX.push({id:'schulte', group:'read', icon:'🔢', title:'Таблицы Шульте', desc:'Найдите все числа по порядку как можно быстрее. Расширяет поле зрения.',
  setup(){
    const o = getOpts({size:5, kind:'num', shuffleEach:0});
    if(o.kind==='gorbov') o.size = 7;
    setStage('<div class="howto">Смотрите в <b>центр</b> таблицы (там красная точка) и старайтесь находить числа боковым зрением, не бегая глазами. Нажимайте на них по порядку: 1, 2, 3… Расстояние до экрана — как при чтении книги.'+
      '<br><b>Красно-чёрная (Горбова — Шульте):</b> чередуйте: чёрное по возрастанию (1, 2, 3…), красное по убыванию (24, 23, 22…): 1 чёрн. → 24 красн. → 2 чёрн. → 23 красн.…</div><div class="form">'+
      chipsField('kind','Вид таблицы',[['num','числа'],['let','буквы'],['gorbov','красно-чёрная']],o.kind)+
      chipsField('size','Размер',[[3,'3×3'],[4,'4×4'],[5,'5×5'],[6,'6×6'],[7,'7×7']],o.size, o.kind==='let' ? 'Для букв — не больше 5×5' : o.kind==='gorbov' ? 'Красно-чёрная таблица — всегда 7×7 (25 чёрных и 24 красных)' : 'Новичкам и малышам — 3×3 или 4×4, классика — 5×5')+
      chipsField('shuffleEach','Сложнее',[[0,'обычно'],[1,'перемешивать после каждого нажатия']],o.shuffleEach)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o, f => { if(f==='kind'){ if(o.kind==='let' && o.size>5) o.size=5; if(o.kind==='gorbov') o.size=7; D.opts[cur.id]=o; saveD(); this.setup(); } });
    if(o.kind==='let') stage().querySelectorAll('[data-field=size] .chip').forEach(c => { if(+c.dataset.v > 5) c.disabled = true; });
    if(o.kind==='gorbov') stage().querySelectorAll('[data-field=size] .chip').forEach(c => { if(+c.dataset.v !== 7) c.disabled = true; });
    $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const N = o.size*o.size;
    let cells, order;
    if(o.kind === 'gorbov'){
      cells = []; for(let i=1;i<=25;i++) cells.push({t:String(i), red:false}); for(let i=1;i<=24;i++) cells.push({t:String(i), red:true});
      order = []; for(let i=1;i<=25;i++){ order.push(i+'b'); if(i<=24) order.push((25-i)+'r'); }
    } else if(o.kind === 'let'){
      cells = LETTERS.slice(0,N).map(t => ({t, red:false})); order = cells.map(c => c.t+'b');
    } else { cells = []; for(let i=1;i<=N;i++) cells.push({t:String(i), red:false}); order = cells.map(c => c.t+'b'); }
    shuffle(cells);
    let pos = 0, errors = 0, t0 = 0;
    const sizePx = Math.min(560, window.innerWidth - 80);
    const fs = Math.round(sizePx / o.size * 0.42);
    setStage('<div class="hud"><span class="find">Найдите: <b id="need"></b></span><span>Время: <b id="tm">0,0 с</b> · Ошибок: <b id="er">0</b></span></div>'+
      '<div class="sgrid" id="sg" style="width:'+sizePx+'px;grid-template-columns:repeat('+o.size+',1fr)"></div>', 'run');
    const draw = () => {
      $('sg').innerHTML = cells.map((c,i) => '<button class="scell'+(c.red?' red':'')+(c.done?' done':'')+'" data-i="'+i+'" style="font-size:'+fs+'px">'+c.t+'</button>').join('') + '<span class="dot"></span>';
    };
    const showNeed = () => { const n = order[pos]; $('need').innerHTML = n ? '<span style="color:'+(n.endsWith('r')?'var(--red)':'var(--ink)')+'">'+n.slice(0,-1)+'</span>' : ''; };
    draw(); showNeed();
    $('sg').onclick = e => {
      const b = e.target.closest('[data-i]'); if(!b) return;
      if(!t0) t0 = Date.now();
      const c = cells[+b.dataset.i];
      if(c.done) return;
      if(c.t + (c.red?'r':'b') === order[pos]){
        pos++; c.done = true; sTick();
        if(pos >= order.length) return finish();
        if(o.shuffleEach) shuffle(cells);
        draw(); showNeed();
      } else { errors++; $('er').textContent = errors; sBad(); b.classList.add('err'); setTimeout(() => b.classList.remove('err'), 250); }
    };
    every(() => { if(t0 && $('tm')) $('tm').textContent = fmtTime(Date.now()-t0); }, 100);
    const finish = () => {
      const time = Date.now() - t0; stopAll();
      const kindName = {num:'числа',let:'буквы',gorbov:'красно-чёрная'}[o.kind];
      const rec = saveResult('schulte', o.kind+o.size+(o.shuffleEach?'s':''), time, false, 'Шульте '+o.size+'×'+o.size+' ('+kindName+(o.shuffleEach?', перемешивание':'')+'): '+fmtTime(time)+', ошибок '+errors);
      resultScreen({title:'Таблица пройдена', big: fmtTime(time), rec, stats:[[errors,'ошибок'],[o.size+'×'+o.size, kindName]],
        extra:'<p class="muted" style="font-size:14px">Важен не один результат, а то, как время уменьшается от занятия к занятию.</p>', again:() => this.run(o)});
    };
  }
});

/* ---------- тексты для чтения (написаны специально для тренажёра) ---------- */
const TEXTS = [
  {id:'t1', level:'1–2 класс', title:'Ёжик и яблоко',
   text:'Осенью в саду упало большое красное яблоко. Ёжик увидел его из-под куста и обрадовался. Он подбежал к яблоку, наколол его на иголки и понёс домой. По дороге ёжик встретил зайчонка. Зайчонок был голодный и грустный. Ёжик подумал и отдал ему половину яблока. Зайчонок поблагодарил друга и весело ускакал. А ёжик пришёл в свою норку, съел вторую половину и уснул. Ему снился сад, полный яблок.',
   qs:[['Какого цвета было яблоко?',['красное','зелёное','жёлтое']],
       ['Кого встретил ёжик по дороге?',['зайчонка','белку','лисёнка']],
       ['Что ёжик сделал с яблоком?',['поделился с зайчонком','съел всё сам','потерял по дороге']]]},
  {id:'t2', level:'2–3 класс', title:'Как зимуют птицы',
   text:'Когда приходят холода, многие птицы улетают на юг. Там тепло и много корма. Но некоторые птицы остаются зимовать дома. Воробьи, синицы и вороны держатся поближе к людям: около домов легче найти еду. Снегири прилетают к нам с севера, и для них наша зима кажется мягкой. Зимой птицам страшен не столько мороз, сколько голод. Сытая птица хорошо переносит холод: под пушистыми перьями сохраняется тепло. Поэтому люди делают кормушки. В кормушку можно насыпать семечки, пшено или повесить кусочек несолёного сала. Хлеб давать не стоит: он быстро размокает и портится. Одна кормушка за зиму может спасти десятки птиц.',
   qs:[['Что для птиц зимой страшнее всего?',['голод','мороз','ветер']],
       ['Откуда прилетают снегири?',['с севера','с юга','из леса за рекой']],
       ['Почему птицам не стоит давать хлеб?',['он размокает и портится','он слишком твёрдый','птицы его не замечают']]]},
  {id:'t3', level:'4–5 класс', title:'Почему небо голубое',
   text:'Солнечный свет кажется нам белым, но на самом деле в нём смешаны все цвета радуги. Это легко проверить: когда солнце светит сквозь капли дождя, свет разделяется, и на небе появляется радуга. Воздух вокруг Земли состоит из крошечных частиц, которые невозможно увидеть даже в микроскоп. Когда солнечный свет проходит через воздух, эти частицы по-разному рассеивают разные цвета. Синие и голубые лучи рассеиваются сильнее всего. Они разлетаются во все стороны и заполняют всё небо, поэтому, куда бы мы ни посмотрели, мы видим голубой цвет. Вечером солнце опускается низко, и его свету приходится проходить через гораздо более толстый слой воздуха. Голубые лучи по дороге рассеиваются и теряются, а до нас доходят красные и оранжевые. Вот почему закат бывает таким ярким. На Луне воздуха нет, и небо там чёрное даже днём.',
   qs:[['Что смешано в солнечном свете?',['все цвета радуги','только белый и жёлтый','синий и зелёный']],
       ['Почему закат красный?',['свет проходит через толстый слой воздуха, и голубые лучи теряются','солнце вечером остывает','облака окрашиваются от земли']],
       ['Какого цвета небо на Луне днём?',['чёрное','голубое','оранжевое']]]},
  {id:'t4', level:'6 класс и старше', title:'Степь весной',
   text:'Весна в степи приходит стремительно. Ещё в начале марта равнина лежит под тонким слоем снега, а через несколько недель она уже покрывается молодой травой. Талая вода быстро уходит в землю, и растениям нужно успеть прорасти, зацвести и дать семена, пока почва не пересохла. Поэтому степные цветы живут торопливо. Первыми распускаются тюльпаны. В апреле и мае целые склоны становятся красными и жёлтыми, будто их раскрасили кистью. Многие садовые тюльпаны, которые сегодня продаются по всему миру, ведут своё происхождение от диких видов, растущих в горах и степях Центральной Азии. Вслед за тюльпанами зацветают ирисы, маки и ковыль. Ковыль колышется на ветру серебристыми волнами, и кажется, что по степи пробегает море. К середине лета жара выжигает траву, и степь становится жёлто-бурой. Но семена уже лежат в земле и ждут следующей весны. Так степь каждый год проживает короткую, но очень яркую жизнь.',
   qs:[['Почему степные цветы «живут торопливо»?',['нужно успеть, пока почва не пересохла','их быстро съедают животные','весной очень короткий день']],
       ['Какие цветы распускаются первыми?',['тюльпаны','маки','ирисы']],
       ['С чем сравнивается ковыль на ветру?',['с морем','с огнём','с облаками']]]}
];
const wordsOf = s => s.split(/\s+/).filter(w => /[\p{L}0-9]/u.test(w));

function textChooser(o, allowOwn){
  return chipsField('text','Текст', TEXTS.map(t => [t.id, t.title+' <span style="font-weight:400;opacity:.7">· '+t.level+'</span>']).concat(allowOwn ? [['own','свой текст']] : []), o.text)+
    (allowOwn && o.text==='own' ? '<div class="f"><div class="lbl">Вставьте текст</div><textarea id="own" placeholder="Скопируйте сюда текст из книги или учебника">'+esc(D.ownText||'')+'</textarea></div>' : '');
}
function questionsBlock(t, onDone){
  // показывает вопросы, возвращает % правильных через onDone
  const order = t.qs.map(([q,opts]) => ({q, right:opts[0], opts: shuffle(opts.slice())}));
  const ans = {};
  setStage('<div class="qs"><h3>Проверим понимание</h3>'+order.map((x,i) =>
    '<div class="qq"><b>'+(i+1)+'. '+x.q+'</b>'+x.opts.map(op => '<button class="opt" data-q="'+i+'" data-o="'+esc(op)+'">'+op+'</button>').join('')+'</div>').join('')+
    '<button class="big-btn" id="chk">Проверить</button></div>', 'run');
  stage().querySelectorAll('.opt').forEach(b => b.onclick = () => {
    const i = b.dataset.q; ans[i] = b.dataset.o;
    stage().querySelectorAll('.opt[data-q="'+i+'"]').forEach(x => x.classList.toggle('sel', x === b));
  });
  $('chk').onclick = () => {
    let ok = 0;
    order.forEach((x,i) => { if(ans[i] === x.right) ok++; });
    onDone(Math.round(ok/order.length*100), ok, order.length);
  };
}

/* ---------- 7. Проверка скорости чтения ---------- */
EX.push({id:'speed', group:'read', icon:'📏', title:'Скорость чтения', desc:'Замер: сколько слов в минуту и насколько хорошо понят текст.',
  setup(){
    const o = getOpts({text:'t1', mode:'silent'});
    setStage('<div class="howto">Нажмите «Начать» — появится текст и запустится секундомер. Читайте в своём обычном темпе, не торопитесь. Дочитали — нажмите «Прочитал». Потом будет 3 вопроса на понимание. Скорость без понимания ничего не стоит.</div><div class="form">'+
      textChooser(o, true)+
      chipsField('mode','Как читаем',[['silent','про себя'],['loud','вслух']],o.mode)+
      '</div><button class="big-btn" id="go">Начать</button>'+
      '<div class="norms"><b>Ориентир (старые школьные нормы, до 2018 г.):</b> к концу 1 класса — около 40 слов в минуту, 2 класса — 80, 3 класса — 100, дальше каждый год прибавка. Это чтение вслух; про себя обычно читают быстрее.</div>');
    bindChips(o, f => { if(f==='text') this.setup(); });
    $('go').onclick = () => this.run(o);
  },
  run(o){
    let t;
    if(o.text === 'own'){
      const s = ($('own') && $('own').value.trim()) || D.ownText || '';
      if(wordsOf(s).length < 20){ alertBox('Вставьте текст подлиннее — хотя бы 20 слов.'); return; }
      D.ownText = s; saveD(); t = {id:'own', title:'Свой текст', text:s, qs:null};
    } else t = TEXTS.find(x => x.id === o.text);
    const words = wordsOf(t.text).length;
    setStage('<div class="hud"><span>'+t.title+' · '+words+' слов</span><span>Читайте '+(o.mode==='loud'?'вслух':'про себя')+'</span></div>'+
      '<div class="text">'+t.text.split(/\n+/).map(p => '<p>'+esc(p)+'</p>').join('')+'</div>'+
      '<div class="center"><button class="big-btn" id="done">Прочитал ✓</button></div>', 'run');
    const t0 = Date.now();
    const fin = () => {
      const time = Date.now() - t0, wpm = Math.round(words / (time/60000));
      const end = (pct, ok, n) => {
        const label = 'Скорость чтения «'+t.title+'» ('+(o.mode==='loud'?'вслух':'про себя')+'): '+wpm+' сл/мин'+(pct!==null?', понимание '+pct+'%':'');
        const rec = (pct === null || pct >= 67) ? saveResult('speed', o.mode, wpm, true, label) : (saveResult('speed', o.mode+'-low', wpm, true, label), 'Рекорд скорости засчитывается, если понято хотя бы 2 вопроса из 3');
        resultScreen({title:'Результат', big: wpm+' <span style="font-size:22px">слов в минуту</span>', rec,
          stats:[[fmtTime(time),'время'],[words,'слов в тексте']].concat(pct!==null ? [[pct+'%','понимание ('+ok+' из '+n+')']] : []),
          again:() => this.run(o)});
      };
      if(t.qs) questionsBlock(t, end); else end(null);
    };
    $('done').onclick = fin;
    keyHandler = e => { if(e.key==='Enter' || e.key===' ') fin(); else return false; };
  }
});

/* ---------- 8. Бегущие слова (RSVP) ---------- */
EX.push({id:'rsvp', group:'read', icon:'🎞', title:'Бегущие слова', desc:'Слова появляются в одной точке с заданной скоростью — глазам не нужно бегать по строке.',
  setup(){
    const o = getOpts({text:'t2', wpm:150, chunk:1});
    setStage('<div class="howto">Смотрите на красную букву в центре. Слова сменяют друг друга с выбранной скоростью. Начните с комфортной скорости и каждые несколько занятий добавляйте 10–20 слов в минуту. Пробел — пауза.</div><div class="form">'+
      textChooser(o, true)+
      chipsField('wpm','Скорость (слов в минуту)',[[60,'60'],[100,'100'],[150,'150'],[200,'200'],[250,'250'],[300,'300'],[400,'400'],[500,'500']],o.wpm)+
      chipsField('chunk','Слов за раз',[[1,'1'],[2,'2'],[3,'3']],o.chunk,'2–3 слова за раз — тренировка охвата взглядом')+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o, f => { if(f==='text') this.setup(); });
    $('go').onclick = () => this.run(o);
  },
  run(o){
    let t;
    if(o.text === 'own'){
      const s = ($('own') && $('own').value.trim()) || D.ownText || '';
      if(wordsOf(s).length < 10){ alertBox('Вставьте текст — хотя бы 10 слов.'); return; }
      D.ownText = s; saveD(); t = {id:'own', title:'Свой текст', text:s, qs:null};
    } else t = TEXTS.find(x => x.id === o.text);
    const w = t.text.split(/\s+/).filter(Boolean);
    const chunks = []; for(let i=0;i<w.length;i+=o.chunk) chunks.push(w.slice(i,i+o.chunk).join(' '));
    let i = 0, paused = false, wpm = o.wpm;
    setStage('<div class="hud"><span>'+t.title+'</span><span><b id="sp">'+wpm+'</b> сл/мин · <span id="pr">0</span>%</span></div>'+
      '<div class="bar"><i id="bar" style="width:0"></i></div><div class="rsvp" id="rs"></div>'+
      '<div class="btns" style="justify-content:center"><button class="ghost" id="slow">− медленнее</button><button class="ghost" id="pause">⏸ Пауза</button><button class="ghost" id="fast">+ быстрее</button></div>', 'run');
    const orp = word => {
      const clean = word.replace(/[«»"(),.!?:;—–-]+/g, '');
      const L = clean.length, p = L <= 1 ? 0 : L <= 5 ? 1 : L <= 9 ? 2 : 3;
      const start = word.indexOf(clean.charAt(0));
      const k = start + p;
      return esc(word.slice(0,k))+'<span class="orp">'+esc(word.charAt(k))+'</span>'+esc(word.slice(k+1));
    };
    const showChunk = s => { $('rs').innerHTML = '<span style="white-space:nowrap">'+(o.chunk === 1 ? orp(s) : esc(s))+'</span>'; };
    const tick = () => {
      if(!$('rs')) return;
      if(paused) return;
      if(i >= chunks.length){
        const label = 'Бегущие слова «'+t.title+'» на '+wpm+' сл/мин';
        const end = (pct, ok, n) => {
          saveResult('rsvp', 'last', wpm, true, label+(pct!==null?', понимание '+pct+'%':''));
          resultScreen({title:'Текст прочитан', big: wpm+' <span style="font-size:22px">слов в минуту</span>',
            rec: pct===null ? '' : pct >= 67 ? 'Понимание хорошее — в следующий раз можно чуть быстрее.' : 'Понимание пока слабое — лучше немного снизить скорость.',
            stats: pct!==null ? [[pct+'%','понимание ('+ok+' из '+n+')']] : [], again:() => this.run(Object.assign(o,{wpm}))});
        };
        if(t.qs) later(() => questionsBlock(t, end), 600); else end(null);
        return;
      }
      const s = chunks[i]; showChunk(s); i++;
      $('pr').textContent = Math.round(i/chunks.length*100); $('bar').style.width = (i/chunks.length*100)+'%';
      // длинные слова и конец предложения — чуть дольше
      let ms = 60000 / wpm * s.split(' ').length;
      if(/[.!?]$/.test(s)) ms *= 1.8; else if(/[,;:—]$/.test(s)) ms *= 1.3;
      if(s.length > 10) ms *= 1.2;
      later(tick, ms);
    };
    const setPause = p => { paused = p; $('pause').textContent = p ? '▶ Продолжить' : '⏸ Пауза'; if(!p) tick(); };
    $('pause').onclick = () => setPause(!paused);
    $('slow').onclick = () => { wpm = Math.max(40, wpm-20); $('sp').textContent = wpm; };
    $('fast').onclick = () => { wpm = Math.min(900, wpm+20); $('sp').textContent = wpm; };
    keyHandler = e => { if(e.key===' ') setPause(!paused); else if(e.key==='ArrowUp') $('fast').click(); else if(e.key==='ArrowDown') $('slow').click(); else return false; };
    let c = 3; $('rs').innerHTML = '<span class="muted">'+c+'</span>';
    const cd = () => { c--; if(!$('rs')) return; if(c > 0){ $('rs').innerHTML = '<span class="muted">'+c+'</span>'; later(cd, 600); } else tick(); };
    later(cd, 600);
  }
});

/* ---------- 9. Клиновидная таблица ---------- */
EX.push({id:'wedge', group:'read', icon:'🔺', title:'Клиновидная таблица', desc:'Расширение поля зрения: читаем три знака в строке, глядя только в центр.',
  setup(){
    const o = getOpts({kind:'let', pace:2000, rows:12});
    setStage('<div class="howto">Смотрите <b>только на центральный столбик</b> (красный). Подсвеченную строку прочитайте целиком — левый, центральный и правый знак, — не переводя взгляд в стороны. С каждой строкой знаки расходятся шире. Когда не получается увидеть края — это ваша текущая граница. Со временем она отодвигается.</div><div class="form">'+
      chipsField('kind','Знаки',[['let','буквы'],['num','цифры'],['syl','слоги']],o.kind)+
      chipsField('pace','Скорость смены строк',[[3000,'3 с'],[2000,'2 с'],[1500,'1,5 с'],[1000,'1 с']],o.pace)+
      chipsField('rows','Строк',[[8,'8'],[12,'12'],[16,'16']],o.rows)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const SYL = 'ма па ра ло ну ки ты зо ве бу ли ко ре са ду ми го не жи щу ча хо фе цы'.split(' ');
    const item = () => o.kind==='num' ? rand(10,99) : o.kind==='syl' ? pick(SYL).toUpperCase() : pick(LETTERS);
    let html = '';
    for(let r=0;r<o.rows;r++){
      const gap = (2 + r*(40/(o.rows-1))).toFixed(1); // отступ в % ширины — помещается на любом экране
      html += '<div class="wrow" id="w'+r+'"><span style="margin-right:'+gap+'%">'+item()+'</span><span class="c">'+item()+'</span><span style="margin-left:'+gap+'%">'+item()+'</span></div>';
    }
    setStage('<div class="hud"><span>Смотрите в центр</span><span id="rw"></span></div><div class="wedge">'+html+'</div>'+
      '<div class="btns" style="justify-content:center"><button class="ghost" id="stopw">Стоп</button></div>', 'run');
    let r = 0;
    const step = () => {
      if(!$('w0')) return;
      stage().querySelectorAll('.wrow').forEach(x => x.classList.remove('on'));
      if(r >= o.rows){ finish(); return; }
      $('w'+r).classList.add('on'); $('w'+r).scrollIntoView({block:'center', behavior:'smooth'}); $('rw').textContent = 'Строка '+(r+1)+' из '+o.rows;
      r++; later(step, o.pace);
    };
    const finish = () => {
      stopAll();
      setStage('<div class="center"><h2>До какой строки удавалось видеть края, не двигая глазами?</h2><div class="chips" style="justify-content:center;margin:18px 0" id="lastRow">'+
        Array.from({length:o.rows},(_,i)=>'<button class="chip" data-v="'+(i+1)+'">'+(i+1)+'</button>').join('')+'</div></div>', 'run');
      $('lastRow').onclick = e => {
        const b = e.target.closest('[data-v]'); if(!b) return; const n = +b.dataset.v;
        const rec = saveResult('wedge', o.kind, n, true, 'Клиновидная таблица ('+{let:'буквы',num:'цифры',syl:'слоги'}[o.kind]+'): до '+n+'-й строки');
        resultScreen({title:'Поле зрения', big: n+'-я строка', rec, again:() => this.run(o)});
      };
    };
    $('stopw').onclick = finish;
    step();
  }
});

/* ---------- 10. Слова-вспышки ---------- */
const WORDS = [
  'дом кот лес мир сок сад нос мяч сыр лук дуб лиса стол рука нога окно луна река гора утро снег хлеб волк мост'.split(' '),
  'книга школа птица ручка весна кошка лампа ветер город сосна малина солнце машина дорога яблоко собака ворона корова бумага пальто облако радуга'.split(' '),
  'тетрадь учитель телефон карандаш картинка человек дневник медведь капуста праздник подарок ромашка лисичка пингвин верблюд апельсин'.split(' '),
  'велосипед библиотека математика холодильник путешествие воскресенье фотография космонавт перекрёсток электричка калькулятор мороженое телевизор календарь'.split(' ')
];
EX.push({id:'flashw', group:'read', icon:'👁', title:'Слова-вспышки', desc:'Слово мелькает на долю секунды — успейте его узнать.',
  setup(){
    const o = getOpts({kind:'words', start:0});
    setStage('<div class="howto">Смотрите на крестик в центре. На мгновение появится '+(o.kind==='words'?'слово':'число')+' и тут же исчезнет. '+
      (o.kind==='words'?'Выберите, какое слово было.':'Наберите число, которое увидели.')+
      ' Угадали — следующее показывается быстрее, а потом становится длиннее. 15 вспышек. Тренирует восприятие слова целиком, а не по буквам.</div><div class="form">'+
      chipsField('kind','Что показываем',[['words','слова'],['nums','числа']],o.kind)+
      chipsField('start','Начать с',[[0,'коротких'],[1,'средних'],[2,'длинных'],[3,'очень длинных']],o.start)+
      '</div><button class="big-btn" id="go">Начать</button>');
    bindChips(o, f => { if(f==='kind') this.setup(); }); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const total = 15; let n = 0, right = 0, lvl = o.start, ms = 400, streak = 0, bestMs = null, bestLvl = lvl;
    const lvlName = o.kind==='words' ? ['3–4 буквы','5–6 букв','7–8 букв','9+ букв'] : ['3 цифры','4 цифры','5 цифр','6 цифр'];
    const next = () => {
      if(n >= total){
        const rec = saveResult('flashw', o.kind, bestLvl*1000 + (1000 - (bestMs||1000)), true, 'Слова-вспышки ('+(o.kind==='words'?'слова':'числа')+'): '+right+' из '+total+', дошли до «'+lvlName[bestLvl]+'» за '+(bestMs||ms)+' мс');
        resultScreen({title:'Готово', big: right+' из '+total, rec: rec.startsWith('🏆') ? '🏆 Новый рекорд!' : rec,
          stats:[[lvlName[bestLvl],'длина'],[(bestMs||ms)+' мс','самая короткая вспышка']], again:() => this.run(o)});
        return;
      }
      n++;
      const target = o.kind==='words' ? pick(WORDS[lvl]) : String(rand(Math.pow(10,lvl+2), Math.pow(10,lvl+3)-1));
      setStage('<div class="hud"><span>Вспышка <b>'+n+'</b> из '+total+'</span><span>'+lvlName[lvl]+' · '+ms+' мс</span></div>'+
        '<div class="flashw" id="fw"><span class="fixcross">+</span></div><div id="ansBox"></div>', 'run');
      later(() => {
        if(!$('fw')) return; $('fw').textContent = target;
        later(() => {
          if(!$('fw')) return; $('fw').textContent = '#'.repeat(target.length);
          later(() => { if($('fw')) $('fw').textContent = ''; ask(target); }, 250);
        }, ms);
      }, 900);
    };
    const judge = (ok, target) => {
      if(ok){ right++; streak++; sOk(); if(bestMs === null || lvl > bestLvl || (lvl === bestLvl && ms < bestMs)){ bestMs = ms; bestLvl = lvl; }
        ms = Math.max(50, Math.round(ms*0.8)); if(streak >= 3 && ms <= 150 && lvl < 3){ lvl++; ms = 350; streak = 0; } }
      else { streak = 0; sBad(); ms = Math.min(1000, Math.round(ms*1.3)); }
      $('fw').innerHTML = '<span style="color:'+(ok?'var(--ok)':'var(--bad)')+'">'+target+'</span>';
      later(next, ok ? 600 : 1500);
    };
    const ask = target => {
      if(o.kind === 'words'){
        const same = WORDS[lvl].filter(w => w !== target);
        const near = same.filter(w => w[0] === target[0] || w.length === target.length);
        const opts = shuffle([target].concat(shuffle(near.length >= 3 ? near : same).slice(0,3)));
        $('ansBox').innerHTML = '<div class="choices">'+opts.map(w => '<button data-w="'+w+'">'+w+'</button>').join('')+'</div>';
        let done = false;
        $('ansBox').onclick = e => { const b = e.target.closest('[data-w]'); if(!b || done) return; done = true; $('ansBox').innerHTML=''; judge(b.dataset.w === target, target); };
        keyHandler = e => { const k = +e.key; if(k>=1 && k<=4 && !done){ done = true; const w = opts[k-1]; $('ansBox').innerHTML=''; judge(w === target, target); } else return false; };
      } else {
        $('ansBox').innerHTML = '<div class="center"><div class="ansline" id="ans"></div><br>'+padHTML(true)+'</div>';
        numInput('ans', v => { $('ansBox').innerHTML=''; judge(String(v) === target, target); }, () => target.length);
      }
    };
    next();
  }
});

/* ---------- маленькое сообщение вместо alert ---------- */
function alertBox(msg){
  let b = $('msgBox');
  if(!b){ b = document.createElement('div'); b.id = 'msgBox'; b.className = 'fb bad'; stage().prepend(b); }
  b.textContent = msg;
}

/* ================= главная ================= */
function renderHome(){
  const tile = e => {
    const cnt = D.history.filter(h => h.ex === e.id).length;
    return '<button class="tile" data-ex="'+e.id+'"><span class="ic">'+e.icon+'</span><b>'+e.title+'</b><span>'+e.desc+'</span>'+
      (cnt ? '<em>занятий: '+cnt+'</em>' : '')+'</button>';
  };
  $('tilesCount').innerHTML = EX.filter(e => e.group==='count').map(tile).join('');
  $('tilesRead').innerHTML = EX.filter(e => e.group==='read').map(tile).join('');
  const h = D.history;
  $('histBox').innerHTML = h.length ? '<table><tr><th>Когда</th><th>Результат</th></tr>'+h.slice(0,15).map(r =>
    '<tr><td style="white-space:nowrap">'+new Date(r.date).toLocaleString('ru-RU',{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'})+'</td><td>'+esc(r.label)+'</td></tr>').join('')+'</table>'
    : '<p class="muted">Пока нет занятий.</p>';
}
document.addEventListener('click', e => { const t = e.target.closest('[data-ex]'); if(t) openEx(t.dataset.ex); });
$('clearHist').onclick = () => { D.history = []; saveD(); renderHome(); };

goHome();
</script>
</body>
</html>
