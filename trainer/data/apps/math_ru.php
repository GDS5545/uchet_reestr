<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Тренажёр устного счёта</title>
<style>
:root{
  --bg1:#0f3d3e; --bg2:#1d7173; --card:#fbfaf6; --ink:#1d2b2c; --muted:#6b7a7b;
  --accent:#f2b134; --accent-ink:#3a2800; --ok:#2fa36b; --bad:#e2574c;
  --chip:#e9efe9; --chip-on:#f2b134; --line:#dde5df;
}
*{box-sizing:border-box}
html,body{margin:0}
body{
  font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);
  background:radial-gradient(circle at 15% 0%,var(--bg2) 0,var(--bg1) 60%) fixed;min-height:100vh;
}
button{font:inherit;cursor:pointer;border:0}
.wrap{max-width:1040px;margin:0 auto;padding:24px 16px 48px}
header{display:flex;align-items:center;justify-content:space-between;color:#fff;margin-bottom:22px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;letter-spacing:.3px}
.logo b{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:10px;background:var(--accent);color:var(--accent-ink);font-size:18px}
.iconbtn{background:rgba(255,255,255,.12);color:#fff;border-radius:10px;padding:8px 14px}
.iconbtn:hover{background:rgba(255,255,255,.22)}
.screen{display:none}
.screen.on{display:block}

/* старт */
.grid{display:grid;grid-template-columns:1fr 1.15fr;gap:22px}
@media(max-width:820px){.grid{grid-template-columns:1fr}}
.intro{color:#e8f3f1}
.intro h1{font-size:34px;line-height:1.15;margin:4px 0 12px;color:#fff}
.intro p{margin:0 0 20px;line-height:1.5;opacity:.9}
.label{font-weight:700;font-size:14px;margin:0 0 10px}
.intro .label{color:#fff}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{background:var(--chip);color:var(--ink);border-radius:999px;min-width:46px;height:46px;padding:0 14px;font-weight:700;font-size:16px;transition:.15s}
.intro .chip{background:rgba(255,255,255,.14);color:#fff}
.chip:hover{filter:brightness(1.08)}
.chip.on,.intro .chip.on{background:var(--chip-on);color:var(--accent-ink)}
.presets{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.preset{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.25);border-radius:10px;padding:8px 12px;font-size:14px}
.preset:hover{background:rgba(255,255,255,.2)}
.card{background:var(--card);border-radius:18px;padding:22px;box-shadow:0 12px 40px rgba(0,0,0,.25)}
.sect{margin-bottom:20px}
.ops .chip{width:54px;height:54px;font-size:24px;padding:0}
.nums{display:grid;grid-template-columns:repeat(8,1fr);gap:6px}
.nums .chip{border-radius:10px;min-width:0;padding:0}
.note{font-size:12.5px;color:var(--muted);margin-top:6px}
.toggles{display:grid;gap:10px;margin-bottom:20px}
.tg{display:flex;align-items:flex-start;gap:12px;cursor:pointer;user-select:none}
.tg input{display:none}
.sw{flex:none;width:42px;height:24px;border-radius:999px;background:#cfd8d3;position:relative;transition:.15s;margin-top:1px}
.sw::after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:.15s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.tg input:checked+.sw{background:var(--ok)}
.tg input:checked+.sw::after{left:21px}
.tg .t b{display:block;font-size:15px}
.tg .t span{font-size:12.5px;color:var(--muted)}
.big-btn{background:var(--accent);color:var(--accent-ink);font-weight:800;font-size:18px;border-radius:12px;padding:14px 26px;width:100%;box-shadow:0 4px 0 #c98c17}
.big-btn:active{transform:translateY(2px);box-shadow:0 2px 0 #c98c17}
.ghost{background:var(--chip);color:var(--ink);font-weight:700;border-radius:12px;padding:12px 20px}
.history{margin-top:22px}
.history table{width:100%;border-collapse:collapse;font-size:14px}
.history th,.history td{text-align:left;padding:8px 6px;border-bottom:1px solid var(--line)}
.history th{color:var(--muted);font-weight:600}
.history .empty{color:var(--muted);font-size:14px}
.row{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.link{background:none;color:var(--muted);text-decoration:underline;font-size:13px;padding:0}

/* тест */
.test-card{max-width:620px;margin:0 auto;text-align:center;position:relative}
.top{display:flex;justify-content:space-between;align-items:center;font-size:14px;color:var(--muted);margin-bottom:10px}
.dots{display:flex;flex-wrap:wrap;gap:5px;justify-content:center;margin:6px 0 4px;min-height:12px}
.dot{width:12px;height:12px;border-radius:50%;background:#d7dfda}
.dot.ok{background:var(--ok)} .dot.bad{background:var(--bad)} .dot.cur{outline:2px solid var(--accent);outline-offset:2px}
.timer{height:8px;border-radius:999px;background:#e6ece8;overflow:hidden;margin:10px 0 0;visibility:hidden}
.timer i{display:block;height:100%;width:100%;background:var(--accent)}
.q{font-size:52px;font-weight:700;margin:34px 0 8px;min-height:72px;letter-spacing:.5px;word-break:break-word}
.q.words{font-size:28px;line-height:1.35}
.q .ans{color:var(--muted)}
.q .ans.typed{color:var(--ink);border-bottom:3px solid var(--accent)}
.q.good .ans{color:var(--ok);border-color:var(--ok)}
.q.wrong .ans{color:var(--bad);border-color:var(--bad)}
.shake{animation:shake .35s}
@keyframes shake{20%,60%{transform:translateX(-8px)}40%,80%{transform:translateX(8px)}}
.hint{min-height:26px;color:#1d7173;font-size:17px;margin-bottom:6px}
.fb{min-height:26px;font-weight:700;font-size:17px;margin-bottom:12px}
.fb.ok{color:var(--ok)} .fb.bad{color:var(--bad)}
.pad{display:grid;grid-template-columns:repeat(3,72px);gap:10px;justify-content:center;margin-bottom:14px}
.key{height:62px;border-radius:50%;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.12);font-size:24px;color:#1d7173;font-weight:600}
.key:active{transform:scale(.94)}
.key.fn{font-size:20px;color:var(--muted)}
.key.okk{background:var(--accent);color:var(--accent-ink)}
.stop{position:absolute;top:14px;right:16px;background:none;color:var(--muted);font-size:13px;text-decoration:underline}
.phase{display:inline-block;background:#fdecea;color:var(--bad);border-radius:8px;padding:4px 10px;font-size:13px;font-weight:700;margin-bottom:4px}

/* результат */
.res{max-width:620px;margin:0 auto}
.score{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin:16px 0 20px}
.stat{background:var(--chip);border-radius:14px;padding:12px 18px;min-width:120px;text-align:center}
.stat b{display:block;font-size:28px}
.stat span{font-size:13px;color:var(--muted)}
.grade{font-size:64px;font-weight:800;text-align:center;line-height:1}
.mist{list-style:none;padding:0;margin:0 0 18px}
.mist li{padding:8px 10px;border-radius:10px;background:#fdf3f2;margin-bottom:6px;font-size:17px}
.mist li s{color:var(--bad);margin-left:8px}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btns>*{flex:1}

/* настройки */
.modal{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;padding:16px;z-index:5}
.modal.on{display:flex}
.modal .card{width:100%;max-width:440px}
.slider{margin-bottom:18px}
.slider .row{font-size:14px;font-weight:600;margin-bottom:6px}
input[type=range]{width:100%;accent-color:#1d7173}
h2{margin:0 0 6px}

/* профили, статистика, карта */
.hbtns{display:flex;gap:8px}
.statline{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px}
.pill{background:rgba(255,255,255,.12);color:#fff;border-radius:10px;padding:7px 11px;font-size:13.5px}
.pill b{font-size:15px}
.actions{display:grid;gap:8px;margin-top:24px}
.act{display:flex;align-items:center;gap:10px;background:#fff;color:var(--ink);border-radius:12px;padding:12px 14px;font-weight:700;text-align:left;font-size:15px}
.act small{display:block;font-weight:400;color:var(--muted);font-size:12.5px}
.act:disabled{opacity:.55;cursor:default}
.act .ic{font-size:22px}
.plist{display:grid;gap:6px;margin-bottom:16px}
.prow{display:flex;align-items:center;gap:8px;border:2px solid var(--line);border-radius:12px;padding:6px 6px 6px 12px}
.prow.on{border-color:var(--accent);background:#fff8e8}
.prow .nm{flex:1;background:none;text-align:left;font-weight:700;font-size:16px;padding:6px 0}
.prow .del{background:none;color:var(--muted);font-size:13px;text-decoration:underline;padding:6px}
.prow .del.warn{color:var(--bad);font-weight:700}
.addrow{display:flex;gap:8px}
.addrow input{flex:1;font:inherit;padding:10px 12px;border:2px solid var(--line);border-radius:10px}
.tabs{display:flex;gap:6px;margin:10px 0 14px}
.tab{background:var(--chip);border-radius:10px;padding:8px 16px;font-weight:700}
.tab.on{background:var(--accent);color:var(--accent-ink)}
.mapwrap{overflow-x:auto}
.map{border-collapse:separate;border-spacing:4px;margin:0 auto}
.map th{font-size:13px;color:var(--muted);font-weight:700;padding:2px 4px}
.map th.rowh button{background:var(--chip);border-radius:8px;padding:8px 10px;font-weight:800;color:var(--ink);min-width:44px}
.map th.rowh button:hover{background:var(--accent)}
.cell{width:52px;height:44px;border-radius:8px;text-align:center;font-weight:700;font-size:15px;background:#eef2ef;color:#9aa8a3}
.cell.g{background:#cdeedb;color:#16603d} .cell.g2{background:#2fa36b;color:#fff}
.cell.y{background:#fbe3a6;color:#6b4d00} .cell.r{background:#f5b7b1;color:#8a1f16}
.legend{display:flex;flex-wrap:wrap;gap:14px;font-size:13px;color:var(--muted);margin:14px 0}
.legend i{display:inline-block;width:14px;height:14px;border-radius:4px;vertical-align:-2px;margin-right:5px}
.weaklist{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 16px}
.weaklist span{background:#fdf3f2;border-radius:8px;padding:5px 9px;font-size:14px}
.record{text-align:center;color:#c98c17;font-weight:800;margin-top:6px;min-height:20px}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div class="logo"><b>±</b>Устный счёт</div>
    <div class="hbtns">
      <button class="iconbtn" id="openProfiles">👤 <span id="profName"></span></button>
      <button class="iconbtn" id="openSettings">⚙ Настройки</button>
    </div>
  </header>

  <!-- СТАРТ -->
  <section class="screen on" id="scrStart">
    <div class="grid">
      <div class="intro">
        <h1>Тренажёр устного счёта</h1>
        <div class="statline" id="statline"></div>
        <p>Выберите действие, числа и количество примеров. Ответы вводятся кнопками на экране или с клавиатуры. После теста идёт работа над ошибками.</p>
        <div class="label">Количество примеров</div>
        <div class="chips" id="countChips"></div>
        <div class="label" style="margin-top:22px">Готовые темы</div>
        <div class="presets" id="presets"></div>
        <div class="actions">
          <button class="act" id="weakBtn"><span class="ic">🎯</span><span>Тренировать мои ошибки<small id="weakNote"></small></span></button>
          <button class="act" id="mapBtn"><span class="ic">🗺</span><span>Карта таблицы умножения<small>Что знает хорошо, а что путает</small></span></button>
        </div>
      </div>
      <div class="card">
        <div class="sect">
          <div class="label">Арифметическое действие</div>
          <div class="chips ops" id="opChips"></div>
        </div>
        <div class="sect">
          <div class="label" id="numLabel">Множитель</div>
          <div class="nums" id="numChips"></div>
          <div class="note" id="numNote"></div>
        </div>
        <div class="toggles" id="toggles"></div>
        <button class="big-btn" id="startBtn">Начать тест</button>
      </div>
    </div>
    <div class="card history">
      <div class="row"><div class="label" style="margin:0">Последние результаты</div><button class="link" id="clearHist">очистить</button></div>
      <div id="histBox"></div>
    </div>
  </section>

  <!-- ТЕСТ -->
  <section class="screen" id="scrTest">
    <div class="card test-card">
      <button class="stop" id="stopBtn">прервать</button>
      <div class="top"><span id="progress"></span></div>
      <div id="phaseBox"></div>
      <div class="dots" id="dots"></div>
      <div class="timer" id="timer"><i id="timerBar"></i></div>
      <div class="q" id="question"></div>
      <div class="hint" id="hint"></div>
      <div class="fb" id="feedback"></div>
      <div class="pad" id="pad"></div>
    </div>
  </section>

  <!-- РЕЗУЛЬТАТ -->
  <section class="screen" id="scrResult">
    <div class="card res">
      <h2 style="text-align:center">Тест пройден</h2>
      <div class="grade" id="grade"></div>
      <div class="record" id="recordLine"></div>
      <div class="score" id="score"></div>
      <div class="label" id="mistTitle">Ошибки (исправлены в работе над ошибками)</div>
      <ul class="mist" id="mistakes"></ul>
      <div class="btns">
        <button class="big-btn" id="againBtn">Ещё раз</button>
        <button class="ghost" id="menuBtn">В меню</button>
      </div>
    </div>
  </section>

  <!-- КАРТА -->
  <section class="screen" id="scrMap">
    <div class="card">
      <div class="row"><h2 id="mapTitle">Карта таблицы умножения</h2><button class="ghost" id="mapBack">← В меню</button></div>
      <p class="note">Цвет клетки показывает, как решается пример. Нажмите на число слева, чтобы потренировать именно его.</p>
      <div class="tabs" id="mapTabs"></div>
      <div class="mapwrap"><table class="map" id="mapTable"></table></div>
      <div class="legend">
        <span><i style="background:#eef2ef"></i>ещё не было</span>
        <span><i style="background:#cdeedb"></i>решён верно</span>
        <span><i style="background:#2fa36b"></i>знает уверенно (3+ раза)</span>
        <span><i style="background:#fbe3a6"></i>сомневается / долго думает</span>
        <span><i style="background:#f5b7b1"></i>путает</span>
      </div>
      <div class="label">Самые трудные примеры</div>
      <div class="weaklist" id="mapWeak"></div>
      <button class="big-btn" id="mapWeakBtn" style="max-width:360px">🎯 Тренировать трудные</button>
    </div>
  </section>
</div>

<!-- ПРОФИЛИ -->
<div class="modal" id="profModal">
  <div class="card">
    <h2>Кто занимается?</h2>
    <p class="note" style="margin-bottom:14px">У каждого своя история, свои ошибки и своя карта таблицы.</p>
    <div class="plist" id="plist"></div>
    <p class="note" id="managedNote" style="display:none">Детей добавляют и переименовывают в личном кабинете.</p>
    <div class="addrow">
      <input id="newName" placeholder="Имя" maxlength="20">
      <button class="ghost" id="addProf">Добавить</button>
    </div>
    <div class="btns" style="margin-top:16px"><button class="ghost" id="closeProf">Готово</button></div>
  </div>
</div>

<!-- НАСТРОЙКИ -->
<div class="modal" id="settingsModal">
  <div class="card">
    <h2>Настройки</h2>
    <p class="note" style="margin-bottom:18px">Сохраняются на этом компьютере.</p>
    <div class="slider">
      <div class="row"><span>Время на пример в спринте (начальное)</span><span id="sprintVal"></span></div>
      <input type="range" id="sprintMs" min="3000" max="30000" step="500">
      <div class="note">С каждым верным ответом подряд время сокращается на 7%.</div>
    </div>
    <div class="slider">
      <div class="row"><span>Громкость звука</span><span id="volVal"></span></div>
      <input type="range" id="volume" min="0" max="1" step="0.1">
    </div>
    <label class="tg" style="margin-bottom:20px">
      <input type="checkbox" id="autoCheck"><span class="sw"></span>
      <span class="t"><b>Автопроверка</b><span>Ответ проверяется сразу, как только набрано нужное количество цифр. Если выключить — нужно нажимать «OK» или Enter.</span></span>
    </label>
    <div class="btns">
      <button class="big-btn" id="saveSettings">Сохранить</button>
      <button class="ghost" id="cancelSettings">Отмена</button>
    </div>
  </div>
</div>

<script>
/* ---------- хранение ---------- */
const store = {
  get(k, d){ try{ const v = localStorage.getItem('mmt.'+k); return v ? JSON.parse(v) : d; }catch(e){ return d; } },
  set(k, v){ try{ localStorage.setItem('mmt.'+k, JSON.stringify(v)); }catch(e){} }
};

const OPS = [
  {id:'mul', sign:'×', word:'умножить на', label:'Множитель'},
  {id:'div', sign:'÷', word:'разделить на', label:'Делитель'},
  {id:'add', sign:'+', word:'плюс', label:'Слагаемое'},
  {id:'sub', sign:'−', word:'минус', label:'Вычитаемое'}
];
const NUMS = [2,3,4,5,6,7,8,9];
const TOGGLES = [
  {id:'learn',  name:'Режим изучения',     desc:'Подсказка к каждому примеру: состав числа, разложение.'},
  {id:'neg',    name:'Отрицательные числа', desc:'В примерах появляются числа меньше нуля.'},
  {id:'big',    name:'Большие числа',       desc:'Сложение и вычитание до 100 с переходом через десяток, умножение и деление на двузначные.'},
  {id:'hard',   name:'Сложные вопросы',     desc:'Неизвестным может быть любое число: «? × 4 = 28».'},
  {id:'words',  name:'Вопросы текстом',     desc:'Пример записан словами: «восемь умножить на три».'},
  {id:'sprint', name:'Спринт',              desc:'Время на ответ ограничено и сокращается с каждым верным ответом.'}
];
const PRESETS = [
  {name:'Таблица умножения', s:{ops:['mul'], nums:[], count:20}},
  {name:'Деление',           s:{ops:['div'], nums:[], count:20}},
  {name:'Сложение до 20',    s:{ops:['add'], nums:[], count:15}},
  {name:'Вычитание до 20',   s:{ops:['sub'], nums:[], count:15}},
  {name:'+ и − до 100',      s:{ops:['add','sub'], nums:[], count:15, big:true}},
  {name:'Всё вперемешку',    s:{ops:['mul','div','add','sub'], nums:[], count:20}}
];

const defaultCfg = () => ({ops:['mul'], nums:[], count:10, learn:false, neg:false, big:false, hard:false, words:false, sprint:false});
let settings = Object.assign({sprintMs:10000, volume:0.5, autoCheck:true}, store.get('settings', {}));

/* профили: у каждого свои настройки, история, статистика примеров и рекорды */
let profiles = store.get('profiles', null);
if(!profiles || !profiles.length){
  const id = 'p'+Date.now();
  profiles = [{id, name:'Ученик'}];
  store.set('profiles', profiles);
  store.set('data.'+id, {history: store.get('history', []), facts:{}, cfg: store.get('cfg', null), best:{}});
  store.set('cur', id);
}
let curId = store.get('cur', profiles[0].id);
if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let data, cfg;
function loadProfile(){
  data = Object.assign({history:[], facts:{}, cfg:null, best:{}}, store.get('data.'+curId, {}));
  cfg = Object.assign(defaultCfg(), data.cfg || {});
}
function saveData(){ data.cfg = cfg; store.set('data.'+curId, data); }
loadProfile();

/* ---------- утилиты ---------- */
const $ = id => document.getElementById(id);
const rand = (a,b) => a + Math.floor(Math.random()*(b-a+1));
const pick = arr => arr[Math.floor(Math.random()*arr.length)];
const MINUS = '−';
const fmtNum = (n, wrap) => n < 0 ? (wrap ? '('+MINUS+(-n)+')' : MINUS+(-n)) : String(n);
function fmtTime(ms){ const s = Math.round(ms/1000); return s < 60 ? s+' с' : Math.floor(s/60)+' мин '+(s%60)+' с'; }

/* число словами (до 9999) */
const W_U = ['ноль','один','два','три','четыре','пять','шесть','семь','восемь','девять'];
const W_T = ['десять','одиннадцать','двенадцать','тринадцать','четырнадцать','пятнадцать','шестнадцать','семнадцать','восемнадцать','девятнадцать'];
const W_D = ['','','двадцать','тридцать','сорок','пятьдесят','шестьдесят','семьдесят','восемьдесят','девяносто'];
const W_H = ['','сто','двести','триста','четыреста','пятьсот','шестьсот','семьсот','восемьсот','девятьсот'];
function words(n){
  if(n < 0) return 'минус ' + words(-n);
  if(n < 10) return W_U[n];
  const out = [];
  if(n >= 1000){ const t = Math.floor(n/1000); out.push(t===1?'одна тысяча':t===2?'две тысячи':t<5?W_U[t]+' тысячи':W_U[t]+' тысяч'); n %= 1000; }
  if(n >= 100){ out.push(W_H[Math.floor(n/100)]); n %= 100; }
  if(n >= 20){ out.push(W_D[Math.floor(n/10)]); n %= 10; if(n) out.push(W_U[n]); }
  else if(n >= 10) out.push(W_T[n-10]);
  else if(n > 0) out.push(W_U[n]);
  return out.join(' ');
}

/* ---------- звук ---------- */
let actx = null;
function beep(freqs, dur){
  if(!settings.volume) return;
  try{
    actx = actx || new (window.AudioContext || window.webkitAudioContext)();
    freqs.forEach((f,i) => {
      const o = actx.createOscillator(), g = actx.createGain(), t = actx.currentTime + i*dur;
      o.type = 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(0.25*settings.volume, t+0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t+dur);
      o.connect(g).connect(actx.destination); o.start(t); o.stop(t+dur+0.02);
    });
  }catch(e){}
}
const sndOk = () => beep([660, 880], 0.09);
const sndBad = () => beep([220, 180], 0.14);
const sndEnd = () => beep([523, 659, 784, 1046], 0.11);

/* ---------- генерация примеров ---------- */
function makeQuestion(){
  const op = pick(cfg.ops);
  const k = cfg.nums.length ? pick(cfg.nums) : rand(2,9);
  let a, b, c, o;
  if(op === 'mul'){
    const other = cfg.big ? (Math.random() < .5 ? rand(2,10) : rand(11,20)) : rand(1,10);
    o = other;
    [a,b] = Math.random() < .5 ? [other,k] : [k,other];
    if(cfg.neg && Math.random() < .6){ if(Math.random() < .5) a = -a; else b = -b; }
    c = a*b;
  } else if(op === 'div'){
    const q = cfg.big ? (Math.random() < .5 ? rand(2,10) : rand(11,20)) : rand(1,10);
    o = q;
    a = k*q; b = k;
    if(cfg.neg && Math.random() < .6){ if(Math.random() < .5) a = -a; else b = -b; }
    c = a/b;
  } else if(op === 'add'){
    let x;
    if(cfg.big){ let t=0; do{ x = rand(11, 100-k); t++; }while((x%10)+k < 10 && t < 30); }
    else x = rand(1, 20-k);
    o = x;
    [a,b] = Math.random() < .5 ? [x,k] : [k,x];
    if(cfg.neg && Math.random() < .6){ if(Math.random() < .5) a = -a; else b = -b; }
    c = a+b;
  } else {
    let m;
    if(cfg.neg && Math.random() < .5){ m = rand(0, k-1); }
    else if(cfg.big){ let t=0; do{ m = rand(k+10, 100); t++; }while((m%10) >= k && t < 30); }
    else m = rand(k, 20);
    o = m;
    a = m; b = k;
    if(cfg.neg && Math.random() < .25) b = -b;
    c = a-b;
  }
  let hidden = 'c';
  if(cfg.hard){
    hidden = pick(['a','b','c']);
    if(op === 'mul' && hidden !== 'c' && (a === 0 || b === 0)) hidden = 'c';
  }
  const parts = {a,b,c};
  return {op, a, b, c, hidden, answer: parts[hidden], key: op+a+'_'+b+hidden, fx: op+':'+k+':'+o};
}

/* пример из сохранённого «факта» (op:k:o) — для повторения трудных */
function questionFromFact(fx){
  const [op, ks, os] = fx.split(':'); const k = +ks, o = +os;
  let a, b;
  if(op === 'mul'){ [a,b] = Math.random() < .5 ? [o,k] : [k,o]; }
  else if(op === 'div'){ a = k*o; b = k; }
  else if(op === 'add'){ [a,b] = Math.random() < .5 ? [o,k] : [k,o]; }
  else { a = o; b = k; }
  const c = op==='mul' ? a*b : op==='div' ? a/b : op==='add' ? a+b : a-b;
  return {op, a, b, c, hidden:'c', answer:c, key: op+a+'_'+b+'c', fx};
}

/* трудные примеры: уровень 1–5, чем больше — тем чаще ошибается */
function weakFacts(filter){
  return Object.entries(data.facts)
    .filter(([fx,f]) => f.lvl > 0 && (!filter || filter(fx)))
    .sort((x,y) => y[1].lvl - x[1].lvl || y[1].t - x[1].t)
    .map(([fx]) => fx);
}
function fitsCfg(fx){
  const [op, k, o] = fx.split(':');
  if(!cfg.ops.includes(op)) return false;
  if(cfg.nums.length && !cfg.nums.includes(+k)) return false;
  if(!cfg.big && (op==='mul'||op==='div') && +o > 10) return false;
  if(!cfg.big && (op==='add'||op==='sub') && (+o > 20 || +k + +o > 20 && op==='add')) return false;
  return true;
}

function makeSet(n){
  const list = [], seen = new Set();
  // примерно треть теста — трудные примеры этого ребёнка, подходящие под настройки
  const weak = weakFacts(fitsCfg);
  shuffle(weak);
  const weakQuota = Math.min(weak.length, Math.round(n*0.35));
  for(let i = 0; i < weakQuota; i++){
    const q = questionFromFact(weak[i]);
    if(cfg.hard){ const base = makeQuestion(); q.hidden = base.hidden; q.answer = q[q.hidden]; }
    seen.add(q.key); list.push(q);
  }
  let tries = 0;
  while(list.length < n && tries < n*60){
    const q = makeQuestion(); tries++;
    if(seen.has(q.key) && tries < n*50) continue;
    if(list.length && list[list.length-1].key === q.key) continue;
    seen.add(q.key); list.push(q);
  }
  shuffle(list);
  return list;
}

function opOf(id){ return OPS.find(o => o.id === id); }

function exprHTML(q, typed){
  const sign = opOf(q.op).sign;
  const slot = typed === null
    ? '<span class="ans">?</span>'
    : '<span class="ans typed">'+(typed || '&nbsp;')+'</span>';
  if(cfg.words){
    const w = (n, second) => { const s = words(n); return n < 0 && second ? '('+s+')' : s; };
    const A = q.hidden === 'a' ? slot : w(q.a, false);
    const B = q.hidden === 'b' ? slot : w(q.b, true);
    const C = q.hidden === 'c' ? slot : w(q.c, false);
    const txt = A + ' ' + opOf(q.op).word + ' ' + B + ' равно ' + C;
    return txt.charAt(0) === '<' ? txt : txt.charAt(0).toUpperCase() + txt.slice(1);
  }
  const A = q.hidden === 'a' ? slot : fmtNum(q.a, false);
  const B = q.hidden === 'b' ? slot : fmtNum(q.b, true);
  const C = q.hidden === 'c' ? slot : fmtNum(q.c, false);
  return A+' '+sign+' '+B+' = '+C;
}
function exprPlain(q){
  return fmtNum(q.a,false)+' '+opOf(q.op).sign+' '+fmtNum(q.b,true)+' = '+fmtNum(q.c,false);
}

function hintFor(q){
  const {op,a,b,c} = q;
  const neg = a < 0 || b < 0 || c < 0;
  let h = '';
  if(op === 'mul'){
    const A = Math.abs(a), B = Math.abs(b);
    const [x,y] = A >= B ? [A,B] : [B,A];
    if(y <= 5) h = y+' раз по '+x+': '+Array(y).fill(x).join(' + ');
    else h = x+' × '+y+' = '+x+' × '+(y-1)+' + '+x+' = '+(x*(y-1))+' + '+x;
    if(neg) h += ' · знаки: «−» × «+» = «−», «−» × «−» = «+»';
  } else if(op === 'div'){
    h = 'Какое число умножить на '+fmtNum(b,false)+', чтобы получить '+fmtNum(a,false)+'?';
  } else if(op === 'add'){
    if(!neg){
      const [x,y] = a >= b ? [a,b] : [b,a];
      const need = 10 - (x%10);
      if(y > need && need < 10) h = x+' + '+y+' = '+x+' + '+need+' + '+(y-need)+' = '+(x+need)+' + '+(y-need);
      else h = 'Состав числа: '+c+' = '+a+' + '+b.toString().replace('-',MINUS);
      if(q.hidden !== 'c') h = 'Состав числа: '+c+' — это '+(q.hidden==='a'?b:a)+' и ещё сколько?';
    } else h = 'Сложение с отрицательным числом — это вычитание: a + (−b) = a − b';
  } else {
    if(!neg && a >= 10 && (a%10) < b && (a%10) > 0){
      const d = a%10;
      h = a+' − '+b+' = '+a+' − '+d+' − '+(b-d)+' = '+(a-d)+' − '+(b-d);
    } else if(!neg) h = 'Состав числа: '+a+' = '+b+' + ?';
    else h = 'Если вычитаемое больше уменьшаемого, ответ будет отрицательным';
    if(q.hidden !== 'c' && !neg) h = 'Проверка вычитания: уменьшаемое = вычитаемое + разность';
  }
  return h;
}

/* ---------- стартовый экран ---------- */
function renderStart(){
  $('countChips').innerHTML = [5,10,15,20,30].map(n =>
    '<button class="chip'+(cfg.count===n?' on':'')+'" data-n="'+n+'">'+n+'</button>').join('');
  $('opChips').innerHTML = OPS.map(o =>
    '<button class="chip'+(cfg.ops.includes(o.id)?' on':'')+'" data-op="'+o.id+'" title="'+o.label+'">'+o.sign+'</button>').join('');
  $('numChips').innerHTML = NUMS.map(n =>
    '<button class="chip'+(cfg.nums.includes(n)?' on':'')+'" data-num="'+n+'">'+n+'</button>').join('');
  $('numLabel').textContent = cfg.ops.length === 1 ? opOf(cfg.ops[0]).label : 'Числа';
  $('numNote').textContent = cfg.nums.length ? 'Выбрано: '+cfg.nums.slice().sort((x,y)=>x-y).join(', ') : 'Ничего не выбрано — будут все числа от 2 до 9.';
  $('toggles').innerHTML = TOGGLES.map(t =>
    '<label class="tg"><input type="checkbox" data-tg="'+t.id+'"'+(cfg[t.id]?' checked':'')+'><span class="sw"></span>'+
    '<span class="t"><b>'+t.name+'</b><span>'+t.desc+'</span></span></label>').join('');
  $('presets').innerHTML = PRESETS.map((p,i) => '<button class="preset" data-p="'+i+'">'+p.name+'</button>').join('');
  renderHistory();
  renderStats();
}
function saveCfg(){ saveData(); renderStart(); }

function dayKey(ts){ const d = new Date(ts); return d.getFullYear()+'-'+(d.getMonth()+1)+'-'+d.getDate(); }
function daysStreak(){
  const days = new Set(data.history.map(r => dayKey(r.date)));
  let n = 0, d = new Date();
  if(!days.has(dayKey(d))) d.setDate(d.getDate()-1);   // сегодня ещё не занимался — считаем до вчера
  while(days.has(dayKey(d))){ n++; d.setDate(d.getDate()-1); }
  return n;
}
function renderStats(){
  const p = profiles.find(x => x.id === curId);
  $('profName').textContent = p ? p.name : '';
  const h = data.history, best = data.best || {};
  const perfect = h.filter(r => r.correct === r.total).length;
  $('statline').innerHTML =
    '<span class="pill">🔥 <b>'+daysStreak()+'</b> дн. подряд</span>'+
    '<span class="pill">📝 <b>'+h.length+'</b> тестов</span>'+
    '<span class="pill">⭐ <b>'+perfect+'</b> без ошибок</span>'+
    '<span class="pill">🏃 рекорд серии: <b>'+(best.streak||0)+'</b></span>';
  const w = weakFacts().length;
  $('weakBtn').disabled = !w;
  $('weakNote').textContent = w ? 'Трудных примеров: '+w+'. Тест соберётся только из них.' : 'Пока нет — появятся после первых ошибок.';
}

$('countChips').onclick = e => { const b = e.target.closest('[data-n]'); if(!b) return; cfg.count = +b.dataset.n; saveCfg(); };
$('opChips').onclick = e => {
  const b = e.target.closest('[data-op]'); if(!b) return;
  const id = b.dataset.op;
  if(cfg.ops.includes(id)){ if(cfg.ops.length > 1) cfg.ops = cfg.ops.filter(x => x !== id); }
  else cfg.ops.push(id);
  saveCfg();
};
$('numChips').onclick = e => {
  const b = e.target.closest('[data-num]'); if(!b) return;
  const n = +b.dataset.num;
  cfg.nums = cfg.nums.includes(n) ? cfg.nums.filter(x => x !== n) : cfg.nums.concat(n);
  saveCfg();
};
$('toggles').onchange = e => { const i = e.target.closest('[data-tg]'); if(!i) return; cfg[i.dataset.tg] = i.checked; saveCfg(); };
$('presets').onclick = e => {
  const b = e.target.closest('[data-p]'); if(!b) return;
  const p = PRESETS[+b.dataset.p].s;
  cfg = Object.assign(cfg, {learn:false,neg:false,big:false,hard:false,words:false,sprint:false}, JSON.parse(JSON.stringify(p)));
  saveCfg();
};

function describeCfg(c){
  const ops = c.ops.map(id => opOf(id).sign).join(' ');
  const nums = c.nums.length ? ' на '+c.nums.slice().sort((x,y)=>x-y).join(',') : '';
  const flags = TOGGLES.filter(t => c[t.id]).map(t => t.name.toLowerCase());
  return ops + nums + (flags.length ? ' · '+flags.join(', ') : '');
}
function renderHistory(){
  const h = data.history;
  if(!h.length){ $('histBox').innerHTML = '<p class="empty">Пока нет пройденных тестов.</p>'; return; }
  $('histBox').innerHTML = '<table><tr><th>Когда</th><th>Тест</th><th>Верно с 1-го раза</th><th>Время</th><th>Оценка</th></tr>'+
    h.slice(0,15).map(r => '<tr><td>'+new Date(r.date).toLocaleString('ru-RU',{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'})+
      '</td><td>'+r.desc+'</td><td>'+r.correct+' из '+r.total+'</td><td>'+fmtTime(r.time)+'</td><td><b>'+r.grade+'</b></td></tr>').join('')+'</table>';
}
$('clearHist').onclick = () => { data.history = []; saveData(); renderStart(); };

/* ---------- тест ---------- */
let T = null; // состояние текущего теста

function show(id){ document.querySelectorAll('.screen').forEach(s => s.classList.toggle('on', s.id === id)); }

let lastMode = 'normal';
function startTest(mode){
  mode = mode === 'weak' ? 'weak' : 'normal';
  let qs;
  if(mode === 'weak'){
    const w = weakFacts().slice(0, Math.max(cfg.count, 10));
    if(!w.length){ renderStart(); show('scrStart'); return; }
    shuffle(w);
    qs = w.map(questionFromFact);
  } else qs = makeSet(cfg.count);
  lastMode = mode;
  T = {
    mode, list: qs, status: qs.map(() => ''), idx: 0, phase: 'main',
    fixQueue: [], mistakes: [], typed: '', neg: false, locked: false,
    started: Date.now(), streak: 0, maxStreak: 0, timerId: null, qStart: 0
  };
  show('scrTest');
  renderPad();
  nextQuestion();
}

function current(){ return T.phase === 'main' ? T.list[T.idx] : T.fixQueue[0]; }

function nextQuestion(){
  clearTimer();
  T.typed = ''; T.neg = false; T.locked = false;
  const q = current();
  $('question').className = 'q' + (cfg.words ? ' words' : '');
  $('feedback').textContent = ''; $('feedback').className = 'fb';
  $('hint').textContent = cfg.learn ? hintFor(q) : '';
  if(T.phase === 'main'){
    $('progress').textContent = 'Пример '+(T.idx+1)+' из '+T.list.length;
    $('phaseBox').innerHTML = '';
  } else {
    $('progress').textContent = 'Осталось исправить: '+T.fixQueue.length;
    $('phaseBox').innerHTML = '<span class="phase">Работа над ошибками</span>';
  }
  renderDots(); drawQuestion();
  T.qStart = Date.now();
  if(cfg.sprint && T.phase === 'main') startTimer();
  else $('timer').style.visibility = 'hidden';
}

function renderDots(){
  $('dots').innerHTML = T.list.map((q,i) =>
    '<span class="dot '+T.status[i]+(T.phase==='main' && i===T.idx?' cur':'')+'"></span>').join('');
}
function typedStr(){ return (T.neg ? MINUS : '') + T.typed; }
function drawQuestion(){
  const s = typedStr();
  $('question').innerHTML = exprHTML(current(), s ? s : (T.typed===''&&!T.neg ? null : s));
}

function startTimer(){
  const limit = Math.max(1500, settings.sprintMs * Math.pow(0.93, T.streak));
  const bar = $('timerBar'), box = $('timer');
  box.style.visibility = 'visible';
  const t0 = Date.now();
  T.timerId = setInterval(() => {
    const left = 1 - (Date.now()-t0)/limit;
    bar.style.width = Math.max(0,left*100)+'%';
    bar.style.background = left < .3 ? 'var(--bad)' : 'var(--accent)';
    if(left <= 0){ clearTimer(); answer(true); }
  }, 50);
}
function clearTimer(){ if(T && T.timerId){ clearInterval(T.timerId); T.timerId = null; } }

function press(k){
  if(!T || T.locked) return;
  const q = current();
  if(k === 'back'){ if(T.typed) T.typed = T.typed.slice(0,-1); else T.neg = false; }
  else if(k === 'minus'){ T.neg = !T.neg; }
  else if(k === 'ok'){ if(T.typed) answer(false); return; }
  else { if(T.typed.length >= 6) return; T.typed = (T.typed === '0' ? '' : T.typed) + k; }
  drawQuestion();
  if(settings.autoCheck && T.typed.length >= String(Math.abs(q.answer)).length) answer(false);
}

function answer(timeout){
  if(T.locked) return;
  T.locked = true; clearTimer();
  const q = current();
  const val = timeout ? NaN : (T.neg ? -1 : 1) * parseInt(T.typed || 'x', 10);
  const right = val === q.answer;
  const qel = $('question'), fb = $('feedback');
  if(right){
    qel.classList.add('good'); fb.className = 'fb ok'; fb.textContent = pick(['Верно!','Отлично!','Правильно!','Молодец!']);
    sndOk();
  } else {
    qel.classList.add('wrong'); qel.classList.remove('shake'); void qel.offsetWidth; qel.classList.add('shake');
    fb.className = 'fb bad'; fb.textContent = (timeout ? 'Время вышло. ' : '') + 'Правильный ответ: ' + fmtNum(q.answer,false);
    sndBad();
  }
  const ms = Date.now() - T.qStart;
  if(T.phase === 'main'){
    T.status[T.idx] = right ? 'ok' : 'bad';
    if(right){ T.streak++; T.maxStreak = Math.max(T.maxStreak, T.streak); }
    else { T.streak = 0; T.mistakes.push({q, given: timeout ? 'время' : typedStr()}); T.fixQueue.push(q); }
    recordFact(q, right, ms, false);
    renderDots();
  } else {
    const done = T.fixQueue.shift();
    if(!right){ T.fixQueue.push(done); recordFact(q, false, ms, true); }
  }
  setTimeout(advance, right ? 450 : 1700);
}

/* статистика по каждому примеру: ошибка → +2 к «трудности», долго думал → +1, быстро и верно → −1 */
function recordFact(q, right, ms, inFix){
  if(!q.fx) return;
  const f = data.facts[q.fx] || (data.facts[q.fx] = {n:0, w:0, slow:0, lvl:0, t:0});
  f.t = Date.now();
  if(inFix){ f.lvl = Math.min(5, f.lvl+1); return; }
  f.n++;
  const o = +q.fx.split(':')[2];
  let slowLimit = (q.op==='mul'||q.op==='div') ? (o > 10 ? 10000 : 6000) : (o > 20 ? 10000 : 6000);
  if(cfg.words && T.mode !== 'weak') slowLimit += 3000;
  if(q.hidden !== 'c') slowLimit += 2000;
  if(!right){ f.w++; f.lvl = Math.min(5, f.lvl+2); }
  else if(ms > slowLimit){ f.slow++; f.lvl = Math.min(5, Math.max(f.lvl, 1)); }
  else f.lvl = Math.max(0, f.lvl-1);
}

function advance(){
  if(T.phase === 'main'){
    T.idx++;
    if(T.idx >= T.list.length){
      if(T.fixQueue.length){ T.phase = 'fix'; shuffle(T.fixQueue); }
      else return finish();
    }
  } else if(!T.fixQueue.length) return finish();
  nextQuestion();
}
function shuffle(a){ for(let i=a.length-1;i>0;i--){ const j=Math.floor(Math.random()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; } }

function finish(){
  clearTimer();
  const total = T.list.length, correct = T.status.filter(s => s === 'ok').length;
  const pct = Math.round(correct/total*100), time = Date.now() - T.started;
  const grade = pct >= 90 ? 5 : pct >= 75 ? 4 : pct >= 50 ? 3 : 2;
  $('grade').textContent = grade;
  $('grade').style.color = grade >= 4 ? 'var(--ok)' : grade === 3 ? '#c98c17' : 'var(--bad)';
  $('score').innerHTML =
    '<div class="stat"><b>'+correct+' / '+total+'</b><span>верно с первого раза</span></div>'+
    '<div class="stat"><b>'+pct+'%</b><span>точность</span></div>'+
    '<div class="stat"><b>'+fmtTime(time)+'</b><span>общее время</span></div>'+
    '<div class="stat"><b>'+(time/total/1000).toFixed(1)+' с</b><span>в среднем на пример</span></div>';
  $('mistTitle').style.display = T.mistakes.length ? '' : 'none';
  $('mistakes').innerHTML = T.mistakes.length
    ? T.mistakes.map(m => { const q = m.q, B = (x,h) => h ? '<b>'+x+'</b>' : x;
        return '<li>'+B(fmtNum(q.a,false),q.hidden==='a')+' '+opOf(q.op).sign+' '+B(fmtNum(q.b,true),q.hidden==='b')+' = '+B(fmtNum(q.c,false),q.hidden==='c')+
        '<s>'+m.given+'</s></li>'; }).join('')
    : '<li style="background:#eaf6ef">Без единой ошибки!</li>';
  // рекорды
  data.best = data.best || {};
  const rec = [];
  if(T.maxStreak > (data.best.streak||0) && T.maxStreak >= 3){ data.best.streak = T.maxStreak; rec.push('серия '+T.maxStreak+' верных подряд'); }
  const tkey = (T.mode==='weak'?'weak':describeCfg(cfg))+'|'+total;
  data.best.times = data.best.times || {};
  if(correct === total){
    const prev = data.best.times[tkey];
    if(prev && time < prev) rec.push('быстрее, чем в прошлый раз ('+fmtTime(prev)+')');
    if(!prev || time < prev) data.best.times[tkey] = time;
  }
  $('recordLine').textContent = rec.length ? '🏆 Новый рекорд: '+rec.join(', ')+'!' : '';
  data.history.unshift({date: Date.now(), desc: T.mode==='weak' ? '🎯 мои ошибки' : describeCfg(cfg), correct, total, time, grade});
  data.history = data.history.slice(0,100);
  saveData();
  sndEnd();
  T = null;
  show('scrResult');
}

function renderPad(){
  const keys = ['1','2','3','4','5','6','7','8','9','minus','0','back'];
  const lbl = {minus:'±', back:'⌫'};
  $('pad').innerHTML = keys.map(k => '<button class="key'+(lbl[k]?' fn':'')+'" data-k="'+k+'">'+(lbl[k]||k)+'</button>').join('') +
    (settings.autoCheck ? '' : '<span></span><button class="key okk" data-k="ok">OK</button><span></span>');
}
$('pad').onclick = e => { const b = e.target.closest('[data-k]'); if(b) press(b.dataset.k); };

document.addEventListener('keydown', e => {
  if(!$('scrTest').classList.contains('on') || !T) {
    if(e.key === 'Enter' && $('scrStart').classList.contains('on') && !document.querySelector('.modal.on')) startTest('normal');
    return;
  }
  if(/^[0-9]$/.test(e.key)) press(e.key);
  else if(e.key === '-' || e.key === 'Subtract') press('minus');
  else if(e.key === 'Backspace'){ e.preventDefault(); press('back'); }
  else if(e.key === 'Enter') press('ok');
  else return;
  e.preventDefault();
});

$('startBtn').onclick = () => startTest('normal');
$('againBtn').onclick = () => startTest(lastMode);
$('weakBtn').onclick = () => startTest('weak');
$('mapWeakBtn').onclick = () => startTest('weak');

/* ---------- карта таблицы умножения ---------- */
let mapOp = 'mul';
function cellClass(f){
  if(!f || !f.n) return '';
  if(f.lvl >= 2) return 'r';
  if(f.lvl >= 1) return 'y';
  return f.n - f.w >= 3 ? 'g2' : 'g';
}
function renderMap(){
  $('mapTabs').innerHTML = [['mul','× Умножение'],['div','÷ Деление']].map(([id,t]) =>
    '<button class="tab'+(mapOp===id?' on':'')+'" data-t="'+id+'">'+t+'</button>').join('');
  const cols = [1,2,3,4,5,6,7,8,9,10];
  const sign = mapOp === 'mul' ? '×' : '÷';
  let html = '<tr><th></th>'+cols.map(c => '<th>'+(mapOp==='mul' ? '×'+c : '='+c)+'</th>').join('')+'</tr>';
  for(const k of NUMS){
    html += '<tr><th class="rowh"><button data-k="'+k+'" title="Тренировать '+sign+k+'">'+(mapOp==='mul' ? k : '÷'+k)+'</button></th>';
    for(const c of cols){
      const f = data.facts[mapOp+':'+k+':'+c];
      const expr = mapOp === 'mul' ? k+' × '+c+' = '+(k*c) : (k*c)+' ÷ '+k+' = '+c;
      const tip = expr + (f && f.n ? ' — решал '+f.n+' раз, ошибок '+f.w+(f.slow?', долго думал '+f.slow:'') : ' — ещё не было');
      html += '<td class="cell '+cellClass(f)+'" title="'+tip+'">'+(mapOp==='mul' ? k*c : k*c)+'</td>';
    }
    html += '</tr>';
  }
  $('mapTable').innerHTML = html;
  const weak = weakFacts().slice(0, 15);
  $('mapWeak').innerHTML = weak.length
    ? weak.map(fx => { const q = questionFromFact(fx); return '<span>'+exprPlain(q)+'</span>'; }).join('')
    : '<span style="background:#eaf6ef">Трудных примеров нет — отлично!</span>';
  $('mapWeakBtn').style.display = weak.length ? '' : 'none';
}
$('mapTabs').onclick = e => { const b = e.target.closest('[data-t]'); if(!b) return; mapOp = b.dataset.t; renderMap(); };
$('mapTable').onclick = e => {
  const b = e.target.closest('[data-k]'); if(!b) return;
  cfg.ops = [mapOp]; cfg.nums = [+b.dataset.k]; saveData();
  startTest('normal');
};
$('mapBtn').onclick = () => { renderMap(); show('scrMap'); };
$('mapBack').onclick = () => { renderStart(); show('scrStart'); };

/* ---------- профили ---------- */
let delArm = null;
// вход в личный кабинет: список детей ведётся там, здесь только выбор
function isManaged(){ try{ return localStorage.getItem('hub.managed') === '1'; }catch(e){ return false; } }
function renderProfiles(){
  const managed = isManaged();
  document.querySelector('#profModal .addrow').style.display = managed ? 'none' : '';
  $('managedNote').style.display = managed ? '' : 'none';
  $('plist').innerHTML = profiles.map(p =>
    '<div class="prow'+(p.id===curId?' on':'')+'"><button class="nm" data-sel="'+p.id+'">'+escapeHtml(p.name)+'</button>'+
    (profiles.length > 1 && !managed ? '<button class="del'+(delArm===p.id?' warn':'')+'" data-del="'+p.id+'">'+(delArm===p.id?'точно удалить?':'удалить')+'</button>' : '')+
    '</div>').join('');
}
function escapeHtml(s){ return s.replace(/[&<>"]/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[ch])); }
function switchProfile(id){ curId = id; store.set('cur', id); loadProfile(); renderStart(); }
$('openProfiles').onclick = () => { delArm = null; renderProfiles(); $('profModal').classList.add('on'); };
$('closeProf').onclick = () => $('profModal').classList.remove('on');
$('profModal').onclick = e => { if(e.target.id === 'profModal') $('profModal').classList.remove('on'); };
$('plist').onclick = e => {
  const s = e.target.closest('[data-sel]'), d = e.target.closest('[data-del]');
  if(s){ delArm = null; switchProfile(s.dataset.sel); renderProfiles(); }
  if(d){
    const id = d.dataset.del;
    if(delArm !== id){ delArm = id; renderProfiles(); return; }
    profiles = profiles.filter(p => p.id !== id); store.set('profiles', profiles);
    try{ localStorage.removeItem('mmt.data.'+id); }catch(err){}
    delArm = null;
    if(curId === id) switchProfile(profiles[0].id);
    renderProfiles();
  }
};
function addProfile(){
  const name = $('newName').value.trim(); if(!name) return;
  const id = 'p'+Date.now();
  profiles.push({id, name}); store.set('profiles', profiles);
  $('newName').value = '';
  switchProfile(id); renderProfiles();
}
$('addProf').onclick = addProfile;
$('newName').onkeydown = e => { if(e.key === 'Enter'){ e.preventDefault(); e.stopPropagation(); addProfile(); } };
$('menuBtn').onclick = () => { renderStart(); show('scrStart'); };
$('stopBtn').onclick = () => { clearTimer(); T = null; renderStart(); show('scrStart'); };

/* ---------- настройки ---------- */
function syncSettingsUI(){
  $('sprintMs').value = settings.sprintMs; $('volume').value = settings.volume; $('autoCheck').checked = settings.autoCheck;
  $('sprintVal').textContent = (settings.sprintMs/1000)+' с'; $('volVal').textContent = Math.round(settings.volume*100)+'%';
}
$('sprintMs').oninput = e => $('sprintVal').textContent = (e.target.value/1000)+' с';
$('volume').oninput = e => $('volVal').textContent = Math.round(e.target.value*100)+'%';
$('openSettings').onclick = () => { syncSettingsUI(); $('settingsModal').classList.add('on'); };
$('cancelSettings').onclick = () => $('settingsModal').classList.remove('on');
$('saveSettings').onclick = () => {
  settings = {sprintMs:+$('sprintMs').value, volume:+$('volume').value, autoCheck:$('autoCheck').checked};
  store.set('settings', settings);
  $('settingsModal').classList.remove('on');
  renderPad();
  beep([660], .08);
};
$('settingsModal').onclick = e => { if(e.target.id === 'settingsModal') $('settingsModal').classList.remove('on'); };

renderStart();
</script>
</body>
</html>
