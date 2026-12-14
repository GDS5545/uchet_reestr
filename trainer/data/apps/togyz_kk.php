<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Тоғыз құмалақ</title>
<style>
:root{--bg1:#2a1a10;--bg2:#5a3a1e;--card:#fbfaf6;--ink:#1d2421;--muted:#66706b;--accent:#ffb84d;--accent-ink:#3a2500;--ok:#2fa36b;--bad:#e2574c;--chip:#eceee9;--line:#e2e4de;
  --light:#efdcb6;--dark:#b88762;--sel:rgba(255,213,0,.55);--last:rgba(255,200,60,.38)}
*{box-sizing:border-box}
html,body{margin:0}
html{background:#2a1a10}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);background:radial-gradient(circle at 80% 0%,var(--bg2) 0,var(--bg1) 65%) fixed;min-height:100vh;-webkit-tap-highlight-color:transparent}
button{font:inherit;cursor:pointer;border:0}
.wrap{max-width:1060px;margin:0 auto;padding:18px 12px 50px}
header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;color:#fff;margin-bottom:14px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px}
.logo b{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:10px;background:var(--accent);color:var(--accent-ink);font-size:22px}
.hr{display:flex;gap:6px;align-items:center}
.hr select{background:rgba(255,255,255,.15);color:#fff;border:0;border-radius:10px;padding:8px 10px;font:inherit}
.hr select option{color:#000}
.ib{background:rgba(255,255,255,.15);color:#fff;border-radius:10px;padding:8px 12px}
.screen{display:none}.screen.on{display:block}
.card{background:var(--card);border-radius:18px;padding:18px;box-shadow:0 12px 40px rgba(0,0,0,.3);margin-bottom:14px}
h1{color:#fff;margin:4px 0 6px;font-size:30px}
h2{margin:0 0 10px;font-size:21px}
.sub{color:#f0dcc2;margin:0 0 14px;line-height:1.5}
.modes{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
.modes button{flex:1;min-width:120px;background:rgba(255,255,255,.12);color:#fff;border-radius:14px;padding:12px 10px;font-weight:800;font-size:16px}
.modes button.on{background:var(--accent);color:var(--accent-ink)}
.prog{color:#fff;font-weight:700;margin-bottom:12px;display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.pbar{flex:1;min-width:160px;height:10px;background:rgba(255,255,255,.15);border-radius:999px;overflow:hidden}
.pbar i{display:block;height:100%;background:var(--accent)}
.lvl{background:var(--card);border-radius:16px;margin-bottom:10px;overflow:hidden}
.lvlh{display:flex;align-items:center;gap:12px;padding:13px 16px;cursor:pointer;width:100%;background:none;text-align:left;color:var(--ink)}
.lvlh .num{flex:none;width:42px;height:42px;border-radius:12px;background:var(--chip);display:grid;place-items:center;font-weight:800;font-size:18px}
.lvl.done .num{background:var(--ok);color:#fff}
.lvl.cur .num{background:var(--accent);color:var(--accent-ink)}
.lvlh b{display:block;font-size:16.5px}
.lvlh small{color:var(--muted)}
.lvlh .chev{margin-left:auto;color:var(--muted);font-size:20px}
.lessons{display:none;padding:0 12px 12px}
.lvl.open .lessons{display:grid;gap:6px}
.les{display:flex;align-items:center;gap:10px;background:#fff;border:2px solid var(--line);border-radius:12px;padding:10px 12px;text-align:left;color:var(--ink)}
.les:hover:not(:disabled){border-color:var(--accent)}
.les:disabled{opacity:.5;cursor:default}
.les .st{margin-left:auto;white-space:nowrap;color:#e0a100;font-size:18px;letter-spacing:1px}
.opts{display:flex;gap:16px;flex-wrap:wrap;color:#f0dcc2;margin:12px 4px;font-size:14px}
.opts input{width:18px;height:18px;vertical-align:-3px}
.top{display:flex;align-items:center;gap:10px;margin-bottom:12px;color:#fff;flex-wrap:wrap}
.top h2{margin:0;color:#fff;font-size:20px}
.back{background:rgba(255,255,255,.15);color:#fff;border-radius:10px;padding:8px 12px}
.big-btn{background:var(--accent);color:var(--accent-ink);font-weight:800;border-radius:14px;padding:13px 20px;font-size:17px;box-shadow:0 4px 0 #d18f24}
.big-btn:active{transform:translateY(2px);box-shadow:0 2px 0 #d18f24}
.btn2{background:var(--chip);color:var(--ink);font-weight:700;border-radius:12px;padding:10px 14px}
.btns{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;align-items:center}
.theory{line-height:1.6;font-size:16.5px}
.theory p{margin:0 0 10px}
.diag{display:flex;flex-wrap:wrap;gap:14px;margin:8px 0 14px}
.diag figure{margin:0;width:min(270px,100%)}
.diag figcaption{font-size:13.5px;color:var(--muted);margin-top:5px;line-height:1.4}
/* задание */
.tlayout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start}
.tside{display:flex;flex-direction:column;gap:10px}
.prompt{font-size:18px;font-weight:700;line-height:1.4}
.turn{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;color:var(--muted);font-weight:700}
.turn i{width:14px;height:14px;border-radius:50%;border:2px solid #333;display:inline-block}
.fb{min-height:24px;font-weight:700;line-height:1.45}
.fb.ok{color:var(--ok)}.fb.bad{color:var(--bad)}
.dots{display:flex;gap:5px;flex-wrap:wrap}
.dots i{width:12px;height:12px;border-radius:50%;background:var(--chip)}
.dots i.ok{background:var(--ok)}.dots i.bad{background:var(--bad)}.dots i.cur{background:var(--accent)}
.qopts{display:grid;gap:8px}
.qopts button{background:#fff;border:2px solid var(--line);border-radius:12px;padding:11px 14px;text-align:left;font-weight:700;color:var(--ink)}
.qopts button:hover{border-color:var(--accent)}
.qopts button.ok{border-color:var(--ok);background:#e3f6ec}.qopts button.bad{border-color:var(--bad);background:#fde3e1}
.result{text-align:center}
.result .stars{font-size:48px;color:#f0b000;letter-spacing:6px}
.result .pct{font-size:22px;font-weight:800;margin:4px 0 10px}
/* задачи и игра */
.themes{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.theme{background:var(--card);border-radius:16px;padding:14px;text-align:left;color:var(--ink);display:flex;gap:12px;align-items:center}
.theme span{font-size:30px}.theme b{display:block}.theme small{color:var(--muted)}
.seg{display:flex;gap:6px;flex-wrap:wrap}
.seg button{background:var(--chip);border-radius:10px;padding:9px 12px;font-weight:700;color:var(--ink)}
.seg button.on{background:var(--accent);color:var(--accent-ink)}
.moves{max-height:240px;overflow:auto;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:14px;line-height:1.7;background:#fff;border-radius:10px;padding:8px 10px;border:1px solid var(--line)}
.moves span{display:inline-block;min-width:22px;color:var(--muted)}
.moves b{font-weight:600;margin-right:10px}
.gstat{font-size:17px;font-weight:800}
.lvrow label{display:block;font-weight:700;margin-bottom:6px}
@media (max-width:820px){.tlayout{grid-template-columns:1fr}.bwrap{max-width:94vw}h1{font-size:25px}}


/* доска тоғыз құмалақ */
.tq{background:linear-gradient(180deg,#c98d4e,#a8682f);border-radius:18px;padding:10px;box-shadow:0 8px 24px rgba(0,0,0,.35),inset 0 2px 0 rgba(255,255,255,.25);user-select:none;-webkit-user-select:none;max-width:760px;margin:0 auto}
.tq .row9{display:grid;grid-template-columns:repeat(9,minmax(0,1fr));gap:5px}
.tq .hole{position:relative;aspect-ratio:.62;border-radius:40px;background:radial-gradient(ellipse at 50% 30%,#7a4a22,#5b3417);box-shadow:inset 0 3px 8px rgba(0,0,0,.55);display:flex;flex-direction:column;align-items:center;justify-content:flex-end;padding:4px 2px;cursor:default;border:0;color:#fff;font:inherit;min-width:0}
.tq .hole.can{cursor:pointer;box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 3px #ffd36b}
.tq .hole.can:hover{filter:brightness(1.15)}
.tq .hole.last{box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 3px #4fd38b}
.tq .hole.from{box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 3px #8fb8ff}
.tq .hole.pk{box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 4px #4aa3ff}
.tq .hole.good{box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 4px #2fa36b}.tq .hole.bad{box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 4px #e2574c}
.tq .hole.tuz{background:radial-gradient(ellipse at 50% 30%,#a33,#6d1b1b)}
.tq .hole.tuz::before{content:'✖';position:absolute;top:30%;font-size:clamp(14px,3vw,24px);color:#ffd0d0;opacity:.9}
.tq .stones{display:flex;flex-wrap:wrap;justify-content:center;align-content:flex-end;gap:1px;width:100%;flex:1;padding:4px 1px 0;overflow:hidden}
.tq .stones i{width:clamp(5px,1.15vw,9px);height:clamp(5px,1.15vw,9px);border-radius:50%;background:radial-gradient(circle at 35% 30%,#fff,#e9e1cf 55%,#b9ac90)}
.tq.dark .tqtop .stones i{background:radial-gradient(circle at 35% 30%,#9a9a9a,#444 60%,#222)}
.tq .cnt{font-weight:900;font-size:clamp(13px,2.6vw,20px);line-height:1;text-shadow:0 1px 2px #000}
.tq .num{font-size:clamp(9px,1.6vw,12px);color:#ffe7c4;opacity:.8;text-align:center;font-weight:700}
.tq .nums{display:grid;grid-template-columns:repeat(9,minmax(0,1fr));gap:5px;margin:2px 0}
.tq .mid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:8px 0}
.tq .kz{background:radial-gradient(ellipse at 50% 30%,#7a4a22,#5b3417);box-shadow:inset 0 3px 8px rgba(0,0,0,.55);border-radius:40px;padding:6px 14px;display:flex;align-items:center;gap:10px;color:#fff;min-height:44px}
.tq .kz b{font-size:clamp(18px,3.6vw,28px);text-shadow:0 1px 2px #000;margin-left:auto}
.tq .kz small{color:#ffe7c4;font-weight:700}
.tq .kz.on{box-shadow:inset 0 3px 8px rgba(0,0,0,.55),0 0 0 3px #ffd36b}
.tq.mini{max-width:420px;padding:6px;border-radius:12px}.tq.mini .row9,.tq.mini .nums{gap:3px}.tq.mini .mid{margin:4px 0}.tq.mini .kz{min-height:28px;padding:3px 10px}
.side-name{font-weight:800;color:#5b3417;margin:4px auto;max-width:760px;display:flex;justify-content:space-between}
.lvls{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
.tqlayout{display:grid;gap:14px}.tqlayout .tside{max-width:760px;margin:0 auto;width:100%}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div class="logo"><b>⚫</b><span id="appTitle"></span></div>
    <div class="hr"><span>👤</span><select id="profSel"></select><button class="ib" id="addPBtn">+</button></div>
  </header>
  <section class="screen on" id="scrHome">
    <h1 id="hTitle"></h1>
    <p class="sub" id="hSub"></p>
    <div class="modes" id="modes"></div>
    <div id="homeBody"></div>
  </section>
  <section class="screen" id="scrLesson">
    <div class="top"><button class="back" data-home="1"></button><h2 id="lTitle"></h2></div>
    <div class="card"><div class="theory" id="lTheory"></div><div class="btns"><button class="big-btn" id="startBtn"></button></div></div>
  </section>
  <section class="screen" id="scrPlay">
    <div class="top"><button class="back" data-home="1"></button><h2 id="pTitle"></h2></div>
    <div class="card">
      <div class="tqlayout">
        <div><div id="gWrap"></div></div>
        <div class="tside">
          <div class="dots" id="tDots"></div>
          <div class="prompt" id="tPrompt"></div>
          <div class="stat" id="pStat"></div>
          <div id="tExtra"></div>
          <div class="fb" id="tFb"></div>
          <div class="btns" id="tBtns"></div>
        </div>
      </div>
    </div>
  </section>
  <section class="screen" id="scrResult"><div class="card result" id="resCard"></div></section>
</div>
<script>
const LANG = 'kk';
/* ================= тоғыз құмалақ: правила и компьютер ================= */
// Лунки (отау): 0–8 — лунки 1–9 игрока 0 (белые, внизу), 9–17 — лунки 1–9 игрока 1 (чёрные, вверху).
// Раскладка идёт по возрастанию индекса по кругу (против часовой стрелки). k — казаны, t — тұздық игрока (индекс лунки соперника или -1).
const TQ = (() => {
  const start = () => ({h: new Array(18).fill(9), k: [0, 0], t: [-1, -1], turn: 0, over: false, win: null});
  const clone = s => ({h: s.h.slice(), k: s.k.slice(), t: s.t.slice(), turn: s.turn, over: s.over, win: s.win});
  const side = i => i < 9 ? 0 : 1;
  const moves = s => { if(s.over) return []; const out = []; for(let i = 0; i < 9; i++){ const x = s.turn * 9 + i; if(s.h[x] > 0) out.push(i); } return out; };
  // ход из лунки i (0–8) того, кто ходит; возвращает новое состояние и путь раскладки
  function play(s, i, withPath){
    const n = clone(s), p = s.turn, from = p * 9 + i;
    let c = n.h[from]; if(!c) return null;
    n.h[from] = 0;
    const path = [];
    let pos = from;
    if(c === 1) pos = (from + 1) % 18;
    for(let k = 0; k < c; k++){
      if(k > 0) pos = (pos + 1) % 18;
      if(n.t[0] === pos){ n.k[0]++; path.push({pos, kz: 0}); }
      else if(n.t[1] === pos){ n.k[1]++; path.push({pos, kz: 1}); }
      else { n.h[pos]++; path.push({pos}); }
    }
    const last = pos, info = {from, last, cap: 0, tuz: -1};
    if(side(last) !== p && n.t[0] !== last && n.t[1] !== last){
      const v = n.h[last];
      if(v % 2 === 0){ n.k[p] += v; n.h[last] = 0; info.cap = v; }
      else if(v === 3 && n.t[p] < 0 && last % 9 !== 8 && !(n.t[1 - p] >= 0 && n.t[1 - p] % 9 === last % 9)){
        n.t[p] = last; n.k[p] += 3; n.h[last] = 0; info.tuz = last; info.cap = 3;
      }
    }
    n.turn = 1 - p;
    finish(n);
    if(withPath){ info.path = path; }
    return {s: n, info};
  }
  function finish(n){
    if(n.k[0] > 81 || n.k[1] > 81){ n.over = true; n.win = n.k[0] > 81 ? 0 : 1; return; }
    // «атсыз қалу»: у того, кто должен ходить, нет камней — игра окончена, камни на доске забирает соперник
    let has = false; for(let i = 0; i < 9; i++) if(n.h[n.turn * 9 + i] > 0){ has = true; break; }
    if(!has){
      const o = 1 - n.turn; for(let i = 0; i < 9; i++){ n.k[o] += n.h[o * 9 + i]; n.h[o * 9 + i] = 0; }
      n.over = true; n.win = n.k[0] === n.k[1] ? -1 : n.k[0] > n.k[1] ? 0 : 1;
    }
  }
  // оценка с точки зрения того, кто ходит
  function evaluate(s){
    const p = s.turn;
    if(s.over) return s.win === -1 ? 0 : (s.win === p ? 10000 : -10000);
    let v = (s.k[p] - s.k[1 - p]) * 10;
    if(s.t[p] >= 0) v += 25 + (s.t[p] % 9) * 1; if(s.t[1 - p] >= 0) v -= 25 + (s.t[1 - p] % 9);
    // камни на своей стороне — запас ходов
    let mine = 0, his = 0; for(let i = 0; i < 9; i++){ mine += s.h[p * 9 + i]; his += s.h[(1 - p) * 9 + i]; }
    v += (mine - his) * .5;
    return v;
  }
  function search(s, depth, time){
    const t0 = Date.now(); let nodes = 0, stop = false;
    function ab(st, d, a, b){
      if((++nodes & 1023) === 0 && time && Date.now() - t0 > time) stop = true;
      if(d === 0 || st.over) return evaluate(st);
      let best = -Infinity;
      const ms = moves(st).map(i => play(st, i)).sort((x, y) => (y.info.cap - x.info.cap));
      for(const r of ms){
        const v = -ab(r.s, d - 1, -b, -a);
        if(stop) return 0;
        if(v > best) best = v; if(v > a) a = v; if(a >= b) break;
      }
      return best;
    }
    let bestMoves = moves(s), scores = null;
    for(let d = 1; d <= depth; d++){
      const sc = moves(s).map(i => ({i, v: -ab(play(s, i).s, d - 1, -Infinity, Infinity)}));
      if(stop) break;
      scores = sc;
      if(time && Date.now() - t0 > time / 2 && d >= 2) break;
    }
    return scores || moves(s).map(i => ({i, v: 0}));
  }
  // уровни компьютера: глубина, случайность
  const LV = [null, {d: 1, noise: 30, rnd: .35}, {d: 2, noise: 15, rnd: .1}, {d: 4, noise: 6}, {d: 6, noise: 2, time: 1500}, {d: 9, time: 3000}];
  function ai(s, lvl){
    const L = LV[lvl], ms = moves(s);
    if(ms.length === 1) return ms[0];
    if(L.rnd && Math.random() < L.rnd) return ms[Math.floor(Math.random() * ms.length)];
    const sc = search(s, L.d, L.time).map(x => ({i: x.i, v: x.v + (Math.random() * 2 - 1) * (L.noise || 0)}));
    sc.sort((a, b) => b.v - a.v);
    return sc[0].i;
  }
  return {start, clone, moves, play, evaluate, search, ai, side, LV};
})();


/* ================= общее ================= */
const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const L2 = x => Array.isArray(x) ? (LANG === 'kk' ? (x[1] != null ? x[1] : x[0]) : x[0]) : x;
const md = s => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/\n/g, '<br>');
const R = {i: n => Math.floor(Math.random() * n), pick: a => a[Math.floor(Math.random() * a.length)],
  shuffle: a => { a = a.slice(); for(let i = a.length - 1; i > 0; i--){ const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }};
const TX = {
  ru: {title:'Тоғыз құмалақ', hTitle:'Тоғыз құмалақ', hSub:'Казахская национальная игра «девять камешков»: считаем, планируем и обыгрываем соперника.',
    mSchool:'🎓 Школа', mAi:'🤖 С компьютером', mPvp:'👥 Вдвоём', progTxt:'Пройдено уроков: {0} из {1}', back:'← Назад', start:'Начать упражнения', next:'Дальше',
    okMsg:['Верно!','Отлично!','Молодец!','Точно!','Жарайсың!'], wrong:'Не так. Попробуй ещё раз.', solShown:'Посмотри правильный ответ и запомни его.',
    passed:'Урок пройден!', notPassed:'Пока не получилось', need:'Чтобы открыть следующий урок, нужна хотя бы одна звезда.', again:'Ещё раз', toList:'К урокам', nextLesson:'Следующий урок',
    optUnlock:'Открыть все уроки (для учителя)', optSound:'Звук', addName:'Имя ученика:', errsTxt:'ошибок: {0}',
    you:'Ты', comp:'Компьютер', p1:'Игрок 1', p2:'Игрок 2', kazan:'казан', yourTurn:'Твой ход — выбери лунку', thinking:'Компьютер думает…', pTurn:'Ходит: {0}',
    lvl:'Уровень компьютера', lvlNames:['Новичок','Ученик','Любитель','Сильный','Мастер'], first:'Кто ходит первым', meFirst:'Я', compFirst:'Компьютер', rndFirst:'Случайно',
    gStart:'Начать игру', gResume:'Продолжить игру', gNew:'Новая игра', gUndo:'Отменить ход', gHint:'Подсказка', gResign:'Сдаться', gResignSure:'Точно сдаться?',
    gStats:'Побед: {0} · ничьих: {1} · поражений: {2}', gWin:'Победа! {0} : {1} 🎉', gLoss:'Победил компьютер: {1} : {0}', gDraw:'Ничья 81 : 81', gResigned:'Ты сдался.', pvpWin:'Победил {0}! {1} : {2} 🎉',
    pvpHint:'Играйте вдвоём на одном устройстве: нижний ряд — Игрок 1, верхний — Игрок 2.', took:'+{0} в казан', tuzMade:'Тұздық! ✖', lastLand:'последний камень — лунка {0}',
    predictP:'Ход из лунки {0} ({1} камн.). В какую лунку упадёт последний камень? Нажми на неё.', predictHint:'Первый камень кладётся в ту же лунку. Отсчитай {0}, начиная с неё.',
    capP:'Найди ход, который забирает больше всего камней.', capNo:'Можно забрать больше. Ищи ход, после которого в лунке соперника станет чётное число.',
    capQ:'Сколько камней ты заберёшь, если пойдёшь из лунки {0}?', tuzP:'Сделай тұздық!', tuzNo:'Этот ход не делает тұздық. Нужно, чтобы последний камень сделал в лунке соперника ровно 3.',
    bestP:'Найди лучший ход.', bestNo:'Есть ход лучше. Проверь взятия — свои и соперника.', gameP:'Обыграй компьютер (уровень «Новичок»).', gameLost:'Компьютер выиграл. Попробуй ещё раз!', skip:'Пропустить',
    holeN:'лунка {0}', mine:'свои', theirs:'соперника',
    lblL:'Тоғыз құмалақ, урок «{0}»: {1}%{2}', lblG:'Тоғыз құмалақ, игра с компьютером (уровень {0}): {1} {2}:{3}', resW:'победа', resD:'ничья', resL:'поражение'},
  kk: {title:'Тоғыз құмалақ', hTitle:'Тоғыз құмалақ', hSub:'Қазақтың ұлттық ойыны: санаймыз, жоспарлаймыз және қарсыласты ұтамыз.',
    mSchool:'🎓 Мектеп', mAi:'🤖 Компьютермен', mPvp:'👥 Екеуміз', progTxt:'Өтілген сабақ: {0} / {1}', back:'← Артқа', start:'Жаттығуды бастау', next:'Әрі қарай',
    okMsg:['Дұрыс!','Керемет!','Жарайсың!','Дәл таптың!','Тамаша!'], wrong:'Олай емес. Тағы байқап көр.', solShown:'Дұрыс жауабын қара да, есіңе сақта.',
    passed:'Сабақ өтілді!', notPassed:'Әзірге шықпады', need:'Келесі сабақты ашу үшін кемінде бір жұлдыз керек.', again:'Тағы бір рет', toList:'Сабақтарға', nextLesson:'Келесі сабақ',
    optUnlock:'Барлық сабақты ашу (мұғалімге)', optSound:'Дыбыс', addName:'Оқушының аты:', errsTxt:'қате: {0}',
    you:'Сен', comp:'Компьютер', p1:'1-ойыншы', p2:'2-ойыншы', kazan:'қазан', yourTurn:'Сенің жүрісің — отауды таңда', thinking:'Компьютер ойланып жатыр…', pTurn:'Жүреді: {0}',
    lvl:'Компьютер деңгейі', lvlNames:['Бастаушы','Оқушы','Әуесқой','Мықты','Шебер'], first:'Кім бірінші жүреді', meFirst:'Мен', compFirst:'Компьютер', rndFirst:'Кездейсоқ',
    gStart:'Ойынды бастау', gResume:'Ойынды жалғастыру', gNew:'Жаңа ойын', gUndo:'Жүрісті қайтару', gHint:'Кеңес', gResign:'Жеңілгенді мойындау', gResignSure:'Шынымен бе?',
    gStats:'Жеңіс: {0} · тең: {1} · жеңіліс: {2}', gWin:'Жеңіс! {0} : {1} 🎉', gLoss:'Компьютер жеңді: {1} : {0}', gDraw:'Тең ойын 81 : 81', gResigned:'Сен жеңілгенді мойындадың.', pvpWin:'{0} жеңді! {1} : {2} 🎉',
    pvpHint:'Бір құрылғыда екеуің ойнаңдар: төменгі қатар — 1-ойыншы, жоғарғысы — 2-ойыншы.', took:'+{0} қазанға', tuzMade:'Тұздық! ✖', lastLand:'соңғы құмалақ — {0}-отау',
    predictP:'{0}-отаудан жүріс ({1} құмалақ). Соңғы құмалақ қай отауға түседі? Соны бас.', predictHint:'Бірінші құмалақ сол отаудың өзіне салынады. Содан бастап {0} отау сана.',
    capP:'Ең көп құмалақ алатын жүрісті тап.', capNo:'Көбірек алуға болады. Қарсылас отауында жұп сан болатын жүрісті ізде.',
    capQ:'{0}-отаудан жүрсең, неше құмалақ аласың?', tuzP:'Тұздық жаса!', tuzNo:'Бұл жүріс тұздық жасамайды. Соңғы құмалақ қарсылас отауында дәл 3 болуы керек.',
    bestP:'Ең жақсы жүрісті тап.', bestNo:'Бұдан жақсы жүріс бар. Өз алуларыңды да, қарсыластыкін де тексер.', gameP:'Компьютерді ұт («Бастаушы» деңгейі).', gameLost:'Компьютер ұтты. Тағы байқап көр!', skip:'Өткізу',
    holeN:'{0}-отау', mine:'өз', theirs:'қарсылас',
    lblL:'Тоғыз құмалақ, «{0}» сабағы: {1}%{2}', lblG:'Тоғыз құмалақ, компьютермен ойын ({0}-деңгей): {1} {2}:{3}', resW:'жеңіс', resD:'тең', resL:'жеңіліс'}
};
const t = (k, ...a) => { let s = TX[LANG][k]; if(s == null) s = TX.ru[k]; if(s == null) return k; if(typeof s === 'string') a.forEach((v, i) => { s = s.split('{' + i + '}').join(v); }); return s; };

/* ================= профили и данные ================= */
const store = {get(k, d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } }, set(k, v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }};
let profiles = store.get('mmt.profiles', null);
if(!profiles || !profiles.length){ const id = 'p' + Date.now(); profiles = [{id, name: LANG === 'kk' ? 'Оқушы' : 'Ученик'}]; store.set('mmt.profiles', profiles); store.set('mmt.cur', id); }
let curId = store.get('mmt.cur', profiles[0].id); if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let D;
function loadData(){
  D = Object.assign({done: {}, history: [], opts: {}, gst: {}, game: null, glv: 1, gfirst: 'me'}, store.get('tq.data.' + curId, {}));
  if(!D.done || Array.isArray(D.done)) D.done = {};
  D.opts = Object.assign({sound: true, unlock: false}, D.opts || {}); D.gst = D.gst || {};
}
function saveD(){ store.set('tq.data.' + curId, D); }
loadData();
const managed = () => { try{ return localStorage.getItem('hub.managed') === '1'; }catch(e){ return false; } };
function renderProfiles(){
  $('profSel').innerHTML = profiles.map(p => '<option value="' + p.id + '"' + (p.id === curId ? ' selected' : '') + '>' + esc(p.name) + '</option>').join('');
  $('addPBtn').style.display = managed() ? 'none' : '';
}
$('profSel').onchange = e => { curId = e.target.value; store.set('mmt.cur', curId); loadData(); renderHome(); };
$('addPBtn').onclick = () => {
  const name = (prompt(t('addName')) || '').trim(); if(!name) return;
  const id = 'p' + Date.now(); profiles.push({id, name: name.slice(0, 20)}); store.set('mmt.profiles', profiles);
  curId = id; store.set('mmt.cur', id); loadData(); renderProfiles(); renderHome();
};
let AC = null;
function beep(kind){
  if(!D.opts.sound) return;
  try{
    AC = AC || new (window.AudioContext || window.webkitAudioContext)();
    const notes = {drop: [[700 + Math.random() * 200, .03]], cap: [[440, .08], [660, .12]], ok: [[660, .09], [880, .14]], bad: [[220, .18]], win: [[523, .1], [659, .1], [784, .1], [1046, .25]]}[kind] || [[500, .06]];
    let at = AC.currentTime;
    for(const [f, d] of notes){ const o = AC.createOscillator(), g = AC.createGain(); o.type = kind === 'bad' ? 'triangle' : 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(kind === 'drop' ? .05 : .12, at); g.gain.exponentialRampToValueAtTime(.001, at + d + .05); o.connect(g); g.connect(AC.destination); o.start(at); o.stop(at + d + .06); at += d; }
  }catch(e){}
}

/* ================= доска ================= */
// o: {me: кто внизу, can: [глобальные индексы], last, from, pk, good:[], bad:[], mini, names:[низ, верх], turnSide}
function boardHTML(s, o){
  o = o || {};
  const me = o.me || 0, op = 1 - me;
  const hole = gi => {
    const n = s.h[gi], tz = s.t[0] === gi || s.t[1] === gi;
    let cls = 'hole';
    if(o.can && o.can.includes(gi)) cls += ' can';
    if(o.last === gi) cls += ' last';
    if(o.from === gi) cls += ' from';
    if(o.pk === gi) cls += ' pk';
    if(o.good && o.good.includes(gi)) cls += ' good';
    if(o.bad && o.bad.includes(gi)) cls += ' bad';
    if(tz) cls += ' tuz';
    const dots = '<i></i>'.repeat(Math.min(n, o.mini ? 12 : 30));
    return '<button class="' + cls + '" data-h="' + gi + '"><span class="stones">' + dots + '</span><span class="cnt">' + n + '</span></button>';
  };
  const top = [], bot = [];
  for(let i = 8; i >= 0; i--) top.push(hole(op * 9 + i));
  for(let i = 0; i < 9; i++) bot.push(hole(me * 9 + i));
  const nums = rev => '<div class="nums">' + [...Array(9).keys()].map(i => '<span class="num">' + (rev ? 9 - i : i + 1) + '</span>').join('') + '</div>';
  const names = o.names || ['', ''];
  return (o.mini ? '' : '<div class="side-name"><span>' + esc(names[1]) + '</span></div>') +
    '<div class="tq' + (o.mini ? ' mini' : '') + (o.dark ? ' dark' : '') + '"><div class="tqtop">' + nums(true) + '<div class="row9">' + top.join('') + '</div></div>' +
    '<div class="mid"><div class="kz' + (o.turnSide === op ? ' on' : '') + '"><small>' + esc(names[1] || t('kazan')) + '</small><b>' + s.k[op] + '</b></div><div class="kz' + (o.turnSide === me ? ' on' : '') + '"><small>' + esc(names[0] || t('kazan')) + '</small><b>' + s.k[me] + '</b></div></div>' +
    '<div class="tqbot"><div class="row9">' + bot.join('') + '</div>' + nums(false) + '</div></div>' +
    (o.mini ? '' : '<div class="side-name"><span>' + esc(names[0]) + '</span></div>');
}
// раскладка с анимацией: показываем, как камни ложатся по одному
let animBusy = false;
function animate(el, s, i, o, done){
  const r = TQ.play(s, i, true); if(!r) return;
  const tmp = TQ.clone(s), from = s.turn * 9 + i; tmp.h[from] = 0;
  const path = r.info.path, delay = Math.max(35, Math.min(110, 1400 / path.length));
  animBusy = true; let k = 0;
  el.innerHTML = boardHTML(tmp, Object.assign({}, o, {from, can: []}));
  const step = () => {
    if(k >= path.length){
      animBusy = false;
      if(r.info.cap) beep('cap');
      el.innerHTML = boardHTML(r.s, Object.assign({}, o, {last: r.info.last, from, can: []}));
      done(r); return;
    }
    const p = path[k++];
    if(p.kz !== undefined) tmp.k[p.kz]++; else tmp.h[p.pos]++;
    beep('drop');
    el.innerHTML = boardHTML(tmp, Object.assign({}, o, {last: p.pos, from, can: []}));
    setTimeout(step, delay);
  };
  setTimeout(step, delay);
}
// случайная «живая» позиция: несколько ходов от начала
function randomPos(minPly, maxPly){
  for(let k = 0; k < 50; k++){
    let s = TQ.start(); const n = minPly + R.i(maxPly - minPly + 1);
    for(let j = 0; j < n && !s.over; j++){ const ms = TQ.moves(s); s = TQ.play(s, Math.random() < .5 ? TQ.ai(s, 1) : R.pick(ms)).s; }
    if(!s.over && TQ.moves(s).length >= 4) return s;
  }
  return TQ.start();
}

/* ================= школа тоғыз құмалақ ================= */
const Q = (q, opts, a, why) => ({type: 'quiz', s: TQ.start(), prompt: L2(q), opts: opts.map(L2), ans: a, why: why ? L2(why) : ''});
const holeName = gi => t('holeN', gi % 9 + 1);
const G = {
  pickHole(){
    const k = R.i(9);
    return {type: 'pick', s: TQ.start(), prompt: L2(['Нажми на свою лунку номер ' + (k + 1) + '.', 'Өзіңнің ' + (k + 1) + '-отауыңды бас.']), ans: [k]};
  },
  pickOpp(){
    const k = R.i(9);
    return {type: 'pick', s: TQ.start(), prompt: L2(['Нажми на лунку соперника номер ' + (k + 1) + '. Помни: у соперника счёт идёт справа налево.', 'Қарсыластың ' + (k + 1) + '-отауын бас. Есіңде болсын: қарсыласта санау оңнан солға қарай жүреді.']), ans: [9 + k]};
  },
  predict(){
    for(let k = 0; k < 100; k++){
      const s = randomPos(0, 30), ms = TQ.moves(s).filter(i => s.h[s.turn * 9 + i] >= 2 && s.h[s.turn * 9 + i] <= 16);
      if(!ms.length) continue;
      const i = R.pick(ms), n = s.h[s.turn * 9 + i], r = TQ.play(s, i);
      return {type: 'pick', s, from: s.turn * 9 + i, prompt: t('predictP', i + 1, n), ans: [r.info.last], hint: t('predictHint', n)};
    }
  },
  predictOne(){
    for(let k = 0; k < 200; k++){
      const s = randomPos(10, 40), ms = TQ.moves(s).filter(i => s.h[s.turn * 9 + i] === 1);
      if(!ms.length) continue;
      const i = R.pick(ms), r = TQ.play(s, i);
      return {type: 'pick', s, from: s.turn * 9 + i, prompt: t('predictP', i + 1, 1), ans: [r.info.last], hint: L2(['Один камень не остаётся в лунке — он переходит в следующую.', 'Жалғыз құмалақ отауда қалмайды — келесі отауға өтеді.'])};
    }
  },
  capture(){
    for(let k = 0; k < 300; k++){
      const s = randomPos(4, 40), res = TQ.moves(s).map(i => ({i, r: TQ.play(s, i)}));
      const caps = res.map(x => x.r.info.tuz >= 0 ? 0 : x.r.info.cap), mx = Math.max(...caps);
      if(mx < 4 || caps.filter(c => c === 0).length < 2) continue;
      const sol = res.filter((x, j) => caps[j] === mx).map(x => x.i);
      if(sol.length > 2) continue;
      return {type: 'move', s, sol, prompt: t('capP'), no: t('capNo')};
    }
  },
  capQuiz(){
    for(let k = 0; k < 300; k++){
      const s = randomPos(4, 40), ms = TQ.moves(s), i = R.pick(ms), r = TQ.play(s, i);
      if(r.info.tuz >= 0 || (r.info.cap === 0 && Math.random() < .6)) continue;
      const c = r.info.cap, opts = [...new Set([c, c + 2, c - 2, c + 4, c + 6].filter(x => x >= 0))].slice(0, 4);
      const o = R.shuffle(opts);
      return {type: 'quiz', s, from: s.turn * 9 + i, prompt: t('capQ', i + 1), opts: o.map(String), ans: o.indexOf(c),
        why: c ? L2(['Последний камень сделал в лунке соперника чётное число — забираем все.', 'Соңғы құмалақ қарсылас отауында жұп сан жасады — бәрін аламыз.']) : L2(['Взятия нет: последний камень упал в свою лунку или число стало нечётным.', 'Алу жоқ: соңғы құмалақ өз отауыңа түсті немесе сан тақ болды.'])};
    }
  },
  tuz(){
    for(let k = 0; k < 2000; k++){
      const s = randomPos(6, 60); if(s.t[s.turn] >= 0) continue;
      const sol = TQ.moves(s).filter(i => TQ.play(s, i).info.tuz >= 0);
      if(!sol.length || sol.length > 2) continue;
      return {type: 'move', s, sol, prompt: t('tuzP'), no: t('tuzNo')};
    }
  },
  best(){
    for(let k = 0; k < 200; k++){
      const s = randomPos(6, 50), sc = TQ.search(s, 4);
      sc.sort((a, b) => b.v - a.v);
      if(sc.length < 4) continue;
      const top = sc[0].v, sol = sc.filter(x => x.v >= top - .5).map(x => x.i);
      if(sol.length > 2 || top - sc[sol.length].v < 25) continue;
      return {type: 'move', s, sol, prompt: t('bestP'), no: t('bestNo')};
    }
  }
};
const rep = (n, f) => Array.from({length: n}, () => f());
const S0 = TQ.start(), S9 = TQ.play(TQ.start(), 8).s;
const SEX = (() => { const s = TQ.start(); s.h = [3, 0, 5, 1, 0, 4, 0, 7, 2, 6, 2, 9, 1, 0, 8, 3, 11, 4]; s.k = [40, 44]; s.t = [-1, 4]; return s; })();
const COURSE = [
  {id: 'q-board', t: ['Доска и цель игры', 'Тақта және ойынның мақсаты'], th: [
    ['**Тоғыз құмалақ** («девять камешков») — древняя казахская игра для двоих. У каждого игрока **9 лунок** (по-казахски — **отау**), в каждой в начале лежит по **9 камней** (**құмалақ**). Всего на доске 162 камня.', '**Тоғыз құмалақ** — екі адамға арналған көне қазақ ойыны. Әр ойыншыда **9 отау** бар, басында әрқайсысында **9 құмалақтан** жатады. Тақтада барлығы 162 құмалақ.'],
    {s: S0, o: {names: [L2(['Ты', 'Сен']), L2(['Соперник', 'Қарсылас'])]}, c: ['Твои лунки — внизу, номера 1–9 слева направо. Лунки соперника — вверху, у него счёт идёт справа налево. Посередине — **казаны** (қазан), куда складывают выигранные камни.', 'Сенің отауларың — төменде, 1–9 нөмірлері солдан оңға. Қарсылас отаулары — жоғарыда, оларда санау оңнан солға. Ортада — ұтылған құмалақтар салынатын **қазандар**.']},
    ['**Цель:** собрать в свой казан **больше половины камней — 82 или больше**. Если у обоих по 81 — ничья.', '**Мақсат:** өз қазаныңа **құмалақтардың жартысынан көбін — 82 не одан көп** жинау. Екеуінде 81-ден болса — тең ойын.']],
   tasks: () => R.shuffle([
     Q(['Сколько лунок у каждого игрока?', 'Әр ойыншыда неше отау бар?'], ['7', '8', '9', '10'], 2),
     Q(['Сколько камней лежит в каждой лунке в начале игры?', 'Ойын басында әр отауда неше құмалақ жатады?'], ['5', '9', '10', '18'], 1),
     Q(['Сколько камней нужно собрать для победы?', 'Жеңу үшін неше құмалақ жинау керек?'], ['81', '82', '90', '162'], 1),
     Q(['Как по-казахски называют лунку?', 'Ойыншының ұясы қазақша қалай аталады?'], ['Отау', 'Қазан', 'Тұздық', 'Құмалақ'], 0)]).concat([G.pickHole(), G.pickOpp(), G.pickOpp()])},
  {id: 'q-sow', t: ['Как ходить', 'Қалай жүру керек'], th: [
    ['Ход: возьми **все камни** из любой своей лунки и раскладывай их **по одному** в каждую следующую лунку: сначала по своим лункам слева направо, потом по лункам соперника — по кругу, **против часовой стрелки**.', 'Жүріс: өз отауларыңның біреуінен **барлық құмалақты** алып, келесі әр отауға **бір-бірден** сал: алдымен өз отауларыңа солдан оңға, сосын қарсыластың отауларына — шеңбер бойымен, **сағат тіліне қарсы**.'],
    ['Главное правило: **первый камень кладётся обратно в ту же лунку**, из которой ты взял камни. Если в лунке был **всего один камень** — он переходит в **следующую** лунку.', 'Басты ереже: **бірінші құмалақ** алған отауыңның **өзіне қайта салынады**. Отауда **бір ғана құмалақ** болса — ол **келесі** отауға өтеді.'],
    {s: TQ.play(TQ.start(), 2).s, o: {from: 2, names: [L2(['Ты', 'Сен']), '']}, c: ['Ход из 3-й лунки: 1 камень остался в ней, остальные 8 — в лунки 4–9 и в 1–2-ю лунки соперника.', '3-отаудан жүріс: 1 құмалақ сонда қалды, қалған 8-і — 4–9 отауларға және қарсыластың 1–2-отауларына.']}],
   tasks: () => [G.predict(), G.predict(), G.predictOne(), G.predict(), G.predict(), G.predictOne(), G.predict()]},
  {id: 'q-cap', t: ['Взятие: чётное число', 'Алу: жұп сан'], th: [
    ['Если **последний камень** упал в лунку **соперника** и там стало **чётное** число камней (2, 4, 6…), ты **забираешь все камни** из этой лунки в свой казан. Если в свою лунку или число нечётное — ничего не происходит.', 'Егер **соңғы құмалақ** **қарсыластың** отауына түсіп, онда **жұп** сан (2, 4, 6…) болса, сол отаудағы **барлық құмалақты** өз қазаныңа **аласың**. Өз отауыңа түссе немесе сан тақ болса — ештеңе болмайды.'],
    {s: S9, o: {from: 8, names: [L2(['Ты', 'Сен']), '']}, c: ['Первый ход из 9-й лунки: последний камень сделал 10 в 8-й лунке соперника — забираем 10 камней!', '9-отаудан алғашқы жүріс: соңғы құмалақ қарсыластың 8-отауында 10 жасады — 10 құмалақты аламыз!']}],
   tasks: () => [G.capQuiz(), G.capture(), G.capQuiz(), G.capture(), G.capture(), G.capQuiz(), G.capture()]},
  {id: 'q-tuz', t: ['Тұздық', 'Тұздық'], th: [
    ['Если последний камень сделал в лунке соперника **ровно 3** камня, эта лунка становится твоим **тұздық**: 3 камня идут в твой казан, а **все камни**, которые потом попадут в эту лунку (чьи бы они ни были), — **твои до конца игры**.', 'Егер соңғы құмалақ қарсылас отауында **дәл 3** құмалақ жасаса, ол отау сенің **тұздығың** болады: 3 құмалақ қазаныңа түседі, ал кейін бұл отауға түскен **барлық құмалақ** (кімдікі болса да) ойын соңына дейін **сенікі**.'],
    {s: SEX, o: {names: [L2(['Ты', 'Сен']), '']}, c: ['Лунка с крестиком ✖ — тұздық. Здесь у соперника тұздық в твоей 5-й лунке.', '✖ белгісі бар отау — тұздық. Мұнда қарсыластың тұздығы сенің 5-отауыңда.']},
    ['Ограничения: тұздық можно сделать **только один раз** за игру; **нельзя** в **9-й** лунке соперника; **нельзя** в лунке с **тем же номером**, что тұздық соперника.', 'Шектеулер: тұздықты ойында **бір рет қана** жасауға болады; қарсыластың **9-отауында болмайды**; қарсылас тұздығымен **нөмірі бірдей** отауда болмайды.']],
   tasks: () => R.shuffle([
     Q(['Можно ли сделать тұздық в 9-й лунке соперника?', 'Қарсыластың 9-отауында тұздық жасауға бола ма?'], [['Да', 'Иә'], ['Нет', 'Жоқ']], 1, ['Нет: 9-я лунка не может стать тұздық.', 'Жоқ: 9-отау тұздық бола алмайды.']),
     Q(['Сколько тұздық может сделать игрок за одну игру?', 'Ойыншы бір ойында неше тұздық жасай алады?'], [['Один', 'Біреу'], ['Два', 'Екеу'], ['Сколько угодно', 'Қанша болса да']], 0),
     Q(['У соперника тұздық в твоей 4-й лунке. Можно ли тебе сделать тұздық в его 4-й лунке?', 'Қарсыластың тұздығы сенің 4-отауыңда. Сен оның 4-отауында тұздық жасай аласың ба?'], [['Да', 'Иә'], ['Нет', 'Жоқ']], 1, ['Нет: номера тұздық не могут совпадать.', 'Жоқ: тұздықтардың нөмірі бірдей бола алмайды.']),
     Q(['Куда попадают камни, которые упали в тұздық?', 'Тұздыққа түскен құмалақтар қайда барады?'], [['В казан хозяина тұздық', 'Тұздық иесінің қазанына'], ['Остаются в лунке', 'Отауда қалады'], ['В казан того, кто ходил', 'Жүрген адамның қазанына']], 0)]).slice(0, 3).concat([G.tuz(), G.tuz(), G.tuz(), G.tuz()])},
  {id: 'q-plan', t: ['Как выбрать лучший ход', 'Ең жақсы жүрісті қалай таңдау керек'], th: [
    ['Перед ходом проверь **все свои лунки**: какой ход забирает больше всего камней или делает тұздық? Потом подумай за соперника: **что он сможет забрать в ответ?** Иногда лучше не брать мало, а не дать сопернику взять много.', 'Жүрер алдында **барлық отауыңды** тексер: қай жүріс ең көп құмалақ алады немесе тұздық жасайды? Сосын қарсылас үшін ойла: **ол жауабына не алады?** Кейде аз алғаннан гөрі қарсыласқа көп алдырмаған дұрыс.'],
    ['Полезно держать в своих лунках **запас камней**: если у тебя кончатся ходы, оставшиеся камни на доске заберёт соперник.', 'Өз отауларыңда **құмалақ қоры** болғаны пайдалы: жүрістерің біткенде, тақтадағы қалған құмалақты қарсылас алады.']],
   tasks: () => rep(6, G.best)},
  {id: 'q-game', t: ['Первая партия', 'Алғашқы ойын'], th: [
    ['Пора сыграть целую партию! Компьютер на уровне «Новичок» иногда ошибается — пользуйся этим: ищи взятия на чётное и старайся сделать тұздық.', 'Тұтас ойын ойнайтын кез келді! «Бастаушы» деңгейіндегі компьютер кейде қателеседі — соны пайдалан: жұп санға алуды ізде және тұздық жасауға тырыс.']],
   tasks: () => [{type: 'game', prompt: t('gameP')}]}
];

/* ================= экраны и главная ================= */
function show(id){ document.querySelectorAll('.screen').forEach(s => s.classList.toggle('on', s.id === id)); window.scrollTo(0, 0); }
document.addEventListener('click', e => { if(e.target.closest('[data-home]')){ GM = null; clearTimeout(aiTimer); renderHome(); } });
let homeMode = 'school';
const LESSONS = COURSE;
LESSONS.forEach((l, i) => { l.idx = i; });
const starsOf = l => (D.done[l.id] || {}).stars || 0;
const isOpen = l => D.opts.unlock || l.idx === 0 || starsOf(LESSONS[l.idx - 1]) >= 1;
function renderHome(){
  show('scrHome'); renderProfiles();
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('appTitle').textContent = t('title'); $('hTitle').textContent = t('hTitle'); $('hSub').textContent = t('hSub');
  $('modes').innerHTML = [['school', t('mSchool')], ['ai', t('mAi')], ['pvp', t('mPvp')]].map(([k, l]) => '<button data-mode="' + k + '" class="' + (homeMode === k ? 'on' : '') + '">' + l + '</button>').join('');
  $('modes').onclick = e => { const b = e.target.closest('[data-mode]'); if(b){ homeMode = b.dataset.mode; renderHome(); } };
  const body = $('homeBody');
  if(homeMode === 'school'){
    const done = LESSONS.filter(l => starsOf(l) >= 1).length;
    let h = '<div class="prog"><span>' + t('progTxt', done, LESSONS.length) + '</span><div class="pbar"><i style="width:' + Math.round(done / LESSONS.length * 100) + '%"></i></div></div><div class="lvl open"><div class="lessons">' +
      LESSONS.map(l => '<button class="les" data-les="' + l.idx + '"' + (isOpen(l) ? '' : ' disabled') + '><b>' + (l.idx + 1) + '. ' + esc(L2(l.t)) + '</b><span class="st">' + (isOpen(l) ? '★'.repeat(starsOf(l)) + '<span style="color:#ccc">' + '★'.repeat(3 - starsOf(l)) + '</span>' : '🔒') + '</span></button>').join('') + '</div></div>';
    h += '<div class="opts"><label><input type="checkbox" id="optUnlock"' + (D.opts.unlock ? ' checked' : '') + '> ' + t('optUnlock') + '</label><label><input type="checkbox" id="optSound"' + (D.opts.sound ? ' checked' : '') + '> ' + t('optSound') + '</label></div>';
    body.innerHTML = h;
    body.onclick = e => { const les = e.target.closest('[data-les]'); if(les && !les.disabled) openLesson(LESSONS[+les.dataset.les]); };
    $('optUnlock').onchange = e => { D.opts.unlock = e.target.checked; saveD(); renderHome(); };
    $('optSound').onchange = e => { D.opts.sound = e.target.checked; saveD(); };
  } else if(homeMode === 'ai'){
    const st = D.gst[D.glv] || {w: 0, d: 0, l: 0};
    body.innerHTML = '<div class="card"><div class="lvrow"><label><b>' + t('lvl') + '</b></label><div class="seg" id="gLv">' + t('lvlNames').map((n, i) => '<button data-glv="' + (i + 1) + '" class="' + (D.glv === i + 1 ? 'on' : '') + '">' + (i + 1) + '. ' + esc(n) + '</button>').join('') + '</div></div>' +
      '<p style="color:var(--muted);margin:8px 0 14px">' + t('gStats', st.w, st.d, st.l) + '</p>' +
      '<div class="lvrow"><label><b>' + t('first') + '</b></label><div class="seg">' + [['me', t('meFirst')], ['comp', t('compFirst')], ['rnd', t('rndFirst')]].map(([k, l]) => '<button data-gf="' + k + '" class="' + (D.gfirst === k ? 'on' : '') + '">' + l + '</button>').join('') + '</div></div>' +
      '<div class="btns" style="margin-top:16px"><button class="big-btn" id="gGo">' + t('gStart') + '</button>' + (D.game ? '<button class="btn2" id="gRes">' + t('gResume') + '</button>' : '') + '</div></div>';
    body.onclick = e => {
      const a = e.target.closest('[data-glv]'); if(a){ D.glv = +a.dataset.glv; saveD(); renderHome(); return; }
      const f = e.target.closest('[data-gf]'); if(f){ D.gfirst = f.dataset.gf; saveD(); renderHome(); return; }
      if(e.target.id === 'gGo') newGame('ai'); if(e.target.id === 'gRes') resumeGame();
    };
  } else {
    body.innerHTML = '<div class="card"><p>' + t('pvpHint') + '</p><div class="btns"><button class="big-btn" id="pvpGo">' + t('gStart') + '</button></div></div>';
    body.onclick = e => { if(e.target.id === 'pvpGo') newGame('pvp'); };
  }
}

/* ================= уроки ================= */
let L = null, S = null, T = null;
function openLesson(l){
  L = l; show('scrLesson');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('lTitle').textContent = (l.idx + 1) + '. ' + L2(l.t);
  let h = '';
  for(const it of l.th){
    if(Array.isArray(it)) h += '<p>' + md(L2(it)) + '</p>';
    else h += '<figure style="margin:8px 0 14px">' + boardHTML(it.s, Object.assign({mini: true}, it.o || {})) + (it.c ? '<figcaption>' + md(L2(it.c)) + '</figcaption>' : '') + '</figure>';
  }
  $('lTheory').innerHTML = h;
  $('startBtn').textContent = t('start');
  $('startBtn').onclick = () => startTasks(l.tasks().filter(Boolean));
}
function startTasks(tasks){
  S = {tasks, i: 0, errs: 0, failed: 0, res: [], t0: Date.now()};
  show('scrPlay'); $('pTitle').textContent = (L.idx + 1) + '. ' + L2(L.t); $('pStat').innerHTML = '';
  showTask();
}
const okMsg = () => R.pick(t('okMsg'));
function fb(txt, cls){ $('tFb').className = 'fb ' + (cls || ''); $('tFb').innerHTML = txt || ''; }
function renderDots(){ $('tDots').innerHTML = S.tasks.map((_, i) => '<i class="' + (S.res[i] || (i === S.i ? 'cur' : '')) + '"></i>').join(''); }
function setButtons(list){ $('tBtns').innerHTML = list.map(([id, txt, big]) => '<button class="' + (big ? 'big-btn' : 'btn2') + '" id="' + id + '">' + txt + '</button>').join(''); }
const tOpts = extra => Object.assign({me: T.s.turn, names: [t('you'), ''], turnSide: T.s.turn}, extra || {});
function drawTask(extra){ $('gWrap').innerHTML = boardHTML(T.s, tOpts(extra)); }
function showTask(){
  T = S.tasks[S.i]; T.tries = 0; T.done = false;
  renderDots(); fb(''); setButtons([]); $('tExtra').innerHTML = ''; $('tExtra').onclick = null;
  $('tPrompt').textContent = T.prompt;
  if(T.type === 'game'){ startLessonGame(); return; }
  const can = T.type === 'move' ? TQ.moves(T.s).map(i => T.s.turn * 9 + i) : T.type === 'pick' ? [...Array(18).keys()] : [];
  drawTask({can, from: T.from, pk: T.pk});
  if(T.type === 'quiz'){
    $('tExtra').innerHTML = '<div class="qopts">' + T.opts.map((o, i) => '<button data-qo="' + i + '">' + esc(o) + '</button>').join('') + '</div>';
    $('tExtra').onclick = e => {
      const b = e.target.closest('[data-qo]'); if(!b || T.done) return;
      if(+b.dataset.qo === T.ans){ b.classList.add('ok'); taskOk(T.why); }
      else { b.classList.add('bad'); taskBad(T.why && T.opts.length === 2 ? T.why : t('wrong'), () => $('tExtra').querySelectorAll('button')[T.ans].classList.add('ok'), T.opts.length <= 2 ? 1 : 2); }
    };
  }
}
$('gWrap').addEventListener('click', e => {
  const h = e.target.closest('[data-h]'); if(!h || animBusy) return;
  const gi = +h.dataset.h;
  if(GM){ gameClick(gi); return; }
  if(!T || T.done || !S) return;
  if(T.type === 'pick'){
    if(T.ans.includes(gi)){ drawTask({good: [gi], from: T.from}); taskOk(T.okExtra || ''); }
    else { drawTask({bad: [gi], from: T.from, can: [...Array(18).keys()]}); taskBad(T.hint || t('wrong'), () => drawTask({good: T.ans, from: T.from})); }
    return;
  }
  if(T.type === 'move'){
    if(TQ.side(gi) !== T.s.turn || !T.s.h[gi]) return;
    const i = gi % 9;
    if(T.sol.includes(i)){
      T.done = true;
      animate($('gWrap'), T.s, i, tOpts(), r => { taskOk(r.info.tuz >= 0 ? t('tuzMade') : r.info.cap ? t('took', r.info.cap) : ''); });
    } else taskBad(T.no || t('wrong'), () => drawTask({good: T.sol.map(x => T.s.turn * 9 + x)}));
  }
});
function nextBtn(){ setButtons([['nextBtn', t('next'), true]]); $('nextBtn').onclick = nextTask; }
function taskOk(extra){ T.done = true; S.res[S.i] = 'ok'; beep('ok'); renderDots(); fb('✅ ' + okMsg() + (extra ? ' ' + esc(extra) : ''), 'ok'); nextBtn(); }
function taskBad(msg, reveal, maxTries){
  T.tries++; S.errs++; beep('bad');
  if(T.tries >= (maxTries || 3)){ T.done = true; S.failed++; S.res[S.i] = 'bad'; renderDots(); fb('❌ ' + esc(msg) + '<br>' + esc(t('solShown')), 'bad'); if(reveal) reveal(); nextBtn(); }
  else fb('❌ ' + esc(msg), 'bad');
}
function nextTask(){ GM = null; S.i++; if(S.i >= S.tasks.length) finishTasks(); else showTask(); }
function finishTasks(){
  const n = S.tasks.length, e = S.errs, f = S.failed;
  const stars = f === 0 && e === 0 ? 3 : f === 0 && e <= 2 ? 2 : f <= Math.floor(n / 3) ? 1 : 0;
  const pct = Math.max(0, Math.round(100 * (n - f) / n - 4 * e));
  const prev = D.done[L.id] || {stars: 0, pct: 0};
  D.done[L.id] = {stars: Math.max(prev.stars, stars), pct: Math.max(prev.pct || 0, pct)};
  D.history.unshift({date: Date.now(), ex: 'lesson', lesson: L.id, stars, score: pct, bad: e, pts: 5 + 5 * stars, sec: Math.round((Date.now() - S.t0) / 1000), label: t('lblL', L2(L.t), pct, stars ? ' ' + '★'.repeat(stars) : '')});
  D.history = D.history.slice(0, 200); saveD();
  const nxt = LESSONS[L.idx + 1];
  if(stars) beep('win');
  show('scrResult');
  $('resCard').innerHTML = '<h2 style="margin:0">' + (stars ? t('passed') : t('notPassed')) + '</h2><div class="stars">' + '★'.repeat(stars) + '☆'.repeat(3 - stars) + '</div><div class="pct">' + pct + '% · ' + t('errsTxt', e) + '</div>' +
    (stars ? '' : '<p>' + t('need') + '</p>') +
    '<div class="btns" style="justify-content:center"><button class="btn2" id="againB">' + t('again') + '</button>' + (stars && nxt ? '<button class="big-btn" id="nextB">' + t('nextLesson') + '</button>' : '') + '<button class="btn2" data-home="1">' + t('toList') + '</button></div>';
  $('againB').onclick = () => startTasks(L.tasks().filter(Boolean));
  if($('nextB')) $('nextB').onclick = () => openLesson(nxt);
}

/* ================= игра ================= */
let GM = null, aiTimer = null;
function newGame(mode){
  const me = mode === 'pvp' ? 0 : (D.gfirst === 'me' ? 0 : D.gfirst === 'comp' ? 1 : R.i(2));
  GM = {mode, lvl: D.glv, me, hist: [TQ.start()], over: null, resArm: false, hints: 0};
  if(mode === 'ai') saveGame();
  openGame();
}
function resumeGame(){ if(!D.game) return newGame('ai'); GM = Object.assign({mode: 'ai', over: null, resArm: false}, D.game); openGame(); }
function saveGame(){ if(GM && GM.mode === 'ai'){ D.game = GM.over ? null : {lvl: GM.lvl, me: GM.me, hist: GM.hist.slice(-80), hints: GM.hints || 0}; saveD(); } }
const gs = () => GM.hist[GM.hist.length - 1];
function openGame(){
  show('scrPlay'); $('tDots').innerHTML = ''; $('tExtra').innerHTML = ''; fb('');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('pTitle').textContent = GM.mode === 'pvp' ? t('mPvp') : t('mAi') + ' · ' + GM.lvl + '. ' + t('lvlNames')[GM.lvl - 1];
  gRender(); maybeAI();
}
function gNames(){ return GM.mode === 'pvp' ? [t('p1'), t('p2')] : [t('you'), t('comp')]; }
function gRender(extra){
  const s = gs(), human = GM.mode === 'pvp' ? s.turn : GM.me;
  const canMove = !GM.over && !GM.busy && (GM.mode === 'pvp' || s.turn === GM.me);
  // в игре вдвоём доска не переворачивается: внизу игрок 1
  const bottom = GM.mode === 'pvp' ? 0 : GM.me;
  const nm = gNames();
  $('gWrap').innerHTML = boardHTML(s, Object.assign({me: bottom, names: GM.mode === 'pvp' ? [nm[0], nm[1]] : [nm[0], nm[1]], turnSide: s.over ? -1 : s.turn,
    can: canMove ? TQ.moves(s).map(i => s.turn * 9 + i) : [], dark: true}, extra || {}));
  let st;
  if(GM.over) st = GM.over.msg;
  else if(GM.mode === 'pvp') st = t('pTurn', nm[s.turn]);
  else st = s.turn === GM.me ? t('yourTurn') : t('thinking');
  $('tPrompt').textContent = st;
  if(GM.lesson) return;
  const easy = GM.mode === 'pvp' || GM.lvl <= 2;
  const btn = [['gNewB', t('gNew'), !!GM.over]].concat(GM.over ? [] : (easy ? [['gUndoB', t('gUndo')]] : []).concat(GM.mode === 'ai' && GM.lvl <= 3 ? [['gHintB', t('gHint')]] : []).concat(GM.mode === 'ai' ? [['gResB', GM.resArm ? t('gResignSure') : t('gResign')]] : []));
  setButtons(btn);
  $('gNewB').onclick = () => { clearTimeout(aiTimer); newGame(GM.mode); };
  if($('gUndoB')) $('gUndoB').onclick = () => {
    if(GM.busy || animBusy) return;
    let n = GM.mode === 'pvp' ? 1 : (gs().turn === GM.me ? 2 : 1);
    while(n-- > 0 && GM.hist.length > 1) GM.hist.pop();
    if(GM.mode === 'ai' && gs().turn !== GM.me && GM.hist.length > 1) GM.hist.pop();
    saveGame(); gRender(); maybeAI();
  };
  if($('gHintB')) $('gHintB').onclick = () => {
    if(GM.busy || animBusy || gs().turn !== GM.me) return;
    GM.hints = (GM.hints || 0) + 1;
    const sc = TQ.search(gs(), 4); sc.sort((a, b) => b.v - a.v);
    gRender({good: [GM.me * 9 + sc[0].i]});
  };
  if($('gResB')) $('gResB').onclick = () => { if(!GM.resArm){ GM.resArm = true; gRender(); return; } gEnd('l', t('gResigned')); };
}
function gameClick(gi){
  const s = gs();
  if(GM.over || GM.busy) return;
  if(GM.mode === 'ai' && s.turn !== GM.me) return;
  if(TQ.side(gi) !== s.turn || !s.h[gi]) return;
  doMove(gi % 9);
}
function doMove(i){
  const s = gs(), bottom = GM.mode === 'pvp' ? 0 : GM.me, nm = gNames();
  GM.busy = true; GM.resArm = false;
  animate($('gWrap'), s, i, {me: bottom, names: nm, dark: true, turnSide: s.turn}, r => {
    GM.hist.push(r.s); GM.busy = false;
    if(r.info.tuz >= 0) fb('✖ ' + t('tuzMade'), 'ok'); else if(r.info.cap) fb(t('took', r.info.cap), s.turn === (GM.mode === 'pvp' ? s.turn : GM.me) ? 'ok' : 'bad'); else fb('');
    if(r.info.tuz >= 0 && s.turn === GM.me) GM.tz = 1;
    saveGame();
    if(r.s.over){ endByState(r.s); return; }
    gRender({last: r.info.last});
    maybeAI();
  });
}
function maybeAI(){
  const s = gs();
  if(GM.mode !== 'ai' || GM.over || s.over || s.turn === GM.me) return;
  GM.busy = true; gRender();
  clearTimeout(aiTimer);
  aiTimer = setTimeout(() => { if(!GM) return; GM.busy = false; doMove(TQ.ai(s, GM.lvl)); }, 450);
}
function endByState(s){
  if(GM.mode === 'pvp'){
    GM.over = {msg: s.win === -1 ? t('gDraw') : t('pvpWin', gNames()[s.win], s.k[s.win], s.k[1 - s.win])};
    beep('win'); gRender(); return;
  }
  const res = s.win === -1 ? 'd' : s.win === GM.me ? 'w' : 'l';
  gEnd(res, res === 'd' ? t('gDraw') : res === 'w' ? t('gWin', s.k[GM.me], s.k[1 - GM.me]) : t('gLoss', s.k[GM.me], s.k[1 - GM.me]));
}
function gEnd(res, msg){
  const s = gs();
  GM.over = {res, msg}; GM.busy = false; clearTimeout(aiTimer);
  if(GM.lesson){ gRender(); lessonGameEnd(res); return; }
  const st = D.gst[GM.lvl] = D.gst[GM.lvl] || {w: 0, d: 0, l: 0}; st[res]++;
  const pts = res === 'w' ? 10 + 5 * GM.lvl : res === 'd' ? 8 : 5;
  D.history.unshift({date: Date.now(), ex: 'game', lvl: GM.lvl, res, my: s.k[GM.me], opp: s.k[1 - GM.me], tz: GM.tz ? 1 : 0, hints: GM.hints || 0, pts,
    label: t('lblG', GM.lvl, {w: t('resW'), d: t('resD'), l: t('resL')}[res], s.k[GM.me], s.k[1 - GM.me])});
  D.history = D.history.slice(0, 200); D.game = null; saveD();
  beep(res === 'w' ? 'win' : res === 'l' ? 'bad' : 'ok');
  gRender();
}
/* ---- партия как задание урока ---- */
function startLessonGame(){
  GM = {mode: 'ai', lvl: 1, me: 0, hist: [TQ.start()], over: null, lesson: true};
  T.fails = T.fails || 0;
  setButtons(T.fails >= 2 ? [['skBtn', t('skip')]] : []);
  if($('skBtn')) $('skBtn').onclick = () => { T.done = true; S.failed++; S.res[S.i] = 'bad'; nextTask(); };
  gRender(); $('tPrompt').textContent = T.prompt;
}
function lessonGameEnd(res){
  if(res === 'w'){ T.done = true; S.res[S.i] = 'ok'; renderDots(); beep('win'); fb('✅ ' + GM.over.msg, 'ok'); nextBtn(); return; }
  T.fails = (T.fails || 0) + 1; S.errs++; beep('bad');
  fb('❌ ' + t('gameLost'), 'bad');
  setButtons([['rtBtn', t('again'), true]].concat(T.fails >= 2 ? [['skBtn', t('skip')]] : []));
  $('rtBtn').onclick = () => { fb(''); startLessonGame(); };
  if($('skBtn')) $('skBtn').onclick = () => { T.done = true; S.failed++; S.res[S.i] = 'bad'; GM = null; nextTask(); };
}

renderHome();

</script>
</body>
</html>
