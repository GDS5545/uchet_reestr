<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Жылдам есеп және жылдам оқу</title>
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
    <div class="logo" id="home"><b>⚡</b>Жылдам есеп және жылдам оқу</div>
    <div class="hright">
      <span>👤</span>
      <select id="profSel" title="Кім жаттығады"></select>
      <button class="iconbtn" id="addPBtn" title="Бала қосу">+</button>
      <span class="addp" id="addP"><input id="newName" placeholder="Аты" maxlength="20"><button class="iconbtn" id="addPOk">OK</button></span>
    </div>
  </header>

  <section class="screen on" id="scrHome">
    <h1>Жаттығулар</h1>
    <p class="sub">Күніне 5–10 минут аптасына бір рет бір сағаттан көбірек пайда береді. Жаттығуды таңдаңыз.</p>
    <div class="groupt">🧮 Жылдам есеп</div>
    <div class="tiles" id="tilesCount"></div>
    <div class="groupt">📖 Жылдам оқу</div>
    <div class="tiles" id="tilesRead"></div>
    <div class="card hist">
      <div class="row"><b>Соңғы сабақтар</b><button class="link" id="clearHist">тазалау</button></div>
      <div id="histBox"></div>
    </div>
  </section>

  <section class="screen" id="scrEx">
    <div class="extop"><button class="back" id="backBtn">← Артқа</button><h2 id="exTitle"></h2></div>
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
  const id = 'p'+Date.now(); profiles = [{id, name:'Оқушы'}];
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
    if(prev !== undefined) rec = '🏆 Жаңа рекорд! Бұрын: '+(higher ? prev : fmtTime(prev));
    else rec = '🏁 Осы режимдегі алғашқы нәтиже жазылды';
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
    '<div class="btns" style="justify-content:center"><button class="big-btn" id="againBtn">Тағы бір рет</button>'+
    '<button class="ghost" id="setBtn">Баптаулар</button><button class="ghost" id="homeBtn">Жаттығуларға</button></div></div>', 'result');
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
EX.push({id:'flash', group:'count', icon:'⚡', title:'Флеш-есеп', desc:'Сандар экранда бірінен соң бірі шығады — оларды ойша қосыңыз.',
  setup(){
    const o = getOpts({count:5, digits:1, speed:1000, mixed:0});
    setStage('<div class="howto">Экранның ортасына қараңыз. Сандар бір-бірлеп жылт етіп көрінеді — оларды ойша қосып, соңында қосындыны енгізіңіз. Сериясында 5 тапсырма. 5-тен 5 шықса — жылдамдықты немесе сандар санын арттырыңыз.</div>'+
      '<div class="form">'+
      chipsField('count','Неше сан',[[3,'3'],[5,'5'],[7,'7'],[10,'10'],[15,'15']],o.count)+
      chipsField('digits','Таңба саны',[[1,'бір таңбалы'],[2,'екі таңбалы'],[3,'үш таңбалы']],o.digits)+
      chipsField('speed','Көрсету жылдамдығы',[[2000,'2 с'],[1500,'1,5 с'],[1000,'1 с'],[700,'0,7 с'],[500,'0,5 с'],[300,'0,3 с']],o.speed)+
      chipsField('mixed','Амалдар',[[0,'тек +'],[1,'+ және −']],o.mixed)+
      '</div><button class="big-btn" id="go">Бастау</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const total = 5; let round = 0, right = 0; const log = [];
    const next = () => {
      if(round >= total){
        const rec = saveResult('flash', o.count+'x'+o.digits+'@'+o.speed+(o.mixed?'±':''), right, true, 'Флеш-есеп: '+right+' / '+total+' ('+o.count+' сан, '+o.digits+' таңбалы, '+(o.speed/1000).toString().replace('.',',')+' с)');
        resultScreen({title:'Серия аяқталды', big: right+' / '+total, rec,
          stats:[[o.count,'тапсырмадағы сан'],[(o.speed/1000).toString().replace('.',',')+' с','бір санға']],
          extra:'<div class="seq">'+log.join('<br>')+'</div>'+(right===total?'<p><b>Керемет! Жылдамырақ көріңіз.</b></p>':''),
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
      setStage('<div class="hud"><span>Тапсырма <b>'+round+'</b> / '+total+'</span><span>Дұрыс: <b>'+right+'</b></span></div><div class="huge" id="fl"></div>', 'run');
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
        setStage('<div class="hud"><span>Тапсырма <b>'+round+'</b> / '+total+'</span><span>Дұрыс: <b>'+right+'</b></span></div>'+
          '<div class="center"><div class="q">Қосынды = ?</div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(true)+'</div>', 'run');
        numInput('ans', v => {
          const ok = v === sum;
          if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='Дұрыс!'; }
          else { sBad(); $('fb').className='fb bad'; $('fb').textContent='Дұрысы: '+fmt(sum); $('ans').classList.add('shake'); }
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
EX.push({id:'blitz', group:'count', icon:'⏱', title:'Бір минуттық есеп', desc:'60 секундта неше мысал шығарып үлгересіз?',
  setup(){
    const o = getOpts({ops:'+−', level:20, time:60});
    setStage('<div class="howto">Мысалдарды мүмкіндігінше жылдам шығарыңыз. Қажетті цифрлар терілген бойда жауап өзі тексеріледі. Қате ойынды тоқтатпайды, бірақ тек дұрыс жауаптар саналады.</div><div class="form">'+
      chipsField('ops','Амалдар',[['+','+'],['−','−'],['+−','+ және −'],['×÷','× және ÷'],['+−×÷','төртеуі де']],o.ops)+
      chipsField('level','Қиындығы',[[20,'20-ға дейін'],[100,'100-ге дейін']],o.level,'× және ÷ үшін: «20-ға дейін» — көбейту кестесі, «100-ге дейін» — 12 × 12-ге дейін')+
      chipsField('time','Уақыт',[[30,'30 с'],[60,'60 с'],[120,'2 мин']],o.time)+
      '</div><button class="big-btn" id="go">Бастау</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const ops = o.ops.split('');
    let right = 0, wrong = 0, ex = null, t0 = Date.now(), over = false;
    const mistakes = [];
    setStage('<div class="hud"><span>Дұрыс: <b id="r">0</b> · Қате: <b id="w">0</b></span><span>Қалды: <b id="tl"></b></span></div><div class="bar"><i id="bar"></i></div>'+
      '<div class="center"><div class="q" id="q"></div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(false)+'</div>', 'run');
    const inp = numInput('ans', v => {
      if(over) return;
      if(v === ex.c){ right++; sOk(); $('r').textContent = right; nextQ(); }
      else { wrong++; sBad(); mistakes.push(ex.text+' = '+ex.c+' (жауап: '+fmt(v)+')'); $('w').textContent = wrong;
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
        const rec = saveResult('blitz', o.ops+'/'+o.level+'/'+o.time, right, true, 'Бір минуттық есеп ('+o.ops+', шегі '+o.level+', '+o.time+' с): '+right+' дұрыс, '+wrong+' қате');
        resultScreen({title:'Уақыт бітті!', big: right+' <span style="font-size:22px">дұрыс</span>', rec,
          stats:[[wrong,'қате'],[right? (o.time/right).toFixed(1).replace('.',',')+' с' : '—','бір мысалға']],
          extra: mistakes.length ? '<div class="seq">Қателер:<br>'+mistakes.join('<br>')+'</div>' : '',
          again:() => this.run(o)});
      }
    }, 100);
  }
});

/* ---------- 3. Верно или неверно ---------- */
EX.push({id:'tf', group:'count', icon:'✅', title:'Дұрыс па, қате ме', desc:'Мысалдың дұрыс шешілгенін тез бағалаңыз.',
  setup(){
    const o = getOpts({ops:'+−×÷', level:20});
    setStage('<div class="howto">Экранда жауабы бар мысал. Ойша шешіп, <b>✓ Дұрыс</b> немесе <b>✗ Қате</b> батырмасын басыңыз. Пернелер: оңға бағыттауыш — дұрыс, солға — қате. Қате үшін 1 ұпай алынады. 60 секунд.</div><div class="form">'+
      chipsField('ops','Амалдар',[['+−','+ және −'],['×÷','× және ÷'],['+−×÷','төртеуі де']],o.ops)+
      chipsField('level','Қиындығы',[[20,'20-ға дейін'],[100,'100-ге дейін']],o.level)+
      '</div><button class="big-btn" id="go">Бастау</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const ops = o.ops.split(''); let right=0, wrong=0, ex, shown, isTrue, t0=Date.now(), over=false, locked=false;
    setStage('<div class="hud"><span>Ұпай: <b id="sc">0</b></span><span>Қалды: <b id="tl"></b></span></div><div class="bar"><i id="bar"></i></div>'+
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
        const rec = saveResult('tf', o.ops+'/'+o.level, score, true, 'Дұрыс/қате ('+o.ops+', шегі '+o.level+'): '+score+' ұпай');
        resultScreen({title:'Уақыт бітті!', big: score+' <span style="font-size:22px">ұпай</span>', rec,
          stats:[[right,'дұрыс'],[wrong,'қате']], again:() => this.run(o)});
      }
    }, 100);
  }
});

/* ---------- 4. Цепочка ---------- */
EX.push({id:'chain', group:'count', icon:'🔗', title:'Тізбек', desc:'Амалдар бір-бірлеп көрсетіледі — нәтижені ойда ұстаңыз.',
  setup(){
    const o = getOpts({len:5, speed:2000, level:1});
    setStage('<div class="howto">Алдымен сан, содан кейін амалдар шығады: «+ 4», «× 2», «− 7»… Оларды ойша ретімен орындап, соңында нәтижені енгізіңіз. Зейін мен жұмыс жадын жаттықтырады. Сериясында 5 тапсырма.</div><div class="form">'+
      chipsField('len','Тізбек ұзындығы',[[3,'3'],[5,'5'],[7,'7'],[10,'10']],o.len)+
      chipsField('speed','Жылдамдық',[[3000,'3 с'],[2000,'2 с'],[1500,'1,5 с'],[1000,'1 с'],[700,'0,7 с']],o.speed)+
      chipsField('level','Қиындығы',[[1,'+ және −, 20-ға дейін'],[2,'+ − × ÷, 50-ге дейін'],[3,'+ − × ÷, 100-ге дейін']],o.level)+
      '</div><button class="big-btn" id="go">Бастау</button>');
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
        const rec = saveResult('chain', o.len+'@'+o.speed+'/'+o.level, right, true, 'Тізбек: '+right+' / '+total+' (ұзындығы '+o.len+')');
        resultScreen({title:'Серия аяқталды', big: right+' / '+total, rec, extra:'<div class="seq">'+log.join('<br>')+'</div>', again:() => this.run(o)});
        return;
      }
      round++; const ch = makeChain();
      setStage('<div class="hud"><span>Тапсырма <b>'+round+'</b> / '+total+'</span><span>Дұрыс: <b>'+right+'</b></span></div><div class="huge" id="fl"></div>', 'run');
      let i = -3;
      const step = () => {
        if(!$('fl')) return;
        if(i < 0){ $('fl').innerHTML = '<span style="color:var(--muted);font-size:60px">'+(-i)+'</span>'; i++; later(step, 600); return; }
        if(i >= ch.steps.length){ ask(); return; }
        $('fl').textContent = ch.steps[i]; sTick(); i++;
        later(() => { if($('fl')) $('fl').textContent=''; }, o.speed*0.8); later(step, o.speed);
      };
      const ask = () => {
        setStage('<div class="hud"><span>Тапсырма <b>'+round+'</b> / '+total+'</span><span>Дұрыс: <b>'+right+'</b></span></div>'+
          '<div class="center"><div class="q">Нәтиже = ?</div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(true)+'</div>', 'run');
        numInput('ans', v => {
          const ok = v === ch.v;
          if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='Дұрыс!'; }
          else { sBad(); $('fb').className='fb bad'; $('fb').textContent='Дұрысы: '+ch.v; }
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
  {id:'x11', name:'11-ге көбейту', rule:'Екі таңбалы санның цифрларын ажыратып, арасына олардың қосындысын жазыңыз. Қосынды 9-дан үлкен болса, бірлікті бірінші цифрға қосыңыз.',
   ex:'36 × 11 → 3_(3+6)_6 = 396 · 78 × 11 → 7_(15)_8 → 858',
   gen(){ const a = rand(12,99); return {text:a+' × 11', c:a*11}; }},
  {id:'x5', name:'5-ке көбейту', rule:'5-ке көбейту — 10-ға көбейтіп, екіге бөлумен бірдей.',
   ex:'46 × 5 = 460 : 2 = 230 · 37 × 5 = 370 : 2 = 185',
   gen(){ const a = rand(12,98); return {text:a+' × 5', c:a*5}; }},
  {id:'x9', name:'9-ға көбейту', rule:'10-ға көбейтіп, санның өзін алып тастаңыз.',
   ex:'27 × 9 = 270 − 27 = 243',
   gen(){ const a = rand(12,59); return {text:a+' × 9', c:a*9}; }},
  {id:'x25', name:'25-ке көбейту', rule:'25 — бұл 100 : 4. Санды 4-ке бөліп, соңына екі нөл жазыңыз.',
   ex:'48 × 25 = (48 : 4) × 100 = 1200 · 36 × 25 = 900',
   gen(){ const a = 4*rand(3,24); return {text:a+' × 25', c:a*25}; }},
  {id:'sq5', name:'5-пен аяқталатын санның квадраты', rule:'Ондықтар санын келесі санға көбейтіп, соңына 25 жазыңыз.',
   ex:'35² → 3 × 4 = 12 → 1225 · 75² → 7 × 8 = 56 → 5625',
   gen(){ const d = rand(1,9); const a = d*10+5; return {text:a+'²', c:a*a}; }},
  {id:'round', name:'Дөңгелек сан арқылы қосу', rule:'Бір қосылғышты дөңгелек санға дейін толықтырып, қосылғанды кейін алып тастаңыз.',
   ex:'47 + 38 = 47 + 40 − 2 = 85 · 156 + 99 = 156 + 100 − 1 = 255',
   gen(){ const b = rand(1,9)*10 - rand(1,3); const a = rand(15,160); return {text:a+' + '+b, c:a+b}; }},
  {id:'sub', name:'Дөңгелек сан арқылы азайту', rule:'Дөңгелек санды алып, артығын кейін қосыңыз.',
   ex:'83 − 29 = 83 − 30 + 1 = 54 · 245 − 98 = 245 − 100 + 2 = 147',
   gen(){ const b = rand(2,9)*10 - rand(1,3); const a = rand(b+5, b+150); return {text:a+' − '+b, c:a-b}; }}
];
EX.push({id:'tricks', group:'count', icon:'🎩', title:'Жылдам есептеу тәсілдері', desc:'Тәсілдер: ×11, ×5, ×9, ×25, 5-пен аяқталатын санның квадраты және басқалар.',
  setup(){
    const o = getOpts({trick:'x11'});
    const t = TRICKS.find(x => x.id === o.trick) || TRICKS[0];
    setStage('<div class="form">'+chipsField('trick','Тәсіл', TRICKS.map(x => [x.id, x.name]), o.trick)+'</div>'+
      '<div class="rule"><b>'+t.name+'</b>'+t.rule+'<div class="ex" style="margin-top:6px">Мысал: '+t.ex+'</div></div>'+
      '<p class="muted" style="font-size:14px">Осы тәсілге 10 мысал. Уақыт өлшенеді — бірте-бірте жылдамырақ шығаруға тырысыңыз.</p>'+
      '<button class="big-btn" id="go">Жаттығу</button>');
    bindChips(o, () => this.setup()); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const t = TRICKS.find(x => x.id === o.trick); const total = 10; let i = 0, right = 0, ex; const t0 = Date.now(); const mist = [];
    setStage('<div class="hud"><span>Мысал <b id="n"></b> / '+total+'</span><span>Дұрыс: <b id="r">0</b></span></div>'+
      '<div class="rule" style="font-size:14px"><b style="font-size:15px">'+t.name+'</b>'+t.rule+'</div>'+
      '<div class="center"><div class="q" id="q"></div><div class="ansline" id="ans"></div><div class="fb" id="fb"></div>'+padHTML(false)+'</div>', 'run');
    const inp = numInput('ans', v => {
      const ok = v === ex.c;
      if(ok){ right++; sOk(); $('fb').className='fb ok'; $('fb').textContent='Дұрыс!'; $('r').textContent = right; }
      else { sBad(); mist.push(ex.text+' = '+ex.c); $('fb').className='fb bad'; $('fb').textContent='Дұрысы: '+ex.c; }
      later(nextQ, ok ? 500 : 1800);
    }, () => ex ? String(ex.c).length : 0);
    const nextQ = () => {
      if(i >= total){
        const time = Date.now() - t0;
        const rec = right === total ? saveResult('tricks', t.id, time, false, '«'+t.name+'» тәсілі: 10 / 10, '+fmtTime(time)) :
          (saveResult('tricks', t.id+'-try', right, true, '«'+t.name+'» тәсілі: '+right+' / 10'), '');
        resultScreen({title:t.name, big: right+' / '+total, rec: right===total ? rec : 'Уақыт рекорды 10 / 10 болғанда жазылады',
          stats:[[fmtTime(time),'уақыт'],[(time/total/1000).toFixed(1).replace('.',',')+' с','бір мысалға']],
          extra: mist.length ? '<div class="seq">Қателер: '+mist.join(' · ')+'</div>' : '', again:() => this.run(o)});
        return;
      }
      i++; ex = t.gen(); $('n').textContent = i; $('q').textContent = ex.text+' = ?'; $('fb').textContent=''; inp.reset();
    };
    nextQ();
  }
});

/* ---------- 6. Таблицы Шульте ---------- */
const LETTERS = 'АӘБВГҒДЕЖЗИЙКҚЛМНҢОӨПРСТУ'.split('');
EX.push({id:'schulte', group:'read', icon:'🔢', title:'Шульте кестелері', desc:'Барлық сандарды ретімен мүмкіндігінше жылдам табыңыз. Көру аясын кеңейтеді.',
  setup(){
    const o = getOpts({size:5, kind:'num', shuffleEach:0});
    if(o.kind==='gorbov') o.size = 7;
    setStage('<div class="howto">Кестенің <b>ортасына</b> (қызыл нүкте тұрған жерге) қарап, көзіңізді жүгіртпей, сандарды шеткі көрумен табуға тырысыңыз. Оларды ретімен басыңыз: 1, 2, 3… Экранға дейінгі қашықтық — кітап оқығандағыдай.'+
      '<br><b>Қызыл-қара (Горбов — Шульте):</b> кезектестіріңіз: қараны өсу ретімен (1, 2, 3…), қызылды кему ретімен (24, 23, 22…): 1 қара → 24 қызыл → 2 қара → 23 қызыл…</div><div class="form">'+
      chipsField('kind','Кесте түрі',[['num','сандар'],['let','әріптер'],['gorbov','қызыл-қара']],o.kind)+
      chipsField('size','Өлшемі',[[3,'3×3'],[4,'4×4'],[5,'5×5'],[6,'6×6'],[7,'7×7']],o.size, o.kind==='let' ? 'Әріптер үшін — 5×5-тен аспайды' : o.kind==='gorbov' ? 'Қызыл-қара кесте — әрқашан 7×7 (25 қара және 24 қызыл)' : 'Бастаушылар мен кішкентайларға — 3×3 немесе 4×4, классика — 5×5')+
      chipsField('shuffleEach','Қиынырақ',[[0,'қалыпты'],[1,'әр басқаннан кейін араластыру']],o.shuffleEach)+
      '</div><button class="big-btn" id="go">Бастау</button>');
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
    setStage('<div class="hud"><span class="find">Табыңыз: <b id="need"></b></span><span>Уақыт: <b id="tm">0,0 с</b> · Қате: <b id="er">0</b></span></div>'+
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
      const kindName = {num:'сандар',let:'әріптер',gorbov:'қызыл-қара'}[o.kind];
      const rec = saveResult('schulte', o.kind+o.size+(o.shuffleEach?'s':''), time, false, 'Шульте '+o.size+'×'+o.size+' ('+kindName+(o.shuffleEach?', араластыру':'')+'): '+fmtTime(time)+', қате '+errors);
      resultScreen({title:'Кесте аяқталды', big: fmtTime(time), rec, stats:[[errors,'қате'],[o.size+'×'+o.size, kindName]],
        extra:'<p class="muted" style="font-size:14px">Бір нәтиже емес, уақыттың сабақтан сабаққа қалай азаятыны маңызды.</p>', again:() => this.run(o)});
    };
  }
});

/* ---------- тексты для чтения (написаны специально для тренажёра) ---------- */
const TEXTS = [
  {id:'t1', level:'1–2 сынып', title:'Кірпі мен алма',
   text:'Күзде бақшаға үлкен қызыл алма құлап түсті. Кірпі оны бұтаның астынан көріп, қуанып кетті. Ол алмаға жүгіріп барып, оны инелеріне шаншып, үйіне алып жүрді. Жолда кірпі көжекті кездестірді. Көжек аш әрі мұңды еді. Кірпі ойланып, оған алманың жартысын берді. Көжек досына рахмет айтып, көңілді секіріп кетті. Ал кірпі ініне келіп, екінші жартысын жеп, ұйықтап қалды. Түсінде алмаға толы бақты көрді.',
   qs:[['Алма қандай түсті еді?',['қызыл','жасыл','сары']],
       ['Кірпі жолда кімді кездестірді?',['көжекті','тиінді','түлкінің баласын']],
       ['Кірпі алманы не істеді?',['көжекпен бөлісті','бәрін өзі жеді','жолда жоғалтып алды']]]},
  {id:'t2', level:'2–3 сынып', title:'Құстар қалай қыстайды',
   text:'Суық түскенде көптеген құстар оңтүстікке ұшып кетеді. Онда жылы және жем көп. Бірақ кейбір құстар қыстауға қалады. Торғайлар, шымшықтар мен қарғалар адамдарға жақын жүреді: үйлердің маңынан жем табу оңайырақ. Суықторғайлар бізге солтүстіктен ұшып келеді, олар үшін біздің қыс жұмсақ болып көрінеді. Қыста құстарға аяздан гөрі аштық қорқынышты. Тоқ құс суыққа жақсы шыдайды: үлпілдек қауырсындарының астында жылу сақталады. Сондықтан адамдар жемсауыт жасайды. Жемсауытқа күнбағыс дәнін, тары салуға немесе тұзсыз майдың кесегін іліп қоюға болады. Нан беруге болмайды: ол тез суланып, бұзылады. Бір жемсауыт қыс бойы ондаған құсты құтқара алады.',
   qs:[['Қыста құстар үшін ең қорқыныштысы не?',['аштық','аяз','жел']],
       ['Суықторғайлар қайдан ұшып келеді?',['солтүстіктен','оңтүстіктен','өзеннің арғы бетіндегі орманнан']],
       ['Неліктен құстарға нан беруге болмайды?',['ол суланып, бұзылады','ол тым қатты','құстар оны байқамайды']]]},
  {id:'t3', level:'4–5 сынып', title:'Аспан неге көгілдір',
   text:'Күн сәулесі бізге ақ болып көрінеді, бірақ шын мәнінде онда кемпірқосақтың барлық түстері араласқан. Мұны тексеру оңай: күн жаңбыр тамшылары арқылы түскенде, жарық бөлініп, аспанда кемпірқосақ пайда болады. Жерді қоршаған ауа микроскоппен де көрінбейтін ұсақ бөлшектерден тұрады. Күн сәулесі ауадан өткенде, бұл бөлшектер әр түсті әртүрлі шашыратады. Көк және көгілдір сәулелер бәрінен күшті шашырайды. Олар жан-жаққа тарап, бүкіл аспанды толтырады, сондықтан қайда қарасақ та, көгілдір түсті көреміз. Кешке күн төмен түседі, оның жарығы ауаның әлдеқайда қалың қабатынан өтуі керек. Көгілдір сәулелер жолда шашырап, жоғалады, ал бізге қызыл және сарғылт сәулелер жетеді. Міне, сондықтан күн батуы соншалық жарқын болады. Айда ауа жоқ, сондықтан ондағы аспан күндіз де қара.',
   qs:[['Күн сәулесінде не араласқан?',['кемпірқосақтың барлық түстері','тек ақ пен сары','көк пен жасыл']],
       ['Күн батуы неге қызыл?',['жарық ауаның қалың қабатынан өтіп, көгілдір сәулелер жоғалады','кешке күн суиды','бұлттар жерден боялады']],
       ['Айда күндіз аспан қандай түсті?',['қара','көгілдір','қызғылт сары']]]},
  {id:'t4', level:'6 сынып және жоғары', title:'Көктемгі дала',
   text:'Далаға көктем тез келеді. Наурыздың басында жазық әлі жұқа қармен жабылып жатады, ал бірнеше аптадан кейін жас шөппен көмкеріледі. Еріген су жерге тез сіңеді, сондықтан өсімдіктер топырақ кеуіп кеткенше өсіп шығып, гүлдеп, тұқым беріп үлгеруі керек. Сол себепті дала гүлдері асығыс өмір сүреді. Алдымен қызғалдақтар ашылады. Сәуір мен мамырда тұтас беткейлер қылқаламмен боялғандай қызыл және сары түске енеді. Бүгінде бүкіл әлемде сатылатын көптеген бақ қызғалдақтары Орталық Азияның таулары мен далаларында өсетін жабайы түрлерден тараған. Қызғалдақтардан кейін құртқашаш, көкнәр және селеу гүлдейді. Селеу желмен күміс толқындай тербеледі, дала бойымен теңіз жүгіріп өтіп жатқандай көрінеді. Жаздың ортасына қарай аптап ыстық шөпті күйдіріп, дала сарғыш-қоңыр түске енеді. Бірақ тұқымдар жерде жатып, келесі көктемді күтеді. Осылайша дала жыл сайын қысқа, бірақ өте жарқын өмір сүреді.',
   qs:[['Неліктен дала гүлдері «асығыс өмір сүреді»?',['топырақ кеуіп кеткенше үлгеруі керек','оларды жануарлар тез жеп қояды','көктемде күн өте қысқа']],
       ['Алдымен қандай гүлдер ашылады?',['қызғалдақтар','көкнәрлер','құртқашаштар']],
       ['Желдегі селеу немен салыстырылады?',['теңізбен','отпен','бұлттармен']]]}
];
const wordsOf = s => s.split(/\s+/).filter(w => /[\p{L}0-9]/u.test(w));

function textChooser(o, allowOwn){
  return chipsField('text','Мәтін', TEXTS.map(t => [t.id, t.title+' <span style="font-weight:400;opacity:.7">· '+t.level+'</span>']).concat(allowOwn ? [['own','өз мәтінім']] : []), o.text)+
    (allowOwn && o.text==='own' ? '<div class="f"><div class="lbl">Мәтінді қойыңыз</div><textarea id="own" placeholder="Кітаптан немесе оқулықтан мәтінді осында көшіріңіз">'+esc(D.ownText||'')+'</textarea></div>' : '');
}
function questionsBlock(t, onDone){
  // показывает вопросы, возвращает % правильных через onDone
  const order = t.qs.map(([q,opts]) => ({q, right:opts[0], opts: shuffle(opts.slice())}));
  const ans = {};
  setStage('<div class="qs"><h3>Түсінуді тексерейік</h3>'+order.map((x,i) =>
    '<div class="qq"><b>'+(i+1)+'. '+x.q+'</b>'+x.opts.map(op => '<button class="opt" data-q="'+i+'" data-o="'+esc(op)+'">'+op+'</button>').join('')+'</div>').join('')+
    '<button class="big-btn" id="chk">Тексеру</button></div>', 'run');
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
EX.push({id:'speed', group:'read', icon:'📏', title:'Оқу жылдамдығы', desc:'Өлшеу: минутына неше сөз және мәтін қаншалықты түсінілді.',
  setup(){
    const o = getOpts({text:'t1', mode:'silent'});
    setStage('<div class="howto">«Бастау» батырмасын басыңыз — мәтін шығып, секундомер іске қосылады. Әдеттегі қарқыныңызбен, асықпай оқыңыз. Оқып болған соң «Оқыдым» батырмасын басыңыз. Содан кейін түсінуге 3 сұрақ болады. Түсінбей оқудың пайдасы жоқ.</div><div class="form">'+
      textChooser(o, true)+
      chipsField('mode','Қалай оқимыз',[['silent','іштей'],['loud','дауыстап']],o.mode)+
      '</div><button class="big-btn" id="go">Бастау</button>'+
      '<div class="norms"><b>Бағдар (орыс мектептерінің ескі нормалары, 2018 жылға дейін):</b> 1-сынып соңында — минутына шамамен 40 сөз, 2-сынып — 80, 3-сынып — 100, әрі қарай жыл сайын өседі. Бұл — орыс тіліндегі дауыстап оқу; қазақ тіліндегі мәтіндер үшін сандар басқаша болуы мүмкін.</div>');
    bindChips(o, f => { if(f==='text') this.setup(); });
    $('go').onclick = () => this.run(o);
  },
  run(o){
    let t;
    if(o.text === 'own'){
      const s = ($('own') && $('own').value.trim()) || D.ownText || '';
      if(wordsOf(s).length < 20){ alertBox('Ұзынырақ мәтін қойыңыз — кемінде 20 сөз.'); return; }
      D.ownText = s; saveD(); t = {id:'own', title:'Өз мәтінім', text:s, qs:null};
    } else t = TEXTS.find(x => x.id === o.text);
    const words = wordsOf(t.text).length;
    setStage('<div class="hud"><span>'+t.title+' · '+words+' сөз</span><span>Оқыңыз: '+(o.mode==='loud'?'дауыстап':'іштей')+'</span></div>'+
      '<div class="text">'+t.text.split(/\n+/).map(p => '<p>'+esc(p)+'</p>').join('')+'</div>'+
      '<div class="center"><button class="big-btn" id="done">Оқыдым ✓</button></div>', 'run');
    const t0 = Date.now();
    const fin = () => {
      const time = Date.now() - t0, wpm = Math.round(words / (time/60000));
      const end = (pct, ok, n) => {
        const label = 'Оқу жылдамдығы «'+t.title+'» ('+(o.mode==='loud'?'дауыстап':'іштей')+'): '+wpm+' сөз/мин'+(pct!==null?', түсіну '+pct+'%':'');
        const rec = (pct === null || pct >= 67) ? saveResult('speed', o.mode, wpm, true, label) : (saveResult('speed', o.mode+'-low', wpm, true, label), 'Жылдамдық рекорды 3 сұрақтың кемінде 2-еуі түсінілсе ғана саналады');
        resultScreen({title:'Нәтиже', big: wpm+' <span style="font-size:22px">сөз минутына</span>', rec,
          stats:[[fmtTime(time),'уақыт'],[words,'мәтіндегі сөз']].concat(pct!==null ? [[pct+'%','түсіну ('+ok+' / '+n+')']] : []),
          again:() => this.run(o)});
      };
      if(t.qs) questionsBlock(t, end); else end(null);
    };
    $('done').onclick = fin;
    keyHandler = e => { if(e.key==='Enter' || e.key===' ') fin(); else return false; };
  }
});

/* ---------- 8. Бегущие слова (RSVP) ---------- */
EX.push({id:'rsvp', group:'read', icon:'🎞', title:'Жүгірмелі сөздер', desc:'Сөздер бір нүктеде берілген жылдамдықпен шығады — көзге жол бойымен жүгірудің қажеті жоқ.',
  setup(){
    const o = getOpts({text:'t2', wpm:150, chunk:1});
    setStage('<div class="howto">Ортадағы қызыл әріпке қараңыз. Сөздер таңдалған жылдамдықпен ауысып отырады. Ыңғайлы жылдамдықтан бастап, бірнеше сабақ сайын минутына 10–20 сөз қосыңыз. Бос орын пернесі — үзіліс.</div><div class="form">'+
      textChooser(o, true)+
      chipsField('wpm','Жылдамдық (минутына сөз)',[[60,'60'],[100,'100'],[150,'150'],[200,'200'],[250,'250'],[300,'300'],[400,'400'],[500,'500']],o.wpm)+
      chipsField('chunk','Бір реттегі сөз',[[1,'1'],[2,'2'],[3,'3']],o.chunk,'Бір реттегі 2–3 сөз — көзбен қамтуды жаттықтырады')+
      '</div><button class="big-btn" id="go">Бастау</button>');
    bindChips(o, f => { if(f==='text') this.setup(); });
    $('go').onclick = () => this.run(o);
  },
  run(o){
    let t;
    if(o.text === 'own'){
      const s = ($('own') && $('own').value.trim()) || D.ownText || '';
      if(wordsOf(s).length < 10){ alertBox('Мәтін қойыңыз — кемінде 10 сөз.'); return; }
      D.ownText = s; saveD(); t = {id:'own', title:'Өз мәтінім', text:s, qs:null};
    } else t = TEXTS.find(x => x.id === o.text);
    const w = t.text.split(/\s+/).filter(Boolean);
    const chunks = []; for(let i=0;i<w.length;i+=o.chunk) chunks.push(w.slice(i,i+o.chunk).join(' '));
    let i = 0, paused = false, wpm = o.wpm;
    setStage('<div class="hud"><span>'+t.title+'</span><span><b id="sp">'+wpm+'</b> сөз/мин · <span id="pr">0</span>%</span></div>'+
      '<div class="bar"><i id="bar" style="width:0"></i></div><div class="rsvp" id="rs"></div>'+
      '<div class="btns" style="justify-content:center"><button class="ghost" id="slow">− баяуырақ</button><button class="ghost" id="pause">⏸ Үзіліс</button><button class="ghost" id="fast">+ жылдамырақ</button></div>', 'run');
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
        const label = 'Жүгірмелі сөздер «'+t.title+'», '+wpm+' сөз/мин';
        const end = (pct, ok, n) => {
          saveResult('rsvp', 'last', wpm, true, label+(pct!==null?', түсіну '+pct+'%':''));
          resultScreen({title:'Мәтін оқылды', big: wpm+' <span style="font-size:22px">сөз минутына</span>',
            rec: pct===null ? '' : pct >= 67 ? 'Түсіну жақсы — келесіде сәл жылдамырақ болады.' : 'Түсіну әзірге әлсіз — жылдамдықты сәл төмендеткен дұрыс.',
            stats: pct!==null ? [[pct+'%','түсіну ('+ok+' / '+n+')']] : [], again:() => this.run(Object.assign(o,{wpm}))});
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
    const setPause = p => { paused = p; $('pause').textContent = p ? '▶ Жалғастыру' : '⏸ Үзіліс'; if(!p) tick(); };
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
EX.push({id:'wedge', group:'read', icon:'🔺', title:'Сына тәрізді кесте', desc:'Көру аясын кеңейту: тек ортаға қарап, жолдағы үш таңбаны оқимыз.',
  setup(){
    const o = getOpts({kind:'let', pace:2000, rows:12});
    setStage('<div class="howto"><b>Тек ортаңғы бағанға</b> (қызыл) қараңыз. Белгіленген жолды толық оқыңыз — сол, ортаңғы және оң таңбаны — көзді жан-жаққа бұрмай. Әр жол сайын таңбалар кеңірек алшақтайды. Шеттерін көре алмай қалсаңыз — бұл сіздің қазіргі шегіңіз. Уақыт өте ол кеңейеді.</div><div class="form">'+
      chipsField('kind','Таңбалар',[['let','әріптер'],['num','цифрлар'],['syl','буындар']],o.kind)+
      chipsField('pace','Жолдардың ауысу жылдамдығы',[[3000,'3 с'],[2000,'2 с'],[1500,'1,5 с'],[1000,'1 с']],o.pace)+
      chipsField('rows','Жол саны',[[8,'8'],[12,'12'],[16,'16']],o.rows)+
      '</div><button class="big-btn" id="go">Бастау</button>');
    bindChips(o); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const SYL = 'ма па ра ло ну кі ты зо бе бу лі ко ре са ду мі ға не жі құ ша қо те ұл'.split(' ');
    const item = () => o.kind==='num' ? rand(10,99) : o.kind==='syl' ? pick(SYL).toUpperCase() : pick(LETTERS);
    let html = '';
    for(let r=0;r<o.rows;r++){
      const gap = (2 + r*(40/(o.rows-1))).toFixed(1); // отступ в % ширины — помещается на любом экране
      html += '<div class="wrow" id="w'+r+'"><span style="margin-right:'+gap+'%">'+item()+'</span><span class="c">'+item()+'</span><span style="margin-left:'+gap+'%">'+item()+'</span></div>';
    }
    setStage('<div class="hud"><span>Ортаға қараңыз</span><span id="rw"></span></div><div class="wedge">'+html+'</div>'+
      '<div class="btns" style="justify-content:center"><button class="ghost" id="stopw">Тоқта</button></div>', 'run');
    let r = 0;
    const step = () => {
      if(!$('w0')) return;
      stage().querySelectorAll('.wrow').forEach(x => x.classList.remove('on'));
      if(r >= o.rows){ finish(); return; }
      $('w'+r).classList.add('on'); $('w'+r).scrollIntoView({block:'center', behavior:'smooth'}); $('rw').textContent = 'Жол '+(r+1)+' / '+o.rows;
      r++; later(step, o.pace);
    };
    const finish = () => {
      stopAll();
      setStage('<div class="center"><h2>Көзді қозғалтпай шеттерін нешінші жолға дейін көре алдыңыз?</h2><div class="chips" style="justify-content:center;margin:18px 0" id="lastRow">'+
        Array.from({length:o.rows},(_,i)=>'<button class="chip" data-v="'+(i+1)+'">'+(i+1)+'</button>').join('')+'</div></div>', 'run');
      $('lastRow').onclick = e => {
        const b = e.target.closest('[data-v]'); if(!b) return; const n = +b.dataset.v;
        const rec = saveResult('wedge', o.kind, n, true, 'Сына тәрізді кесте ('+{let:'әріптер',num:'цифрлар',syl:'буындар'}[o.kind]+'): '+n+'-жолға дейін');
        resultScreen({title:'Көру аясы', big: n+'-жол', rec, again:() => this.run(o)});
      };
    };
    $('stopw').onclick = finish;
    step();
  }
});

/* ---------- 10. Слова-вспышки ---------- */
const WORDS = [
  'нан күн тау көл қар жол бал гүл бала ана әке ағаш тас бас аяқ құс сүт ауыл есік бие'.split(' '),
  'кітап мектеп мысық қалам көктем дәптер терезе орман бақша жұлдыз балық құлын ғарыш сабақ қасық шелек түлкі'.split(' '),
  'мұғалім телефон қарындаш ойыншық арыстан көбелек тасбақа жапырақ құмырсқа бәйшешек'.split(' '),
  'кітапхана математика велосипед тоңазытқыш балмұздақ теледидар бағдаршам кемпірқосақ дастархан фотосурет калькулятор ойыншықтар'.split(' ')
];
EX.push({id:'flashw', group:'read', icon:'👁', title:'Жарқыл сөздер', desc:'Сөз секундтың бір бөлігінде жылт етеді — оны танып үлгеріңіз.',
  setup(){
    const o = getOpts({kind:'words', start:0});
    setStage('<div class="howto">Ортадағы айқышқа қараңыз. Бір сәтке '+(o.kind==='words'?'сөз':'сан')+' пайда болып, бірден жоғалады. '+
      (o.kind==='words'?'Қандай сөз болғанын таңдаңыз.':'Көрген санды теріңіз.')+
      ' Тапсаңыз — келесісі жылдамырақ, кейін ұзынырақ көрсетіледі. 15 жарқыл. Сөзді әріптеп емес, тұтас қабылдауды жаттықтырады.</div><div class="form">'+
      chipsField('kind','Не көрсетеміз',[['words','сөздер'],['nums','сандар']],o.kind)+
      chipsField('start','Неден бастау',[[0,'қысқадан'],[1,'орташадан'],[2,'ұзыннан'],[3,'өте ұзыннан']],o.start)+
      '</div><button class="big-btn" id="go">Бастау</button>');
    bindChips(o, f => { if(f==='kind') this.setup(); }); $('go').onclick = () => this.run(o);
    keyHandler = e => { if(e.key==='Enter') this.run(o); else return false; };
  },
  run(o){
    const total = 15; let n = 0, right = 0, lvl = o.start, ms = 400, streak = 0, bestMs = null, bestLvl = lvl;
    const lvlName = o.kind==='words' ? ['3–4 әріп','5–6 әріп','7–8 әріп','9+ әріп'] : ['3 цифр','4 цифр','5 цифр','6 цифр'];
    const next = () => {
      if(n >= total){
        const rec = saveResult('flashw', o.kind, bestLvl*1000 + (1000 - (bestMs||1000)), true, 'Жарқыл сөздер ('+(o.kind==='words'?'сөздер':'сандар')+'): '+right+' / '+total+', жеткен деңгей «'+lvlName[bestLvl]+'», '+(bestMs||ms)+' мс');
        resultScreen({title:'Дайын', big: right+' / '+total, rec: rec.startsWith('🏆') ? '🏆 Жаңа рекорд!' : rec,
          stats:[[lvlName[bestLvl],'ұзындық'],[(bestMs||ms)+' мс','ең қысқа жарқыл']], again:() => this.run(o)});
        return;
      }
      n++;
      const target = o.kind==='words' ? pick(WORDS[lvl]) : String(rand(Math.pow(10,lvl+2), Math.pow(10,lvl+3)-1));
      setStage('<div class="hud"><span>Жарқыл <b>'+n+'</b> / '+total+'</span><span>'+lvlName[lvl]+' · '+ms+' мс</span></div>'+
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
      (cnt ? '<em>сабақ: '+cnt+'</em>' : '')+'</button>';
  };
  $('tilesCount').innerHTML = EX.filter(e => e.group==='count').map(tile).join('');
  $('tilesRead').innerHTML = EX.filter(e => e.group==='read').map(tile).join('');
  const h = D.history;
  $('histBox').innerHTML = h.length ? '<table><tr><th>Қашан</th><th>Нәтиже</th></tr>'+h.slice(0,15).map(r =>
    '<tr><td style="white-space:nowrap">'+new Date(r.date).toLocaleString('kk-KZ',{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'})+'</td><td>'+esc(r.label)+'</td></tr>').join('')+'</table>'
    : '<p class="muted">Әзірге сабақ жоқ.</p>';
}
document.addEventListener('click', e => { const t = e.target.closest('[data-ex]'); if(t) openEx(t.dataset.ex); });
$('clearHist').onclick = () => { D.history = []; saveD(); renderHome(); };

goHome();
</script>
</body>
</html>
