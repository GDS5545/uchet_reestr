<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Шахматы</title>
<style>
:root{--bg1:#10241f;--bg2:#1f4a3d;--card:#fbfaf6;--ink:#1d2421;--muted:#66706b;--accent:#ffb84d;--accent-ink:#3a2500;--ok:#2fa36b;--bad:#e2574c;--chip:#eceee9;--line:#e2e4de;
  --light:#efdcb6;--dark:#b88762;--sel:rgba(255,213,0,.55);--last:rgba(255,200,60,.38)}
*{box-sizing:border-box}
html,body{margin:0}
html{background:#10241f}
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
.sub{color:#cfe3da;margin:0 0 14px;line-height:1.5}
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
.opts{display:flex;gap:16px;flex-wrap:wrap;color:#cfe3da;margin:12px 4px;font-size:14px}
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
/* доска */
.bwrap{position:relative;width:100%;max-width:520px;margin:0 auto;user-select:none;-webkit-user-select:none;touch-action:none}
.board{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));grid-template-rows:repeat(8,minmax(0,1fr));aspect-ratio:1;width:100%;border-radius:8px;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,.25)}
.sq{position:relative;display:grid;place-items:center;min-width:0;min-height:0;overflow:hidden}
.sq.l{background:var(--light)}.sq.d{background:var(--dark)}
.sq svg.pc{width:88%;height:88%;pointer-events:none;filter:drop-shadow(0 1px 1px rgba(0,0,0,.25))}
.sq .cf,.sq .cr{position:absolute;font-size:clamp(8px,1.6vw,11px);font-weight:700;pointer-events:none}
.sq .cf{right:3px;bottom:1px}.sq .cr{left:3px;top:1px}
.sq.l .cf,.sq.l .cr{color:var(--dark)}.sq.d .cf,.sq.d .cr{color:var(--light)}
.sq.last::before,.sq.sel::before,.sq.hl::before,.sq.good::before,.sq.bad::before,.sq.pk::before{content:"";position:absolute;inset:0}
.sq.last::before{background:var(--last)}
.sq.sel::before{background:var(--sel)}
.sq.hl::before{background:rgba(80,160,255,.45)}
.sq.pk::before{background:rgba(80,160,255,.55);box-shadow:inset 0 0 0 3px #2f6fd6}
.sq.good::before{background:rgba(47,163,107,.55)}
.sq.bad::before{background:rgba(226,87,76,.55)}
.sq.chk{background:radial-gradient(circle,#ff4d4d 0,#e2574c55 45%,transparent 70%),var(--light)}
.sq.d.chk{background:radial-gradient(circle,#ff4d4d 0,#e2574c55 45%,transparent 70%),var(--dark)}
.sq .dot{position:absolute;width:30%;height:30%;border-radius:50%;background:rgba(20,40,30,.28);pointer-events:none}
.sq .ring{position:absolute;inset:4%;border-radius:50%;border:5px solid rgba(20,40,30,.28);pointer-events:none}
.sq .star{position:absolute;font-size:clamp(18px,5vw,34px);pointer-events:none;filter:drop-shadow(0 2px 2px rgba(0,0,0,.3))}
.sq .star.got{animation:pop .4s ease forwards}
@keyframes pop{to{transform:scale(1.8);opacity:0}}
.arrows{position:absolute;inset:0;pointer-events:none}
.ghost{position:fixed;pointer-events:none;z-index:50;transform:translate(-50%,-50%)}
.promo{position:absolute;inset:0;background:rgba(0,0,0,.45);display:grid;place-items:center;border-radius:8px;z-index:5}
.promo div{background:var(--card);border-radius:14px;padding:10px;display:flex;gap:6px}
.promo button{width:64px;height:64px;background:var(--chip);border-radius:10px;display:grid;place-items:center}
.promo button svg{width:54px;height:54px}
.mini{max-width:270px;box-shadow:0 3px 10px rgba(0,0,0,.18)}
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
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div class="logo"><b>♞</b><span id="appTitle"></span></div>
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

  <section class="screen" id="scrTask">
    <div class="top"><button class="back" data-home="1"></button><h2 id="tTitle"></h2></div>
    <div class="card">
      <div class="tlayout">
        <div><div class="bwrap" id="tBoardWrap"></div></div>
        <div class="tside">
          <div class="dots" id="tDots"></div>
          <div class="turn" id="tTurn"></div>
          <div class="prompt" id="tPrompt"></div>
          <div id="tExtra"></div>
          <div class="fb" id="tFb"></div>
          <div class="btns" id="tBtns"></div>
        </div>
      </div>
    </div>
  </section>

  <section class="screen" id="scrResult"><div class="card result" id="resCard"></div></section>

  <section class="screen" id="scrGame">
    <div class="top"><button class="back" data-home="1"></button><h2 id="gTitle"></h2></div>
    <div class="card">
      <div class="tlayout">
        <div><div class="bwrap" id="gBoardWrap"></div></div>
        <div class="tside">
          <div class="gstat" id="gStat"></div>
          <div class="fb" id="gFb"></div>
          <div class="moves" id="gMoves"></div>
          <div class="btns" id="gBtns"></div>
        </div>
      </div>
    </div>
  </section>
</div>

<script>
const LANG = 'ru';
/* ================= шахматный движок: правила, нотация, поиск ================= */
// Поле: 0 = a1, 7 = h1, 56 = a8, 63 = h8. Фигуры: PNBRQK — белые, pnbrqk — чёрные, '' — пусто.
const CH = (() => {
  const FILES = 'abcdefgh';
  const sqName = s => FILES[s & 7] + ((s >> 3) + 1);
  const sqIdx = n => FILES.indexOf(n[0]) + 8 * (+n[1] - 1);
  const isW = p => p && p === p.toUpperCase();
  const colorOf = p => p ? (isW(p) ? 'w' : 'b') : '';
  const fileOf = s => s & 7, rankOf = s => s >> 3;
  const VAL = {p: 100, n: 310, b: 325, r: 500, q: 900, k: 0};
  const DN = [[1,2],[2,1],[2,-1],[1,-2],[-1,-2],[-2,-1],[-2,1],[-1,2]];
  const DK = [[1,0],[1,1],[0,1],[-1,1],[-1,0],[-1,-1],[0,-1],[1,-1]];
  const DB = [[1,1],[1,-1],[-1,1],[-1,-1]], DR = [[1,0],[-1,0],[0,1],[0,-1]];
  const step = (s, df, dr) => { const f = (s & 7) + df, r = (s >> 3) + dr; return f < 0 || f > 7 || r < 0 || r > 7 ? -1 : r * 8 + f; };
  // таблицы соседей для скорости
  const NB = {n: [], k: []};
  for(let s = 0; s < 64; s++){ NB.n[s] = DN.map(d => step(s, d[0], d[1])).filter(x => x >= 0); NB.k[s] = DK.map(d => step(s, d[0], d[1])).filter(x => x >= 0); }

  function parse(fen){
    const [pl, turn = 'w', cs = '-', ep = '-', half = '0', full = '1'] = fen.trim().split(/\s+/);
    const b = new Array(64).fill('');
    pl.split('/').forEach((row, i) => { let f = 0; const r = 7 - i; for(const c of row){ if(/\d/.test(c)) f += +c; else { b[r * 8 + f] = c; f++; } } });
    return {b, turn, castle: cs === '-' ? '' : cs, ep: ep === '-' ? -1 : sqIdx(ep), half: +half, full: +full};
  }
  function fen(p){
    let s = '';
    for(let r = 7; r >= 0; r--){ let e = 0; for(let f = 0; f < 8; f++){ const c = p.b[r * 8 + f]; if(!c) e++; else { if(e){ s += e; e = 0; } s += c; } } if(e) s += e; if(r) s += '/'; }
    return s + ' ' + p.turn + ' ' + (p.castle || '-') + ' ' + (p.ep >= 0 ? sqName(p.ep) : '-') + ' ' + p.half + ' ' + p.full;
  }
  const posKey = p => fen(p).split(' ').slice(0, 4).join(' ');
  const START = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
  const kingSq = (p, c) => p.b.indexOf(c === 'w' ? 'K' : 'k');

  // атакует ли сторона by поле s
  function attacked(p, s, by){
    const b = p.b, w = by === 'w';
    const P = w ? 'P' : 'p', N = w ? 'N' : 'n', B = w ? 'B' : 'b', R = w ? 'R' : 'r', Q = w ? 'Q' : 'q', K = w ? 'K' : 'k';
    const pr = w ? -1 : 1;  // пешка атакует вперёд — значит стоит на ряд ниже (для белых)
    for(const df of [-1, 1]){ const t = step(s, df, pr); if(t >= 0 && b[t] === P) return true; }
    for(const t of NB.n[s]) if(b[t] === N) return true;
    for(const t of NB.k[s]) if(b[t] === K) return true;
    for(const [df, dr] of DB){ let t = s; for(;;){ t = step(t, df, dr); if(t < 0) break; const c = b[t]; if(c){ if(c === B || c === Q) return true; break; } } }
    for(const [df, dr] of DR){ let t = s; for(;;){ t = step(t, df, dr); if(t < 0) break; const c = b[t]; if(c){ if(c === R || c === Q) return true; break; } } }
    return false;
  }
  const inCheck = (p, c) => { const k = kingSq(p, c || p.turn); return k >= 0 && attacked(p, k, (c || p.turn) === 'w' ? 'b' : 'w'); };

  // псевдолегальные ходы; onlyFrom — ходы одной фигуры; capsOnly — только взятия (для поиска)
  function pseudo(p, onlyFrom, capsOnly){
    const out = [], b = p.b, me = p.turn, them = me === 'w' ? 'b' : 'w';
    const add = (from, to, extra) => { const m = {from, to, p: b[from], cap: b[to] || ''}; if(extra) Object.assign(m, extra); out.push(m); };
    for(let s = 0; s < 64; s++){
      const pc = b[s]; if(!pc || colorOf(pc) !== me) continue;
      if(onlyFrom != null && s !== onlyFrom) continue;
      const t = pc.toLowerCase();
      if(t === 'p'){
        const dir = me === 'w' ? 1 : -1, r = s >> 3, last = me === 'w' ? 6 : 1, startR = me === 'w' ? 1 : 6;
        const promo = (from, to, cap) => { for(const q of ['q','r','b','n']) add(from, to, {promo: me === 'w' ? q.toUpperCase() : q}); };
        const f1 = step(s, 0, dir);
        if(f1 >= 0 && !b[f1] && !capsOnly){
          if(r === last) promo(s, f1); else add(s, f1);
          const f2 = step(s, 0, 2 * dir);
          if(r === startR && !b[f2]) add(s, f2, {dbl: 1});
        } else if(f1 >= 0 && !b[f1] && capsOnly && r === last) promo(s, f1);
        for(const df of [-1, 1]){
          const c = step(s, df, dir); if(c < 0) continue;
          if(b[c] && colorOf(b[c]) === them){ if(r === last) promo(s, c); else add(s, c); }
          else if(c === p.ep) add(s, c, {ep: 1, cap: me === 'w' ? 'p' : 'P'});
        }
      } else if(t === 'n' || t === 'k'){
        for(const to of NB[t][s]){ const c = b[to]; if(c && colorOf(c) === me) continue; if(capsOnly && !c) continue; add(s, to); }
        if(t === 'k' && !capsOnly){
          const rk = me === 'w' ? 0 : 56, K = me === 'w' ? 'K' : 'k', Q = me === 'w' ? 'Q' : 'q', R = me === 'w' ? 'R' : 'r';
          if(s === rk + 4 && !attacked(p, s, them)){
            if(p.castle.includes(K) && b[rk + 7] === R && !b[rk + 5] && !b[rk + 6] && !attacked(p, rk + 5, them) && !attacked(p, rk + 6, them)) add(s, rk + 6, {castle: 'k'});
            if(p.castle.includes(Q) && b[rk] === R && !b[rk + 1] && !b[rk + 2] && !b[rk + 3] && !attacked(p, rk + 3, them) && !attacked(p, rk + 2, them)) add(s, rk + 2, {castle: 'q'});
          }
        }
      } else {
        const dirs = t === 'b' ? DB : t === 'r' ? DR : DB.concat(DR);
        for(const [df, dr] of dirs){ let to = s; for(;;){ to = step(to, df, dr); if(to < 0) break; const c = b[to]; if(c){ if(colorOf(c) === them) add(s, to); break; } if(!capsOnly) add(s, to); } }
      }
    }
    return out;
  }
  function make(p, m){
    const b = p.b.slice(), me = p.turn;
    b[m.to] = m.promo || b[m.from]; b[m.from] = '';
    if(m.ep) b[m.to + (me === 'w' ? -8 : 8)] = '';
    if(m.castle){ const rk = me === 'w' ? 0 : 56; if(m.castle === 'k'){ b[rk + 5] = b[rk + 7]; b[rk + 7] = ''; } else { b[rk + 3] = b[rk]; b[rk] = ''; } }
    let cs = p.castle;
    if(cs){
      const kill = sq => { if(sq === 0) cs = cs.replace('Q', ''); if(sq === 7) cs = cs.replace('K', ''); if(sq === 56) cs = cs.replace('q', ''); if(sq === 63) cs = cs.replace('k', ''); };
      if(m.p === 'K') cs = cs.replace(/[KQ]/g, ''); if(m.p === 'k') cs = cs.replace(/[kq]/g, '');
      kill(m.from); kill(m.to);
    }
    return {b, turn: me === 'w' ? 'b' : 'w', castle: cs, ep: m.dbl ? (m.from + m.to) >> 1 : -1,
      half: (m.p.toLowerCase() === 'p' || m.cap) ? 0 : p.half + 1, full: p.full + (me === 'b' ? 1 : 0)};
  }
  function legal(p, onlyFrom){ return pseudo(p, onlyFrom).filter(m => !inCheck(make(p, m), p.turn)); }
  function status(p){
    const mv = legal(p), chk = inCheck(p);
    if(!mv.length) return chk ? 'mate' : 'stalemate';
    if(p.half >= 100) return 'fifty';
    if(insufficient(p)) return 'material';
    return chk ? 'check' : 'play';
  }
  function insufficient(p){
    const pcs = p.b.filter(c => c && c.toLowerCase() !== 'k');
    if(!pcs.length) return true;
    if(pcs.length === 1 && /[nbNB]/.test(pcs[0])) return true;
    return false;
  }
  const uci = m => sqName(m.from) + sqName(m.to) + (m.promo ? m.promo.toLowerCase() : '');
  const findMove = (p, u) => legal(p).find(m => uci(m) === u.toLowerCase());
  function san(p, m){
    let s;
    if(m.castle) s = m.castle === 'k' ? 'O-O' : 'O-O-O';
    else {
      const t = m.p.toUpperCase();
      if(t === 'P'){ s = (m.cap ? FILES[m.from & 7] + 'x' : '') + sqName(m.to) + (m.promo ? '=' + m.promo.toUpperCase() : ''); }
      else {
        const amb = legal(p).filter(x => x.p === m.p && x.to === m.to && x.from !== m.from);
        let d = '';
        if(amb.length){ if(!amb.some(x => (x.from & 7) === (m.from & 7))) d = FILES[m.from & 7]; else if(!amb.some(x => (x.from >> 3) === (m.from >> 3))) d = String((m.from >> 3) + 1); else d = sqName(m.from); }
        s = t + d + (m.cap ? 'x' : '') + sqName(m.to);
      }
    }
    const q = make(p, m), st = status(q);
    return s + (st === 'mate' ? '#' : inCheck(q) ? '+' : '');
  }

  /* ---------- оценка и поиск ---------- */
  // таблицы позиций (с точки зрения белых, индекс — поле от a1)
  const PST = {
    p: [0,0,0,0,0,0,0,0, 5,10,10,-20,-20,10,10,5, 5,-5,-10,0,0,-10,-5,5, 0,0,0,20,20,0,0,0, 5,5,10,25,25,10,5,5, 10,10,20,30,30,20,10,10, 50,50,50,50,50,50,50,50, 0,0,0,0,0,0,0,0],
    n: [-50,-40,-30,-30,-30,-30,-40,-50, -40,-20,0,5,5,0,-20,-40, -30,5,10,15,15,10,5,-30, -30,0,15,20,20,15,0,-30, -30,5,15,20,20,15,5,-30, -30,0,10,15,15,10,0,-30, -40,-20,0,0,0,0,-20,-40, -50,-40,-30,-30,-30,-30,-40,-50],
    b: [-20,-10,-10,-10,-10,-10,-10,-20, -10,5,0,0,0,0,5,-10, -10,10,10,10,10,10,10,-10, -10,0,10,10,10,10,0,-10, -10,5,5,10,10,5,5,-10, -10,0,5,10,10,5,0,-10, -10,0,0,0,0,0,0,-10, -20,-10,-10,-10,-10,-10,-10,-20],
    r: [0,0,0,5,5,0,0,0, -5,0,0,0,0,0,0,-5, -5,0,0,0,0,0,0,-5, -5,0,0,0,0,0,0,-5, -5,0,0,0,0,0,0,-5, -5,0,0,0,0,0,0,-5, 5,10,10,10,10,10,10,5, 0,0,0,0,0,0,0,0],
    q: [-20,-10,-10,-5,-5,-10,-10,-20, -10,0,5,0,0,0,0,-10, -10,5,5,5,5,5,0,-10, 0,0,5,5,5,5,0,-5, -5,0,5,5,5,5,0,-5, -10,0,5,5,5,5,0,-10, -10,0,0,0,0,0,0,-10, -20,-10,-10,-5,-5,-10,-10,-20],
    k: [20,30,10,0,0,10,30,20, 20,20,0,0,0,0,20,20, -10,-20,-20,-20,-20,-20,-20,-10, -20,-30,-30,-40,-40,-30,-30,-20, -30,-40,-40,-50,-50,-40,-40,-30, -30,-40,-40,-50,-50,-40,-40,-30, -30,-40,-40,-50,-50,-40,-40,-30, -30,-40,-40,-50,-50,-40,-40,-30],
    ke: [-50,-30,-30,-30,-30,-30,-30,-50, -30,-30,0,0,0,0,-30,-30, -30,-10,20,30,30,20,-10,-30, -30,-10,30,40,40,30,-10,-30, -30,-10,30,40,40,30,-10,-30, -30,-10,20,30,30,20,-10,-30, -30,-20,-10,0,0,-10,-20,-30, -50,-40,-30,-20,-20,-30,-40,-50]
  };
  const cheb = (a, b) => Math.max(Math.abs((a & 7) - (b & 7)), Math.abs((a >> 3) - (b >> 3)));
  const centerDist = s => Math.max(3 - Math.min(s & 7, 7 - (s & 7)), 3 - Math.min(s >> 3, 7 - (s >> 3)));
  // оценка с точки зрения стороны, которая ходит
  function evaluate(p){
    let mat = 0, pst = 0, nonPawn = 0, wk = -1, bk = -1;
    for(let s = 0; s < 64; s++){
      const c = p.b[s]; if(!c) continue;
      const t = c.toLowerCase(), w = c !== t;
      if(t === 'k'){ if(w) wk = s; else bk = s; continue; }
      if(t !== 'p') nonPawn += VAL[t];
      mat += w ? VAL[t] : -VAL[t];
      pst += w ? PST[t][s] : -PST[t][s ^ 56];
    }
    const end = nonPawn <= 1300;
    if(wk >= 0) pst += end ? PST.ke[wk] : PST.k[wk];
    if(bk >= 0) pst -= end ? PST.ke[bk ^ 56] : PST.k[bk ^ 56];
    let sc = mat + pst;
    // эндшпиль «добивание»: сильная сторона прижимает короля к краю и подводит своего
    if(end && Math.abs(mat) >= 400 && wk >= 0 && bk >= 0){
      const strongW = mat > 0, loser = strongW ? bk : wk, winner = strongW ? wk : bk;
      const mop = 10 * centerDist(loser) + 4 * (14 - (Math.abs((wk & 7) - (bk & 7)) + Math.abs((wk >> 3) - (bk >> 3))));
      sc += strongW ? mop : -mop;
    }
    return p.turn === 'w' ? sc : -sc;
  }
  const MATE = 100000;
  function order(ms){ return ms.sort((a, b) => ((b.cap ? 10 * VAL[b.cap.toLowerCase()] - VAL[b.p.toLowerCase()] / 10 : 0) + (b.promo ? 800 : 0)) - ((a.cap ? 10 * VAL[a.cap.toLowerCase()] - VAL[a.p.toLowerCase()] / 10 : 0) + (a.promo ? 800 : 0))); }
  function search(root, opts){
    opts = opts || {};
    const maxD = opts.depth || 4, t0 = Date.now(), tl = opts.time || 1e9, evalFn = opts.eval || evaluate;
    let nodes = 0, stop = false, best = null, bestSc = 0;
    const seen = opts.history || new Set();
    function qs(p, a, b, qd){
      nodes++;
      const st = evalFn(p);
      if(qd > 6) return st;
      if(st >= b) return st; if(st > a) a = st;
      for(const m of order(pseudo(p, null, true))){
        const q = make(p, m); if(inCheck(q, p.turn)) continue;
        const sc = -qs(q, -b, -a, qd + 1);
        if(sc >= b) return sc; if(sc > a) a = sc;
      }
      return a;
    }
    function ab(p, d, a, b, ply){
      if((++nodes & 2047) === 0 && Date.now() - t0 > tl) stop = true;
      if(stop) return 0;
      if(ply && (p.half >= 100 || seen.has(posKey(p)))) return 0;
      const chk = inCheck(p);
      if(d <= 0 && !chk) return qs(p, a, b, 0);
      const ms = order(pseudo(p));
      let any = false, bestL = -Infinity;
      if(ply === 0 && best) ms.sort((x, y) => (uci(y) === uci(best) ? 1 : 0) - (uci(x) === uci(best) ? 1 : 0));
      for(const m of ms){
        const q = make(p, m); if(inCheck(q, p.turn)) continue;
        any = true;
        const sc = -ab(q, d - 1, -b, -a, ply + 1);
        if(stop) return 0;
        if(sc > bestL){ bestL = sc; if(ply === 0){ best = m; bestSc = sc; } }
        if(sc > a) a = sc;
        if(a >= b) break;
      }
      if(!any) return chk ? -MATE + ply : 0;
      return bestL;
    }
    let done = null, doneSc = 0;
    for(let d = 1; d <= maxD; d++){
      best = done; ab(root, d, -Infinity, Infinity, 0);
      if(stop) break;
      done = best; doneSc = bestSc;
      if(Math.abs(doneSc) > MATE - 100) break;
    }
    return {move: done, score: doneSc, nodes};
  }
  // оценки всех ходов (для проверки задач и игры на слабых уровнях)
  function scoreMoves(p, depth, evalFn){
    return legal(p).map(m => { const q = make(p, m); const r = search(q, {depth: Math.max(1, depth - 1), eval: evalFn}); const st = status(q);
      const sc = st === 'mate' ? MATE : st === 'stalemate' ? 0 : -r.score; return {m, sc}; }).sort((a, b) => b.sc - a.sc);
  }
  // можно ли форсированно поставить мат не более чем за n ходов (ходит атакующая сторона)
  function mateIn(p, n){
    for(const m of legal(p)){
      const q = make(p, m), rep = legal(q);
      if(!rep.length){ if(inCheck(q)) return m; continue; }
      if(n > 1 && rep.every(r => mateIn(make(q, r), n - 1))) return m;
    }
    return null;
  }
  function mateMoves(p, n){
    return legal(p).filter(m => { const q = make(p, m), rep = legal(q);
      if(!rep.length) return inCheck(q);
      return n > 1 && rep.every(r => mateIn(make(q, r), n - 1)); });
  }
  const material = (p, c) => p.b.reduce((s, x) => s + (x && x.toLowerCase() !== 'k' && colorOf(x) === c ? VAL[x.toLowerCase()] : 0), 0);
  return {FILES, sqName, sqIdx, isW, colorOf, fileOf, rankOf, VAL, step, NB, DB, DR, parse, fen, posKey, START, kingSq, attacked, inCheck,
          pseudo, make, legal, status, uci, findMove, san, evaluate, search, scoreMoves, mateIn, mateMoves, material, cheb, MATE};
})();


const KPK_B64 = 'AAAAAAAA////////////////////////AAAAAAAA+///9///////////////////AP//AP//AP//Iv//Zv//7v//////////APD/APD/APD/AvD/JvD/bvP///f/////AAD/AAD/AAD/AgD/JhD/bjP//3f/////AAD4AADwAADwAgDxJhDzbjP3/3f/////AADIAACAAAAQAgAxJhBzbjP3/3f/////DgDIDgCADgAQDgAxLhBzbjP3/3f/////AAAAAAAAAAAA////////////////////AAAAAAAAAAAA9///////////////////SP//AP//AP//Iv//Zv//7v//////////CPD/APD/APD/AvD/JvD/bvP///f/////CAD/AAD/AAD/AgD/JhD/bjP//3f/////CAD4AADwAADwAgDxJhDzbjP3/3f/////CADIAACAAAAQAgAxJhBzbjP3/3f/////DgDIDgCADgAQDgAxLhBzbjP3/3f/////////AAAAAAAAAAAA/////////////////v//AAAAAAAAAAAA////////////////zP//gP//AP//IP//Zv//7v//////////jPD/APD/APD/APD/JvD/bvP///f/////jAD/AAD/AAD/AAD/JhD/bjP//3f/////jAD4AADwAADwAADxJhDzbjP3/3f/////jADIAACAAAAQAAAxJhBzbjP3/3f/////jgDIDgCADgAQDgAxLhBzbjP3/3f/////////////AAAAAAAAAAAA/////////////v///f//AAAAAAAAAAAA////////////zP//iP//AP//AP//Qv//7v//////////jPD/CPD/APD/APD/AvD/bvP///f/////jAD/CAD/AAD/AAD/AhD/bjP//3f/////jAD4CADwAADwAADxAhDzbjP3/3f/////jADICACAAAAQAAAxAhBzbjP3/3f/////jgDIDgCADgAQDgAxDhBzbjP3/3f/////////////////AAAAAAAAAAAA/////////v///f//+///AAAAAAAAAAAA////////zP//iP//AP//AP//AP//pv//////////jPD/CPD/APD/APD/APD/JvH///f/////jAD/CAD/AAD/AAD/ABD/JjH//3f/////jAD4CADwAADwAADxABDzJjH3/3f/////jADICACAAAAQAAAxABBzJjH3/3f/////jgDIDgCADgAQDgAxDhBzLjH3/3f/////////////////////AAAAAAAAAAAA/////v///f//+///9///AAAAAAAAAAAA////zP//iP//AP//AP//AP//AP//f///////jPD/CPD/APD/APD/APD/APH/f/P/////jAD/CAD/AAD/AAD/ABD/ADH/f3P/////jAD4CADwAADwAADxABDzADH3f3P/////jADICACAAAAQAAAxABBzADH3f3P/////jgDIDgCADgAQDgAxDhBzDjH3f3P/////////////////////////AAAAAAAAAAAA/v///f//+///9///////AAAAAAAAAAAAiP//iP//AP//AP//AP//AP//Ef//////iPD/CPD/APD/APD/APD/APH/EfP///f/iAD/CAD/AAD/AAD/ABD/ADH/EXP///f/iAD4CADwAADwAADxABDzADH3EXP///f/iADICACAAAAQAAAxABBzADH3EXP///f/jADIDACADAAQDAAxDBBzDjH3H3P///f/////////////////////////AAAAAAAA/v///f//+///9///////////AAAAAAAAiP//AP//AP//AP//AP//AP//Ef//M///iPD/APD/APD/APD/APD/APH/EfP/M/f/iAD/AAD/AAD/AAD/ABD/ADH/EXP/M/f/iAD4AADwAADwAADxABDzADH3EXP/M/f/iADIAACAAAAQAAAxABBzADH3EXP/M/f/iADICACACAAQCAAxCBBzCDH3H3P/P/f/AAAAAAAA/v///v///v///v///v///v//AAAAAAAA+v//9v///v///v///v///v//AAAAAAAAIP//cv//dv///v///v///v//APD/APD/AvD/JvL/Zvb/7v///v///v//DgD/DgD/AgD/JgD/ZhL/7jf//n///v//AAD4AADwAgDwJgDxZhLz7jf3/n///v//DgDIDgCADgAQLgAxbhJz7jf3/n///v//DgDIDgCADgAQLgAxbhJz7jf3/n///v//AAAAAAAAAAAA/f///f///f///f///f//AAAAAAAAAAAA9f///f///f///f///f//AAAAAAAAAAAAcf//9f///f///f///f//jPT/APD/APD/JPL/bPb/7P///f///f//jAD/DAD/DAD/JAD/bBL/7Df//X///f//jAD4AADwAADwJADxbBLz7Df3/X///f//jADIDACADAAQLAAxbBJz7Df3/X///f//jADIDACADAAQLAAxbBJz7Df3/X///f//+///AAAAAAAAAAAA+///+///+///+///+v//AAAAAAAAAAAA+///+///+///+///6P//AAAAAAAAAAAA8///+///+///+///yvz/CPj/APD/AvL/avb/6v//+///+///ygj/CgD/CgD/CgD/ahL/6jf/+3//+///ygj4CADwAADwAgDxahLz6jf3+3//+///ygjICgCACgAQCgAxahJz6jf3+3//+///ygjICgCACgAQCgAxahJz6jf3+3//+///9///9///AAAAAAAAAAAA9///9///9///9v//9f//AAAAAAAAAAAA9///9///9///5P//wP//AAAAAAAAAAAA9///9///9///xvz/hPj/APD/APD/JvT/5v//9///9///xgj/hAD/BgD/BgD/JhD/5jf/93//9///xgj4hADwAADwAADxJhDz5jf393//9///xgjIhgCABgAQBgAxJhBz5jf393//9///xgjIhgCABgAQBgAxJhBz5jf393//9///////////////AAAAAAAAAAAA/////////v///f//+///AAAAAAAAAAAA////////zP//yP//gP//AAAAAAAAAAAA////////zPz/jPj/CPD/APD/APD/bvv/////////zAj/jAD/CAD/DgD/DhD/bjP//3//////zAj4jADwCADwAADxABDzbjP3/3//////zgjIjgCADgAQDgAxDhBzbjP3/3//////zgjIjgCADgAQDgAxDhBzbjP3/3//////////////////////AAAAAAAAAAAA/////v///f//+///9///AAAAAAAAAAAA////zP//iP//gP//AP//AAAAAAAAAAAA////zPz/iPj/CPD/APD/APD/APH///f/////zAj/iAD/CAD/AAD/DhD/DjH//3f/////zAj4iADwCADwAADxABDzADH3/3f/////zAjIjACADAAQDAAxDhBzDjH3/3f/////zgjIjgCADgAQDgAxDhBzDjH3/3f/////////////////////////AAAAAAAAAAAA/v///f//+///9///////AAAAAAAAAAAAiP//iP//AP//AP//AP//AAAAAAAAAAAAiPj/iPj/APD/APD/APD/APH/EfP/////iAj/iAD/AAD/AAD/ABD/DjH/H3P/////iAj4iADwAADwAADxABDzADH3EXP/////iAjIiACACAAQCAAxCBBzDjH3H3P/////jAjIjACADAAQDAAxDBBzDjH3H3P/////////////////////////////AAAAAAAA/v///f//+///9///////////AAAAAAAAiP//AP//AP//AP//AP//AP//AAAAAAAAiPj/APD/APD/APD/APD/APH/EfP/M/f/iAj/AAD/AAD/AAD/ABD/ADH/H3P/P/f/iAj4AADwAADwAADxABDzADH3EXP/M/f/iAjIAACAAAAQAAAxABBzADH3H3P/P/f/iAjICACACAAQCAAxCBBzCDH3H3P/P/f/7///7///7///7///7///7///7///7///AAAAAAAA6///5///7///7///7///7///AAAAAAAAIP//Y///Z///7///7///7///AAAAAAAAAvL/J/f/Z/f/7///7///7///AAD/DgD/IgD/ZiL/Znb/7v//7///7///7gD47gDwJgDwZgLxZjbz7n/37///7///DgDIDgCALgAQbgIxbjZz7n/37///7///7gDI7gCA7gAQ7gIx7jZz7n/37///7///3///3///3///3///3///3///3///3///AAAAAAAAAAAA1///3///3///3///3///AAAAAAAAAAAAU///1///3///3///3///AAAAAAAAAAAAF/f/X///3///3///3///zkj/AAD/DgD/RiL/znb/zv//3///3///zgj4zgDwzgDwTgLxzjbzzn/33///3///zgjIDgCADgAQTgIxzjZzzn/33///3///zgjIzgCAzgAQzgIxzjZzzn/33///3///v///v///v///v///v///v///v///v///vv//AAAAAAAAAAAAv///v///v///v///rP//AAAAAAAAAAAAt///v///v///v///jv7/AAAAAAAAAAAAP///v///v///v///rsz/joD/AAD/LiD/rnb/rv//v///v///roz4rgDwrgDwrgDxrjbzrn/3v///v///rozIjgCADgAQLgAxrjZzrn/3v///v///rozIrgCArgAQrgAxrjZzrn/3v///v///f///f///f///f///f///f///f///f///fv//ff//AAAAAAAAAAAAf///f///f///bP//SP//AAAAAAAAAAAAf///f///f///Tv7/DPz/AAAAAAAAAAAAf///f///f///bsz/TIj/DgD/AAD/blL/bv//f///f///boz4TgjwbgDwbgDxbhLzbn/3f///f///bozITgiADgAQDgAxbhJzbn/3f///f///bozIbgiAbgAQbgAxbhJzbn/3f///f////////////////////////////////////v///f//+///AAAAAAAAAAAA////////zP//yP//gP//AAAAAAAAAAAA////////zPz/jPz/CPj/AAAAAAAAAAAA////////zMz/zIj/iAD/DgD/ABD/7rf/////////zIz4zAjwjADw7gDx7hDz7jf3////////zozIzgiAjgAQDgAxDhBz7jf3////////7ozI7giA7gAQ7gAx7hBz7jf3/////////////////////////////////////////v///f//+///9///AAAAAAAAAAAA////zP//iP//gP//AP//AAAAAAAAAAAA////zPz/iPj/CPj/APD/AAAAAAAAAAAA////zMz/iIj/iAD/AAD/DhD/ADH//3//////zIz4iAjwiADwCADx7hDz7jH3/3//////zIzIjAiAjAAQDAAxDhBzDjH3/3//////zozIzgiAzgAQzgAx7hBz7jH3/3///////////////////////////////////////v///f//+///9///////AAAAAAAAAAAAiP//iP//AP//AP//AP//AAAAAAAAAAAAiPj/iPj/APD/APD/APD/AAAAAAAAAAAAiIj/iIj/AAD/AAD/ABD/DjH/EXP/////iIj4iAjwAADwAADxABDz7jH3/3P/////iIjIiAiACAAQCAAxCBBzDjH3H3P/////jIjIjAiAjAAQjAAxjBBz7jH3/3P//////////////////////////////////////v///f//+///9///////////AAAAAAAAiP//AP//AP//AP//AP//AP//AAAAAAAAiPj/APD/APD/APD/APD/APH/AAAAAAAAiIj/AAD/AAD/AAD/ABD/ADH/H3P/M/f/iIj4AADwAADwAADxABDzADH3/3P///f/iIjIAACAAAAQAAAxABBzADH3H3P/P/f/iIjICACACAAQCAAxCBBzCDH3/3P///f///7///7///7///7///7///7///7///7//v7//f7/+/7/9/7///7///7///7///7/AAAAAAAAMf7/c/7/d/7///7///7///7/AAAAAAAAAvL/N/b/d/b///7///7///7/AAAAAAAAIiD/d3L/d3b///7///7///7/DgDY7gDwJgLwZibzZnb3//7///7///7/7o7M7g6IbgIQbiYzbnZ3//7///7///7/7oDM7gCI7gIQ7iYz7nZ3//7///7///7///3///3///3///3///3///3///3///3//v3//f3/+/3/9/3///3///3///3///3/AAAAAAAAAAAAc/3/9/3///3///3///3/AAAAAAAAAAAAN/X/f/3///3///3///3/AAAAAAAAAAAAd3H///X///3///3///3/7ozcDgDw7gDwbiTz7nz3//3///3///3/7ozM7gyI7gwQ7iQz7nx3//3///3///3/7ozM7gCI7gAQ7iQz7nx3//3///3///3///v///v///v///v///v///v///v///v//vv//fv/+/v/9/v///v///v///v///v/7Pv/AAAAAAAAAAAA9/v///v///v///v/zvr/AAAAAAAAAAAAf/v///v///v///v/7uj/AAAAAAAAAAAA//P///v///v///v/7sr87gj4DgDw7gLz7nr3//v///v///v/7srM7gqI7goQ7goz7np3//v///v///v/7srM7giI7gAQ7gIz7np3//v///v///v///f///f///f///f///f///f///f///f//vf//ff/+/f/9/f///f///f///f///f/7Pf/yPf/AAAAAAAAAAAA//f///f///f/zvb/jPT/AAAAAAAAAAAA//f///f///f/7uT/zMD/AAAAAAAAAAAA//f///f///f/7sb8zoT47gDwDgDx7jb3//f///f///f/7sbM7oSI7gYQ7gYz7jZ3//f///f///f/7sbM7oSI7gAQ7gAz7jZ3//f///f///f//////////////////////////////////v///f//+///9///////////////////zP//yP//gP//AAAAAAAAAAAA////////zPz/jPz/CPj/AAAAAAAAAAAA////////zMz/zMj/iID/AAAAAAAAAAAA////////zMz8zIz4jAjw7gDxDhDz/3//////////zszMzoyIzggQ7g4z7j53/3//////////7szM7oyI7ggQ7gAz7jB3/3///////////////////////////////////////////v///f//+///9///////////////////zP//iP//gP//AP//AAAAAAAAAAAA////zPz/iPj/CPj/APD/AAAAAAAAAAAA////zMz/iIj/iID/AAD/AAAAAAAAAAAA////zMz8iIj4iAjwCADx7hDzDjH3////////zMzMjIiIjAgQjAAx7h537n//////////zszMzoiIzggQzgAx7hB37nH//////////////////////////////////////////v///f//+///9///////////////////iP//iP//AP//AP//AP//AAAAAAAAAAAAiPj/iPj/APD/APD/APD/AAAAAAAAAAAAiIj/iIj/AAD/AAD/ABD/AAAAAAAAAAAAiIj4iIj4AADwAADxABDz7jH3H3P/////iIjIiIiICAAQCAAxCBBz7j//////////jIjIjIiIjAAQjAAxjBBz7jH///P//////////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//AP//AAAAAAAAiPj/APD/APD/APD/APD/APH/AAAAAAAAiIj/AAD/AAD/AAD/ABD/ADH/AAAAAAAAiIj4AADwAADwAADxABDzADH3/3P/P/f/iIjIAACAAAAQAAAxABBzADH3/3//////iIjICACACAAQCAAxCBBzCDH3/3P///f//+///+///+///+///+///+///+///+///u///e//++//9+///+///+///+///+//7O//GO//Me//c+//d+///+///+///+//AAAAAAAAAuP/N+f/d+f//+///+///+//AAAAAAAAIiD/d2P/d2f//+///+///+//AAAAAAAAJgLydyf3d2f3/+///+///+//7sCM7g6IbiIQbmYzf2d3/+///+///+//7u7O7u6s7mZS7mY3/2d3/+///+///+///9///9///9///9///9///9///9///9///t///d//+9//99///9///9///9///9//7N//2N//Md//c9//99///9///9///9//AAAAAAAAAAAAN9f/f9///9///9///9//AAAAAAAAAAAAd1P//9f//9///9///9//AAAAAAAAAAAAfxf3/1///9///9///9//7s7M7oCI7g4Q7kYz/993/9///9///9//7s7O7s6s7s5a7s63/99//9///9///9///7///7///7///7///7///7///7///7///r///b//+7//97///7///7///7///7//7L//yL//sb//c7//97///7///7///7//zr7/AAAAAAAAAAAAf7///7///7///7//7qz/AAAAAAAAAAAA/7f//7///7///7//7o7+AAAAAAAAAAAA/z///7///7///7//7q7M7o6I7gAQ7i4z/793/7///7///7//7q7O7q6s7q5a7q63/79//7///7///7///3///3///3///3///3///3///3///3///n///X//+3//93///3///3///3///3//7H//yH//gX//c3//93///3///3///3//zn7/jHz/AAAAAAAAAAAA/3///3///3//7mz/zEj/AAAAAAAAAAAA/3///3///3//7k7+zgz8AAAAAAAAAAAA/3///3///3//7m7M7kyI7g4Q7iAz/393/3///3///3//7m7O7m6s7m5a7m63/39//3///3///3///////////////////////////////////v///f//+///9///////////////////zP//yP//gP//A///9///////////////zPz/jPz/CPj/AAAAAAAAAAAA////////zMz/zMj/iID/AAAAAAAAAAAA////////zMz8zIz8jAj4AAAAAAAAAAAA////////zszMzsyIzogQ7g4z7nB3////////////7szM7syM7sxY7u637v5//////////////////////////////////////////////v///f//+///9///////////////////zP//iP//gP//AP//B///////////////zPz/iPj/CPj/APD/AAAAAAAAAAAA////zMz/iIj/iID/AAD/AAAAAAAAAAAA////zMz8iIj4iAj4CADxAAAAAAAAAAAA////zMzMjIiIjIgQjAAx7h537vH/////////zszMzoiIzogYzoix7v5/7v///////////////////////////////////////////v///f//+///9///////////////////iP//iP//AP//AP//AP//D///////////iPj/iPj/APD/APD/APD/AAAAAAAAAAAAiIj/iIj/AAD/AAD/ABD/AAAAAAAAAAAAiIj4iIj4AADwAADxABDzAAAAAAAAAAAAiIjIiIiICAAQCAAxCBBz7j////P/////jIjIjIiIjAAQjAAxjBBz7v///////////////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//AP//H///////iPj/APD/APD/APD/APD/APH/AAAAAAAAiIj/AAD/AAD/AAD/ABD/ADH/AAAAAAAAiIj4AADwAADwAADxABDzADH3AAAAAAAAiIjIAACAAAAQAAAxABBzADH3/3////f/iIjICACACAAQCAAxCBBzCDH3///////////+///+///+///+///+///+///+///+/v/+/f/++//+9//+///+///+///+///+zP/+CP/+Ef/+M//+d//+///+///+///+AP7+APH+APP+M/f+d/f+///+///+///+AAAAAAAAIjD+d3P+d3f+///+///+///+AAAAAAAAIgLydzf2d3f2///+///+///+AAAAAAAAbiIwf3dyf3d2///+///+///+7u7M7u6O7mZS/3c2/3d2///+///+///+///9///9///9///9///9///9///9///9/v/9/f/9+//99//9///9///9///9///9zP/9iP/9Ef/9M//9d//9///9///9///9zP79AP39EfP9M/f9d//9///9///9///9AAAAAAAAAAAAd3P9//f9///9///9///9AAAAAAAAAAAAdzf1/3/9///9///9///9AAAAAAAAAAAA/3dx///1///9///9///97u7M7u6o7u4d//+1//99///9///9///9///7///7///7///7///7///7///7///7/v/7/f/7+//79//7///7///7///7///7zP/7iP/7Ef/7M//7d//7///7///7///7zP77iPz7APv7M/f7d//7///7///7///77uz7AAAAAAAAAAAA//f7///7///7///77s76AAAAAAAAAAAA/3/7///7///7///77u7oAAAAAAAAAAAA///z///7///7///77u7I7u6K7u5R//87//97///7///7///7///3///3///3///3///3///3///3///3/v/3/f/3+//39//3///3///3///3///3zP/3iP/3Af/3M//3d//3///3///3///3zP73iPz3APj3APf3d//3///3///3///37uz3zMj3AAAAAAAAAAAA///3///3///37s72zIz0AAAAAAAAAAAA///3///3///37u7k7szAAAAAAAAAAAAA///3///3///37u7G7u6k7u4W7u6z//93///3///3///3/////////////////////////////////v///f//+///9///////////////////zP//iP//AP//A///d///////////////zPz/iPz/APj/APD/AP//////////////zMz/zMj/iID/AAAAAAAAAAAA////////zMz8zIz8iAj4AAAAAAAAAAAA////////zszMzszIzoiQAAAAAAAAAAAA////////7szM7syM7sxY7u4/7v53/////////////////////////////////////////////v///f//+///9///////////////////zP//iP//AP//AP//B///////////////zPz/iPj/APj/APD/APD/AP//////////zMz/iIj/iID/AAD/AAAAAAAAAAAA////zMz8iIj4iAj4AADxAAAAAAAAAAAA////zMzMjIiIjIiQjAAxAAAAAAAAAAAA////zszMzoiIzogYzoix7v5/7v///////////////////////////////////////////v///f//+///9///////////////////iP//iP//AP//AP//AP//D///////////iPj/iPj/APD/APD/APD/APH/Ef//////iIj/iIj/AAD/AAD/ABD/AAAAAAAAAAAAiIj4iIj4AADwAADxABDzAAAAAAAAAAAAiIjIiIiICAAQCAAxCBBzAAAAAAAAAAAAjIjIjIiIjAAQjAAxjBBz7v///////////////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//AP//H///////iPj/APD/APD/APD/APD/APH/EfP/M///iIj/AAD/AAD/AAD/ABD/ADH/AAAAAAAAiIj4AADwAADwAADxABDzADH3AAAAAAAAiIjIAACAAAAQAAAxABBzADH3AAAAAAAAiIjICACACAAQCAAxCBBzCDH3///////////v///v///v///v///v///v///v///v/v/v/f/v+//v9//v///v///v///v///vAP/vAP/vAP/vEf/vM//vd//v///v///vAPzvAPDvAPHvEfPvM/fvd//v///v///vAODvABDvADDvMXPvc3fv9//v///v///vAAAAAAAAIgLjdzfnd3fn///v///v///vAAAAAAAAIiIgd3djd3dn///v///v///vAAAAAAAA7mZC/3cn/3dn///v///v///v///f///f///f///f///f///f///f///f/v/f/f/f+//f9//f///f///f///f///fiP/fAP/fAP/fEf/fM//fd//f///f///fiPzfAPjfAPHfEfPfM/ffd//f///f///fyOzfANDfADHfMXPfc/ff9//f///f///fAAAAAAAAAAAAdzfX/3/f///f///f///fAAAAAAAAAAAAd3dT///X///f///f///fAAAAAAAAAAAA//+X//9f///f///f///f//+///+///+///+///+///+///+///+//v+//f+/+/+/9/+///+///+///+///+/iP+/AP+/AP+/Ef+/M/+/d/+///+///+/iPy/APi/APG/EfO/M/e/d/+///+///+/yOy/gMi/ALC/MXO/c/e/9/+///+///+/7s6+AAAAAAAAAAAA/3+///+///+///+/7u6sAAAAAAAAAAAA//+3//+///+///+/7u6OAAAAAAAAAAAA//8///+///+///+///9///9///9///9///9///9///9///9//v9//f9/+/9/9/9///9///9///9///9/iP9/AP9/AP9/AP9/M/9/d/9///9///9/iPx/APh/APB/APN/M/d/d/9///9///9/yOx/gMh/AIB/AHB/c/d/9/9///9///9/7s5+zIx8AAAAAAAAAAAA//9///9///9/7u5szMxIAAAAAAAAAAAA//9///9///9/7u5O7u4sAAAAAAAAAAAA//9///9///9//////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//d///////////iPz/APj/APD/APD/APf/d///////////yMz/gMj/AID/AAD/APD/9///////////zMz8zIz8iAj4AAAAAAAAAAAA////////zMzMzMzIiIiQAAAAAAAAAAAA////////7szM7syM7sxYAAAAAAAAAAAA/////////////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//AP//////////iPz/APj/APD/APD/APD/AP//////////yMz/gIj/AID/AAD/ABD/APH/////////zMz8iIj4iAj4AADxAAAAAAAAAAAA////zMzMiIiIiIiQAAAxAAAAAAAAAAAA////zszMzoiIzogYzoixAAAAAAAAAAAA/////////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//AP//Ef//////iPj/APj/APD/APD/APD/APH/Ef//////iIj/gIj/AAD/AAD/ABD/ADH/EfP/////iIj4iIj4AADwAADxABDzAAAAAAAAAAAAiIjIiIiIAAAQAAAxABBzAAAAAAAAAAAAjIjIjIiIjAAQjAAxjBBzAAAAAAAAAAAA/////////////////////////////////v///f//+///9///////////////////iP//AP//AP//AP//AP//AP//Ef//M///iPj/APD/APD/APD/APD/APH/EfP/M///iIj/AAD/AAD/AAD/ABD/ADH/EXP/M/f/iIj4AADwAADwAADxABDzADH3AAAAAAAAiIjIAACAAAAQAAAxABBzADH3AAAAAAAAiIjICACACAAQCAAxCBBzCDH3AAAAAAAA/////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//Ef//M///d///////APD/APD/APD/APH/EfP/M/f/d///////AMD/AAD/ABD/ADH/EXP/M/f/d///////AAD+AADwAADzADP3MXf3c///9///////AAAAAAAAIiIgd3dzd3d3////////////AAAAAAAAIiICd3c3d3d3/////////////////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//Ef//M///d///////APj/APD/APD/APH/EfP/M/f/d///////AMj/AID/ABD/ADH/EXP/M/f/d///////gMz+AAD9ABDzADP3MXf/c///9///////AAAAAAAAAAAAd3dz///3////////////AAAAAAAAAAAAd3c3//9//////////////////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//Ef//M///d///////APj/APD/APD/APH/EfP/M/f/d///////AMj/AID/ABD/ADH/EXP/M/f/d///////gMz+AIj8AAD7ADP3MXf/c///9///////7u7sAAAAAAAAAAAA///3////////////7u7OAAAAAAAAAAAA//9//////////////////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//Ef//M///d///////APj/APD/APD/APD/EfP/M/f/d///////AMj/AID/AAD/ADD/EXP/M/f/d///////gMz+AIj8AAD4AAD3MXf/c///9///////7u7szMzIAAAAAAAAAAAA////////////7u7MzMyMAAAAAAAAAAAA/////////////////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//AP//M///d///////APj/APD/APD/APD/APD/M/f/d///////AMj/AID/AAD/AAD/AHD/M/f/d///////gMz8AIj8AAD4AADxABD/c///9///////zMzMzMzIiIiQAAAAAAAAAAAA////////zMzMzMyMiIgYAAAAAAAAAAAA/////////////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//AP//AP//d///////APj/APD/APD/APD/APD/APH/d///////AMj/AID/AAD/AAD/ABD/APH/d///////gMz8AIj4AAD4AADxABDzADH/9///////zMzMiIiIiIiQAAAxAAAAAAAAAAAA////zMzMiIiIiIgYAAAxAAAAAAAAAAAA/////////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//AP//AP//Ef//////APj/APD/APD/APD/APD/APH/EfP/////AIj/AID/AAD/AAD/ABD/ADH/EfP/////gIj4AIj4AADwAADxABDzADH3EXP/////iIjIiIiIAAAQAAAxABBzAAAAAAAAAAAAiIjIiIiIAAAQAAAxABBzAAAAAAAAAAAA/////////////////////////////////v///f//+///9///////////////////AP//AP//AP//AP//AP//AP//Ef//M///APj/APD/APD/APD/APD/APH/EfP/M/f/AIj/AAD/AAD/AAD/ABD/ADH/EXP/M/f/gIj4AADwAADwAADxABDzADH3EXP/M/f/iIjIAACAAAAQAAAxABBzADH3AAAAAAAAiIjIAACAAAAQAAAxABBzADH3AAAAAAAAAAAAAAAA8///8///9///////////////AAAAAAAAAP//Av//Jv//bv//7v//////APD/APD/APD/APD/AvD/JvD/bvP///f/AAD/AAD/AAD/AAD/AgD/JhD/bjP//3f/AADwAADwAADwAADwAgDxJhDzbjP3/3f/AACAAAAAAAAAAAAQAgAxJhBzbjP3/3f/AACAAAAAAAAAAAAQAgAxJhBzbjP3/3f/AACAAAAAAAAAAAAQAgAxJhBzbjP3/3f/AAAAAAAAAAAA9///9///////////////AAAAAAAAAAAAAv//Jv//bv//7v//////APD/APD/APD/APD/AvD/JvD/bvP///f/AAD/AAD/AAD/AAD/AgD/JhD/bjP//3f/AADwAADwAADwAADwAgDxJhDzbjP3/3f/AACAAAAAAAAAAAAQAgAxJhBzbjP3/3f/AACAAAAAAAAAAAAQAgAxJhBzbjP3/3f/AACAAAAAAAAAAAAQAgAxJhBzbjP3/3f//v//AAAAAAAAAAAA////////////////hP//AAAAAAAAAAAAJP//bv//7v//////APD/APD/APD/APD/APD/JvD/bvP///f/AAD/AAD/AAD/AAD/AAD/JhD/bjP//3f/AADwAADwAADwAADwAADxJhDzbjP3/3f/AACAAAAAAAAAAAAQAAAxJhBzbjP3/3f/AACAAAAAAAAAAAAQAAAxJhBzbjP3/3f/AACAAAAAAAAAAAAQAAAxJhBzbjP3/3f//P///P//AAAAAAAAAAAA////////////jP//CP//AAAAAAAAAAAASv//7v//////CPD/APD/APD/APD/APD/AvD/bvP///f/CAD/AAD/AAD/AAD/AAD/AhD/bjP//3f/CADwAADwAADwAADwAADxAhDzbjP3/3f/CACAAAAAAAAAAAAQAAAxAhBzbjP3/3f/CACAAAAAAAAAAAAQAAAxAhBzbjP3/3f/CACAAAAAAAAAAAAQAAAxAhBzbjP3/3f//P//+P//+f//AAAAAAAAAAAA////////jP//CP//AP//AAAAAAAAAAAApv//////CPD/APD/APD/APD/APD/APD/JvH///f/CAD/AAD/AAD/AAD/AAD/ABD/JjH//3f/CADwAADwAADwAADwAADxABDzJjH3/3f/CACAAAAAAAAAAAAQAAAxABBzJjH3/3f/CACAAAAAAAAAAAAQAAAxABBzJjH3/3f/CACAAAAAAAAAAAAQAAAxABBzJjH3/3f//P//+P//8f//8///AAAAAAAAAAAA////jP//CP//AP//AP//AAAAAAAAAAAAf///CPD/APD/APD/APD/APD/APD/APH/f/P/CAD/AAD/AAD/AAD/AAD/ABD/ADH/f3P/CADwAADwAADwAADwAADxABDzADH3f3P/CACAAAAAAAAAAAAQAAAxABBzADH3f3P/CACAAAAAAAAAAAAQAAAxABBzADH3f3P/CACAAAAAAAAAAAAQAAAxABBzADH3f3P//P//+P//8f//8///9///AAAAAAAAAAAAiP//CP//AP//AP//AP//AAAAAAAAAAAACPD/APD/APD/APD/APD/APD/APH/EfP/CAD/AAD/AAD/AAD/AAD/ABD/ADH/EXP/CADwAADwAADwAADwAADxABDzADH3EXP/CACAAAAAAAAAAAAQAAAxABBzADH3EXP/CACAAAAAAAAAAAAQAAAxABBzADH3EXP/CACAAAAAAAAAAAAQAAAxABBzADH3EXP//P//+P//8f//8///9///////AAAAAAAAAP//AP//AP//AP//AP//AP//AAAAAAAAAPD/APD/APD/APD/APD/APD/APH/EfP/AAD/AAD/AAD/AAD/AAD/ABD/ADH/EXP/AADwAADwAADwAADwAADxABDzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3EXP/AAAAAAAA8v//8v//9v///v///v///v//AAAAAAAAIv//Iv//dv//fv///v///v//AAAAAAAAAPD/IvD/ZvL/Zvb/7v///v//AAD/AAD/AAD/AgD/JgD/ZhL/7jf//n//AADwAADwAADwAgDwJgDxZhLz7jf3/n//AACAAAAAAAAAAgAQJgAxZhJz7jf3/n//AACAAAAAAAAAAgAQJgAxZhJz7jf3/n//DgCADgAADgAADgAQLgAxbhJz7jf3/n//AAAAAAAAAAAA9f//9f///f///f///f//AAAAAAAAAAAAdf//df///f///f///f//AAAAAAAAAAAAIPD/ZPL/7Pb/7P///f//AAD/AAD/AAD/AAD/JAD/bBL/7Df//X//AADwAADwAADwAADwJADxbBLz7Df3/X//AACAAAAAAAAAAAAQJAAxbBJz7Df3/X//AACAAAAAAAAAAAAQJAAxbBJz7Df3/X//DACADAAADAAADAAQLAAxbBJz7Df3/X//+v//AAAAAAAAAAAA+///+///+///+///6v//AAAAAAAAAAAA+///+///+///+///SPj/AAAAAAAAAAAAQvL/6vb/6v//+///CAD/AAD/AAD/AAD/AgD/ahL/6jf/+3//CADwAADwAADwAADwAgDxahLz6jf3+3//CACAAAAAAAAAAAAQAgAxahJz6jf3+3//CACAAAAAAAAAAAAQAgAxahJz6jf3+3//CgCACgAACgAACgAQCgAxahJz6jf3+3//9P//9P//AAAAAAAAAAAA9///9///9///xP//xP//AAAAAAAAAAAA9///9///9///xPj/gPD/AAAAAAAAAAAApvT/5v//9///hAD/AAD/AAD/AAD/AAD/JhD/5jf/93//hADwAADwAADwAADwAADxJhDz5jf393//hACAAAAAAAAAAAAQAAAxJhBz5jf393//hACAAAAAAAAAAAAQAAAxJhBz5jf393//hgCABgAABgAABgAQBgAxJhBz5jf393///P//+P//+f//AAAAAAAAAAAA////////zP//iP//iP//AAAAAAAAAAAA////////zPj/iPD/APD/AAAAAAAAAAAAbvv/////jAD/CAD/AAD/AAD/AAD/ABD/bjP//3//jADwCADwAADwAADwAADxABDzbjP3/3//jACACAAAAAAAAAAQAAAxABBzbjP3/3//jACACAAAAAAAAAAQAAAxABBzbjP3/3//jgCADgAADgAADgAQDgAxDhBzbjP3/3///P//+P//8f//8///AAAAAAAAAAAA////jP//iP//AP//AP//AAAAAAAAAAAA////iPj/iPD/APD/APD/AAAAAAAAAAAA//f/iAD/CAD/AAD/AAD/AAD/ABD/ADH//3f/iADwCADwAADwAADwAADxABDzADH3/3f/iACACAAAAAAAAAAQAAAxABBzADH3/3f/iACACAAAAAAAAAAQAAAxABBzADH3/3f/jACADAAADAAADAAQDAAxDhBzDjH3/3f//P//+P//8f//8///9///AAAAAAAAAAAAiP//CP//AP//AP//AP//AAAAAAAAAAAAiPj/APD/APD/APD/APD/AAAAAAAAAAAAiAD/AAD/AAD/AAD/AAD/ABD/ADH/EXP/iADwAADwAADwAADwAADxABDzADH3EXP/iACAAAAAAAAAAAAQAAAxABBzADH3EXP/iACAAAAAAAAAAAAQAAAxABBzADH3EXP/iACACAAACAAACAAQCAAxCBBzDjH3H3P//P//+P//8f//8///9///////AAAAAAAAAP//AP//AP//AP//AP//AP//AAAAAAAAAPD/APD/APD/APD/APD/APD/AAAAAAAAAAD/AAD/AAD/AAD/AAD/ABD/ADH/EXP/AADwAADwAADwAADwAADxABDzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3H3P/7///6///4///4///5///7///7///7///AAAAAAAAIv//Iv//Z///b///7///7///AAAAAAAAIvL/IvL/Z/f/Z/f/7///7///AAAAAAAAAgD/IgL/Zib/Znb/7v//7///DgDwAADwAgDwIgDwZgLxZjbz7n/37///AACAAAAAAgAAIgAQZgIxZjZz7n/37///DgCABgAABgAAJgAQZgIxZjZz7n/37///DgCADgAADgAALgAQbgIxbjZz7n/37///3///3///1///1///1///3///3///3///AAAAAAAAAAAAV///V///3///3///3///AAAAAAAAAAAAV/f/V/f/3///3///3///AAAAAAAAAAAABgL/Rib/zn7/zv//3///AADwDgDwAADwBgDwRgLxzjbzzn/33///AACAAAAAAAAABgAQRgIxzjZzzn/33///DgCADgAADgAADgAQTgIxzjZzzn/33///DgCADgAADgAADgAQTgIxzjZzzn/33///vv//vv//v///v///v///v///v///v///rv//AAAAAAAAAAAAv///v///v///v///rv7/AAAAAAAAAAAAv///v///v///v///joT/AAAAAAAAAAAALiT/rn7/rv//v///jgDwAADwDgDwAADwLgDxrjbzrn/3v///jgCAAAAAAAAAAAAQLgAxrjZzrn/3v///jgCADgAADgAADgAQLgAxrjZzrn/3v///jgCADgAADgAADgAQLgAxrjZzrn/3v///fP//fP//ff//f///f///f///f///f///TP//TP//AAAAAAAAAAAAf///f///f///TPz/TPz/AAAAAAAAAAAAf///f///f///TIz/DAj/AAAAAAAAAAAAblr/bv//f///TAjwDADwAADwDgDwAADxbhLzbn/3f///TAiADAAAAAAAAAAQAAAxbhJzbn/3f///TgiADgAADgAADgAQDgAxbhJzbn/3f///TgiADgAADgAADgAQDgAxbhJzbn/3f////P//+P//+f//+///////////////////zP//iP//iP//AAAAAAAAAAAA////////zPz/iPj/iPj/AAAAAAAAAAAA////////zIz/iAj/CAD/AAAAAAAAAAAA7rf/////zAjwiADwCADwAADwDgDxABDz7jf3////zAiAiAAACAAAAAAQAAAxABBz7jf3////zAiAjAAADAAADAAQDgAxDhBz7jf3////zgiAjgAADgAADgAQDgAxDhBz7jf3/////P//+P//8f//8///9///////////////jP//iP//AP//AP//AAAAAAAAAAAA////iPj/iPj/APD/APD/AAAAAAAAAAAA////iIj/iAj/AAD/AAD/AAAAAAAAAAAA/3//iAjwiADwAADwAADwAADxDhDzADH3/3//iAiAiAAAAAAAAAAQAAAxABBzADH3/3//iAiAiAAACAAACAAQCAAxDhBzDjH3/3//jAiAjAAADAAADAAQDAAxDhBzDjH3/3///P//+P//8f//8///9///////////////iP//CP//AP//AP//AP//AAAAAAAAAAAAiPj/APD/APD/APD/APD/AAAAAAAAAAAAiIj/AAD/AAD/AAD/AAD/AAAAAAAAAAAAiAjwAADwAADwAADwAADxABDzDjH3EXP/iAiAAAAAAAAAAAAQAAAxABBzADH3EXP/iAiAAAAAAAAAAAAQAAAxABBzDjH3H3P/iAiACAAACAAACAAQCAAxCBBzDjH3H3P//P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AAAAAAAAAPD/APD/APD/APD/APD/APD/AAAAAAAAAAD/AAD/AAD/AAD/AAD/ABD/AAAAAAAAAADwAADwAADwAADwAADxABDzADH3H3P/AACAAAAAAAAAAAAQAAAxABBzADH3E3P/AACAAAAAAAAAAAAQAAAxABBzADH3H3P/AACAAAAAAAAAAAAQAAAxABBzADH3H3P//P7/+P7/8f7/8/7/9/7///7///7///7//P7/OP7/Mf7/M/7/d/7/f/7///7///7/AAAAAAAAIPL/IvL/d/b/d/b///7///7/AAAAAAAAIiL/IiL/d3b/d3b///7///7/AAAAAAAAIgDwIiLwZmbzZnb3//7///7/7gCAAgAAIgAAIgIQZiYzZnZ3//7///7/DgCABgAAJgAAJgIQZiYzZnZ3//7///7/7gCIbgAAbgAAbgIQbiYzbnZ3//7///7//P3/+P3/8f3/8/3/9/3///3///3///3//P3/+P3/cf3/c/3/d/3///3///3///3/AAAAAAAAAAAAc/X/d/X///3///3///3/AAAAAAAAAAAAd3X/d3X///3///3///3/AAAAAAAAAAAAZiDwZmTz7vz3//3///3/DgCA7gAABgAAZgAQZiQz7nx3//3///3/DgCADgAADgAAbgAQbiQz7nx3//3///3/7gCI7gAA7gAA7gAQ7iQz7nx3//3///3//Pv/+Pv/8fv/8/v/9/v///v///v///v/7Pv/6Pv/8fv/8/v/9/v///v///v///v/7Pr/AAAAAAAAAAAA9/v///v///v///v/7ur/AAAAAAAAAAAA//v///v///v///v/7kj4AAAAAAAAAAAA7kLz7vr3//v///v/7giIDgAA7gAADgAQ7gIz7np3//v///v/7giIDgAADgAADgAQ7gIz7np3//v///v/7giI7gAA7gAA7gAQ7gIz7np3//v///v//Pf/+Pf/8ff/8/f/9/f///f///f///f/zPf/yPf/wff/8/f/9/f///f///f///f/zPT/yPT/AAAAAAAAAAAA//f///f///f/zMT/zMT/AAAAAAAAAAAA//f///f///f/zMT4zIDwAAAAAAAAAAAA7rb3//f///f/zISIzAAADAAA7gAQDgAx7jZ3//f///f/zoSIzgAADgAADgAQDgAx7jZ3//f///f/7oSI7gAA7gAA7gAQ7gAz7jZ3//f///f//P//+P//8f//8///9///////////////zP//iP//gP//gv//9///////////////zPz/iPj/gPj/AAAAAAAAAAAA////////zMz/iIj/iIj/AAAAAAAAAAAA////////zMz4iIjwiADwAAAAAAAAAAAA/3//////zIyIiAgAiAAACAAQ7gAxDhBz/3//////zIyIjAgAjAAADAAQDgAxDhBz/3//////zoyIzggAzgAAzgAQ7gAz7jB3/3///////P//+P//8f//8///9///////////////jP//iP//AP//AP//BP//////////////iPj/iPj/APD/APD/AAAAAAAAAAAA////iIj/iIj/AAD/AAD/AAAAAAAAAAAA////iIj4iIjwAADwAADwAAAAAAAAAAAA////iIiIiAgAAAAAAAAQAAAx7hBzDjH3////iIiIiAgACAAACAAQCAAxDhBzDjH3////jIiIjAgAjAAAjAAQjAAx7hB37nH//////P//+P//8f//8///9///////////////iP//CP//AP//AP//AP//CP//////////iPj/APD/APD/APD/APD/AAAAAAAAAAAAiIj/AAD/AAD/AAD/AAD/AAAAAAAAAAAAiIj4AADwAADwAADwAADxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxABBz7jH3H3P/iIiIAAAAAAAAAAAQAAAxABBzDjH3H3P/iIiICAAACAAACAAQCAAxCBBz7jH///P//P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//////APD/APD/APD/APD/APD/APD/AAAAAAAAAAD/AAD/AAD/AAD/AAD/ABD/AAAAAAAAAADwAADwAADwAADwAADxABDzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzADH3/3P/AACAAAAAAAAAAAAQAAAxABBzADH3P3P/AACAAAAAAAAAAAAQAAAxABBzADH3/3P//O//+O//8e//8+//9+///+///+///+//DO//CO//Ee//M+//d+//f+///+///+//DO//AOP/AOP/IuP/d+f/d+f//+///+//AAAAAAAAACL/IiL/d2f/d2f//+///+//AAAAAAAAIiLyIiLyd2f3d2f3/+///+//AAAAAAAAIgIAIiISZmY3d2d3/+///+//7g6MJgAAJgIAJiISZmY3d2d3/+///+//7gCMbgAAbgIAbiISbmY3f2d3/+///+///N//+N//8d//89//99///9///9///9//zN//CN//Ed//M9//d9///9///9///9//zN//CN//Edf/M9f/d9f//9///9///9//AAAAAAAAAAAAM1f/d1f//9///9///9//AAAAAAAAAAAAd1f3d1f3/9///9///9//AAAAAAAAAAAAZgYSZkY3/99//9///9//7oCM7g4IbgAAbgYSbkY3/99//9///9//7oCM7gAI7gAA7gYS7kY3/99//9///9///L//+L//8b//87//97///7///7///7//zL//iL//Ab//M7//d7///7///7///7//zL7/iL7/Ab//M7//d7///7///7///7//zK7/AAAAAAAAAAAAd7///7///7///7//7q7+AAAAAAAAAAAA/7///7///7///7//7o6MAAAAAAAAAAAA7i43/79//7///7//7o6M7gAI7g4A7gAS7i43/79//7///7//7o6M7gAI7gAA7gAS7i43/79//7///7///H//+H//8X//83//93///3///3///3//zH//iH//AX//A3//d3///3///3///3//zHz/iHz/AHz/A3//d3///3///3///3//zEz/iEz/AAAAAAAAAAAA/3///3///3//zEz8zEz8AAAAAAAAAAAA/3///3///3//zEyMzAwIAAAAAAAAAAAA/39//3///3//zkyMzgwIzgAA7g4S7iA3/39//3///3//7kyM7gwI7gAA7gAS7iA3/39//3///3///P//+P//8f//8///9///////////////zP//iP//AP//Av//B///////////////zPz/iPj/APj/APj/B///////////////zMz/iIj/AIj/AAAAAAAAAAAA////////zMz8iIj4iIj4AAAAAAAAAAAA////////zMyMiIgIiAgAAAAAAAAAAAAA////////zMyMjIgIjAgAjAAQ7g437nB/////////zsyMzogIzggAzgAQ7gA37nB//////////P//+P//8f//8///9///////////////jP//iP//AP//AP//BP//D///////////iPj/iPj/APD/APD/APD/D///////////iIj/iIj/AAD/AAD/AAAAAAAAAAAA////iIj4iIj4AADwAADwAAAAAAAAAAAA////iIiIiIgIAAAAAAAQAAAAAAAAAAAA////iIiIiIgICAAACAAQCAAx7h5/7vH/////jIiIjIgIjAAAjAAQjAAx7hB/7vH//////P//+P//8f//8///9///////////////iP//CP//AP//AP//AP//CP//D///////iPj/APD/APD/APD/APD/APD/D///////iIj/AAD/AAD/AAD/AAD/AAAAAAAAAAAAiIj4AADwAADwAADwAADxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxABBz7j////P/iIiICAAACAAACAAQCAAxCBBz7jP///P//P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//H///APD/APD/APD/APD/APD/APD/APH/H///AAD/AAD/AAD/AAD/AAD/ABD/AAAAAAAAAADwAADwAADwAADwAADxABDzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzADH3/3//AACAAAAAAAAAAAAQAAAxABBzADH3/3f//P/++P/+8f/+8//+9//+///+///+///+DP/+CP/+Af/+E//+N//+f//+///+///+APD+APD+APH+APP+M/f+d/f+///+///+APD+ADD+ADD+ADL+M3f+d3f+///+///+AAAAAAAAACDyICLyc3f2d3f2///+///+AAAAAAAAIiIyIiIyd3d2d3d2///+///+AAAAAAAAIiISIiIyd3d2d3d2///+///+7u6ObiIgbiISbiIyf3d2f3d2///+///+/P/9+P/98f/98//99//9///9///9///9jP/9CP/9Af/9E//9N//9f//9///9///9APz9APD9APH9EfP9M/f9d//9///9///9APz9APD9AHH9EXP9M3f9d//9///9///9AAAAAAAAAAAAMXP1c3f19//9///9///9AAAAAAAAAAAAd3d1d3d1///9///9///9AAAAAAAAAAAAZmY1d3d1///9///9///97u6o7u6M7mZw7mY1/3d1///9///9///9/P/7+P/78f/78//79//7///7///7///7jP/7CP/7Af/7E//7N//7f//7///7///7iPz7APj7APD7APP7M/f7d//7///7///7iOz7AOj7APD7APP7M/f7d//7///7///7yOz6AAAAAAAAAAAAc/f79//7///7///77u7qAAAAAAAAAAAA///7///7///7///77u7IAAAAAAAAAAAA//97///7///7///77u7K7u7g7u4a7u7x//97///7///7///7/P/3+P/38f/38//39//3///3///3///3jP/3CP/3Af/3A//3N//3f//3///3///3iPz3APj3APD3APD3APf3d//3///3///3iMz3AMj3AMD3APD3APf3d//3///3///3yMz0gMj0AAAAAAAAAAAA9//3///3///3zMzEzMzEAAAAAAAAAAAA///3///3///3zMzEzMyEAAAAAAAAAAAA///3///3///37szE7syE7szA7u427u7z///3///3///3/P//+P//8f//8///9///////////////jP//CP//AP//Av//B///f///////////iPz/APj/APD/APD/APD/AP//////////iMz/AIj/AID/AID/APD/AP//////////yMz8gIj4AID4AAAAAAAAAAAA////////zMzMiIiIiIiIAAAAAAAAAAAA////////zMzMiIiIiIgIAAAAAAAAAAAA////////zszMzoiIzogIzoiQ7u5/7v73/////////P//+P//8f//8///9///////////////jP//CP//AP//AP//BP//D///////////iPj/APj/APD/APD/APD/APD/AP//////iIj/AIj/AAD/AAD/AAD/APD/AP//////iIj4gIj4AADwAADwAAAAAAAAAAAA////iIiIiIiIAAAAAAAQAAAAAAAAAAAA////iIiIiIiIAAAAAAAQAAAAAAAAAAAA////jIiIjIiIjAAAjAAQjAAx7v7/7v///////P//+P//8f//8///9///////////////iP//CP//AP//AP//AP//CP//D///////iPj/APD/APD/APD/APD/APD/APH/Ef//iIj/AAD/AAD/AAD/AAD/ABD/APH/Ef//iIj4AADwAADwAADwAADxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAAiIiICAAACAAACAAQCAAxCBBz7v///////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//H///APD/APD/APD/APD/APD/APD/APH/EfP/AAD/AAD/AAD/AAD/AAD/ABD/ADH/EfP/AADwAADwAADwAADwAADxABDzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzADH3/////P/v+P/v8f/v8//v9//v///v///v///vAP/vAP/vAP/vAP/vEf/vM//vd//v///vAPDvAPDvAPDvAPHvEfPvM/fvd//v///vAADvAADvABDvADDvEXPvM3fvd//v///vAADvAADjAADjACDjEXPnM3fnd//v///vAAAAAAAAAAAiACIiMXdnc3dn9//v///vAAAAAAAAIiIiIiIid3dnd3dn///v///vAAAAAAAAIiIiIiIid3dnd3dn///v///v/P/f+P/f8f/f8//f9//f///f///f///fAP/fAP/fAP/fAP/fEf/fM//fd//f///fAPjfAPDfAPDfAPHfEfPfM/ffd//f///fAMDfAADfABDfADHfEXPfM/ffd//f///fAMDfAADfABDXADHXEXPXM/ffd//f///fAAAAAAAAAAAAADNXMXdXc//f9//f///fAAAAAAAAAAAAd3dXd3dX///f///f///fAAAAAAAAAAAAd3dXd3dX///f///f///f/P+/+P+/8f+/8/+/9/+///+///+///+/AP+/AP+/AP+/AP+/Ef+/M/+/d/+///+/APi/APC/APC/APG/EfO/M/e/d/+///+/AMi/AIC/AAC/ADC/EXO/M/e/d/+///+/AMi+AIC+AAC/ADC/EXO/M/e/d/+///+/gMyuAAAAAAAAAAAAMXe/c/+/9/+///+/7u6uAAAAAAAAAAAA//+///+///+///+/7u6sAAAAAAAAAAAA//+///+///+///+//P9/+P9/8f9/8/9/9/9///9///9///9/AP9/AP9/AP9/AP9/AP9/M/9/d/9///9/APh/APB/APB/APB/APN/M/d/d/9///9/AMh/AIB/AAB/AAB/AHB/M/d/d/9///9/AMh8AIB8AAB8AAB/AHB/M/d/d/9///9/gMxMAIhMAAAAAAAAAAAAc/9/9/9///9/zMxMzMxMAAAAAAAAAAAA//9///9///9/zMxMzMxMAAAAAAAAAAAA//9///9///9//P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//d///////APj/APD/APD/APD/APD/APf/d///////AMj/AID/AAD/AAD/AAD/APD/d///////AMj8AID4AAD4AAD4AAD/APD/d///////gMzMAIiIAACIAAAAAAAAAAAA9///////zMzMiIiIiIiIAAAAAAAAAAAA////////zMzMiIiIiIiIAAAAAAAAAAAA/////////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//////APj/APD/APD/APD/APD/APD/AP//////AIj/AID/AAD/AAD/AAD/ABD/APH/////AIj4AID4AADwAADwAADxABD/APH/////gIiIAIiIAAAAAAAQAAAAAAAAAAAA////iIiIiIiIAAAAAAAQAAAAAAAAAAAA////iIiIiIiIAAAAAAAQAAAAAAAAAAAA/////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//Ef//APj/APD/APD/APD/APD/APD/APH/Ef//AIj/AAD/AAD/AAD/AAD/ABD/ADH/EfP/AIj4AADwAADwAADwAADxABDzADH/EfP/gIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAA/P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//Ef//APD/APD/APD/APD/APD/APD/APH/EfP/AAD/AAD/AAD/AAD/AAD/ABD/ADH/EXP/AADwAADwAADwAADwAADxABDzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzAAAAAAAA/P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//Ef//M///d///APD/APD/APD/APD/APH/EfP/M/f/d///AAD/AAD/AAD/ABD/ADH/EXP/M/f/d///AADwAADwAADwAADzADH3EXP3M/f/d///AADwAAAgAAAgAAAiADF3EXN3M/f/d///AAAAAAAAAAAgACAiAHN3MXd3c///9///AAAAAAAAIiIiIiIid3d3d3d3/////////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//Ef//M///d///APD/APD/APD/APD/APH/EfP/M/f/d///AID/AAD/AAD/ABD/ADH/EXP/M/f/d///AAD8AADwAADxABDzADH3EXP/M/f/d///AAD8AADwAABxABBzADF3EXP/M/f/d///AAAAAAAAAAAAADBzAHN3Mff/c///9///AAAAAAAAAAAAd3d3d3d3/////////////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//Ef//M///d///APD/APD/APD/APD/APH/EfP/M/f/d///AID/AAD/AAD/ABD/ADH/EXP/M/f/d///AID8AAD4AADwAADzADH3EXP/M/f/d///AIDsAADoAADwAADzADH3EXP/M/f/d///AMjsAAAAAAAAAAAAAHP3Mff/c///9///7u7sAAAAAAAAAAAA/////////////////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//Ef//M///d///APD/APD/APD/APD/APD/EfP/M/f/d///AID/AAD/AAD/AAD/ADD/EXP/M/f/d///AID8AAD4AADwAADwAAD3EXP/M/f/d///AIDMAADIAADAAADwAAD3EXP/M/f/d///AMjMAIDIAAAAAAAAAAAAMff/c///9///zMzMzMzMAAAAAAAAAAAA/////////////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//M///d///APD/APD/APD/APD/APD/APD/M/f/d///AID/AAD/AAD/AAD/AAD/AHD/M/f/d///AID8AAD4AADwAADwAADxABD/M/f/d///AIDMAACIAACAAACQAADxABD/M/f/d///AMjMAICIAACAAAAAAAAAAAAAc///9///zMzMiIiIiIiIAAAAAAAAAAAA/////////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//d///APD/APD/APD/APD/APD/APD/APH/d///AID/AAD/AAD/AAD/AAD/ABD/APH/d///AID4AAD4AADwAADwAADxABDzADH/d///AICIAACIAAAAAAAQAAAxABDzADH/d///AIiIAICIAAAAAAAQAAAAAAAAAAAA9///iIiIiIiIAAAAAAAQAAAAAAAAAAAA/////P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//Ef//APD/APD/APD/APD/APD/APD/APH/EfP/AID/AAD/AAD/AAD/AAD/ABD/ADH/EfP/AID4AADwAADwAADwAADxABDzADH3EXP/AICIAAAAAAAAAAAQAAAxABBzADH3EXP/AIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAAiIiIAAAAAAAAAAAQAAAxAAAAAAAAAAAA/P//+P//8f//8///9///////////////AP//AP//AP//AP//AP//AP//AP//Ef//APD/APD/APD/APD/APD/APD/APH/EfP/AAD/AAD/AAD/AAD/AAD/ABD/ADH/EXP/AADwAADwAADwAADwAADxABDzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzADH3EXP/AACAAAAAAAAAAAAQAAAxABBzAAAAAAAAAACAAAAAAAAAAAAQAAAxABBzAAAAAAAA';
const PZ = {"m1q":[{"f":"2k5/1pp5/3PPp2/1Q6/8/7K/8/8 w - - 0 1","s":["b5e8"]},{"f":"6K1/6Q1/8/4p1pk/8/5P1p/8/8 w - - 0 1","s":["g7h7"]},{"f":"2k5/4p3/1QK1p3/p7/8/8/8/8 w - - 0 1","s":["b6c7"]},{"f":"k7/pp6/P1Pp4/1Q6/8/5K2/8/8 w - - 0 1","s":["b5b7"]},{"f":"1k6/3p4/PK2Q3/pp6/8/8/8/8 w - - 0 1","s":["e6g8","e6e8"]},{"f":"4k3/2K1p3/8/3p1pQ1/8/8/8/8 w - - 0 1","s":["g5g8"]},{"f":"7k/6pp/5P1P/5Qp1/6K1/8/8/8 w - - 0 1","s":["f5c8"]},{"f":"2K5/8/8/k1P5/2P5/1Q6/8/8 w - - 0 1","s":["b3a3","b3b5"]},{"f":"8/5K1p/7P/5ppk/8/6Q1/4P3/8 w - - 0 1","s":["g3h3"]},{"f":"4k3/1Q6/3K4/8/8/8/8/8 w - - 0 1","s":["b7e7"]},{"f":"7k/4Q3/5P1p/7p/3K4/8/8/8 w - - 0 1","s":["e7g7"]},{"f":"8/8/8/8/5p2/4pPpP/5Q2/5K1k w - - 0 1","s":["f2g1","f2g2"]},{"f":"8/8/k7/2P5/2P5/1Q6/4K3/8 w - - 0 1","s":["b3b6"]},{"f":"8/8/8/8/pQ6/2pKp3/P7/3k4 w - - 0 1","s":["b4b1"]},{"f":"3k4/3p2p1/2QKp3/8/8/8/8/8 w - - 0 1","s":["c6d7","c6a8"]},{"f":"4k3/2p5/4K3/2P3Q1/8/8/8/8 w - - 0 1","s":["g5e7","g5g8"]},{"f":"6k1/4pp2/4P2K/4Q1pP/8/8/8/8 w - - 0 1","s":["e5g7","e5b8"]},{"f":"8/8/8/8/3p1Q1p/2P2K2/8/5k2 w - - 0 1","s":["f4c1"]},{"f":"7k/6pp/6p1/4KQ2/8/8/8/8 w - - 0 1","s":["f5c8","f5f8"]},{"f":"6k1/7p/7P/3P3Q/1K6/8/8/8 w - - 0 1","s":["h5e8"]},{"f":"4k3/8/2P1K1P1/6Q1/8/8/8/8 w - - 0 1","s":["g5e7"]},{"f":"4K3/kp1p4/P1Q5/8/3p4/8/8/8 w - - 0 1","s":["c6b7"]},{"f":"8/7k/5P2/4KPQ1/5p2/8/8/8 w - - 0 1","s":["g5g7"]},{"f":"1Q6/8/k7/P7/p7/8/2K5/8 w - - 0 1","s":["b8b6"]},{"f":"3k1K2/pQ1p4/5P2/1P6/8/8/8/8 w - - 0 1","s":["b7b8"]},{"f":"k7/3pK3/1QP5/P7/8/8/8/8 w - - 0 1","s":["b6b7"]},{"f":"8/8/8/8/3pQ1p1/4P1Kp/5P2/6k1 w - - 0 1","s":["e4b1"]},{"f":"2Q5/k1p5/2KP4/3p4/8/8/8/8 w - - 0 1","s":["c8b7"]},{"f":"6k1/8/2KP1Q1P/6p1/8/8/8/8 w - - 0 1","s":["f6g7"]},{"f":"6k1/5ppp/5Q2/4P1K1/8/8/8/8 w - - 0 1","s":["f6d8"]},{"f":"6k1/1K2Q3/7P/4Pp2/8/8/8/8 w - - 0 1","s":["e7g7"]},{"f":"3Q4/8/k1P5/8/1K6/8/8/8 w - - 0 1","s":["d8a5"]},{"f":"8/8/8/8/pp6/pQP5/P7/k1K5 w - - 0 1","s":["b3b1"]},{"f":"8/5Kpk/5Q1p/4p3/6P1/8/8/8 w - - 0 1","s":["f6g7"]},{"f":"3Q3K/5k2/8/2p2PP1/8/8/8/8 w - - 0 1","s":["g5g6"]},{"f":"4K3/7k/7P/4Q3/8/8/8/8 w - - 0 1","s":["e5g7"]},{"f":"6k1/8/4p2K/4Q3/8/8/8/8 w - - 0 1","s":["e5g7"]},{"f":"k7/2Q5/ppP5/8/8/K7/8/8 w - - 0 1","s":["c7b7"]},{"f":"1k6/1p6/Q1PpP1K1/8/8/8/8/8 w - - 0 1","s":["a6b7"]},{"f":"4QK1k/8/4P3/8/8/8/8/8 w - - 0 1","s":["e8h5"]}],"m1r":[{"f":"2RR4/kpKp4/8/8/3P4/8/8/8 w - - 0 1","s":["c8a8"]},{"f":"6k1/5R2/6Pp/3KR1P1/8/8/8/8 w - - 0 1","s":["e5e8"]},{"f":"8/kpB5/2p5/2R5/p7/8/5K2/8 w - - 0 1","s":["c5a5"]},{"f":"8/8/8/8/2Bp1P2/3R1K2/6P1/5k2 w - - 0 1","s":["d3d1"]},{"f":"k4K2/p7/2PR4/8/8/8/8/8 w - - 0 1","s":["d6d8"]},{"f":"2kB4/8/1PP3K1/R7/8/8/8/8 w - - 0 1","s":["a5a8"]},{"f":"6K1/5pR1/7k/5P2/4R3/8/8/8 w - - 0 1","s":["e4h4"]},{"f":"8/4R3/4P3/7k/3K4/8/5PR1/8 w - - 0 1","s":["e7h7"]},{"f":"8/8/8/8/7P/2RK4/5PR1/4k3 w - - 0 1","s":["c3c1"]},{"f":"8/8/6K1/8/5R2/8/R7/3k4 w - - 0 1","s":["f4f1"]},{"f":"8/8/8/8/6BP/4pPR1/8/5K1k w - - 0 1","s":["g3h3"]},{"f":"8/8/3P4/kpK5/8/1P6/3R4/8 w - - 0 1","s":["d2a2"]},{"f":"3R4/2K5/8/1k6/8/2PP4/R7/8 w - - 0 1","s":["d8d5"]},{"f":"8/k7/8/2R5/KR6/8/8/8 w - - 0 1","s":["c5a5"]},{"f":"5K1k/4R2p/8/4pPR1/8/8/8/8 w - - 0 1","s":["g5g8"]},{"f":"1k6/2p5/R1B5/1pPp4/5K2/8/8/8 w - - 0 1","s":["a6a8"]},{"f":"8/4p2k/5P2/5R2/6R1/8/7K/8 w - - 0 1","s":["f5h5"]},{"f":"4k3/5R2/4pK2/1R5p/8/8/8/8 w - - 0 1","s":["b5b8"]},{"f":"2k5/K2p4/1P6/1B2PR2/8/8/8/8 w - - 0 1","s":["f5f8"]},{"f":"8/8/8/8/8/1pR2K2/P2R4/k7 w - - 0 1","s":["c3c1"]},{"f":"8/8/1K6/8/8/5R2/R7/3k4 w - - 0 1","s":["f3f1"]},{"f":"8/8/6R1/8/4PK2/5P1k/8/5R2 w - - 0 1","s":["f1h1"]},{"f":"7k/4R1pp/7R/8/8/7K/8/8 w - - 0 1","s":["e7e8"]},{"f":"8/8/8/p7/2p5/k1Kp4/2R5/2R5 w - - 0 1","s":["c1a1"]},{"f":"3Bk3/5p2/4P1P1/5K1R/8/8/8/8 w - - 0 1","s":["h5h8"]},{"f":"6k1/6p1/3PR3/2K2pNP/8/8/8/8 w - - 0 1","s":["e6e8"]},{"f":"8/8/8/8/6Rp/4R3/3K4/7k w - - 0 1","s":["e3h3"]},{"f":"4k2N/2R1p3/4P3/4pP2/4K3/8/8/8 w - - 0 1","s":["c7c8"]},{"f":"2k5/2BR4/PP6/8/3K4/8/8/8 w - - 0 1","s":["d7d8"]},{"f":"1k6/pNppR3/P7/1P6/8/2K5/8/8 w - - 0 1","s":["e7e8"]},{"f":"4k3/7R/3P4/2p1N1Pp/5K2/8/8/8 w - - 0 1","s":["h7h8"]},{"f":"7k/4pRpp/4B3/7P/8/2K5/8/8 w - - 0 1","s":["f7f8"]},{"f":"8/8/8/PK6/p1R5/k2p4/8/1R6 w - - 0 1","s":["c4a4"]},{"f":"1k6/8/1P1p4/2NpR3/8/3K4/8/8 w - - 0 1","s":["e5e8"]},{"f":"8/8/8/3P4/2p5/kp1N4/3K4/2R5 w - - 0 1","s":["c1a1"]},{"f":"8/8/8/8/6K1/3R3P/7R/5k2 w - - 0 1","s":["d3d1"]},{"f":"7k/8/4R1KP/8/8/8/8/8 w - - 0 1","s":["e6e8"]},{"f":"3k4/R7/6p1/5R2/8/2K5/8/8 w - - 0 1","s":["f5f8"]},{"f":"k7/1pR2K2/1P1R4/P7/8/8/8/8 w - - 0 1","s":["d6d8","c7c8"]},{"f":"4K3/8/8/4R3/8/5P1k/8/6R1 w - - 0 1","s":["e5h5"]}],"m1back":[{"f":"7k/6pp/8/6n1/2R3B1/4P1p1/2K5/8 w - - 0 1","s":["c4c8"]},{"f":"6k1/1R3ppp/7R/5P1K/8/8/8/8 w - - 0 1","s":["b7b8"]},{"f":"7k/6pp/6rR/8/3R4/5P2/K7/8 w - - 0 1","s":["d4d8"]},{"f":"1k6/ppp5/3R4/1Bp2n2/4P3/8/8/1K6 w - - 0 1","s":["d6d8"]},{"f":"7k/6pp/8/8/2R2b1B/8/8/6K1 w - - 0 1","s":["c4c8"]},{"f":"6k1/5ppp/8/4R3/8/8/8/4K3 w - - 0 1","s":["e5e8"]},{"f":"6kn/5ppp/3P4/4R2B/8/8/8/K7 w - - 0 1","s":["e5e8"]},{"f":"7k/6pp/8/4R3/8/5B1n/8/4K3 w - - 0 1","s":["e5e8"]},{"f":"6k1/5ppp/8/8/1KR4P/8/8/8 w - - 0 1","s":["c4c8"]},{"f":"5k2/4ppp1/R7/4B3/PP6/7K/8/8 w - - 0 1","s":["a6a8"]},{"f":"6k1/3Q1ppp/4b3/8/4P2K/8/8/8 w - - 0 1","s":["d7e8","d7d8"]},{"f":"1k6/ppp5/P7/4P3/8/1K4Q1/8/8 w - - 0 1","s":["g3g8"]},{"f":"1k1r4/pppR4/8/4P3/2R5/3K4/8/8 w - - 0 1","s":["d7d8"]},{"f":"7k/3R2pp/8/8/8/8/8/6K1 w - - 0 1","s":["d7d8"]},{"f":"1k6/ppp5/8/6n1/4PK2/2Q5/8/8 w - - 0 1","s":["c3h8"]},{"f":"5k2/4ppp1/8/6rR/2P1R3/8/2K5/8 w - - 0 1","s":["h5h8"]},{"f":"1k6/ppp5/5B2/n4P2/8/4P1R1/8/5K2 w - - 0 1","s":["g3g8"]},{"f":"5k2/4ppp1/P7/3r3R/8/3P4/8/1K6 w - - 0 1","s":["h5h8"]},{"f":"5k2/4ppp1/2PQ4/3b4/8/1P6/3K4/8 w - - 0 1","s":["d6b8","d6d8"]},{"f":"7k/6pp/4P3/6Q1/4P3/8/3K4/8 w - - 0 1","s":["g5d8"]},{"f":"6k1/5ppp/8/8/3b2K1/1R3R2/8/8 w - - 0 1","s":["b3b8"]},{"f":"1k3K2/ppp5/3BR3/2P5/8/2n5/8/8 w - - 0 1","s":["e6e8"]},{"f":"5k2/1RR1ppp1/8/3b4/8/8/3K4/8 w - - 0 1","s":["b7b8","c7c8"]},{"f":"1K5k/4R1pp/8/5pnR/3P3P/8/8/8 w - - 0 1","s":["e7e8"]},{"f":"6k1/4Rppp/3P2r1/8/6P1/8/7K/8 w - - 0 1","s":["e7e8"]},{"f":"1k6/ppp5/P4Q2/3b4/8/8/8/K7 w - - 0 1","s":["f6d8","f6f8"]},{"f":"5k2/4pppB/3R3n/8/4K3/5P2/8/8 w - - 0 1","s":["d6d8"]},{"f":"1k6/ppp5/8/8/Q7/8/5K2/8 w - - 0 1","s":["a4e8"]},{"f":"7k/4R1pp/6B1/6K1/8/8/8/8 w - - 0 1","s":["e7e8"]},{"f":"6k1/3R1ppp/8/1n2P3/6KB/1P6/8/8 w - - 0 1","s":["d7d8"]},{"f":"5k2/4ppp1/2R1B3/8/7P/1P1K1n2/8/8 w - - 0 1","s":["c6c8"]},{"f":"6k1/2R2ppp/4P3/8/4K3/2P4n/8/8 w - - 0 1","s":["c7c8"]},{"f":"K4k2/3Rppp1/8/8/8/8/8/8 w - - 0 1","s":["d7d8"]},{"f":"6k1/5ppp/6P1/KR4n1/1R6/8/8/8 w - - 0 1","s":["b5b8"]},{"f":"7k/5Kpp/2R5/2R5/8/7P/8/8 w - - 0 1","s":["c6c8"]},{"f":"6k1/5ppp/6P1/8/5P2/7Q/8/5K2 w - - 0 1","s":["h3c8"]},{"f":"6k1/5ppp/3R4/3B4/6P1/5n2/8/7K w - - 0 1","s":["d6d8"]},{"f":"bk5K/ppp5/8/5R2/8/1P4P1/8/8 w - - 0 1","s":["f5f8"]},{"f":"4Bk2/4ppp1/6p1/2n1K3/7R/8/8/8 w - - 0 1","s":["h4h8"]},{"f":"6k1/5ppp/8/1R2n3/8/3B3p/8/2K5 w - - 0 1","s":["b5b8"]}],"m1minor":[{"f":"2Q5/4k3/6KB/8/8/8/8/8 w - - 0 1","s":["h6f8"]},{"f":"4kNQ1/3p4/2p5/7p/5K2/8/8/8 w - - 0 1","s":["f8g6"]},{"f":"k7/2QNK3/1b6/8/8/8/8/8 w - - 0 1","s":["c7b8","d7b6"]},{"f":"8/4N2K/8/7p/7k/4p2b/8/6R1 w - - 0 1","s":["e7g6"]},{"f":"7k/7n/7N/6Q1/6K1/8/8/8 w - - 0 1","s":["g5g8","h6f7"]},{"f":"8/8/8/5K2/4Bp2/5pQ1/8/7k w - - 0 1","s":["e4f3"]},{"f":"8/8/8/8/8/5p1Q/3N1n2/1K4k1 w - - 0 1","s":["d2f3"]},{"f":"5N1k/5Q2/4p1b1/4p1p1/8/6K1/8/8 w - - 0 1","s":["f8g6"]},{"f":"5n2/8/5Q2/7k/8/8/5KB1/8 w - - 0 1","s":["g2f3"]},{"f":"3QN3/5k1K/4p3/2r1pp2/8/8/8/8 w - - 0 1","s":["e8d6"]},{"f":"8/8/8/8/b1K5/8/k1N5/2Q5 w - - 0 1","s":["c1a1","c2b4"]},{"f":"5k2/2B4p/1K4Qn/8/8/8/8/8 w - - 0 1","s":["c7d6"]},{"f":"8/6r1/7p/6Bk/7P/5K2/6N1/8 w - - 0 1","s":["g2f4"]},{"f":"8/B7/p7/kn6/3P4/1K1p4/1N6/8 w - - 0 1","s":["b2c4"]},{"f":"8/8/8/8/2p3p1/4rp1N/2N5/3K1k2 w - - 0 1","s":["c2e3"]},{"f":"3k1K2/2p1N3/1N4p1/p1n5/8/8/8/8 w - - 0 1","s":["e7c6"]},{"f":"8/8/8/8/8/Q7/N1n5/1k1K4 w - - 0 1","s":["a2c3"]},{"f":"8/8/8/7r/8/4B3/5N1k/5K2 w - - 0 1","s":["e3f4"]},{"f":"8/8/8/8/5N2/3Q1K2/8/4k2n w - - 0 1","s":["d3e2","f4g2"]},{"f":"5K1k/5p2/4ppBB/8/8/8/8/8 w - - 0 1","s":["h6g7"]},{"f":"5k2/2nK2p1/5N2/3B1Pp1/8/8/8/8 w - - 0 1","s":["f6h7"]},{"f":"4KQ2/7k/5pnp/8/6N1/8/8/8 w - - 0 1","s":["g4f6"]},{"f":"8/K7/3B4/k7/2Q5/b7/8/8 w - - 0 1","s":["c4a6","d6c7"]},{"f":"5n1k/4Np1p/8/6B1/8/6K1/8/8 w - - 0 1","s":["g5f6"]},{"f":"8/8/8/8/5pK1/6Q1/4B3/7k w - - 0 1","s":["e2f3"]},{"f":"8/8/8/8/5N1K/8/7k/4N2r w - - 0 1","s":["e1f3"]},{"f":"8/8/8/8/8/6r1/4NK2/5N1k w - - 0 1","s":["e2g3"]},{"f":"k7/3b4/1Q6/1N6/4K3/8/8/8 w - - 0 1","s":["b5c7","b6a7"]},{"f":"8/8/8/8/4Bp1p/4Qp1K/7b/7k w - - 0 1","s":["e4f3"]},{"f":"8/8/8/8/7p/4KpQ1/4B3/7k w - - 0 1","s":["e2f3"]}],"m2":[{"f":"1K6/8/7k/3Q4/8/3p1R2/8/8 w - - 0 1","s":["f3g3","d5g8"]},{"f":"8/8/5B2/8/2p5/2P3k1/1K2P3/7Q w - - 0 1","s":["h1f1"]},{"f":"4k3/4p2R/8/2K3P1/3Q2pp/8/8/8 w - - 0 1","s":["d4d5"]},{"f":"8/8/8/P7/4Q3/3K4/8/2k5 w - - 0 1","s":["e4b7","e4b4"]},{"f":"8/4p2k/8/8/3QKR2/7p/8/8 w - - 0 1","s":["d4g1"]},{"f":"3Q4/8/6p1/7k/8/6pp/2K3R1/8 w - - 0 1","s":["g2g3"]},{"f":"1K6/1p6/k7/8/1Bp5/3P4/4Q3/8 w - - 0 1","s":["d3c4"]},{"f":"3Q4/1k6/8/n7/1K6/3R4/8/8 w - - 0 1","s":["d3d7","b4a5"]},{"f":"8/8/8/8/3Bp3/8/4R3/1kN3K1 w - - 0 1","s":["c1b3"]},{"f":"1k6/4K3/3P4/5R2/4R3/8/8/8 w - - 0 1","s":["e4b4","f5b5"]},{"f":"8/8/4p1K1/3BR2P/7k/6p1/8/8 w - - 0 1","s":["d5g2"]},{"f":"8/8/8/8/3N2Q1/1K2P1p1/4b3/2k5 w - - 0 1","s":["g4e2"]},{"f":"n1B5/k7/2pp4/8/8/2Q5/5K2/8 w - - 0 1","s":["c3c6"]},{"f":"3nK3/6Q1/3P3p/7k/8/8/7P/8 w - - 0 1","s":["h2h3"]},{"f":"8/2n1B3/k2P4/2Q5/1p6/8/6K1/8 w - - 0 1","s":["d6c7"]},{"f":"3k4/5B2/QPK5/6b1/1P6/8/8/8 w - - 0 1","s":["a6b7","a6a7"]},{"f":"8/8/8/5K2/1R6/1n6/Q7/3k4 w - - 0 1","s":["b4b3"]},{"f":"1K6/8/2p5/4pp2/2R5/3R4/6k1/8 w - - 0 1","s":["c4c2"]},{"f":"6B1/6k1/4Q3/2P1bK1p/3p4/5p2/8/8 w - - 0 1","s":["e6f7","e6g6"]},{"f":"8/8/8/3p1p2/4p3/1N6/8/2RBk2K w - - 0 1","s":["h1g2","h1g1"]},{"f":"4k3/8/2PQ2pK/8/8/8/8/8 w - - 0 1","s":["h6g7"]},{"f":"6k1/2N5/4K1P1/5Q2/2P4n/8/8/8 w - - 0 1","s":["f5f7"]},{"f":"8/4Q3/k7/8/1P6/1P6/1B3K2/8 w - - 0 1","s":["b2d4","e7c7"]},{"f":"8/8/5K2/R3p3/Q7/p7/k7/8 w - - 0 1","s":["a4c2","a4b4"]},{"f":"8/8/2R5/8/7K/3R4/6k1/8 w - - 0 1","s":["c6c2"]},{"f":"8/8/8/1p6/3R4/1P2p3/k1K1B3/8 w - - 0 1","s":["e2b5"]},{"f":"1k6/5p2/1KR5/P1p5/Q3n3/8/8/8 w - - 0 1","s":["a4e4","c6c8"]},{"f":"8/8/8/4B3/3p4/2pK4/2n2Q2/3k4 w - - 0 1","s":["f2e2","f2c2"]},{"f":"2b5/k7/4B3/1Q6/8/8/8/3K4 w - - 0 1","s":["e6c8"]},{"f":"N7/k7/8/1R2B3/3p4/5K2/8/8 w - - 0 1","s":["a8c7"]},{"f":"8/4k3/R6R/5P2/8/8/8/3K4 w - - 0 1","s":["a6a7","h6h7"]},{"f":"4R3/1k6/2p5/4Qp2/1K1n4/1p6/8/8 w - - 0 1","s":["e8e7"]},{"f":"4K3/6Bk/8/4P3/3RN3/4b3/8/8 w - - 0 1","s":["e8f7"]},{"f":"8/8/1p6/1p4p1/1K6/2Q4R/P3k2b/8 w - - 0 1","s":["h3h2"]},{"f":"3k4/Q1N5/8/8/8/K7/8/8 w - - 0 1","s":["c7d5"]},{"f":"8/2K5/2B5/2PP4/1k6/8/2Q5/8 w - - 0 1","s":["c2d3"]},{"f":"4k3/8/3Q4/3P2KP/pN5p/8/8/8 w - - 0 1","s":["g5f6"]},{"f":"6K1/8/3P4/k7/2p5/3p4/1n6/2QR4 w - - 0 1","s":["c1b2"]},{"f":"8/8/8/6R1/8/5Q2/4P3/1K1bk3 w - - 0 1","s":["g5g1"]},{"f":"8/8/8/8/6B1/6R1/3N3k/1K6 w - - 0 1","s":["d2f1"]},{"f":"8/8/p1P5/1p1Q4/p7/k7/2K5/8 w - - 0 1","s":["d5e5","d5d4"]},{"f":"8/8/3Q4/3K4/Nb6/4p3/k7/8 w - - 0 1","s":["d6b4"]},{"f":"5k2/8/2R1P3/8/1R6/8/2K5/8 w - - 0 1","s":["b4b7","c6c7"]},{"f":"8/8/8/2RK4/3R4/8/8/4k3 w - - 0 1","s":["c5c2"]},{"f":"5Q2/3K4/7P/5R2/7k/8/8/8 w - - 0 1","s":["f8g7","f8g8"]},{"f":"8/8/3KQ3/k7/4P3/4P3/8/8 w - - 0 1","s":["d6c5"]},{"f":"3Nk3/1p5Q/4K1n1/6p1/2P1p3/8/8/8 w - - 0 1","s":["h7f7","h7d7"]},{"f":"8/8/K7/1BP5/2bp4/1Q6/4P3/k7 w - - 0 1","s":["b5c4"]},{"f":"8/5Q2/6pN/4p3/4K2k/8/5P2/8 w - - 0 1","s":["f7g6"]},{"f":"1k6/3p4/1B1KP3/1Pp5/4Q3/8/8/8 w - - 0 1","s":["e6e7","e6d7"]}],"forkN":[{"f":"3N4/4B3/1K1b3k/4qp2/8/8/8/8 w - - 0 1","s":["d8f7"]},{"f":"8/1K6/8/1prp4/4pr2/1P4N1/8/2k5 w - - 0 1","s":["g3e2"]},{"f":"5K2/8/8/p7/2b1k3/8/P2r4/5N2 w - - 0 1","s":["f1d2"]},{"f":"r2N4/4k3/5p2/8/3r4/2KP4/8/8 w - - 0 1","s":["d8c6"]},{"f":"4q1k1/2p2p2/8/2bB3N/8/3K4/8/8 w - - 0 1","s":["h5f6"]},{"f":"4N3/3b2K1/3P2p1/4p2k/8/3r2p1/8/8 w - - 0 1","s":["e8f6"]},{"f":"8/8/2r5/3p1N2/2p5/1R6/2k4K/1q6 w - - 0 1","s":["f5d4"]},{"f":"4rk2/4p3/1p6/5P1B/3N1r2/8/K7/8 w - - 0 1","s":["d4e6"]},{"f":"8/8/8/1q6/8/3P4/1nP3K1/1k1N4 w - - 0 1","s":["d1c3"]},{"f":"5K2/3Nr3/k3r3/2p1P3/p7/4p3/8/8 w - - 0 1","s":["d7c5"]},{"f":"7N/8/3r3k/3P2r1/2K5/3p4/8/8 w - - 0 1","s":["h8f7"]},{"f":"1k1r4/8/PPpp1q2/8/1N1pK3/8/8/8 w - - 0 1","s":["b4c6"]},{"f":"8/8/4N1pK/7p/4p1P1/8/4q1k1/7r w - - 0 1","s":["e6f4"]},{"f":"1b6/pp6/3N4/k1B5/4K3/8/1q6/8 w - - 0 1","s":["d6c4"]},{"f":"8/5N1k/4r2r/5pp1/4P2P/2K2p2/8/8 w - - 0 1","s":["f7g5"]},{"f":"7K/5b2/5k2/1Pr3N1/5p2/1p6/8/8 w - - 0 1","s":["g5e4"]},{"f":"8/5r2/8/6k1/8/2b1P1Np/8/7K w - - 0 1","s":["g3e4"]},{"f":"B7/8/3b4/r1kp4/1p4K1/P7/6P1/2N5 w - - 0 1","s":["c1b3"]},{"f":"6r1/3N4/8/7k/6r1/4p2K/8/7B w - - 0 1","s":["d7f6"]},{"f":"6r1/2B5/6k1/1K4P1/6P1/5r2/6N1/8 w - - 0 1","s":["g2h4"]},{"f":"K7/8/1p4b1/6RN/6p1/2p5/2q1k3/8 w - - 0 1","s":["h5f4"]},{"f":"5K2/3r1N2/3P4/2p5/2k5/p7/8/8 w - - 0 1","s":["f7e5"]},{"f":"8/2K3p1/3p4/5B2/3NPqP1/6k1/7b/8 w - - 0 1","s":["d4e2"]},{"f":"4K3/6k1/7q/8/3N3b/7P/8/8 w - - 0 1","s":["d4f5"]},{"f":"3K4/8/3pP3/8/r1p1N3/p1q5/k7/8 w - - 0 1","s":["e4c3"]},{"f":"8/8/p7/1k1P1N2/2q5/8/1b1P3K/8 w - - 0 1","s":["f5d6"]},{"f":"2B5/4p3/4b3/K7/2P3k1/7N/8/7q w - - 0 1","s":["h3f2"]},{"f":"6k1/8/5p1p/3NPqPr/2P5/4K3/8/8 w - - 0 1","s":["d5e7"]},{"f":"N7/K7/3P4/3kP1p1/2q1pB1n/8/8/8 w - - 0 1","s":["a8b6"]},{"f":"1K6/8/B7/2P5/4rN2/2p1p3/1k6/4b3 w - - 0 1","s":["f4d3"]},{"f":"8/3p4/1k2p3/2q5/5p2/2N5/5P2/1K6 w - - 0 1","s":["c3a4"]},{"f":"8/5K2/8/4N3/7n/2p1q2p/5k2/8 w - - 0 1","s":["e5g4"]},{"f":"1NK5/k3q3/p7/4p3/n7/3pP3/8/8 w - - 0 1","s":["b8c6"]},{"f":"8/8/8/p3K3/p3P3/N1p5/4n3/k3q3 w - - 0 1","s":["a3c2"]},{"f":"8/4N3/8/r3k3/2K5/1pp3P1/1rP5/8 w - - 0 1","s":["e7c6"]},{"f":"5k1q/1K6/8/4p1PP/2pB1r1N/8/8/8 w - - 0 1","s":["h4g6"]},{"f":"7k/4NK2/4p3/5P2/4pr2/8/8/8 w - - 0 1","s":["e7g6"]},{"f":"3r2k1/7r/5p2/3Pp3/2PpN3/K7/8/8 w - - 0 1","s":["e4f6"]},{"f":"8/8/3r4/8/5K2/k3N3/r7/1B6 w - - 0 1","s":["e3c4"]},{"f":"8/8/7r/3N1p1q/3p1p2/4P3/6kB/K7 w - - 0 1","s":["d5f4"]}],"forkQ":[{"f":"3r4/k7/8/p1p5/2n2K2/Q7/8/8 w - - 0 1","s":["a3c5"]},{"f":"8/8/8/1K6/3p4/2pp2n1/8/3Qrk2 w - - 0 1","s":["d1f3"]},{"f":"8/1r1k4/8/6Q1/2p3P1/p2n2Pp/7K/8 w - - 0 1","s":["g5d5"]},{"f":"7k/8/3r4/5pQ1/4b3/8/1K6/8 w - - 0 1","s":["g5h4"]},{"f":"5K2/8/1n4p1/3pkp2/8/6r1/1N6/1Q6 w - - 0 1","s":["b1e1"]},{"f":"4r3/kp6/3p4/1np5/8/2Q5/5K2/8 w - - 0 1","s":["c3a5"]},{"f":"2r5/8/8/8/1k6/3b4/5Q2/K7 w - - 0 1","s":["f2d2"]},{"f":"8/4pQ2/5b2/8/3p1p2/6Pk/3r4/6K1 w - - 0 1","s":["f7e6"]},{"f":"5K2/k1n5/P3p3/r7/ppQ5/8/8/8 w - - 0 1","s":["c4c7"]},{"f":"8/2p5/k7/1rp5/b2p1K2/Q7/8/8 w - - 0 1","s":["a3a4"]},{"f":"8/8/b3N3/p7/kp2K3/p2r4/1Q6/8 w - - 0 1","s":["b2c2"]},{"f":"3k4/1r1p1Q2/8/2n1p3/2p5/8/K7/8 w - - 0 1","s":["f7f8"]},{"f":"8/8/8/3p4/4p2K/3p3Q/5r2/3k2b1 w - - 0 1","s":["h3g4"]},{"f":"8/8/8/Prpp4/4p3/2P1Q3/8/k2n1K2 w - - 0 1","s":["e3c1"]},{"f":"3b4/1K1ppp1k/5Q2/7r/4P3/8/8/8 w - - 0 1","s":["f6f7"]},{"f":"8/3Q1K2/8/8/4p3/1k2r3/8/2n5 w - - 0 1","s":["d7d1"]},{"f":"6k1/3r4/8/7K/2bp1P1Q/8/8/8 w - - 0 1","s":["h4g4"]},{"f":"8/1b6/8/1p6/3k2K1/2p5/1Q6/4r3 w - - 0 1","s":["b2f2"]},{"f":"8/8/1p6/7p/2p1k3/1r6/Q7/2n2K2 w - - 0 1","s":["a2c2"]},{"f":"8/r5b1/5pQ1/1K6/8/1pk5/8/8 w - - 0 1","s":["g6g3"]},{"f":"8/8/8/3Prp1Q/3p3K/2pb4/8/5k2 w - - 0 1","s":["h5f3"]},{"f":"8/3r1b2/7k/4Q3/8/8/6K1/8 w - - 0 1","s":["e5f4"]},{"f":"8/1p1K4/8/5r2/2k1p3/1n6/4P3/3Q4 w - - 0 1","s":["d1c2"]},{"f":"b7/1p6/2k5/2r2p2/5Q2/8/8/1K6 w - - 0 1","s":["f4a4"]},{"f":"8/8/K7/8/8/Q7/2r5/3k2b1 w - - 0 1","s":["a3d3"]},{"f":"8/8/8/p1r2b2/5K2/1p3P2/1k6/4Q3 w - - 0 1","s":["e1f2"]},{"f":"5k2/1p3pr1/7Q/2n5/2p5/8/K7/8 w - - 0 1","s":["h6d6"]},{"f":"2r5/8/4kP2/7p/1Kp2n2/6p1/2Q5/8 w - - 0 1","s":["c2e4"]}],"forkP":[{"f":"B2k1q2/8/3PP3/K2P3r/8/8/8/8 w - - 0 1","s":["e6e7"]},{"f":"4q1k1/3r4/5PP1/3P3P/8/8/K7/8 w - - 0 1","s":["f6f7"]},{"f":"4r1k1/4p2p/4PP1q/2K5/6P1/8/8/8 w - - 0 1","s":["f6f7"]},{"f":"8/7K/3p4/4P3/5n1k/3pP1b1/7P/8 w - - 0 1","s":["h2g3"]},{"f":"6b1/8/r1k5/P5P1/1PP5/5K2/8/8 w - - 0 1","s":["b4b5"]},{"f":"8/8/k1q5/p7/1P2P3/pRP1b3/6K1/8 w - - 0 1","s":["b4b5"]},{"f":"k1r5/1n6/P7/1N6/2PP4/2K5/8/8 w - - 0 1","s":["a6b7"]},{"f":"k1r5/8/1PP3K1/4q3/4P3/8/8/8 w - - 0 1","s":["b6b7"]},{"f":"8/8/1k1nPP2/2q5/1P3K2/8/4P3/8 w - - 0 1","s":["b4c5"]},{"f":"1bk1r3/1p6/1p1PP3/4PP2/8/K7/8/8 w - - 0 1","s":["d6d7"]},{"f":"8/8/5Pn1/2k1q3/8/2PP4/3P4/5K2 w - - 0 1","s":["d3d4"]},{"f":"4k1q1/7b/pP1P1P2/3p1R2/3K4/8/8/8 w - - 0 1","s":["f6f7"]},{"f":"8/8/2q1kP2/8/3P3p/2pRK3/1P5b/8 w - - 0 1","s":["d4d5"]},{"f":"6R1/5q1k/3K4/3b2P1/7P/3P2p1/8/8 w - - 0 1","s":["g5g6"]},{"f":"k1r5/3R4/PP2q3/1K2p3/1Pp5/8/8/8 w - - 0 1","s":["b6b7"]},{"f":"8/8/3pk1r1/3p1q2/4PP2/8/5P2/7K w - - 0 1","s":["e4f5"]},{"f":"8/K3k1q1/8/5PP1/3r2RP/8/8/8 w - - 0 1","s":["f5f6"]},{"f":"5r1k/3p4/3PP1PP/7b/4p3/7K/8/8 w - - 0 1","s":["g6g7"]},{"f":"3r1k2/8/1P1PP3/4K3/1qp2p2/8/8/8 w - - 0 1","s":["e6e7"]},{"f":"8/8/2p1pP2/4P3/2B1b1k1/5q2/3KP3/8 w - - 0 1","s":["e2f3"]},{"f":"8/k1b2K2/1r2p3/2P5/3P4/PP6/8/8 w - - 0 1","s":["c5b6"]},{"f":"8/k1n1r3/2K5/P2P4/1PB1p3/8/8/8 w - - 0 1","s":["d5d6"]},{"f":"8/8/4rq1k/8/5PP1/7P/8/7K w - - 0 1","s":["g4g5"]},{"f":"5n1k/3p2q1/3K2PP/5P2/4B3/8/8/8 w - - 0 1","s":["h6g7"]},{"f":"1k1q4/2r5/3P1P2/8/3PpK2/8/8/8 w - - 0 1","s":["d6c7"]},{"f":"8/4b1k1/2P2q2/4PP2/8/8/6K1/8 w - - 0 1","s":["e5f6"]},{"f":"K4k1b/4p1q1/1p5P/8/5PPP/8/8/8 w - - 0 1","s":["h6g7"]},{"f":"7K/4k1n1/8/3PPP2/8/b2P4/8/8 w - - 0 1","s":["f5f6"]}],"pin":[{"f":"8/4R3/5p2/7K/3q4/3k3B/2b5/8 w - - 0 1","s":["e7d7"]},{"f":"8/n7/3pP3/8/8/2qkP3/KR6/8 w - - 0 1","s":["b2b3"]},{"f":"8/8/8/5B2/8/8/K1P1q3/5kn1 w - - 0 1","s":["f5d3"]},{"f":"8/3Kp3/8/1p6/1bpP4/Pk6/2q1B3/5R2 w - - 0 1","s":["e2d1"]},{"f":"8/4R3/6n1/7p/6qk/4K3/4P1P1/8 w - - 0 1","s":["e7e4"]},{"f":"8/3K2k1/2p4n/2B1q3/8/4P1P1/8/8 w - - 0 1","s":["c5d4"]},{"f":"5k2/1p3q2/1Pb1R3/2P3K1/7P/8/8/8 w - - 0 1","s":["e6f6"]},{"f":"1R6/1K6/6p1/2q5/2k2p2/2n5/6P1/8 w - - 0 1","s":["b8c8"]},{"f":"6K1/8/1pR5/n7/8/3B4/kq6/8 w - - 0 1","s":["c6c2"]},{"f":"8/8/8/P1pp2K1/1nP5/4R3/1q1B4/k7 w - - 0 1","s":["d2c3"]},{"f":"8/bk1q4/8/8/1B6/4R3/8/5K2 w - - 0 1","s":["e3e7"]},{"f":"8/2p5/8/1P3P2/1QbKp3/5k2/8/2q5 w - - 0 1","s":["b4c5"]},{"f":"8/8/8/5K1P/6B1/3kq3/5R2/4b3 w - - 0 1","s":["f2f3"]},{"f":"8/8/4K3/2R2P2/4pP1p/6pr/8/3n2k1 w - - 0 1","s":["c5c1"]},{"f":"5k2/4q3/4Pr2/2P5/2K2B2/8/8/8 w - - 0 1","s":["f4d6"]},{"f":"8/kr6/3p4/1P6/q7/2R1p3/1K6/8 w - - 0 1","s":["c3a3"]},{"f":"8/8/8/p7/P1p5/K7/b3R3/kq6 w - - 0 1","s":["e2e1"]},{"f":"8/r7/8/1K2p3/1P3R2/1kq5/4P3/8 w - - 0 1","s":["f4f3"]},{"f":"8/5p2/4p3/3q1kr1/1K5P/5p1P/4P3/2R5 w - - 0 1","s":["c1c5"]},{"f":"7k/7q/5R2/2K1b1B1/4P1P1/8/8/8 w - - 0 1","s":["f6h6"]},{"f":"8/3k4/3q4/8/n6P/2R5/2K5/8 w - - 0 1","s":["c3d3"]},{"f":"7k/7q/4bP2/8/5R2/6K1/8/8 w - - 0 1","s":["f4h4"]},{"f":"3K4/2R4b/6q1/8/3B2k1/8/4P3/8 w - - 0 1","s":["c7g7"]},{"f":"8/5K2/8/8/8/3R4/2PPq3/4k1r1 w - - 0 1","s":["d3e3"]},{"f":"4n3/8/8/K5p1/4qk2/3p4/8/1R6 w - - 0 1","s":["b1b4"]},{"f":"8/8/3K4/3p3R/2P1b3/8/6q1/2B3k1 w - - 0 1","s":["h5g5"]},{"f":"8/1n1k4/4q3/6KB/8/P7/8/8 w - - 0 1","s":["h5g4"]},{"f":"8/8/1p6/1R2p3/2P4P/3q2r1/K2k4/8 w - - 0 1","s":["b5d5"]},{"f":"8/2r5/Pk6/2q5/4Rp2/2Bp1K2/8/8 w - - 0 1","s":["c3d4"]},{"f":"8/1k3n2/2q1B3/8/3K4/8/8/8 w - - 0 1","s":["e6d5"]},{"f":"8/8/K7/7R/4b2P/8/5Pq1/6k1 w - - 0 1","s":["h5g5"]},{"f":"8/8/8/2p4K/1p6/P4R2/4B3/rkq5 w - - 0 1","s":["f3f1"]},{"f":"2r5/5k2/3p1q2/1P2p1R1/4P3/4p3/1K6/8 w - - 0 1","s":["g5f5"]},{"f":"8/5R2/1k1q4/6K1/5P2/1r6/3P4/8 w - - 0 1","s":["f7f6"]},{"f":"8/8/1p6/3R4/k1q5/r3B3/5K2/8 w - - 0 1","s":["d5d4"]},{"f":"5K2/4R3/1qP1p3/p1p5/3rP3/1k6/8/8 w - - 0 1","s":["e7b7"]},{"f":"4R3/2b5/2B2K2/8/1kq5/p4p2/8/8 w - - 0 1","s":["e8e4"]},{"f":"5k2/5Nq1/5n2/4P1B1/1K1P4/8/8/8 w - - 0 1","s":["g5h6"]},{"f":"2B5/2p5/2qpK3/8/k1p5/b7/8/8 w - - 0 1","s":["c8d7"]},{"f":"8/2qk4/K2p4/1R6/3n4/8/8/8 w - - 0 1","s":["b5b7"]}],"skewer":[{"f":"6RK/q7/p1kP4/8/6p1/8/2r5/8 w - - 0 1","s":["g8c8"]},{"f":"8/3p1r2/5q2/1pp5/5k2/1K6/8/6R1 w - - 0 1","s":["g1f1"]},{"f":"8/4Rp2/6p1/8/3P4/p1k4K/8/2q5 w - - 0 1","s":["e7c7"]},{"f":"8/K3p3/8/3q4/1p1k4/8/8/1R6 w - - 0 1","s":["b1d1"]},{"f":"5K2/qk6/4R3/p2b4/P7/8/8/8 w - - 0 1","s":["e6e7"]},{"f":"8/4p3/8/P1q1k3/1p6/3K1P2/6R1/8 w - - 0 1","s":["g2g5"]},{"f":"3k1q2/2p5/R7/K1Pp4/p7/8/8/8 w - - 0 1","s":["a6a8"]},{"f":"8/q1k5/4K3/P7/6R1/8/8/8 w - - 0 1","s":["g4g7"]},{"f":"8/8/2R3P1/1p5K/1q3k1p/3p4/8/5b2 w - - 0 1","s":["c6f6"]},{"f":"8/8/8/p3p3/4P3/3rPK2/5R2/1q1k4 w - - 0 1","s":["f2f1"]},{"f":"4q3/p7/4k3/P7/8/8/5RK1/8 w - - 0 1","s":["f2e2"]},{"f":"8/q1k5/4R3/2r5/P7/8/6K1/8 w - - 0 1","s":["e6e7"]},{"f":"8/1Rp5/8/4b3/k1pp4/4P3/q7/5K2 w - - 0 1","s":["b7a7"]},{"f":"3K4/6R1/2p5/5k2/2p2q1p/3P3b/6P1/8 w - - 0 1","s":["g7f7"]},{"f":"8/6b1/5q1p/8/3k4/1P6/1K1B4/8 w - - 0 1","s":["d2c3"]},{"f":"6q1/6k1/2P5/2R5/8/8/1K6/8 w - - 0 1","s":["c5g5"]},{"f":"8/8/8/1b1K4/3P4/8/7R/1q1k4 w - - 0 1","s":["h2h1"]},{"f":"1K6/3p4/4q1P1/8/4k3/7p/5R2/8 w - - 0 1","s":["f2e2"]},{"f":"2b5/8/8/2B3k1/4p2r/6K1/8/8 w - - 0 1","s":["c5e7"]},{"f":"8/pb6/8/8/8/2k1qp2/R7/1K6 w - - 0 1","s":["a2a3"]},{"f":"4K3/8/5q2/8/5k2/7P/3b4/2R5 w - - 0 1","s":["c1f1"]},{"f":"6r1/8/8/2B3k1/7q/8/4K3/8 w - - 0 1","s":["c5e7"]},{"f":"7R/8/8/6k1/8/3q4/7K/6r1 w - - 0 1","s":["h8g8"]},{"f":"8/6kq/4KR2/8/3b4/8/8/8 w - - 0 1","s":["f6f7"]},{"f":"4b3/3p2q1/2P5/P1K1k3/8/8/8/6B1 w - - 0 1","s":["g1d4"]},{"f":"4kq2/7K/5r2/8/2R5/8/8/8 w - - 0 1","s":["c4c8"]},{"f":"8/3pbR2/3p1P2/7K/5p2/6k1/6q1/8 w - - 0 1","s":["f7g7"]},{"f":"r1k5/q7/P5R1/8/8/8/7K/8 w - - 0 1","s":["g6g8"]},{"f":"8/8/1B3p2/1P4P1/8/2k5/3q1r2/1K6 w - - 0 1","s":["b6a5"]},{"f":"8/8/8/4R3/3p3K/5p2/3r2k1/6q1 w - - 0 1","s":["e5g5"]},{"f":"1qk5/p7/4R3/4p3/4K3/8/8/8 w - - 0 1","s":["e6e8"]},{"f":"8/8/2q1k3/5p1R/5K2/8/8/8 w - - 0 1","s":["h5h6"]},{"f":"1K6/8/2q1k3/8/6R1/5P2/8/8 w - - 0 1","s":["g4g6"]},{"f":"8/8/8/K7/p7/2P1p3/b5R1/1q2k3 w - - 0 1","s":["g2g1"]},{"f":"8/4R3/6K1/4P3/1k6/pq2P3/8/8 w - - 0 1","s":["e7b7"]},{"f":"8/8/2p5/8/6q1/2p1p3/4b1k1/4K2R w - - 0 1","s":["h1g1"]},{"f":"8/8/3p1K2/8/R7/8/2kqP3/8 w - - 0 1","s":["a4a2"]},{"f":"6kq/2R2p2/3PpP2/2K5/5p2/8/8/8 w - - 0 1","s":["c7c8"]},{"f":"8/8/6kq/1K6/5P2/4R3/7b/8 w - - 0 1","s":["e3e6"]},{"f":"5K2/6p1/8/1P6/3qk3/8/6R1/8 w - - 0 1","s":["g2g4"]}],"disc":[{"f":"8/4K3/8/5r1q/4pp2/3p1R2/8/3B3k w - - 0 1","s":["f3f1"]},{"f":"3q1r2/6k1/5R2/8/3B4/5pp1/8/5K2 w - - 0 1","s":["f6d6"]},{"f":"kN2R3/8/q7/2p5/1P2r3/8/5K2/8 w - - 0 1","s":["b8a6"]},{"f":"8/8/1R2B2q/1Kp5/4p3/5k2/3P4/2b5 w - - 0 1","s":["e6g4"]},{"f":"4r3/5p2/6B1/2k5/K3R3/1p6/8/1q6 w - - 0 1","s":["e4e5"]},{"f":"8/8/1p6/p7/2P1k3/4r3/6K1/4N2B w - - 0 1","s":["g2f2"]},{"f":"1k6/8/3P1r2/p2pB3/qp2N3/8/1K6/8 w - - 0 1","s":["d6d7"]},{"f":"1RNk2K1/8/6b1/5q2/8/8/8/8 w - - 0 1","s":["c8d6"]},{"f":"8/1K6/8/8/4p2Q/8/4q1rN/7k w - - 0 1","s":["h2f3"]},{"f":"8/6K1/3B4/4N3/3p4/4P1kb/5q2/8 w - - 0 1","s":["e5d3"]},{"f":"rRBk4/6p1/q4p1p/8/1K6/8/8/8 w - - 0 1","s":["c8a6"]},{"f":"8/k3p3/1R1p4/r7/4P3/1p1qB3/5K2/8 w - - 0 1","s":["b6b3"]},{"f":"2k1B1R1/2p1q3/4p3/8/8/8/3K4/8 w - - 0 1","s":["e8c6"]},{"f":"8/8/8/7P/5R1b/5B2/5q2/3K1k2 w - - 0 1","s":["f3e2"]},{"f":"8/8/4K3/2Q1pp2/8/3p1q1P/5N2/3r2k1 w - - 0 1","s":["f2d1"]},{"f":"8/2k5/5B2/1K2R1b1/8/2q2p2/8/8 w - - 0 1","s":["e5e7"]},{"f":"8/8/4p3/3q1p1r/5Q1p/6P1/7k/4NK2 w - - 0 1","s":["g3g4"]},{"f":"8/1qBR4/2p5/p3r3/2K5/k7/4P3/8 w - - 0 1","s":["c7d6"]},{"f":"5RBk/8/3r4/7q/6p1/6K1/8/8 w - - 0 1","s":["g8f7"]},{"f":"8/1K3B2/4P3/8/3r4/1k6/4q3/5N2 w - - 0 1","s":["e6e7"]},{"f":"4k3/8/3P2P1/r6B/5q2/8/6K1/8 w - - 0 1","s":["g6g7"]},{"f":"6k1/4p1N1/6R1/5b2/3q1p2/8/4K3/8 w - - 0 1","s":["g7f5"]},{"f":"8/3b4/8/2r5/6k1/1K2pN2/4B3/8 w - - 0 1","s":["f3e5"]},{"f":"8/1qr5/kPR5/2K1B3/1pp1p3/8/8/8 w - - 0 1","s":["b6c7"]},{"f":"8/8/4p3/8/1K2p3/2N1bq2/3R1Pk1/8 w - - 0 1","s":["f2e3"]},{"f":"7b/5q2/3K4/5N1k/8/8/8/5R2 w - - 0 1","s":["f5g3"]},{"f":"8/8/1K6/p7/3PR3/p4r2/4P3/1k2q3 w - - 0 1","s":["e2f3"]},{"f":"8/2p1pr2/8/8/8/3k1B1R/1K4b1/8 w - - 0 1","s":["f3g2"]},{"f":"2K4k/6N1/5B2/6b1/7q/8/8/8 w - - 0 1","s":["g7f5"]},{"f":"6K1/3q4/4R3/8/2k3B1/pp6/8/8 w - - 0 1","s":["e6e4"]},{"f":"1q1k4/b1R2p2/1B6/8/p5K1/8/8/8 w - - 0 1","s":["c7b7"]},{"f":"8/8/3P4/4kp2/3p3K/5q2/5B2/r4R2 w - - 0 1","s":["f2d4"]},{"f":"8/7p/2p2k2/8/4RNq1/4p3/8/7K w - - 0 1","s":["f4d5"]},{"f":"3B1Q2/3p4/5Pq1/1K6/3p3k/8/3b4/8 w - - 0 1","s":["f6f7"]},{"f":"8/8/8/2qP4/8/4p3/1K2RBk1/7r w - - 0 1","s":["f2e3"]}]};
/* ================= общее ================= */
const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const L2 = x => Array.isArray(x) ? (LANG === 'kk' ? (x[1] != null ? x[1] : x[0]) : x[0]) : x;
const md = s => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/\n/g, '<br>');
const R = {i: n => Math.floor(Math.random() * n), pick: a => a[Math.floor(Math.random() * a.length)],
  shuffle: a => { a = a.slice(); for(let i = a.length - 1; i > 0; i--){ const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }};

const TX = {
  ru: {title:'Шахматы', hTitle:'Шахматная школа', hSub:'Учимся играть в шахматы с нуля: 10 ступеней с уроками, задачи по темам и игра с компьютером.',
    mSchool:'🎓 Школа', mPz:'🧩 Задачи', mPlay:'🤖 Игра', progTxt:'Пройдено уроков: {0} из {1}', level:'Ступень {0}', lessonsN:'уроков: {0}',
    back:'← Назад', start:'Начать упражнения', task:'Задание {0} из {1}', check:'Проверить', next:'Дальше', hint:'Подсказка', skip:'Пропустить', retry:'Начать заново',
    okMsg:['Верно!','Отлично!','Молодец!','Точно!','Здорово!'], wrong:'Не так. Попробуй ещё раз.', solShown:'Посмотри правильный ответ и запомни его.',
    passed:'Урок пройден!', notPassed:'Пока не получилось', need:'Чтобы открыть следующий урок, нужна хотя бы одна звезда.', again:'Ещё раз', toList:'К урокам', nextLesson:'Следующий урок',
    levelDone:'Ступень {0} пройдена! 🎉', courseDone:'Ты прошёл всю шахматную школу! 🎓', optUnlock:'Открыть все уроки (для учителя)', optSound:'Звук',
    wMove:'Ход белых', bMove:'Ход чёрных', thinking:'Компьютер думает…', addName:'Имя ученика:', errsTxt:'ошибок: {0}',
    pkSq:'Нажми на поле {0}', whatSq:'Как называется отмеченное поле?', whatLine:'Что отмечено на доске?', vert:'Вертикаль', horiz:'Горизонталь', diagL:'Диагональ',
    pkFile:'Нажми на любое поле вертикали «{0}»', pkRank:'Нажми на любое поле {0}-й горизонтали', whatPiece:'Как называется эта фигура?',
    reach:'Отметь все поля, куда может пойти {0}. Потом нажми «Проверить».', reachMiss:'Не все поля: пропущено {0}.', reachExtra:'Есть лишние поля: {0}.',
    starsP:'Собери все звёздочки. {0} ходит по своим правилам.', starsCnt:'Ходов: {0}', starsBest:'Можно было быстрее — за {0}.', starsPerfect:'Идеально — самым коротким путём!',
    capP:'Съешь чёрную фигуру.', capNot:'Это не взятие. Найди фигуру, которую можно съесть.', bestCapP:'Съешь самую ценную чёрную фигуру.', bestCapNo:'Можно съесть фигуру подороже.',
    safeCapP:'Съешь фигуру так, чтобы твою фигуру не съели в ответ.', safeCapNo:'Эта фигура защищена — твою фигуру съедят в ответ.',
    promoP:'Проведи пешку в ферзи!', promoNo:'Лучше всего превратить пешку в ферзя — это самая сильная фигура.', epP:'Чёрная пешка только что пошла на два поля. Возьми её на проходе!', epNo:'Нужно взять пешку на проходе: своей пешкой по диагонали на поле, которое она «перепрыгнула».',
    checkP:'Объяви шах чёрному королю.', checkNo:'Этот ход не нападает на короля.', escP:'Твоему королю шах! Защитись.', escCapP:'Шах! Защитись так, чтобы побить фигуру, которая объявила шах.',
    escNo:'Король всё ещё под шахом! Так ходить нельзя.', escCapNo:'Защита есть, но в этом задании нужно побить атакующую фигуру.',
    mateQ:'Ход чёрных. Что на доске?', mqMate:'Мат', mqCheck:'Шах, но не мат', mqStale:'Пат (ничья)', mqNone:'Ни шаха, ни мата',
    noStaleP:'Сделай ход ферзём или королём, но не допусти пата!', staleNo:'Это пат — чёрным некуда ходить, и партия закончилась вничью!', hangNo:'Ферзь остался без защиты — его съедят.',
    castleQ:'Можно ли сейчас сделать короткую рокировку (король на g1)?', yes:'Да', no:'Нет', castleP:'Сделай рокировку.', castleNo:'Рокировка — это ход королём на два поля к ладье.',
    cwhy:{ok:'Все условия выполнены — рокировка возможна.', moved:'Нельзя: король уже ходил.', check:'Нельзя: король под шахом.', thru:'Нельзя: поле f1, через которое проходит король, под ударом.', into:'Нельзя: на поле g1 король встанет под шах.', block:'Нельзя: между королём и ладьёй стоит фигура.'},
    kingMoved:'Белый король уже делал ход в этой партии.',
    m1P:'Мат в 1 ход. Найди его!', m2P:'Мат в 2 хода. Найди первый ход!', m2Next:'Чёрные ответили. Теперь поставь мат!', mateNo:'Это не мат.', m2No:'После этого хода мата в 2 хода уже нет.',
    winP:'Найди ход, который выигрывает материал.', winNext:'Продолжай — забери материал!', winNo:'Этот ход ничего не выигрывает.', winLost:'Так выигрыш упускается.',
    listNo:'Есть ход лучше. Вспомни правила урока.', mateplayP:'Поставь мат не больше чем за {0} ходов.', mpLeft:'Осталось ходов: {0}', mpStale:'Пат! Это ничья. Попробуй ещё раз.', mpLimit:'Ходы закончились. Попробуй ещё раз.', mpLost:'Фигура потеряна — так мат не поставить. Ещё раз!', mpDone:'Мат! 🎉',
    sqQ:'{0}. Догонит ли чёрный король пешку?', sqYes:'Да, догонит', sqNo:'Нет, пешка станет ферзём', sqIn:'Король внутри квадрата — догоняет.', sqOut:'Король вне квадрата — не успевает.',
    kpkP:'Найди ход, который сохраняет выигрыш.', kpkNo:'После этого хода чёрные делают ничью.', kpkPlayP:'Проведи пешку в ферзи (чёрный король будет мешать).', kpkDraw:'Теперь чёрные удерживают ничью. Начнём заново.', kpkDone:'Пешка стала ферзём! 🎉',
    pzThemes:'Выбери тему', pzSolved:'решено: {0}', pzTask:'Задача {0} из {1}', pzRes:'Решено {0} из {1}',
    th:{m1:'Мат в 1 ход', m2:'Мат в 2 хода', fork:'Вилка', pin:'Связка', skewer:'Сквозной удар', disc:'Вскрытый шах', mix:'Всё вперемешку', kpk:'Пешечный эндшпиль'},
    thd:{m1:'Ферзь, ладья, лёгкие фигуры', m2:'Для сильных', fork:'Конь, ферзь, пешка', pin:'Фигура не может уйти', skewer:'Атака сквозь фигуру', disc:'Открой линию', mix:'Любые темы', kpk:'Король и пешка'},
    lvlNames:['Новичок','Ученик','Любитель','Опытный','Сильный','Мастер'], gLevel:'Уровень компьютера', gColor:'Цвет фигур', cW:'Белые', cB:'Чёрные', cR:'Случайно',
    gStart:'Начать партию', gResume:'Продолжить партию', gNew:'Новая партия', gUndo:'Ход назад', gHint:'Подсказка', gFlip:'Перевернуть', gResign:'Сдаться', gResignSure:'Точно сдаться?',
    gStats:'Побед: {0} · ничьих: {1} · поражений: {2}', gYour:'Твой ход', gWin:'Мат! Ты победил 🎉', gLoss:'Мат. Победил компьютер.', gStale:'Пат — ничья.', gRep:'Ничья: позиция повторилась три раза.', gMat:'Ничья: не хватает фигур для мата.', gFifty:'Ничья: 50 ходов без взятий и ходов пешками.', gResigned:'Ты сдался. Компьютер победил.',
    gCheck:'Шах!', gTitle:'Игра с компьютером', gMoves:'Ходы', resW:'победа', resD:'ничья', resL:'поражение',
    lblL:'Шахматы, ступень {0}: {1} — {2}%{3}', lblPz:'Шахматы, задачи «{0}»: {1} из {2}', lblG:'Шахматы, партия с компьютером (уровень {0}): {1}', choose:'Выбери фигуру', locked:'🔒'},
  kk: {title:'Шахмат', hTitle:'Шахмат мектебі', hSub:'Шахмат ойнауды нөлден үйренеміз: сабақтары бар 10 саты, тақырыптық есептер және компьютермен ойын.',
    mSchool:'🎓 Мектеп', mPz:'🧩 Есептер', mPlay:'🤖 Ойын', progTxt:'Өтілген сабақ: {0} / {1}', level:'{0}-саты', lessonsN:'сабақ: {0}',
    back:'← Артқа', start:'Жаттығуды бастау', task:'Тапсырма {0} / {1}', check:'Тексеру', next:'Әрі қарай', hint:'Кеңес', skip:'Өткізу', retry:'Қайта бастау',
    okMsg:['Дұрыс!','Керемет!','Жарайсың!','Дәл таптың!','Тамаша!'], wrong:'Олай емес. Тағы байқап көр.', solShown:'Дұрыс жауабын қара да, есіңе сақта.',
    passed:'Сабақ өтілді!', notPassed:'Әзірге шықпады', need:'Келесі сабақты ашу үшін кемінде бір жұлдыз керек.', again:'Тағы бір рет', toList:'Сабақтарға', nextLesson:'Келесі сабақ',
    levelDone:'{0}-саты өтілді! 🎉', courseDone:'Сен бүкіл шахмат мектебін бітірдің! 🎓', optUnlock:'Барлық сабақты ашу (мұғалімге)', optSound:'Дыбыс',
    wMove:'Ақтардың жүрісі', bMove:'Қаралардың жүрісі', thinking:'Компьютер ойланып жатыр…', addName:'Оқушының аты:', errsTxt:'қате: {0}',
    pkSq:'{0} торын бас', whatSq:'Белгіленген тор қалай аталады?', whatLine:'Тақтада не белгіленген?', vert:'Тік сызық (вертикаль)', horiz:'Көлденең сызық (горизонталь)', diagL:'Диагональ',
    pkFile:'«{0}» тік сызығының кез келген торын бас', pkRank:'{0}-көлденең сызықтың кез келген торын бас', whatPiece:'Бұл фигура қалай аталады?',
    reach:'{0} бара алатын барлық торды белгіле. Сосын «Тексеру» батырмасын бас.', reachMiss:'Барлығы емес: {0} тор қалып қойды.', reachExtra:'Артық торлар бар: {0}.',
    starsP:'Барлық жұлдызшаны жина. {0} өз ережесімен жүреді.', starsCnt:'Жүріс: {0}', starsBest:'Жылдамырақ болар еді — {0} жүрісте.', starsPerfect:'Мінсіз — ең қысқа жолмен!',
    capP:'Қара фигураны ал.', capNot:'Бұл алу емес. Алуға болатын фигураны тап.', bestCapP:'Ең құнды қара фигураны ал.', bestCapNo:'Бұдан құнды фигураны алуға болады.',
    safeCapP:'Фигураны жауап ретінде өз фигураң алынбайтындай етіп ал.', safeCapNo:'Бұл фигура қорғалған — жауап ретінде сенің фигураңды алады.',
    promoP:'Пешканы уәзірге айналдыр!', promoNo:'Пешканы уәзірге айналдырған дұрыс — ол ең күшті фигура.', epP:'Қара пешка жаңа ғана екі торға жүрді. Оны өтіп бара жатқанда ал!', epNo:'Пешканы өтіп бара жатқанда алу керек: өз пешкаңмен диагональ бойынша ол «секіріп өткен» торға жүр.',
    checkP:'Қара патшаға шах жарияла.', checkNo:'Бұл жүріс патшаға шабуыл жасамайды.', escP:'Патшаңа шах! Қорған.', escCapP:'Шах! Шах берген фигураны алып қорған.',
    escNo:'Патша әлі шахта тұр! Олай жүруге болмайды.', escCapNo:'Қорғаныс бар, бірақ бұл тапсырмада шабуыл жасаған фигураны алу керек.',
    mateQ:'Қаралардың жүрісі. Тақтада не?', mqMate:'Мат', mqCheck:'Шах, бірақ мат емес', mqStale:'Пат (тең ойын)', mqNone:'Шах та, мат та жоқ',
    noStaleP:'Уәзірмен не патшамен жүр, бірақ пат болдырма!', staleNo:'Бұл пат — қараларға жүретін жер жоқ, ойын тең аяқталды!', hangNo:'Уәзір қорғаусыз қалды — оны алып қояды.',
    castleQ:'Қазір қысқа рокировка (патша g1-ге) жасауға бола ма?', yes:'Иә', no:'Жоқ', castleP:'Рокировка жаса.', castleNo:'Рокировка — патшаның турaға қарай екі торға жүрісі.',
    cwhy:{ok:'Барлық шарт орындалған — рокировка жасауға болады.', moved:'Болмайды: патша бұрын жүрген.', check:'Болмайды: патша шахта тұр.', thru:'Болмайды: патша өтетін f1 торы шабуылда.', into:'Болмайды: g1 торында патша шахқа түседі.', block:'Болмайды: патша мен тураның арасында фигура тұр.'},
    kingMoved:'Ақ патша бұл ойында бұрын жүрген.',
    m1P:'1 жүрісте мат. Оны тап!', m2P:'2 жүрісте мат. Бірінші жүрісті тап!', m2Next:'Қаралар жауап берді. Енді мат қой!', mateNo:'Бұл мат емес.', m2No:'Бұл жүрістен кейін 2 жүрісте мат жоқ.',
    winP:'Материал ұтатын жүрісті тап.', winNext:'Жалғастыр — материалды ал!', winNo:'Бұл жүріс ештеңе ұтпайды.', winLost:'Осылай ұтыс қолдан кетеді.',
    listNo:'Бұдан жақсы жүріс бар. Сабақ ережесін еске түсір.', mateplayP:'{0} жүрістен аспай мат қой.', mpLeft:'Қалған жүріс: {0}', mpStale:'Пат! Бұл тең ойын. Тағы байқап көр.', mpLimit:'Жүрістер бітті. Тағы байқап көр.', mpLost:'Фигура жоғалды — енді мат қою мүмкін емес. Тағы бір рет!', mpDone:'Мат! 🎉',
    sqQ:'{0}. Қара патша пешканы қуып жете ме?', sqYes:'Иә, қуып жетеді', sqNo:'Жоқ, пешка уәзір болады', sqIn:'Патша шаршының ішінде — қуып жетеді.', sqOut:'Патша шаршыдан тыс — үлгермейді.',
    kpkP:'Ұтысты сақтайтын жүрісті тап.', kpkNo:'Бұл жүрістен кейін қаралар тең ойын жасайды.', kpkPlayP:'Пешканы уәзірге жеткіз (қара патша кедергі жасайды).', kpkDraw:'Енді қаралар тең ойынды ұстап тұр. Қайта бастайық.', kpkDone:'Пешка уәзір болды! 🎉',
    pzThemes:'Тақырыпты таңда', pzSolved:'шешілді: {0}', pzTask:'Есеп {0} / {1}', pzRes:'{1} есептің {0}-і шешілді',
    th:{m1:'1 жүрісте мат', m2:'2 жүрісте мат', fork:'Шанышқы (айыр)', pin:'Байлау', skewer:'Өтпелі соққы', disc:'Ашық шах', mix:'Аралас', kpk:'Пешкалы эндшпиль'},
    thd:{m1:'Уәзір, тура, жеңіл фигуралар', m2:'Мықтыларға', fork:'Ат, уәзір, пешка', pin:'Фигура кете алмайды', skewer:'Фигура арқылы шабуыл', disc:'Сызықты аш', mix:'Кез келген тақырып', kpk:'Патша мен пешка'},
    lvlNames:['Бастаушы','Оқушы','Әуесқой','Тәжірибелі','Мықты','Шебер'], gLevel:'Компьютер деңгейі', gColor:'Фигура түсі', cW:'Ақтар', cB:'Қаралар', cR:'Кездейсоқ',
    gStart:'Ойынды бастау', gResume:'Ойынды жалғастыру', gNew:'Жаңа ойын', gUndo:'Жүрісті қайтару', gHint:'Кеңес', gFlip:'Тақтаны аудару', gResign:'Жеңілгенді мойындау', gResignSure:'Шынымен бе?',
    gStats:'Жеңіс: {0} · тең: {1} · жеңіліс: {2}', gYour:'Сенің жүрісің', gWin:'Мат! Сен жеңдің 🎉', gLoss:'Мат. Компьютер жеңді.', gStale:'Пат — тең ойын.', gRep:'Тең ойын: позиция үш рет қайталанды.', gMat:'Тең ойын: мат қоюға фигура жетпейді.', gFifty:'Тең ойын: 50 жүріс бойы алу да, пешка жүрісі де болмады.', gResigned:'Сен жеңілгенді мойындадың. Компьютер жеңді.',
    gCheck:'Шах!', gTitle:'Компьютермен ойын', gMoves:'Жүрістер', resW:'жеңіс', resD:'тең', resL:'жеңіліс',
    lblL:'Шахмат, {0}-саты: {1} — {2}%{3}', lblPz:'Шахмат, «{0}» есептері: {2} ішінен {1}', lblG:'Шахмат, компьютермен ойын ({0}-деңгей): {1}', choose:'Фигураны таңда', locked:'🔒'}
};
const t = (k, ...a) => { let s = TX[LANG][k]; if(s == null) s = TX.ru[k]; if(s == null) return k; if(typeof s === 'string') a.forEach((v, i) => { s = s.split('{' + i + '}').join(v); }); return s; };
const PNAME = {K:['Король','Патша'], Q:['Ферзь','Уәзір'], R:['Ладья','Тура'], B:['Слон','Піл'], N:['Конь','Ат'], P:['Пешка','Пешка']};
const pname = (pc, lower) => { const n = L2(PNAME[pc.toUpperCase()]); return lower && LANG === 'ru' ? n.toLowerCase() : n; };

/* ================= профили и данные ================= */
const store = {get(k, d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } }, set(k, v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }};
let profiles = store.get('mmt.profiles', null);
if(!profiles || !profiles.length){ const id = 'p' + Date.now(); profiles = [{id, name: LANG === 'kk' ? 'Оқушы' : 'Ученик'}]; store.set('mmt.profiles', profiles); store.set('mmt.cur', id); }
let curId = store.get('mmt.cur', profiles[0].id); if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let D;
function loadData(){
  D = Object.assign({done: {}, history: [], opts: {}, pz: {}, game: null, glv: 1, gcol: 'w', gst: {}}, store.get('ch.data.' + curId, {}));
  if(!D.done || Array.isArray(D.done)) D.done = {};
  D.opts = Object.assign({sound: true, unlock: false}, D.opts || {});
  D.pz = D.pz || {}; D.gst = D.gst || {};
}
function saveD(){ store.set('ch.data.' + curId, D); }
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

/* ================= звук ================= */
let AC = null;
function beep(kind){
  if(!D.opts.sound) return;
  try{
    AC = AC || new (window.AudioContext || window.webkitAudioContext)();
    const notes = {move: [[520, .07]], cap: [[330, .1]], ok: [[660, .09], [880, .14]], bad: [[220, .18]], win: [[523, .1], [659, .1], [784, .1], [1046, .25]]}[kind] || [[500, .08]];
    let at = AC.currentTime;
    for(const [f, d] of notes){
      const o = AC.createOscillator(), g = AC.createGain();
      o.type = kind === 'bad' ? 'triangle' : 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(.13, at); g.gain.exponentialRampToValueAtTime(.001, at + d + .05);
      o.connect(g); g.connect(AC.destination); o.start(at); o.stop(at + d + .06); at += d;
    }
  }catch(e){}
}

/* ================= фигуры (свои рисунки) ================= */
const PSHAPE = {
  p: '<circle cx="22.5" cy="13" r="5.6"/><path d="M15.5 35c0-7 3-11.5 7-14 4 2.5 7 7 7 14z"/><rect x="11" y="34" width="23" height="6" rx="2.2"/>',
  r: '<path d="M12 9h4.2v3.2h4V9h4.6v3.2h4V9H33v8.5H12z"/><path d="M14.2 17.5h16.6L29.4 34H15.6z"/><rect x="11" y="34" width="23" height="6" rx="2.2"/>',
  b: '<circle cx="22.5" cy="6.2" r="2.5"/><path d="M22.5 8.8c-5.6 4.4-7.6 9-6.1 12.5 1.5 3.1 10.7 3.1 12.2 0 1.5-3.5-.5-8.1-6.1-12.5z"/><path d="M16.5 34c0-6 2.6-9.6 6-11.6 3.4 2 6 5.6 6 11.6z"/><rect x="11" y="34" width="23" height="6" rx="2.2"/><path data-d="1" fill="none" d="M24.7 12.8l-4.2 5"/>',
  n: '<path d="M13.3 34h18.9c0-6.6-1-11.6-3.2-15.6 2.3-2 3.8-5 3-8.3-.8-3-3.6-4.6-6.3-5.2L24.4 2.8l-2.6 3.4C16.9 7.5 12.5 11.9 10.9 17.2c-.8 2.8.3 4.6 2.4 4.6 2.2 0 4.1-1.6 6.2-2.8-.9 5.3-4.4 9-6.2 15z"/><rect x="11" y="34" width="23" height="6" rx="2.2"/><circle data-e="1" cx="23.4" cy="10.6" r="1.5"/>',
  q: '<path d="M11.6 33 9.6 15.2l6.8 9.3L22.5 11l6.1 13.5 6.8-9.3L33.4 33z"/><circle cx="9.6" cy="13.4" r="2.5"/><circle cx="22.5" cy="8.9" r="2.5"/><circle cx="35.4" cy="13.4" r="2.5"/><rect x="11" y="33" width="23" height="7" rx="2.5"/>',
  k: '<path d="M21.3 3.5h2.4v3.1h3.1V9h-3.1v4.8h-2.4V9h-3.1V6.6h3.1z"/><path d="M11.6 33c-1.8-6.4-.2-12.9 4.8-14.4 3-.9 5 .7 6.1 3.1 1.1-2.4 3.1-4 6.1-3.1 5 1.5 6.6 8 4.8 14.4z"/><rect x="11" y="33" width="23" height="7" rx="2.5"/>'
};
const SVGC = {};
function pieceSVG(pc, cls){
  const k = pc + (cls || '');
  if(SVGC[k]) return SVGC[k];
  const w = pc === pc.toUpperCase();
  const det = w ? '#2b2b2b' : '#f3f3f3';
  const body = PSHAPE[pc.toLowerCase()].replace('data-d="1"', 'stroke="' + det + '"').replace('data-e="1"', 'fill="' + det + '" stroke="none"');
  return SVGC[k] = '<svg class="' + (cls || 'pc') + '" viewBox="0 0 45 45"><g fill="' + (w ? '#fdfcf8' : '#2e2e2e') + '" stroke="' + (w ? '#1f1f1f' : '#0b0b0b') + '" stroke-width="1.5" stroke-linejoin="round">' + body + '</g></svg>';
}

/* ================= доска ================= */
function Board(wrap, opt){
  opt = opt || {};
  const B = {pos: null, flip: false, marks: {}, sel: -1, targets: [], moves: null, onMove: null, onPick: null, lock: false};
  wrap.innerHTML = '<div class="board"></div><svg class="arrows" viewBox="0 0 8 8"></svg>';
  const el = wrap.querySelector('.board'), arr = wrap.querySelector('.arrows'), cells = [];
  for(let i = 0; i < 64; i++){ const d = document.createElement('div'); el.appendChild(d); cells.push(d); }
  const sqAt = i => B.flip ? (i >> 3) * 8 + (7 - (i & 7)) : (7 - (i >> 3)) * 8 + (i & 7);
  const xy = s => [B.flip ? 7 - (s & 7) : (s & 7), B.flip ? (s >> 3) : 7 - (s >> 3)];
  function arrowSVG(a, b, col){
    const [x1, y1] = xy(a), [x2, y2] = xy(b), dx = x2 - x1, dy = y2 - y1, len = Math.hypot(dx, dy), ux = dx / len, uy = dy / len;
    const sx = x1 + .5 + ux * .25, sy = y1 + .5 + uy * .25, ex = x2 + .5 - ux * .32, ey = y2 + .5 - uy * .32;
    const hx = ex + ux * .3, hy = ey + uy * .3, px = -uy * .22, py = ux * .22;
    const c = col || 'rgba(30,140,80,.85)';
    return '<line x1="' + sx + '" y1="' + sy + '" x2="' + ex + '" y2="' + ey + '" stroke="' + c + '" stroke-width=".17" stroke-linecap="round"/><polygon points="' + hx + ',' + hy + ' ' + (ex + px) + ',' + (ey + py) + ' ' + (ex - px) + ',' + (ey - py) + '" fill="' + c + '"/>';
  }
  B.render = () => {
    const m = B.marks, p = B.pos;
    for(let i = 0; i < 64; i++){
      const s = sqAt(i), d = cells[i]; d.dataset.sq = s;
      let cls = 'sq ' + (((s >> 3) + (s & 7)) % 2 ? 'l' : 'd');
      if(m.last && m.last.includes(s)) cls += ' last';
      if(B.sel === s) cls += ' sel';
      if(m.hl && m.hl.includes(s)) cls += ' hl';
      if(m.pk && m.pk.includes(s)) cls += ' pk';
      if(m.good && m.good.includes(s)) cls += ' good';
      if(m.bad && m.bad.includes(s)) cls += ' bad';
      if(m.chk === s) cls += ' chk';
      d.className = cls;
      let h = p && p.b[s] ? pieceSVG(p.b[s]) : '';
      if(m.stars && m.stars.includes(s)) h += '<span class="star">⭐</span>';
      if(B.targets.some(x => x.to === s)) h += p && p.b[s] ? '<i class="ring"></i>' : '<i class="dot"></i>';
      if(opt.coords !== false && !m.noCoords){ if((i >> 3) === 7) h += '<span class="cf">' + CH.FILES[s & 7] + '</span>'; if((i & 7) === 0) h += '<span class="cr">' + ((s >> 3) + 1) + '</span>'; }
      d.innerHTML = h;
    }
    arr.innerHTML = (m.arrows || []).map(a => arrowSVG(a[0], a[1], a[2])).join('');
  };
  B.set = (pos, marks) => { B.pos = pos; if(marks) B.marks = marks; B.sel = -1; B.targets = []; B.render(); };
  B.mark = marks => { B.marks = Object.assign({}, B.marks, marks); B.render(); };
  const sqFromEvent = e => { const c = document.elementFromPoint(e.clientX, e.clientY); const d = c && c.closest && c.closest('.sq'); return d && el.contains(d) ? +d.dataset.sq : -1; };
  let drag = null;
  function select(s){ B.sel = s; B.targets = B.moves().filter(m => m.from === s); B.render(); }
  function clearSel(){ B.sel = -1; B.targets = []; B.render(); }
  function promoPick(cands){
    const box = document.createElement('div'); box.className = 'promo';
    const w = cands[0].promo === cands[0].promo.toUpperCase();
    box.innerHTML = '<div>' + ['q', 'r', 'b', 'n'].map(x => { const pc = w ? x.toUpperCase() : x; return '<button data-pp="' + pc + '" title="' + esc(pname(pc)) + '">' + pieceSVG(pc, 'pp') + '</button>'; }).join('') + '</div>';
    wrap.appendChild(box);
    box.onclick = e => { const b = e.target.closest('[data-pp]'); box.remove(); if(!b){ clearSel(); return; } const m = cands.find(c => c.promo === b.dataset.pp); clearSel(); if(m && B.onMove) B.onMove(m); };
  }
  function tryMove(to){
    const c = B.targets.filter(m => m.to === to);
    if(!c.length) return false;
    if(c.length > 1 && c[0].promo){ promoPick(c); return true; }
    const m = c[0]; clearSel(); if(B.onMove) B.onMove(m); return true;
  }
  el.addEventListener('pointerdown', e => {
    if(B.lock) return;
    const s = sqFromEvent(e); if(s < 0) return;
    e.preventDefault();
    if(B.onPick && !B.moves){ B.onPick(s); return; }
    if(!B.moves) return;
    if(B.sel >= 0 && B.sel !== s && tryMove(s)) return;
    if(B.moves().some(m => m.from === s)){
      select(s);
      drag = {s, x: e.clientX, y: e.clientY, g: null, moved: false};
      try{ el.setPointerCapture(e.pointerId); }catch(_){}
    } else clearSel();
  });
  el.addEventListener('pointermove', e => {
    if(!drag) return;
    if(!drag.moved && Math.hypot(e.clientX - drag.x, e.clientY - drag.y) < 6) return;
    if(!drag.g){
      drag.moved = true;
      const w = el.getBoundingClientRect().width / 8;
      drag.g = document.createElement('div'); drag.g.className = 'ghost'; drag.g.style.width = drag.g.style.height = (w * 1.05) + 'px';
      drag.g.innerHTML = pieceSVG(B.pos.b[drag.s]).replace('class="pc"', 'style="width:100%;height:100%"');
      document.body.appendChild(drag.g);
      const cell = cells.find(c => +c.dataset.sq === drag.s); const sv = cell && cell.querySelector('svg.pc'); if(sv) sv.style.opacity = '.25';
    }
    drag.g.style.left = e.clientX + 'px'; drag.g.style.top = e.clientY + 'px';
  });
  const endDrag = e => {
    if(!drag) return;
    const d = drag; drag = null;
    if(d.g){ d.g.remove(); const to = sqFromEvent(e); if(to >= 0 && to !== d.s && tryMove(to)) return; B.render(); }
  };
  el.addEventListener('pointerup', endDrag);
  el.addEventListener('pointercancel', () => { if(drag && drag.g) drag.g.remove(); drag = null; B.render(); });
  B.clearSel = clearSel;
  return B;
}
// маленькая доска-картинка для теории
function miniBoard(fen, marks){
  const p = CH.parse(fen.includes(' ') ? fen : fen + ' w - - 0 1');
  let h = '<div class="board mini">';
  for(let i = 0; i < 64; i++){
    const s = (7 - (i >> 3)) * 8 + (i & 7);
    let cls = 'sq ' + (((s >> 3) + (s & 7)) % 2 ? 'l' : 'd');
    const m = marks || {};
    if(m.hl && m.hl.includes(s)) cls += ' hl';
    if(m.good && m.good.includes(s)) cls += ' good';
    if(m.bad && m.bad.includes(s)) cls += ' bad';
    if(m.chk === s) cls += ' chk';
    h += '<div class="' + cls + '">' + (p.b[s] ? pieceSVG(p.b[s]) : '') + (m.dots && m.dots.includes(s) ? '<i class="dot"></i>' : '') + (m.stars && m.stars.includes(s) ? '<span class="star">⭐</span>' : '') +
      ((i >> 3) === 7 ? '<span class="cf">' + CH.FILES[s & 7] + '</span>' : '') + ((i & 7) === 0 ? '<span class="cr">' + ((s >> 3) + 1) + '</span>' : '') + '</div>';
  }
  h += '</div>';
  if(marks && marks.arrows){
    const ar = marks.arrows.map(([a, b]) => { const x1 = (a & 7) + .5, y1 = 7 - (a >> 3) + .5, x2 = (b & 7) + .5, y2 = 7 - (b >> 3) + .5, len = Math.hypot(x2 - x1, y2 - y1), ux = (x2 - x1) / len, uy = (y2 - y1) / len;
      const ex = x2 - ux * .32, ey = y2 - uy * .32, px = -uy * .22, py = ux * .22;
      return '<line x1="' + (x1 + ux * .25) + '" y1="' + (y1 + uy * .25) + '" x2="' + ex + '" y2="' + ey + '" stroke="rgba(30,140,80,.85)" stroke-width=".17" stroke-linecap="round"/><polygon points="' + (ex + ux * .3) + ',' + (ey + uy * .3) + ' ' + (ex + px) + ',' + (ey + py) + ' ' + (ex - px) + ',' + (ey - py) + '" fill="rgba(30,140,80,.85)"/>'; }).join('');
    h = '<div style="position:relative">' + h + '<svg class="arrows" viewBox="0 0 8 8">' + ar + '</svg></div>';
  }
  return h;
}

/* ================= эндшпиль «король и пешка» (таблица) ================= */
let KPKBITS = null;
function kpkWin(p){
  if(!KPKBITS){ const s = atob(KPK_B64); KPKBITS = new Uint8Array(s.length); for(let i = 0; i < s.length; i++) KPKBITS[i] = s.charCodeAt(i); }
  let wk = p.b.indexOf('K'), bk = p.b.indexOf('k'), ps = p.b.indexOf('P');
  if(ps < 0 || wk < 0 || bk < 0) return false;
  if((ps & 7) > 3){ wk ^= 7; bk ^= 7; ps ^= 7; }
  const i = (((p.turn === 'w' ? 0 : 1) * 64 + wk) * 64 + bk) * 24 + ((ps >> 3) - 1) * 4 + (ps & 7);
  return !!(KPKBITS[i >> 3] & (1 << (i & 7)));
}

/* ================= генераторы заданий ================= */
const emptyPos = turn => ({b: new Array(64).fill(''), turn: turn || 'w', castle: '', ep: -1, half: 0, full: 1});
const freeSq = (p, f) => { for(let k = 0; k < 300; k++){ const s = R.i(64); if(!p.b[s] && (!f || f(s))) return s; } return -1; };
const SQ = CH.sqName, IX = CH.sqIdx;
const uniq = a => [...new Set(a)];
const matEval = p => { let s = 0; for(const c of p.b) if(c){ const v = {p: 100, n: 300, b: 310, r: 500, q: 900, k: 0}[c.toLowerCase()]; s += CH.isW(c) ? v : -v; } return p.turn === 'w' ? s : -s; };
const matW = p => { let s = 0; for(const c of p.b) if(c){ const v = {p: 100, n: 300, b: 310, r: 500, q: 900, k: 0}[c.toLowerCase()]; s += CH.isW(c) ? v : -v; } return s; };
// случайная позиция с королями: white/black — строки фигур, opt.bkMid — чёрный король ближе к центру
function randKings(white, black, opt){
  opt = opt || {};
  for(let tries = 0; tries < 500; tries++){
    const p = emptyPos(opt.turn || 'w');
    const okSq = (pc, s) => { const r = s >> 3; if(pc === 'P') return r >= (opt.pMin || 1) && r <= (opt.pMax || 5); if(pc === 'p') return r >= 2 && r <= 6; return true; };
    let ok = true;
    for(const pc of 'K' + white + 'k' + black){
      const s = freeSq(p, s => okSq(pc, s) && (!(pc === 'k' && opt.bkMid) || (Math.min(s & 7, 7 - (s & 7)) >= 2 && Math.min(s >> 3, 7 - (s >> 3)) >= 2)));
      if(s < 0){ ok = false; break; } p.b[s] = pc;
    }
    if(!ok) continue;
    if(CH.cheb(p.b.indexOf('K'), p.b.indexOf('k')) < 2) continue;
    if(CH.inCheck(p, p.turn === 'w' ? 'b' : 'w')) continue;
    if(!opt.allowCheck && CH.inCheck(p, p.turn)) continue;
    if(opt.test && !opt.test(p)) continue;
    return p;
  }
  return null;
}
const G = {
  coord(){ const s = R.i(64); return {type: 'pick', fen: '8/8/8/8/8/8/8/8 w - - 0 1', prompt: t('pkSq', SQ(s)), ans: [s], auto: true}; },
  nameSq(){
    const s = R.i(64), o = uniq([s, R.i(64), R.i(64), R.i(64), R.i(64), R.i(64)]).slice(0, 4);
    while(o.length < 4){ const x = R.i(64); if(!o.includes(x)) o.push(x); }
    const opts = R.shuffle(o);
    return {type: 'quiz', fen: '8/8/8/8/8/8/8/8 w - - 0 1', marks: {hl: [s]}, prompt: t('whatSq'), opts: opts.map(SQ), ans: opts.indexOf(s), auto: true};
  },
  line(){
    const kind = R.i(3); let sqs = [];
    if(kind === 0){ const f = R.i(8); for(let r = 0; r < 8; r++) sqs.push(r * 8 + f); }
    else if(kind === 1){ const r = R.i(8); for(let f = 0; f < 8; f++) sqs.push(r * 8 + f); }
    else { for(;;){ let s = R.i(64); const dr = R.pick([1, -1]); while(CH.step(s, -1, -dr) >= 0) s = CH.step(s, -1, -dr); sqs = [s]; while(CH.step(s, 1, dr) >= 0){ s = CH.step(s, 1, dr); sqs.push(s); } if(sqs.length >= 4) break; } }
    return {type: 'quiz', fen: '8/8/8/8/8/8/8/8 w - - 0 1', marks: {hl: sqs}, prompt: t('whatLine'), opts: [t('vert'), t('horiz'), t('diagL')], ans: kind, auto: true};
  },
  linePick(){
    if(R.i(2)){ const f = R.i(8), a = []; for(let r = 0; r < 8; r++) a.push(r * 8 + f); return {type: 'pick', fen: '8/8/8/8/8/8/8/8 w - - 0 1', prompt: t('pkFile', CH.FILES[f]), ans: a, any: true, auto: true}; }
    const r = R.i(8), a = []; for(let f = 0; f < 8; f++) a.push(r * 8 + f); return {type: 'pick', fen: '8/8/8/8/8/8/8/8 w - - 0 1', prompt: t('pkRank', r + 1), ans: a, any: true, auto: true};
  },
  pieceName(){
    const pc = R.pick(['K', 'Q', 'R', 'B', 'N', 'P', 'k', 'q', 'r', 'b', 'n', 'p']);
    const p = emptyPos(); p.b[IX(R.pick(['d4', 'e4', 'd5', 'e5']))] = pc;
    const all = ['K', 'Q', 'R', 'B', 'N', 'P'], o = R.shuffle([pc.toUpperCase()].concat(R.shuffle(all.filter(x => x !== pc.toUpperCase())).slice(0, 3)));
    return {type: 'quiz', fen: CH.fen(p), prompt: t('whatPiece'), opts: o.map(x => pname(x)), ans: o.indexOf(pc.toUpperCase()), auto: true};
  },
  startPick(){
    const it = R.pick(START_PICKS);
    return {type: 'pick', fen: CH.START, prompt: L2(it.q), ans: it.s.map(IX), any: true, auto: true};
  },
  reach(pc, extra){
    for(let k = 0; k < 400; k++){
      const p = emptyPos();
      const s = freeSq(p, x => pc !== 'P' || ((x >> 3) >= 1 && (x >> 3) <= 5)); p.b[s] = pc;
      for(let j = 0; j < (extra ? 1 + R.i(3) : 0); j++){ const o = freeSq(p, x => (x >> 3) >= 1 && (x >> 3) <= 6 && CH.cheb(x, s) <= 3); if(o >= 0) p.b[o] = 'P'; }
      for(let j = 0; j < (extra ? R.i(3) : 0); j++){ const o = freeSq(p, x => CH.cheb(x, s) <= 3); if(o >= 0) p.b[o] = R.pick(['p', 'n', 'b', 'r']); }
      if(pc === 'P' && extra && R.i(2)){ const c = CH.step(s, R.pick([-1, 1]), 1); if(c >= 0 && !p.b[c]) p.b[c] = R.pick(['n', 'b', 'r']); }
      const ans = uniq(CH.pseudo(p, s).map(m => m.to));
      if(ans.length < 2) continue;
      return {type: 'pick', multi: true, fen: CH.fen(p), marks: {hl: [s]}, prompt: t('reach', pname(pc, true)), ans};
    }
  },
  stars(pc, n, obst){
    for(let k = 0; k < 400; k++){
      const p = emptyPos();
      const s = freeSq(p); p.b[s] = pc;
      for(let j = 0; j < (obst || 0); j++){ const o = freeSq(p, x => (x >> 3) >= 1 && (x >> 3) <= 6); if(o >= 0) p.b[o] = 'P'; }
      const dist = bfs(p, s);
      const cand = [...Array(64).keys()].filter(x => x !== s && !p.b[x] && dist[x] > 0 && dist[x] <= 4);
      if(cand.length < n) continue;
      const stars = R.shuffle(cand).slice(0, n);
      const opt = starsOpt(p, s, stars);
      if(opt > n * 3) continue;
      return {type: 'stars', fen: CH.fen(p), hero: s, stars, opt, prompt: t('starsP', pname(pc))};
    }
  },
  capture(){
    for(let k = 0; k < 400; k++){
      const p = emptyPos(), pc = R.pick(['R', 'B', 'Q', 'N', 'P']);
      const s = freeSq(p, x => pc !== 'P' || ((x >> 3) >= 1 && (x >> 3) <= 5)); p.b[s] = pc;
      for(let j = 0; j < 3 + R.i(2); j++){ const o = freeSq(p, x => (x >> 3) >= 1 && (x >> 3) <= 6); p.b[o] = R.pick(['p', 'n', 'b', 'r', 'q']); }
      const ms = CH.pseudo(p, s), caps = ms.filter(m => m.cap);
      if(!caps.length || caps.length > 2 || ms.length - caps.length < 2) continue;
      return {type: 'move', goal: 'cap', fen: CH.fen(p), only: s, prompt: t('capP'), sol: caps.map(CH.uci)};
    }
  },
  bestCap(){
    for(let k = 0; k < 600; k++){
      const p = emptyPos(), pc = R.pick(['R', 'B', 'Q', 'N']);
      const s = freeSq(p); p.b[s] = pc;
      for(let j = 0; j < 3 + R.i(2); j++){ const o = freeSq(p, x => (x >> 3) >= 1 && (x >> 3) <= 6); p.b[o] = R.pick(['p', 'n', 'b', 'r', 'q']); }
      const caps = CH.pseudo(p, s).filter(m => m.cap);
      if(caps.length < 2) continue;
      if(caps.some(m => CH.attacked(p, m.to, 'b'))) continue;
      const v = caps.map(m => CH.VAL[m.cap]), mx = Math.max(...v);
      if(v.filter(x => x === mx).length > 1 || uniq(v).length < 2) continue;
      return {type: 'move', goal: 'list', fen: CH.fen(p), only: s, prompt: t('bestCapP'), sol: caps.filter(m => CH.VAL[m.cap] === mx).map(CH.uci), no: t('bestCapNo')};
    }
  },
  safeCap(){
    for(let k = 0; k < 800; k++){
      const p = emptyPos(), pc = R.pick(['R', 'Q', 'B', 'N']);
      const s = freeSq(p); p.b[s] = pc;
      for(let j = 0; j < 3 + R.i(3); j++){ const o = freeSq(p, x => (x >> 3) >= 1 && (x >> 3) <= 6 && CH.cheb(x, s) <= 4); if(o >= 0) p.b[o] = R.pick(['p', 'p', 'n', 'b', 'r']); }
      const caps = CH.pseudo(p, s).filter(m => m.cap);
      const good = caps.filter(m => !CH.attacked(CH.make(p, m), m.to, 'b')), bad = caps.filter(m => CH.attacked(CH.make(p, m), m.to, 'b') && CH.VAL[m.cap] < CH.VAL[pc.toLowerCase()]);
      if(!good.length || !bad.length) continue;
      const mx = Math.max(...good.map(m => CH.VAL[m.cap]));
      return {type: 'move', goal: 'list', fen: CH.fen(p), only: s, prompt: t('safeCapP'), sol: good.filter(m => CH.VAL[m.cap] === mx).map(CH.uci), no: t('safeCapNo')};
    }
  },
  promote(){
    const p = randKings('P', R.pick(['', 'p', 'n', 'r']), {pMin: 6, pMax: 6, test: q => {
      const ms = CH.legal(q).filter(m => m.promo === 'Q');
      return ms.length && ms.every(m => CH.status(CH.make(q, m)) !== 'stalemate') && ms.some(m => !CH.attacked(CH.make(q, m), m.to, 'b'));
    }});
    return {type: 'move', goal: 'promo', fen: CH.fen(p), prompt: t('promoP'), sol: CH.legal(p).filter(m => m.promo === 'Q').map(CH.uci)};
  },
  ep(){
    for(let k = 0; k < 400; k++){
      const f = R.i(8), df = f === 0 ? 1 : f === 7 ? -1 : R.pick([-1, 1]);
      const p = emptyPos(); const ws = 4 * 8 + f, bs = 4 * 8 + f + df; p.b[ws] = 'P'; p.b[bs] = 'p'; p.ep = 5 * 8 + f + df;
      const wk = freeSq(p, x => (x >> 3) <= 2), bk = freeSq(p, x => (x >> 3) >= 6); if(wk < 0 || bk < 0) continue; p.b[wk] = 'K'; p.b[bk] = 'k';
      if(R.i(2)){ const x = freeSq(p, x => (x >> 3) >= 2 && (x >> 3) <= 5); if(x >= 0) p.b[x] = R.pick(['p', 'n']); }
      if(CH.inCheck(p, 'w') || CH.inCheck(p, 'b')) continue;
      const e = CH.legal(p).filter(m => m.ep); if(!e.length) continue;
      return {type: 'move', goal: 'ep', fen: CH.fen(p), prompt: t('epP'), sol: e.map(CH.uci), marks: {last: [bs + 8, bs]}};
    }
  },
  check(){
    const p = randKings(R.pick(['Q', 'R', 'B', 'N', 'RB', 'NB', 'RN']), 'p'.repeat(R.i(3)), {test: q => { const ms = CH.legal(q), ch = ms.filter(m => CH.inCheck(CH.make(q, m))); return ch.length >= 1 && ch.length <= ms.length / 3; }});
    return {type: 'move', goal: 'check', fen: CH.fen(p), prompt: t('checkP'), sol: CH.legal(p).filter(m => CH.inCheck(CH.make(p, m))).map(CH.uci)};
  },
  escape(cap){
    for(let k = 0; k < 2000; k++){
      const p = randKings(R.pick(['', 'R', 'N', 'B', 'Q', 'RP', 'NP']), R.pick(['q', 'r', 'b', 'n', 'rp', 'qp']), {allowCheck: true});
      if(!p || !CH.inCheck(p, 'w')) continue;
      const ms = CH.legal(p), ps = CH.pseudo(p); if(ms.length < 2 || ps.length - ms.length < 2) continue;
      const k0 = p.b.indexOf('K'), checkers = [...Array(64).keys()].filter(s => p.b[s] && !CH.isW(p.b[s]) && attacksSq(p, s, k0));
      if(checkers.length !== 1) continue;
      const capM = ms.filter(m => m.to === checkers[0]);
      if(cap && !capM.length) continue;
      if(cap && capM.length === ms.length) continue;
      return {type: 'move', goal: cap ? 'escCap' : 'esc', pseudo: true, fen: CH.fen(p), prompt: t(cap ? 'escCapP' : 'escP'), sol: (cap ? capM : ms).map(CH.uci), checker: checkers[0]};
    }
  },
  mateQuiz(want){
    want = want || R.pick(['mate', 'check', 'stale', 'none']);
    let p = null;
    if(want === 'mate'){
      const pz = R.pick(PZ.m1q.concat(PZ.m1r)); const q = CH.parse(pz.f); p = CH.make(q, CH.findMove(q, pz.s[0]));
    } else {
      for(let k = 0; k < 20000 && !p; k++){
        const q = randKings(R.pick(['Q', 'R', 'RR', 'QR', 'QB']), R.pick(['', '', 'p']), {turn: 'b', allowCheck: true});
        if(!q) continue;
        const st = CH.status(q);
        if((want === 'check' && st === 'check') || (want === 'stale' && st === 'stalemate') || (want === 'none' && st === 'play')) p = q;
      }
    }
    const ans = ['mate', 'check', 'stale', 'none'].indexOf(want);
    return {type: 'quiz', fen: CH.fen(p), prompt: t('mateQ'), opts: [t('mqMate'), t('mqCheck'), t('mqStale'), t('mqNone')], ans, kchk: true};
  },
  noStale(){
    const p = randKings('Q', '', {test: q => { const ms = CH.legal(q); return ms.some(m => CH.status(CH.make(q, m)) === 'stalemate') && CH.cheb(q.b.indexOf('K'), q.b.indexOf('k')) <= 3; }});
    return {type: 'move', goal: 'nostale', fen: CH.fen(p), prompt: t('noStaleP')};
  },
  castleQ(){
    for(let k = 0; k < 3000; k++){
      const p = emptyPos(); p.b[4] = 'K'; p.b[7] = 'R'; p.castle = 'K';
      for(const s of [13, 14, 15]) if(R.i(3)) p.b[s] = 'P';
      if(R.i(2)){ p.b[0] = 'R'; p.castle = 'KQ'; }
      const v = R.pick(['att', 'att', 'att', 'moved', 'block', 'ok']);
      if(v === 'block') p.b[R.pick([5, 6])] = R.pick(['B', 'N']);
      if(v === 'moved') p.castle = p.castle.replace('K', '');
      const bk = freeSq(p, x => (x >> 3) >= 5); p.b[bk] = 'k';
      if(v === 'att' || R.i(3) === 0){ const a = freeSq(p, x => (x >> 3) >= 1); p.b[a] = R.pick(['b', 'r', 'n', 'q', 'b']); }
      if(CH.inCheck(p, 'b')) continue;
      const can = CH.legal(p).some(m => m.castle === 'k');
      const why = !p.castle.includes('K') ? 'moved' : CH.inCheck(p, 'w') ? 'check' : (p.b[5] || p.b[6]) ? 'block' : CH.attacked(p, 5, 'b') ? 'thru' : CH.attacked(p, 6, 'b') ? 'into' : 'ok';
      if((why === 'ok') !== can) continue;
      if(v === 'att' && why === 'ok' && R.i(2)) continue;
      return {type: 'quiz', fen: CH.fen(p), prompt: (why === 'moved' ? t('kingMoved') + ' ' : '') + t('castleQ'), opts: [t('yes'), t('no')], ans: can ? 0 : 1, why: t('cwhy')[why], kchk: true};
    }
  },
  castleMove(){
    for(let k = 0; k < 2000; k++){
      const p = emptyPos(); p.b[4] = 'K'; p.b[7] = 'R'; p.b[0] = 'R'; p.castle = 'KQ';
      for(let f = 0; f < 8; f++) if(R.i(4)) p.b[8 + f] = 'P';
      if(R.i(2)) p.b[R.pick([1, 2, 3, 5, 6])] = R.pick(['N', 'B', 'Q']);
      const bk = freeSq(p, x => (x >> 3) >= 6); p.b[bk] = 'k';
      if(R.i(2)){ const a = freeSq(p, x => (x >> 3) >= 3); p.b[a] = R.pick(['b', 'n', 'r']); }
      if(CH.inCheck(p, 'b') || CH.inCheck(p, 'w')) continue;
      const cs = CH.legal(p).filter(m => m.castle); if(!cs.length) continue;
      return {type: 'move', goal: 'castle', fen: CH.fen(p), prompt: t('castleP'), sol: cs.map(CH.uci)};
    }
  },
  pz(set){ const x = R.pick(set); return {type: 'move', goal: 'mate1', fen: x.f, prompt: t('m1P'), sol: x.s}; },
  m2(){ const x = R.pick(PZ.m2); return {type: 'move', goal: 'mate2', fen: x.f, prompt: t('m2P'), sol: x.s}; },
  win(set){ const x = R.pick(set); return {type: 'move', goal: 'win', fen: x.f, prompt: t('winP'), sol: x.s}; },
  mateplay(kind){
    const spec = {qk: ['Q', 20], rr: ['RR', 14], rk: ['R', 32]}[kind];
    const p = randKings(spec[0], '', {bkMid: true, test: q => CH.status(q) === 'play' && CH.legal(Object.assign({}, q, {turn: 'b'})).length >= 3 &&
      [...Array(64).keys()].every(s => !q.b[s] || q.b[s] === 'K' || q.b[s] === 'k' || !CH.attacked(q, s, 'b')) && CH.cheb(q.b.indexOf('K'), q.b.indexOf('k')) >= 3});
    return {type: 'play', goal: 'mate', fen: CH.fen(p), limit: spec[1], prompt: t('mateplayP', spec[1])};
  },
  kpkSquare(){
    for(let k = 0; k < 5000; k++){
      const p = emptyPos(R.pick(['w', 'b']));
      const f = R.i(8), r = 1 + R.i(4), ps = r * 8 + f; p.b[ps] = 'P';
      const promo = 56 + f;
      const wk = freeSq(p, x => CH.cheb(x, ps) >= 4 && CH.cheb(x, promo) >= 5); if(wk < 0) continue; p.b[wk] = 'K';
      const bk = freeSq(p, x => (x >> 3) >= 2 && CH.cheb(x, wk) >= 2 && CH.cheb(x, ps) >= 2); if(bk < 0) continue; p.b[bk] = 'k';
      if(CH.inCheck(p, 'w') || CH.inCheck(p, 'b')) continue;
      const d = r === 1 ? 5 : 7 - r, dist = CH.cheb(bk, promo) - (p.turn === 'b' ? 1 : 0), catchR = dist <= d;
      if(catchR === kpkWin(p)) continue;    // правило квадрата должно совпасть с точным ответом
      // квадрат пешки — в сторону чёрного короля
      const top = r === 1 ? 2 : r, side = 7 - top, dir = (bk & 7) >= f ? 1 : -1, sqr = [];
      for(let rr = top; rr <= 7; rr++) for(let k2 = 0; k2 <= side; k2++){ const ff = f + dir * k2; if(ff >= 0 && ff <= 7) sqr.push(rr * 8 + ff); }
      return {type: 'quiz', fen: CH.fen(p), prompt: t('sqQ', p.turn === 'w' ? t('wMove') : t('bMove')), opts: [t('sqYes'), t('sqNo')], ans: catchR ? 0 : 1, why: catchR ? t('sqIn') : t('sqOut'), showAfter: {hl: sqr}};
    }
  },
  kpkKey(){
    for(let k = 0; k < 20000; k++){
      const p = emptyPos('w');
      const ps = (1 + R.i(4)) * 8 + R.i(8); p.b[ps] = 'P';
      const wk = freeSq(p, x => CH.cheb(x, ps) <= 2); if(wk < 0) continue; p.b[wk] = 'K';
      const bk = freeSq(p, x => CH.cheb(x, wk) >= 2 && CH.cheb(x, ps) <= 3 && (x >> 3) > (ps >> 3)); if(bk < 0) continue; p.b[bk] = 'k';
      if(CH.inCheck(p, 'b') || !kpkWin(p)) continue;
      const ms = CH.legal(p); if(ms.length < 5) continue;
      const good = ms.filter(m => !m.promo && kpkWin(CH.make(p, m)));
      if(!good.length || good.length > 2) continue;
      return {type: 'move', goal: 'kpk', fen: CH.fen(p), prompt: t('kpkP'), sol: good.map(CH.uci)};
    }
  },
  kpkPlay(){
    for(let k = 0; k < 20000; k++){
      const p = emptyPos('w');
      const ps = (1 + R.i(3)) * 8 + 1 + R.i(6); p.b[ps] = 'P';
      const wk = freeSq(p, x => CH.cheb(x, ps) <= 2); if(wk < 0) continue; p.b[wk] = 'K';
      const bk = freeSq(p, x => CH.cheb(x, wk) >= 2 && CH.cheb(x, ps) <= 3 && (x >> 3) > (ps >> 3)); if(bk < 0) continue; p.b[bk] = 'k';
      if(CH.inCheck(p, 'b') || !kpkWin(p)) continue;
      const good = CH.legal(p).filter(m => kpkWin(CH.make(p, m)));
      if(good.length > 3) continue;
      return {type: 'play', goal: 'promote', fen: CH.fen(p), limit: 40, prompt: t('kpkPlayP')};
    }
  }
};
// атакует ли фигура на s поле x
function attacksSq(p, s, x){
  const pc = p.b[s], t = pc.toLowerCase(), w = CH.isW(pc);
  if(t === 'p') return [-1, 1].some(df => CH.step(s, df, w ? 1 : -1) === x);
  if(t === 'n' || t === 'k') return CH.NB[t][s].includes(x);
  const dirs = t === 'b' ? CH.DB : t === 'r' ? CH.DR : CH.DB.concat(CH.DR);
  for(const [df, dr] of dirs){ let y = s; for(;;){ y = CH.step(y, df, dr); if(y < 0) break; if(y === x) return true; if(p.b[y]) break; } }
  return false;
}
// кратчайшие пути одной фигуры (для «звёздочек»)
function bfs(p, s){
  const dist = new Array(64).fill(-1); dist[s] = 0; const q = [s]; const pc = p.b[s];
  while(q.length){
    const x = q.shift(); const b = p.b.slice(); b[s] = ''; b[x] = pc;
    for(const m of CH.pseudo(Object.assign({}, p, {b, turn: 'w', castle: '', ep: -1}), x)) if(dist[m.to] < 0 && !m.cap){ dist[m.to] = dist[x] + 1; q.push(m.to); }
  }
  return dist;
}
function starsOpt(p, s, stars){
  const D0 = {}; const pts = [s].concat(stars);
  for(const a of pts){ const b2 = p.b.slice(); b2[s] = ''; b2[a] = p.b[s]; D0[a] = bfs(Object.assign({}, p, {b: b2}), a); }
  let best = 1e9;
  const perm = (cur, left, acc) => { if(acc >= best) return; if(!left.length){ best = acc; return; } for(const x of left){ const d = D0[cur][x]; if(d < 0) continue; perm(x, left.filter(y => y !== x), acc + d); } };
  perm(s, stars, 0);
  return best;
}

/* ================= экраны ================= */
function show(id){ document.querySelectorAll('.screen').forEach(s => s.classList.toggle('on', s.id === id)); window.scrollTo(0, 0); }
document.addEventListener('click', e => { if(e.target.closest('[data-home]')){ stopGame(); renderHome(); } });
let homeMode = 'school', openLevel = null;
const LESSONS = [];
function initCourse(){ COURSE.forEach((lv, li) => lv.ls.forEach(l => { l.lv = li + 1; l.idx = LESSONS.length; LESSONS.push(l); })); }
const starsOf = l => (D.done[l.id] || {}).stars || 0;
const isOpen = l => D.opts.unlock || l.idx === 0 || starsOf(LESSONS[l.idx - 1]) >= 1;
const levelsDone = () => COURSE.filter(lv => lv.ls.every(l => starsOf(l) >= 1)).length;

function renderHome(){
  show('scrHome'); renderProfiles();
  $('appTitle').textContent = t('title'); $('hTitle').textContent = t('hTitle'); $('hSub').textContent = t('hSub');
  $('modes').innerHTML = [['school', t('mSchool')], ['pz', t('mPz')], ['play', t('mPlay')]].map(([k, l]) => '<button data-mode="' + k + '" class="' + (homeMode === k ? 'on' : '') + '">' + l + '</button>').join('');
  $('modes').onclick = e => { const b = e.target.closest('[data-mode]'); if(b){ homeMode = b.dataset.mode; renderHome(); } };
  const body = $('homeBody');
  if(homeMode === 'school'){
    const done = LESSONS.filter(l => starsOf(l) >= 1).length;
    if(openLevel === null){ const cur = LESSONS.find(l => starsOf(l) < 1); openLevel = cur ? cur.lv : 1; }
    let h = '<div class="prog"><span>' + t('progTxt', done, LESSONS.length) + '</span><div class="pbar"><i style="width:' + Math.round(done / LESSONS.length * 100) + '%"></i></div></div>';
    COURSE.forEach((lv, li) => {
      const n = li + 1, all = lv.ls.every(l => starsOf(l) >= 1), cur = !all && lv.ls.some(l => isOpen(l));
      const st = lv.ls.reduce((s, l) => s + starsOf(l), 0);
      h += '<div class="lvl' + (all ? ' done' : cur ? ' cur' : '') + (openLevel === n ? ' open' : '') + '"><button class="lvlh" data-lv="' + n + '"><span class="num">' + (all ? '✓' : n) + '</span><span><b>' + esc(t('level', n)) + '. ' + esc(L2(lv.t)) + '</b><small>' + esc(L2(lv.d)) + ' · ' + t('lessonsN', lv.ls.length) + ' · ★ ' + st + '/' + (lv.ls.length * 3) + '</small></span><span class="chev">' + (openLevel === n ? '▴' : '▾') + '</span></button><div class="lessons">' +
        lv.ls.map(l => '<button class="les" data-les="' + l.idx + '"' + (isOpen(l) ? '' : ' disabled') + '><b>' + esc(L2(l.t)) + '</b><span class="st">' + (isOpen(l) ? '★'.repeat(starsOf(l)) + '<span style="color:#ccc">' + '★'.repeat(3 - starsOf(l)) + '</span>' : t('locked')) + '</span></button>').join('') + '</div></div>';
    });
    h += '<div class="opts"><label><input type="checkbox" id="optUnlock"' + (D.opts.unlock ? ' checked' : '') + '> ' + t('optUnlock') + '</label><label><input type="checkbox" id="optSound"' + (D.opts.sound ? ' checked' : '') + '> ' + t('optSound') + '</label></div>';
    body.innerHTML = h;
    body.onclick = e => {
      const lv = e.target.closest('[data-lv]'); if(lv){ openLevel = openLevel === +lv.dataset.lv ? 0 : +lv.dataset.lv; renderHome(); return; }
      const les = e.target.closest('[data-les]'); if(les && !les.disabled) openLesson(LESSONS[+les.dataset.les]);
    };
    $('optUnlock').onchange = e => { D.opts.unlock = e.target.checked; saveD(); renderHome(); };
    $('optSound').onchange = e => { D.opts.sound = e.target.checked; saveD(); };
  } else if(homeMode === 'pz'){
    body.innerHTML = '<h2 style="color:#fff">' + t('pzThemes') + '</h2><div class="themes">' + Object.keys(PZ_THEMES).map(k => '<button class="theme" data-th="' + k + '"><span>' + PZ_THEMES[k].i + '</span><span><b>' + esc(t('th')[k]) + '</b><small>' + esc(t('thd')[k]) + ' · ' + t('pzSolved', (D.pz[k] || 0)) + '</small></span></button>').join('') + '</div>';
    body.onclick = e => { const b = e.target.closest('[data-th]'); if(b) startPuzzles(b.dataset.th); };
  } else {
    const st = lv => D.gst[lv] || {w: 0, d: 0, l: 0};
    let h = '<div class="card"><div class="lvrow"><label>' + t('gLevel') + '</label><div class="seg" id="gLv">' + t('lvlNames').map((n, i) => '<button data-glv="' + (i + 1) + '" class="' + (D.glv === i + 1 ? 'on' : '') + '">' + (i + 1) + '. ' + esc(n) + '</button>').join('') + '</div></div>' +
      '<p class="muted" style="color:var(--muted);margin:8px 0 14px">' + t('gStats', st(D.glv).w, st(D.glv).d, st(D.glv).l) + '</p>' +
      '<div class="lvrow"><label>' + t('gColor') + '</label><div class="seg" id="gCol">' + [['w', t('cW')], ['b', t('cB')], ['r', t('cR')]].map(([k, l]) => '<button data-gcol="' + k + '" class="' + (D.gcol === k ? 'on' : '') + '">' + l + '</button>').join('') + '</div></div>' +
      '<div class="btns" style="margin-top:16px"><button class="big-btn" id="gGo">' + t('gStart') + '</button>' + (D.game ? '<button class="btn2" id="gRes">' + t('gResume') + '</button>' : '') + '</div></div>';
    body.innerHTML = h;
    body.onclick = e => {
      const a = e.target.closest('[data-glv]'); if(a){ D.glv = +a.dataset.glv; saveD(); renderHome(); return; }
      const c = e.target.closest('[data-gcol]'); if(c){ D.gcol = c.dataset.gcol; saveD(); renderHome(); return; }
      if(e.target.id === 'gGo') newGame(); if(e.target.id === 'gRes') resumeGame();
    };
  }
}

/* ================= урок: теория ================= */
let L = null, S = null, TB = null;
function openLesson(l){
  L = l; show('scrLesson');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('lTitle').textContent = t('level', l.lv) + ' · ' + L2(l.t);
  let h = '', figs = [];
  const flush = () => { if(figs.length){ h += '<div class="diag">' + figs.join('') + '</div>'; figs = []; } };
  for(const it of l.th){
    if(Array.isArray(it) || typeof it === 'string'){ flush(); h += '<p>' + md(L2(it)) + '</p>'; }
    else { const m = {}; for(const k of ['hl', 'good', 'bad', 'dots', 'stars']) if(it[k]) m[k] = it[k].map(IX); if(it.ar) m.arrows = it.ar.map(a => [IX(a.slice(0, 2)), IX(a.slice(2, 4))]); if(it.chk) m.chk = IX(it.chk);
      figs.push('<figure>' + miniBoard(it.d, m) + (it.c ? '<figcaption>' + md(L2(it.c)) + '</figcaption>' : '') + '</figure>'); }
  }
  flush();
  $('lTheory').innerHTML = h;
  $('startBtn').textContent = t('start');
  $('startBtn').onclick = () => startTasks(l.tasks().filter(Boolean), 'lesson');
}

/* ================= выполнение заданий ================= */
function startTasks(tasks, mode, extra){
  S = Object.assign({tasks, i: 0, errs: 0, failed: 0, res: [], mode, t0: Date.now()}, extra || {});
  show('scrTask');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('tTitle').textContent = mode === 'lesson' ? t('level', L.lv) + ' · ' + L2(L.t) : t('th')[S.theme];
  if(!TB) TB = Board($('tBoardWrap'));
  showTask();
}
const okMsg = () => R.pick(t('okMsg'));
function fb(txt, cls){ $('tFb').className = 'fb ' + (cls || ''); $('tFb').innerHTML = txt || ''; }
function renderDots(){
  $('tDots').innerHTML = S.tasks.map((_, i) => '<i class="' + (S.res[i] || (i === S.i ? 'cur' : '')) + '"></i>').join('');
}
function setButtons(list){ $('tBtns').innerHTML = list.map(([id, txt, big]) => '<button class="' + (big ? 'big-btn' : 'btn2') + '" id="' + id + '">' + txt + '</button>').join(''); }
function turnLine(p){ $('tTurn').innerHTML = p ? '<i style="background:' + (p.turn === 'w' ? '#fff' : '#2e2e2e') + '"></i>' + (p.turn === 'w' ? t('wMove') : t('bMove')) : ''; }
function showTask(){
  const T = S.tasks[S.i]; T.tries = 0; T.done = false;
  renderDots(); fb(''); $('tExtra').innerHTML = ''; setButtons([]);
  $('tPrompt').textContent = T.prompt;
  TB.moves = null; TB.onPick = null; TB.onMove = null; TB.lock = false; TB.flip = false;
  const p = CH.parse(T.fen);
  T.pos = p;
  turnLine(T.type === 'move' || T.type === 'play' || T.kchk ? p : null);
  const marks = Object.assign({}, T.marks || {});
  if(CH.inCheck(p, p.turn) && T.type !== 'pick') marks.chk = CH.kingSq(p, p.turn);
  if(T.type === 'quiz'){
    TB.set(p, marks);
    $('tExtra').innerHTML = '<div class="qopts">' + T.opts.map((o, i) => '<button data-qo="' + i + '">' + esc(o) + '</button>').join('') + '</div>';
    $('tExtra').onclick = e => {
      const b = e.target.closest('[data-qo]'); if(!b || T.done) return;
      const i = +b.dataset.qo;
      if(i === T.ans){ b.classList.add('ok'); taskOk(T, T.why || ''); if(T.showAfter) TB.mark(objMap(T.showAfter)); }
      else { b.classList.add('bad'); taskBad(T, T.why && T.opts.length === 2 ? T.why : t('wrong'), () => { $('tExtra').querySelectorAll('button')[T.ans].classList.add('ok'); if(T.showAfter) TB.mark(objMap(T.showAfter)); }, T.opts.length <= 2 ? 1 : 2); }
    };
  } else if(T.type === 'pick'){
    T.sel = [];
    TB.set(p, marks);
    TB.onPick = s => {
      if(T.done) return;
      if(T.multi){ T.sel = T.sel.includes(s) ? T.sel.filter(x => x !== s) : T.sel.concat([s]); TB.mark({pk: T.sel}); return; }
      if(T.ans.includes(s)){ TB.mark({good: [s]}); taskOk(T); }
      else { TB.mark({bad: [s]}); taskBad(T, t('wrong'), () => TB.mark({bad: [], good: T.any ? T.ans : T.ans})); }
    };
    if(T.multi){
      setButtons([['chkBtn', t('check'), true]]);
      $('chkBtn').onclick = () => {
        if(T.done) return;
        const miss = T.ans.filter(x => !T.sel.includes(x)), extra = T.sel.filter(x => !T.ans.includes(x));
        if(!miss.length && !extra.length){ TB.mark({pk: [], good: T.ans}); taskOk(T); return; }
        TB.mark({bad: extra});
        taskBad(T, (miss.length ? t('reachMiss', miss.length) + ' ' : '') + (extra.length ? t('reachExtra', extra.map(SQ).join(', ')) : ''), () => TB.mark({pk: [], good: T.ans, bad: extra}));
      };
    }
  } else if(T.type === 'stars'){
    T.left = T.stars.slice(); T.cnt = 0; T.cur = CH.parse(T.fen);
    TB.set(T.cur, {stars: T.left, hl: []});
    $('tExtra').innerHTML = '<b id="stCnt">' + t('starsCnt', 0) + '</b>';
    TB.moves = () => T.done ? [] : CH.pseudo(T.cur, T.hero).filter(m => !m.cap);
    TB.onMove = m => {
      T.cur = CH.make(T.cur, m); T.cur.turn = 'w'; T.hero = m.to; T.cnt++;
      beep('move');
      if(T.left.includes(m.to)){ T.left = T.left.filter(x => x !== m.to); beep('ok'); }
      TB.set(T.cur, {stars: T.left, last: [m.from, m.to]});
      $('stCnt').textContent = t('starsCnt', T.cnt);
      if(!T.left.length){
        if(T.cnt <= T.opt) taskOk(T, t('starsPerfect'));
        else { S.errs++; T.done = true; S.res[S.i] = 'ok'; renderDots(); fb('✅ ' + t('starsBest', T.opt), 'ok'); nextBtn(); }
      }
    };
  } else if(T.type === 'move'){
    TB.flip = p.turn === 'b';
    TB.set(p, marks);
    TB.moves = () => T.done ? [] : (T.pseudo ? CH.pseudo(T.pos) : CH.legal(T.pos)).filter(m => T.only == null || m.from === T.only);
    T.base = matW(p); T.phase = 0; T.userMoves = 0;
    if(T.goal === 'mate2') T.good = CH.mateMoves(p, 2).map(CH.uci);
    TB.onMove = m => onTaskMove(T, m);
  } else if(T.type === 'play'){
    TB.set(p, marks);
    T.start = T.fen; T.left = T.limit;
    playTaskUI(T);
  }
}
const objMap = o => { const m = {}; for(const k in o) m[k] = o[k]; return m; };
function nextBtn(){
  setButtons([['nextBtn', t('next'), true]]);
  $('nextBtn').onclick = nextTask;
  try{ $('nextBtn').focus(); }catch(e){}
}
function taskOk(T, extra){
  if(T.done) return;
  T.done = true; S.res[S.i] = 'ok';
  beep('ok'); renderDots();
  fb('✅ ' + okMsg() + (extra ? ' ' + esc(extra) : ''), 'ok');
  if(T.auto && !T.tries){ setButtons([]); setTimeout(() => { if(S && S.tasks[S.i] === T) nextTask(); }, 750); }
  else nextBtn();
}
// ошибка: maxTries попыток, потом показываем ответ
function taskBad(T, msg, reveal, maxTries){
  T.tries++; S.errs++; beep('bad');
  if(T.tries >= (maxTries || 3)){
    T.done = true; S.failed++; S.res[S.i] = 'bad'; renderDots();
    fb('❌ ' + esc(msg) + '<br>' + esc(t('solShown')), 'bad');
    if(reveal) reveal();
    nextBtn();
  } else fb('❌ ' + esc(msg), 'bad');
}
function nextTask(){ S.i++; if(S.i >= S.tasks.length) finishTasks(); else showTask(); }

/* ---- ход в задании ---- */
function solArrow(T){
  const u = (T.good && T.good[0]) || (T.sol && T.sol[0]); if(!u) return;
  TB.mark({arrows: [[IX(u.slice(0, 2)), IX(u.slice(2, 4))]]});
}
function onTaskMove(T, m){
  const p = T.pos, q = CH.make(p, m), u = CH.uci(m);
  const showMove = (pos, mv) => { const mk = {last: [mv.from, mv.to], arrows: []}; if(CH.inCheck(pos, pos.turn)) mk.chk = CH.kingSq(pos, pos.turn); TB.set(pos, mk); turnLine(pos); };
  const reject = (msg) => { TB.set(p, Object.assign({}, T.marks || {}, CH.inCheck(p, p.turn) ? {chk: CH.kingSq(p, p.turn)} : {})); taskBad(T, msg, () => solArrow(T)); };
  let ok = false, msg = t('wrong');
  switch(T.goal){
    case 'cap': ok = !!m.cap; msg = t('capNot'); break;
    case 'list': ok = T.sol.includes(u); msg = T.no || t('listNo'); break;
    case 'check': ok = CH.inCheck(q); msg = t('checkNo'); break;
    case 'esc': ok = !CH.inCheck(q, p.turn); msg = t('escNo'); break;
    case 'escCap': ok = !CH.inCheck(q, p.turn) && m.to === T.checker; msg = CH.inCheck(q, p.turn) ? t('escNo') : t('escCapNo'); break;
    case 'promo': ok = m.promo === 'Q' || m.promo === 'q'; msg = m.promo ? t('promoNo') : t('wrong'); break;
    case 'ep': ok = !!m.ep; msg = t('epNo'); break;
    case 'castle': ok = !!m.castle; msg = t('castleNo'); break;
    case 'nostale': {
      const st = CH.status(q), qs = q.b.indexOf('Q'), hang = qs >= 0 && CH.attacked(q, qs, 'b') && !CH.attacked(Object.assign({}, q, {b: q.b.map((c, i) => i === qs ? '' : c)}), qs, 'w');
      ok = st !== 'stalemate' && qs >= 0 && !hang; msg = st === 'stalemate' ? t('staleNo') : t('hangNo');
      if(!ok) T.sol = CH.legal(p).filter(x => { const y = CH.make(p, x), s2 = y.b.indexOf('Q'); return CH.status(y) !== 'stalemate' && s2 >= 0 && !(CH.attacked(y, s2, 'b') && !CH.attacked(Object.assign({}, y, {b: y.b.map((c, i) => i === s2 ? '' : c)}), s2, 'w')); }).map(CH.uci);
      break;
    }
    case 'mate1': ok = CH.status(q) === 'mate'; msg = t('mateNo'); break;
    case 'mate2':
      if(T.phase === 0){ ok = T.good.includes(u) || CH.status(q) === 'mate'; msg = t('m2No'); }
      else { ok = CH.status(q) === 'mate'; msg = t('mateNo'); }
      break;
    case 'kpk': ok = !m.promo && kpkWin(q); msg = t('kpkNo'); break;
    case 'win': {
      if(T.phase === 0){ ok = T.sol.includes(u); msg = t('winNo'); }
      else { const r = CH.search(q, {depth: 3, eval: matEval}); ok = -r.score >= T.base + 200; msg = t('winLost'); if(!ok) T.sol = [CH.uci(CH.search(p, {depth: 4, eval: matEval}).move)]; }
      break;
    }
  }
  if(!ok){ reject(msg); return; }
  beep(m.cap ? 'cap' : 'move');
  showMove(q, m);
  T.pos = q; T.userMoves++;
  // многоходовые задания
  if(T.goal === 'mate2' && CH.status(q) !== 'mate'){
    TB.lock = true; T.phase = 1;
    setTimeout(() => {
      const reps = CH.legal(q); let pick = reps[0], fewest = 99;
      for(const r of reps){ const y = CH.make(q, r), n = CH.mateMoves(y, 1).length; if(n < fewest){ fewest = n; pick = r; } }
      const y = CH.make(q, pick); T.pos = y; showMove(y, pick); beep('move'); TB.lock = false;
      T.sol = CH.mateMoves(y, 1).map(CH.uci); T.good = null;
      $('tPrompt').textContent = t('m2Next'); fb('');
    }, 550);
    return;
  }
  if(T.goal === 'win'){
    const r1 = CH.search(q, {depth: 1, eval: matEval}), gain = -r1.score - T.base;
    if(T.phase > 0 && gain >= 200 || T.userMoves >= 4){ taskOk(T); return; }
    T.phase = 1; TB.lock = true;
    setTimeout(() => {
      const r = CH.search(q, {depth: 3, eval: matEval}); if(!r.move){ taskOk(T); return; }
      const y = CH.make(q, r.move); T.pos = y; showMove(y, r.move); beep(r.move.cap ? 'cap' : 'move'); TB.lock = false;
      const now = matW(y) - T.base;
      if(now >= 200 && CH.search(y, {depth: 2, eval: matEval}).score - T.base >= 200 - 1){ taskOk(T); return; }
      $('tPrompt').textContent = t('winNext'); fb('');
    }, 550);
    return;
  }
  taskOk(T, T.goal === 'mate1' || T.goal === 'mate2' ? '' : '');
}

/* ---- задание-партия: мат против компьютера, проведение пешки ---- */
function playTaskUI(T){
  const p = CH.parse(T.start);
  T.pos = p; T.left = T.limit; T.busy = false; T.majors = p.b.filter(c => c === 'Q' || c === 'R').length;
  TB.set(p, {});
  turnLine(p);
  $('tExtra').innerHTML = '<b id="mpLeft">' + t('mpLeft', T.left) + '</b>';
  setButtons([['hintBtn', t('hint')], ['rsBtn', t('retry')]].concat(T.fails >= 2 ? [['skBtn', t('skip')]] : []));
  $('hintBtn').onclick = () => {
    if(T.busy || T.done) return;
    let mv = null;
    if(T.goal === 'promote'){ const good = CH.legal(T.pos).filter(m => m.promo === 'Q' || kpkWin(CH.make(T.pos, m))); mv = good.sort((a, b) => (b.p === 'P') - (a.p === 'P'))[0]; }
    else mv = CH.search(T.pos, {depth: 5, time: 1500}).move;
    if(mv) TB.mark({arrows: [[mv.from, mv.to]]});
  };
  $('rsBtn').onclick = () => { if(!T.done) playTaskUI(T); };
  if($('skBtn')) $('skBtn').onclick = () => { if(T.done) return; T.done = true; S.failed++; S.res[S.i] = 'bad'; renderDots(); nextTask(); };
  TB.moves = () => (T.done || T.busy) ? [] : CH.legal(T.pos);
  TB.onMove = m => {
    const q = CH.make(T.pos, m);
    beep(m.cap ? 'cap' : 'move');
    TB.set(q, {last: [m.from, m.to], chk: CH.inCheck(q) ? CH.kingSq(q, q.turn) : undefined});
    T.pos = q; T.left--;
    $('mpLeft').textContent = t('mpLeft', Math.max(0, T.left));
    const fail = msg => { T.fails = (T.fails || 0) + 1; S.errs++; beep('bad'); fb('❌ ' + esc(msg), 'bad'); T.busy = true; setTimeout(() => { if(!T.done){ fb(''); T.busy = false; playTaskUI(T); } }, 1600); };
    if(T.goal === 'mate'){
      const st = CH.status(q);
      if(st === 'mate'){ T.done = true; S.res[S.i] = T.fails ? 'bad' : 'ok'; renderDots(); beep('win'); fb('✅ ' + t('mpDone'), 'ok'); nextBtn(); return; }
      if(st === 'stalemate') return fail(t('mpStale'));
      if(T.left <= 0) return fail(t('mpLimit'));
    } else {
      if(m.promo){
        const qs = m.to, safe = !(CH.attacked(q, qs, 'b') && !CH.attacked(Object.assign({}, q, {b: q.b.map((c, i) => i === qs ? '' : c)}), qs, 'w')) && CH.status(q) !== 'stalemate';
        if(safe && (m.promo === 'Q')){ T.done = true; S.res[S.i] = T.fails ? 'bad' : 'ok'; renderDots(); beep('win'); fb('✅ ' + t('kpkDone'), 'ok'); nextBtn(); return; }
        return fail(t('kpkDraw'));
      }
      if(!kpkWin(q)) return fail(t('kpkDraw'));
      if(T.left <= 0) return fail(t('mpLimit'));
    }
    T.busy = true;
    setTimeout(() => {
      let r;
      if(T.goal === 'promote'){
        const ms = CH.legal(q);
        const cap = ms.find(x => x.cap); if(cap){ r = cap; }
        else { const sc = x => { const y = CH.make(q, x), ps = y.b.indexOf('P'); return ps < 0 ? -99 : -CH.cheb(x.to, ps) - CH.cheb(x.to, 56 + (ps & 7)) * .5 + Math.random() * .3; }; r = ms.sort((a, b) => sc(b) - sc(a))[0]; }
      } else r = CH.search(q, {depth: 3, time: 800}).move;
      const y = CH.make(q, r); T.pos = y; T.busy = false;
      beep(r.cap ? 'cap' : 'move');
      TB.set(y, {last: [r.from, r.to], chk: CH.inCheck(y) ? CH.kingSq(y, 'w') : undefined});
      if(T.goal === 'mate' && y.b.filter(c => c === 'Q' || c === 'R').length < T.majors) return fail(t('mpLost'));
      if(T.goal === 'promote' && y.b.indexOf('P') < 0) return fail(t('kpkDraw'));
    }, 350);
  };
}

/* ---- итог ---- */
function finishTasks(){
  const n = S.tasks.length, e = S.errs, f = S.failed;
  show('scrResult');
  if(S.mode === 'pz'){
    const ok = S.res.filter(x => x === 'ok').length;
    D.pz[S.theme] = (D.pz[S.theme] || 0) + ok;
    D.history.unshift({date: Date.now(), ex: 'pz', theme: S.theme, ok, n, label: t('lblPz', t('th')[S.theme], ok, n)});
    D.history = D.history.slice(0, 200); saveD();
    $('resCard').innerHTML = '<h2>' + esc(t('th')[S.theme]) + '</h2><div class="stars">🧩</div><div class="pct">' + t('pzRes', ok, n) + '</div>' +
      '<div class="btns" style="justify-content:center"><button class="big-btn" id="pzAgain">' + t('again') + '</button><button class="btn2" data-home="1">' + t('back') + '</button></div>';
    $('pzAgain').onclick = () => startPuzzles(S.theme);
    if(ok >= n - 1) beep('win');
    return;
  }
  const stars = f === 0 && e === 0 ? 3 : f === 0 && e <= 2 ? 2 : f <= Math.floor(n / 3) ? 1 : 0;
  const pct = Math.max(0, Math.round(100 * (n - f) / n - 4 * e));
  const wasLv = COURSE[L.lv - 1].ls.every(x => starsOf(x) >= 1);
  const prev = D.done[L.id] || {stars: 0, pct: 0};
  D.done[L.id] = {stars: Math.max(prev.stars, stars), pct: Math.max(prev.pct || 0, pct)};
  const lvd = levelsDone();
  D.history.unshift({date: Date.now(), ex: 'lesson', lesson: L.id, level: L.lv, stars, score: pct, lvdone: lvd, bad: e, sec: Math.round((Date.now() - S.t0) / 1000),
    label: t('lblL', L.lv, L2(L.t), pct, stars ? ' ' + '★'.repeat(stars) : '')});
  D.history = D.history.slice(0, 200);
  saveD();
  const lvDone = !wasLv && COURSE[L.lv - 1].ls.every(x => starsOf(x) >= 1), all = lvDone && LESSONS.every(x => starsOf(x) >= 1);
  const nxt = LESSONS[L.idx + 1];
  if(stars) beep('win');
  $('resCard').innerHTML = '<h2 style="margin:0">' + (stars ? t('passed') : t('notPassed')) + '</h2><div class="stars">' + '★'.repeat(stars) + '☆'.repeat(3 - stars) + '</div><div class="pct">' + pct + '% · ' + t('errsTxt', e) + '</div>' +
    (stars ? '' : '<p>' + t('need') + '</p>') + (all ? '<h3>' + t('courseDone') + '</h3>' : lvDone ? '<h3>' + t('levelDone', L.lv) + '</h3>' : '') +
    '<div class="btns" style="justify-content:center"><button class="btn2" id="againB">' + t('again') + '</button>' + (stars && nxt ? '<button class="big-btn" id="nextB">' + t('nextLesson') + '</button>' : '') + '<button class="btn2" data-home="1">' + t('toList') + '</button></div>';
  $('againB').onclick = () => startTasks(L.tasks().filter(Boolean), 'lesson');
  if($('nextB')) $('nextB').onclick = () => { openLevel = nxt.lv; openLesson(nxt); };
}

/* ================= режим «Задачи» ================= */
const PZ_THEMES = {
  m1: {i: '♛', make: () => G.pz(R.pick([PZ.m1q, PZ.m1r, PZ.m1back, PZ.m1minor]))},
  m2: {i: '♜', make: () => G.m2()},
  fork: {i: '🍴', make: () => G.win(R.pick([PZ.forkN, PZ.forkN, PZ.forkQ, PZ.forkP]))},
  pin: {i: '📌', make: () => G.win(PZ.pin)},
  skewer: {i: '🏹', make: () => G.win(PZ.skewer)},
  disc: {i: '💥', make: () => G.win(PZ.disc)},
  kpk: {i: '♙', make: () => G.kpkKey()},
  mix: {i: '🎲', make: () => R.pick([() => G.pz(PZ.m1q), () => G.pz(PZ.m1r), () => G.pz(PZ.m1back), () => G.m2(), () => G.win(PZ.forkN), () => G.win(PZ.pin), () => G.win(PZ.skewer), () => G.win(PZ.disc), () => G.win(PZ.forkQ)])()}
};
function startPuzzles(theme){
  const seen = new Set(), tasks = [];
  for(let k = 0; k < 60 && tasks.length < 10; k++){ const x = PZ_THEMES[theme].make(); if(x && !seen.has(x.fen)){ seen.add(x.fen); tasks.push(x); } }
  startTasks(tasks, 'pz', {theme});
}

/* ================= игра с компьютером ================= */
let GM = null, GB = null, gTimer = null;
const AI = [null, {d: 1, noise: 260, rnd: .3}, {d: 2, noise: 120, rnd: .08}, {d: 2, noise: 45}, {d: 3, noise: 18}, {d: 4, time: 1500}, {d: 7, time: 3000}];
function stopGame(){ clearTimeout(gTimer); gTimer = null; }
function newGame(){
  const color = D.gcol === 'r' ? R.pick(['w', 'b']) : D.gcol;
  GM = {lvl: D.glv, color, fens: [CH.START], sans: [], over: null, hints: 0};
  saveGame(); openGame();
}
function resumeGame(){ if(!D.game) return newGame(); GM = Object.assign({}, D.game, {over: null}); openGame(); }
function saveGame(){ D.game = GM && !GM.over ? {lvl: GM.lvl, color: GM.color, fens: GM.fens, sans: GM.sans, hints: GM.hints} : null; saveD(); }
const gPos = () => CH.parse(GM.fens[GM.fens.length - 1]);
const figSan = s => s.replace(/^[KQRBN]/, c => ({K: '♔', Q: '♕', R: '♖', B: '♗', N: '♘'})[c]).replace(/=([QRBN])/, (_, c) => '=' + ({Q: '♕', R: '♖', B: '♗', N: '♘'})[c]);
function openGame(){
  show('scrGame');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('gTitle').textContent = t('gTitle') + ' · ' + GM.lvl + '. ' + t('lvlNames')[GM.lvl - 1];
  if(!GB) GB = Board($('gBoardWrap'));
  GB.flip = GM.color === 'b';
  GB.moves = () => GM.over || GM.busy || gPos().turn !== GM.color ? [] : CH.legal(gPos());
  GB.onMove = m => { gApply(m); };
  gRender();
  gMaybeAI();
}
function gRender(lastMove){
  const p = gPos();
  const mk = {}; if(lastMove) mk.last = [lastMove.from, lastMove.to];
  if(CH.inCheck(p)) mk.chk = CH.kingSq(p, p.turn);
  GB.set(p, mk);
  let st = GM.over ? GM.over.msg : GM.busy ? t('thinking') : p.turn === GM.color ? t('gYour') + (CH.inCheck(p) ? ' · ' + t('gCheck') : '') : t('thinking');
  $('gStat').textContent = st;
  let mv = '';
  for(let i = 0; i < GM.sans.length; i += 2) mv += '<span>' + (i / 2 + 1) + '.</span><b>' + esc(GM.sans[i]) + '</b>' + (GM.sans[i + 1] ? '<b>' + esc(GM.sans[i + 1]) + '</b>' : '') + ' ';
  $('gMoves').innerHTML = mv || '<span style="color:var(--muted)">' + t('gMoves') + '</span>';
  $('gMoves').scrollTop = 1e6;
  const easy = GM.lvl <= 3;
  const btn = [['gNewB', t('gNew'), !!GM.over]].concat(GM.over ? [] : (easy ? [['gUndoB', t('gUndo')], ['gHintB', t('gHint')]] : []).concat([['gFlipB', t('gFlip')], ['gResB', GM.resArm ? t('gResignSure') : t('gResign')]]));
  $('gBtns').innerHTML = btn.map(([id, txt, big]) => '<button class="' + (big ? 'big-btn' : 'btn2') + '" id="' + id + '">' + txt + '</button>').join('');
  $('gNewB').onclick = () => { stopGame(); newGame(); };
  if($('gUndoB')) $('gUndoB').onclick = () => {
    if(GM.busy) return;
    let n = gPos().turn === GM.color ? 2 : 1; if(GM.fens.length - n < 1) n = GM.fens.length - 1;
    if(n <= 0) return;
    GM.fens = GM.fens.slice(0, -n); GM.sans = GM.sans.slice(0, -n); saveGame(); gRender(); gMaybeAI();
  };
  if($('gHintB')) $('gHintB').onclick = () => {
    if(GM.busy || gPos().turn !== GM.color) return;
    const r = CH.search(gPos(), {depth: 4, time: 1200}); GM.hints++;
    if(r.move) GB.mark({arrows: [[r.move.from, r.move.to]]});
  };
  if($('gFlipB')) $('gFlipB').onclick = () => { GB.flip = !GB.flip; GB.render(); };
  if($('gResB')) $('gResB').onclick = () => { if(!GM.resArm){ GM.resArm = true; gRender(); return; } gEnd('l', t('gResigned')); };
  $('gFb').textContent = '';
}
function gApply(m){
  const p = gPos(), san = CH.san(p, m), q = CH.make(p, m);
  GM.fens.push(CH.fen(q)); GM.sans.push(san); GM.resArm = false;
  beep(m.cap ? 'cap' : 'move');
  saveGame();
  if(gCheckEnd(q)) { gRender(m); return; }
  gRender(m);
  gMaybeAI();
}
function gCheckEnd(q){
  const st = CH.status(q);
  const keys = GM.fens.map(f => f.split(' ').slice(0, 4).join(' ')), last = keys[keys.length - 1];
  if(st === 'mate') return gEnd(q.turn === GM.color ? 'l' : 'w', q.turn === GM.color ? t('gLoss') : t('gWin')), true;
  if(st === 'stalemate') return gEnd('d', t('gStale')), true;
  if(st === 'material') return gEnd('d', t('gMat')), true;
  if(st === 'fifty') return gEnd('d', t('gFifty')), true;
  if(keys.filter(k => k === last).length >= 3) return gEnd('d', t('gRep')), true;
  return false;
}
function gEnd(res, msg){
  GM.over = {res, msg}; GM.busy = false;
  const st = D.gst[GM.lvl] = D.gst[GM.lvl] || {w: 0, d: 0, l: 0}; st[res]++;
  D.history.unshift({date: Date.now(), ex: 'game', lvl: GM.lvl, res, color: GM.color, moves: Math.ceil(GM.sans.length / 2), hints: GM.hints,
    label: t('lblG', GM.lvl, {w: t('resW'), d: t('resD'), l: t('resL')}[res])});
  D.history = D.history.slice(0, 200);
  D.game = null; saveD();
  beep(res === 'w' ? 'win' : res === 'l' ? 'bad' : 'ok');
  gRender();
}
function aiPick(p, lvl){
  const L = AI[lvl], ms = CH.legal(p);
  if(ms.length === 1) return ms[0];
  const rep = new Set(GM.fens.slice(0, -1).map(f => f.split(' ').slice(0, 4).join(' ')));
  if(L.time) return CH.search(p, {depth: L.d, time: L.time, history: rep}).move || ms[0];
  if(L.rnd && Math.random() < L.rnd){
    // случайный ход, но не отдающий ферзя просто так
    const safe = ms.filter(m => { const q = CH.make(p, m); return !CH.legal(q).some(r => r.cap && r.cap.toLowerCase() === 'q'); });
    return R.pick(safe.length ? safe : ms);
  }
  const sc = CH.scoreMoves(p, L.d).map(x => ({m: x.m, s: x.sc + (Math.random() * 2 - 1) * L.noise * (Math.abs(x.sc) > CH.MATE - 100 ? 0 : 1)}));
  sc.sort((a, b) => b.s - a.s);
  return sc[0].m;
}
function gMaybeAI(){
  const p = gPos();
  if(GM.over || p.turn === GM.color) return;
  GM.busy = true; gRender();
  stopGame();
  gTimer = setTimeout(() => {
    if(!GM || GM.over) return;
    const m = aiPick(p, GM.lvl);
    GM.busy = false;
    if(!m) return;
    const san = CH.san(p, m), q = CH.make(p, m);
    GM.fens.push(CH.fen(q)); GM.sans.push(san);
    beep(m.cap ? 'cap' : 'move');
    saveGame();
    gCheckEnd(q);
    gRender(m);
  }, 350);
}

/* ================= курс «Шахматная школа» ================= */
const EMPTY = '8/8/8/8/8/8/8/8 w - - 0 1';
const rep = (n, f) => Array.from({length: n}, () => f());
const Q = (q, opts, a, fen, marks) => ({type: 'quiz', fen: fen || EMPTY, prompt: L2(q), opts: opts.map(L2), ans: a, marks});
const P = (q, sqs, fen) => ({type: 'pick', fen: fen || EMPTY, prompt: L2(q), ans: sqs.map(IX), any: true});
const LIST = (x, goal) => ({type: 'move', goal: goal || 'list', fen: x.f, prompt: L2(x.q), sol: x.s});
const sqList = f => [...Array(64).keys()].filter(f).map(SQ);
const START_PICKS = [
  {q: ['Нажми на белого ферзя', 'Ақ уәзірді бас'], s: ['d1']}, {q: ['Нажми на чёрного короля', 'Қара патшаны бас'], s: ['e8']},
  {q: ['Нажми на любую белую ладью', 'Кез келген ақ тураны бас'], s: ['a1', 'h1']}, {q: ['Нажми на любого чёрного коня', 'Кез келген қара атты бас'], s: ['b8', 'g8']},
  {q: ['Нажми на любого белого слона', 'Кез келген ақ пілді бас'], s: ['c1', 'f1']}, {q: ['Нажми на чёрного ферзя', 'Қара уәзірді бас'], s: ['d8']},
  {q: ['Нажми на белого короля', 'Ақ патшаны бас'], s: ['e1']}, {q: ['Нажми на любую чёрную пешку', 'Кез келген қара пешканы бас'], s: ['a7', 'b7', 'c7', 'd7', 'e7', 'f7', 'g7', 'h7']},
  {q: ['Нажми на любого чёрного слона', 'Кез келген қара пілді бас'], s: ['c8', 'f8']}, {q: ['Нажми на любого белого коня', 'Кез келген ақ атты бас'], s: ['b1', 'g1']}
];
const OPEN = [
  {f: CH.START, s: ['e2e4', 'd2d4', 'g1f3', 'c2c4', 'b1c3'], q: ['Сделай хороший первый ход: займи центр пешкой или выведи коня.', 'Жақсы алғашқы жүріс жаса: орталықты пешкамен ал немесе атты шығар.']},
  {f: 'rnbqkbnr/pppp1ppp/8/4p3/4P3/8/PPPP1PPP/RNBQKBNR w KQkq - 0 2', s: ['g1f3', 'b1c3', 'f1c4', 'd2d4', 'f1b5'], q: ['1.e4 e5. Выведи фигуру или борись за центр.', '1.e4 e5. Фигураны шығар немесе орталық үшін күрес.']},
  {f: 'r1bqkbnr/pppp1ppp/2n5/4p3/4P3/5N2/PPPP1PPP/RNBQKB1R w KQkq - 2 3', s: ['f1c4', 'f1b5', 'b1c3', 'd2d4'], q: ['Продолжай развитие фигур.', 'Фигураларды дамытуды жалғастыр.']},
  {f: 'r1bqk1nr/pppp1ppp/2n5/2b1p3/2B1P3/5N2/PPPP1PPP/RNBQK2R w KQkq - 4 4', s: ['e1g1'], q: ['Спрячь короля в безопасное место: сделай рокировку.', 'Патшаны қауіпсіз жерге жасыр: рокировка жаса.']},
  {f: 'rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq - 0 1', s: ['e7e5', 'c7c5', 'e7e6', 'c7c6', 'd7d5', 'g8f6', 'd7d6', 'g7g6'], q: ['Ты играешь чёрными. Ответь на 1.e4: займи центр или выведи коня.', 'Сен қаралармен ойнайсың. 1.e4-ке жауап бер: орталықты ал немесе атты шығар.']},
  {f: 'rnbqkbnr/ppp1pppp/8/3p4/3P4/8/PPP1PPPP/RNBQKBNR w KQkq - 0 2', s: ['g1f3', 'b1c3', 'c2c4', 'c1f4', 'c1g5', 'e2e3'], q: ['1.d4 d5. Сделай полезный ход.', '1.d4 d5. Пайдалы жүріс жаса.']},
  {f: 'rnbqkbnr/pp1ppppp/8/2p5/4P3/8/PPPP1PPP/RNBQKBNR w KQkq - 0 2', s: ['g1f3', 'b1c3', 'c2c3', 'd2d4'], q: ['1.e4 c5. Выведи коня или укрепи центр.', '1.e4 c5. Атты шығар немесе орталықты нығайт.']},
  {f: 'r1bqk2r/pppp1ppp/2n2n2/2b1p3/2B1P3/2NP1N2/PPP2PPP/R1BQK2R b KQkq - 0 5', s: ['e8g8'], q: ['Ход чёрных. Фигуры развиты — спрячь короля.', 'Қаралардың жүрісі. Фигуралар шықты — патшаны жасыр.']}
];
const DEFEND = [
  {f: 'rnbqkbnr/pppp1ppp/8/4p2Q/4P3/8/PPPP1PPP/RNB1KBNR b KQkq - 1 2', s: ['b8c6', 'd7d6', 'd8e7', 'd8f6'], q: ['Ход чёрных. Ферзь напал на пешку e5. Защити её.', 'Қаралардың жүрісі. Уәзір e5 пешкасына шабуыл жасады. Оны қорға.']},
  {f: 'r1bqkbnr/pppp1ppp/2n5/4p2Q/2B1P3/8/PPPP1PPP/RNB1K1NR b KQkq - 3 3', s: ['g7g6', 'd8e7', 'd8f6', 'g8h6'], q: ['Ход чёрных. Белые грозят детским матом на f7! Защитись.', 'Қаралардың жүрісі. Ақтар f7-ге балалар матын қоймақшы! Қорған.']},
  {f: 'r1bqkbnr/pppp1ppp/2n5/4p3/2B1P3/5Q2/PPPP1PPP/RNB1K1NR b KQkq - 3 3', s: ['g8f6', 'd8f6', 'd8e7', 'g8h6'], q: ['Ход чёрных. Ферзь и слон целятся в f7. Защитись.', 'Қаралардың жүрісі. Уәзір мен піл f7-ге көздеп тұр. Қорған.']}
];
const SCHOLAR = [
  {f: 'r1bqkb1r/pppp1ppp/2n2n2/4p2Q/2B1P3/8/PPPP1PPP/RNB1K1NR w KQkq - 4 4', s: ['h5f7']},
  {f: 'r1bqk1nr/pppp1ppp/2n5/2b1p3/2B1P3/5Q2/PPPP1PPP/RNB1K1NR w KQkq - 4 4', s: ['f3f7']}
];
const OPENQ = [
  [['Зачем в начале партии занимать центр?', 'Ойын басында орталықты не үшін алады?'], [['Фигуры из центра контролируют больше полей', 'Орталықтағы фигуралар көбірек торды бақылайды'], ['Так красивее', 'Солай әдемірек'], ['Чтобы сразу съесть короля', 'Патшаны бірден алу үшін'], ['Этого требуют правила', 'Мұны ереже талап етеді']], 0],
  [['Что лучше всего делать в начале партии?', 'Ойын басында не істеген дұрыс?'], [['Выводить коней и слонов', 'Аттар мен пілдерді шығару'], ['Ходить только крайними пешками', 'Тек шеткі пешкалармен жүру'], ['Сразу нападать ферзём', 'Бірден уәзірмен шабуыл жасау'], ['Много раз ходить одним конём', 'Бір атпен көп рет жүру']], 0],
  [['Зачем делать рокировку?', 'Рокировка не үшін жасалады?'], [['Спрятать короля и ввести в игру ладью', 'Патшаны жасырып, тураны ойынға қосу үшін'], ['Чтобы съесть фигуру', 'Фигураны алу үшін'], ['Чтобы получить лишний ход', 'Артық жүріс алу үшін'], ['Её обязательно делать первым ходом', 'Оны бірінші жүрісте жасау міндетті']], 0],
  [['Почему не стоит рано выводить ферзя?', 'Уәзірді неге ерте шығаруға болмайды?'], [['Его будут гонять, а противник выиграет время на развитие', 'Оны қуалайды, ал қарсылас дамуға уақыт ұтады'], ['Ферзь — слабая фигура', 'Уәзір — әлсіз фигура'], ['Ферзь не может ходить в начале', 'Уәзір басында жүре алмайды'], ['Так запрещено правилами', 'Ереже бойынша тыйым салынған']], 0]
];
const VALQ = [
  [['Сколько пешек стоит ладья?', 'Тура неше пешкаға тең?'], ['1', '3', '5', '9'], 2],
  [['Что ценнее: конь или ладья?', 'Қайсысы құнды: ат па, тура ма?'], [['Конь', 'Ат'], ['Ладья', 'Тура'], ['Одинаково', 'Бірдей']], 1],
  [['Сколько пешек стоит ферзь?', 'Уәзір неше пешкаға тең?'], ['3', '5', '9', '10'], 2],
  [['Какие фигуры примерно равны по силе?', 'Қандай фигуралар күші жағынан шамамен тең?'], [['Конь и слон', 'Ат пен піл'], ['Ладья и пешка', 'Тура мен пешка'], ['Ферзь и конь', 'Уәзір мен ат']], 0],
  [['Сколько пешек стоит конь?', 'Ат неше пешкаға тең?'], ['1', '3', '5', '9'], 1]
];
const QQ = arr => Q(arr[0], arr[1], arr[2]);
const dotsOf = (fen, from) => { const p = CH.parse(fen + ' w - - 0 1'); return uniq(CH.pseudo(p, IX(from)).map(m => SQ(m.to))); };

const COURSE = [
 {t: ['Шахматная доска', 'Шахмат тақтасы'], d: ['Поля, координаты, фигуры', 'Торлар, координаттар, фигуралар'], ls: [
  {id: 'c-board', t: ['Знакомство с доской', 'Тақтамен танысу'], th: [
    ['Шахматная доска — это квадрат из **64 клеток**, их называют **полями**. Поля бывают **светлые** и **тёмные**, они чередуются.', 'Шахмат тақтасы — **64 тордан** тұратын шаршы. Торлар **ақшыл** және **қара** болып кезектесіп келеді.'],
    {d: '8/8/8/8/8/8/8/8', hl: ['h1'], c: ['Правило: у каждого игрока **справа внизу — светлое поле**.', 'Ереже: әр ойыншының **оң жақ төменгі бұрышында — ақшыл тор**.']},
    ['Доску кладут так, чтобы светлое угловое поле было справа. В каждом ряду 8 полей, а рядов тоже 8: 8 × 8 = 64.', 'Тақтаны ақшыл бұрыш оң жақта болатындай етіп қояды. Әр қатарда 8 тор, қатар саны да 8: 8 × 8 = 64.']],
   tasks: () => R.shuffle([
     Q(['Сколько полей на шахматной доске?', 'Шахмат тақтасында неше тор бар?'], ['32', '64', '100', '48'], 1),
     Q(['Каким должно быть угловое поле справа от игрока?', 'Ойыншының оң жағындағы бұрыштағы тор қандай болуы керек?'], [['Светлым', 'Ақшыл'], ['Тёмным', 'Қара']], 0),
     Q(['Сколько полей в одном ряду?', 'Бір қатарда неше тор бар?'], ['6', '7', '8', '10'], 2)]).concat([
     P(['Нажми на угловое поле справа внизу', 'Оң жақ төменгі бұрыштағы торды бас'], ['h1']),
     P(['Нажми на угловое поле слева вверху', 'Сол жақ жоғарғы бұрыштағы торды бас'], ['a8']),
     P(['Нажми на любое тёмное поле', 'Кез келген қара торды бас'], sqList(s => ((s >> 3) + (s & 7)) % 2 === 0)),
     P(['Нажми на любое светлое поле', 'Кез келген ақшыл торды бас'], sqList(s => ((s >> 3) + (s & 7)) % 2 === 1))])},
  {id: 'c-coords', t: ['Координаты: как называются поля', 'Координаттар: торлардың аттары'], th: [
    ['Столбики полей снизу вверх называются **вертикалями**. Их обозначают буквами **a, b, c, d, e, f, g, h**. Ряды полей слева направо — **горизонтали**, их номера от **1 до 8**.', 'Төменнен жоғары қарай тұрған бағандар **тік сызықтар (вертикальдар)** деп аталады. Олар **a, b, c, d, e, f, g, h** әріптерімен белгіленеді. Солдан оңға қарай қатарлар — **көлденең сызықтар (горизонтальдар)**, нөмірлері **1-ден 8-ге** дейін.'],
    {d: '8/8/8/8/8/8/8/8', hl: ['e1', 'e2', 'e3', 'e4', 'e5', 'e6', 'e7', 'e8'], c: ['Вертикаль **e**', '**e** тік сызығы']},
    {d: '8/8/8/8/8/8/8/8', hl: ['a4', 'b4', 'c4', 'd4', 'e4', 'f4', 'g4', 'h4'], c: ['Горизонталь **4**', '**4**-көлденең сызық']},
    ['Имя поля — это **буква вертикали и номер горизонтали**. Например, поле на вертикали e и горизонтали 4 называется **e4**. Буквы написаны внизу доски, цифры — слева.', 'Тордың аты — **тік сызықтың әрпі мен көлденең сызықтың нөмірі**. Мысалы, e тік сызығы мен 4-көлденең сызықтың қиылысындағы тор **e4** деп аталады. Әріптер тақтаның төменгі жағында, сандар сол жағында жазылған.'],
    {d: '8/8/8/8/8/8/8/8', good: ['e4'], c: ['Поле **e4**', '**e4** торы']}],
   tasks: () => rep(7, G.coord).concat(rep(3, G.nameSq))},
  {id: 'c-lines', t: ['Вертикаль, горизонталь, диагональ', 'Тік, көлденең сызық және диагональ'], th: [
    ['**Вертикаль** — столбик полей снизу вверх (например, c1–c8). **Горизонталь** — ряд полей слева направо (например, a3–h3). **Диагональ** — полоска полей **одного цвета**, которая идёт наискосок (например, a1–h8).', '**Тік сызық** — төменнен жоғары қарай тор бағаны (мысалы, c1–c8). **Көлденең сызық** — солдан оңға қарай қатар (мысалы, a3–h3). **Диагональ** — қиғаш жүретін **бір түсті** торлар жолағы (мысалы, a1–h8).'],
    {d: '8/8/8/8/8/8/8/8', hl: ['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'], c: ['Вертикаль c', 'c тік сызығы']},
    {d: '8/8/8/8/8/8/8/8', hl: ['a3', 'b3', 'c3', 'd3', 'e3', 'f3', 'g3', 'h3'], c: ['Горизонталь 3', '3-көлденең сызық']},
    {d: '8/8/8/8/8/8/8/8', hl: ['a1', 'b2', 'c3', 'd4', 'e5', 'f6', 'g7', 'h8'], c: ['Диагональ a1–h8', 'a1–h8 диагоналі']},
    ['Самые длинные диагонали — a1–h8 и h1–a8, в них по 8 полей. Есть и короткие: например, a7–b8 — всего два поля.', 'Ең ұзын диагональдар — a1–h8 және h1–a8, әрқайсысында 8 тор. Қысқалары да бар: мысалы, a7–b8 — небәрі екі тор.']],
   tasks: () => rep(6, G.line).concat(rep(3, G.linePick))},
  {id: 'c-pieces', t: ['Фигуры и начальная расстановка', 'Фигуралар және бастапқы орналасу'], th: [
    ['У каждого игрока **16 фигур**: король, ферзь, 2 ладьи, 2 слона, 2 коня и 8 пешек. У одного игрока белые фигуры, у другого — чёрные. **Первыми ходят белые**.', 'Әр ойыншының **16 фигурасы** бар: патша, уәзір, 2 тура, 2 піл, 2 ат және 8 пешка. Бір ойыншыда ақ фигуралар, екіншісінде — қара. **Алдымен ақтар жүреді**.'],
    {d: '8/8/8/kqrbnp2/8/8/KQRBNP2/8', c: ['Слева направо: **король, ферзь, ладья, слон, конь, пешка**.', 'Солдан оңға: **патша, уәзір, тура, піл, ат, пешка**.']},
    {d: 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR', c: ['Начальная расстановка. Пешки стоят на 2-й и 7-й горизонталях.', 'Бастапқы орналасу. Пешкалар 2- және 7-көлденең сызықтарда тұрады.']},
    ['В углах стоят **ладьи**, рядом с ними — **кони**, потом — **слоны**. Запомни: **ферзь любит свой цвет** — белый ферзь стоит на светлом поле d1, чёрный — на тёмном d8. Короли стоят напротив друг друга на вертикали e.', 'Бұрыштарда **туралар** тұрады, олардың жанында — **аттар**, сосын — **пілдер**. Есте сақта: **уәзір өз түсін жақсы көреді** — ақ уәзір ақшыл d1 торында, қара уәзір қара d8 торында тұрады. Патшалар e тік сызығында қарама-қарсы тұрады.']],
   tasks: () => rep(4, G.pieceName).concat(rep(4, G.startPick))}
 ]},
 {t: ['Как ходят фигуры', 'Фигуралар қалай жүреді'], d: ['Ладья, слон, ферзь, король, конь, пешка', 'Тура, піл, уәзір, патша, ат, пешка'], ls: [
  {id: 'c-rook', t: ['Ладья', 'Тура'], th: [
    ['**Ладья** ходит по прямой — по вертикали или по горизонтали — на любое число полей. Через другие фигуры ладья не перепрыгивает.', '**Тура** түзу бойымен — тік немесе көлденең сызық бойынша — кез келген торға жүреді. Тура басқа фигуралардың үстінен секірмейді.'],
    {d: '8/8/8/8/3R4/8/8/8', dots: dotsOf('8/8/8/8/3R4/8/8/8', 'd4'), c: ['Ладья с поля d4 может пойти на 14 полей.', 'd4-тегі тура 14 торға бара алады.']},
    {d: '8/8/3P4/8/1P1R4/8/8/8', dots: dotsOf('8/8/3P4/8/1P1R4/8/8/8', 'd4'), c: ['Свои фигуры загораживают дорогу.', 'Өз фигураларың жолды бөгейді.']},
    ['В заданиях со **звёздочками** собери все звёзды как можно меньшим числом ходов.', '**Жұлдызшалар** бар тапсырмаларда барлық жұлдызды мүмкіндігінше аз жүріспен жина.']],
   tasks: () => [G.reach('R'), G.reach('R'), G.reach('R', true), G.stars('R', 2), G.stars('R', 3), G.stars('R', 3, 2), G.stars('R', 4, 3)]},
  {id: 'c-bishop', t: ['Слон', 'Піл'], th: [
    ['**Слон** ходит по **диагонали** на любое число полей. Поэтому слон всегда остаётся на полях **одного цвета**: у каждого игрока есть светлопольный и тёмнопольный слон.', '**Піл** **диагональ** бойымен кез келген торға жүреді. Сондықтан піл әрдайым **бір түсті** торларда қалады: әр ойыншының ақшыл және қара торлы пілі бар.'],
    {d: '8/8/8/8/3B4/8/8/8', dots: dotsOf('8/8/8/8/3B4/8/8/8', 'd4'), c: ['Слон на d4 ходит только по тёмным полям.', 'd4-тегі піл тек қара торлармен жүреді.']}],
   tasks: () => [G.reach('B'), G.reach('B'), G.reach('B', true), G.stars('B', 2), G.stars('B', 3), G.stars('B', 3, 2), G.stars('B', 3, 3)]},
  {id: 'c-queen', t: ['Ферзь', 'Уәзір'], th: [
    ['**Ферзь** — самая сильная фигура. Он ходит и как ладья, и как слон: по вертикалям, горизонталям и диагоналям на любое число полей.', '**Уәзір** — ең күшті фигура. Ол тура сияқты да, піл сияқты да жүреді: тік, көлденең сызықтар мен диагональдар бойынша кез келген торға.'],
    {d: '8/8/8/8/3Q4/8/8/8', dots: dotsOf('8/8/8/8/3Q4/8/8/8', 'd4'), c: ['Из центра ферзь может пойти на 27 полей!', 'Орталықтан уәзір 27 торға бара алады!']}],
   tasks: () => [G.reach('Q'), G.reach('Q', true), G.stars('Q', 3), G.stars('Q', 3, 2), G.stars('Q', 4, 3), G.stars('Q', 4, 4)]},
  {id: 'c-king', t: ['Король', 'Патша'], th: [
    ['**Король** — главная фигура. Он ходит на **одно поле в любую сторону**. Короля нельзя ставить под удар, а если король попал в безвыходное положение — партия проиграна.', '**Патша** — басты фигура. Ол **кез келген жаққа бір торға** жүреді. Патшаны соққы астына қоюға болмайды, ал патша амалсыз жағдайға түссе — ойын ұтылады.'],
    {d: '8/8/8/8/4K3/8/8/8', dots: dotsOf('8/8/8/8/4K3/8/8/8', 'e4'), c: ['Король на e4 может пойти на 8 полей.', 'e4-тегі патша 8 торға бара алады.']}],
   tasks: () => [G.reach('K'), G.reach('K', true), G.stars('K', 2), G.stars('K', 3), G.stars('K', 3, 2), G.stars('K', 3, 3)]},
  {id: 'c-knight', t: ['Конь', 'Ат'], th: [
    ['**Конь** ходит буквой **«Г»**: на два поля прямо и на одно в сторону. Конь — единственная фигура, которая **перепрыгивает** через другие фигуры. После каждого хода конь меняет цвет поля.', '**Ат** **«Г»** әрпі тәрізді жүреді: тура екі тор және бір тор бүйірге. Ат — басқа фигуралардың **үстінен секіре алатын** жалғыз фигура. Әр жүрістен кейін ат тордың түсін ауыстырады.'],
    {d: '8/8/8/8/4N3/8/8/8', dots: dotsOf('8/8/8/8/4N3/8/8/8', 'e4'), c: ['Конь на e4 может пойти на 8 полей.', 'e4-тегі ат 8 торға бара алады.']},
    {d: '8/8/8/8/8/8/PPPPPPPP/RN6', dots: ['a3', 'c3'], c: ['Конь перепрыгивает через пешки.', 'Ат пешкалардың үстінен секіреді.']}],
   tasks: () => [G.reach('N'), G.reach('N'), G.reach('N', true), G.stars('N', 1), G.stars('N', 2), G.stars('N', 2, 2), G.stars('N', 3, 2)]},
  {id: 'c-pawn', t: ['Пешка', 'Пешка'], th: [
    ['**Пешка** ходит только **вперёд на одно поле**. Из начального положения (белые — со 2-й горизонтали, чёрные — с 7-й) пешка может пойти сразу **на два поля**. Назад пешки не ходят.', '**Пешка** тек **алға бір торға** жүреді. Бастапқы орнынан (ақтар 2-көлденең сызықтан, қаралар 7-ден) пешка бірден **екі торға** жүре алады. Пешка артқа жүрмейді.'],
    {d: '8/8/8/8/8/8/4P3/8', dots: ['e3', 'e4'], c: ['С начального поля — на одно или на два поля.', 'Бастапқы тордан — бір немесе екі торға.']},
    ['А **бьёт** пешка не так, как ходит: **по диагонали вперёд** на одно поле. Если прямо перед пешкой стоит фигура, пешка дальше пройти не может.', 'Ал пешка жүргендей **алмайды**: ол **диагональ бойымен алға** бір торды алады. Пешканың алдында фигура тұрса, ол әрі қарай өте алмайды.'],
    {d: '8/8/8/2n1b3/3P4/8/8/8', dots: ['d5', 'c5', 'e5'], c: ['Пешка d4 может пойти на d5 или взять коня или слона.', 'd4 пешкасы d5-ке жүре алады немесе атты не пілді ала алады.']}],
   tasks: () => [G.reach('P'), G.reach('P'), G.reach('P'), G.reach('P', true), G.reach('P', true), G.reach('P', true)]},
  {id: 'c-moves', t: ['Все фигуры вместе', 'Барлық фигура бірге'], th: [
    ['Повторим: **ладья** — по прямым, **слон** — по диагоналям, **ферзь** — во все стороны на любое число полей, **король** — на одно поле в любую сторону, **конь** — буквой «Г» и с прыжком, **пешка** — вперёд, а бьёт наискосок.', 'Қайталайық: **тура** — түзу бойымен, **піл** — диагональмен, **уәзір** — кез келген жаққа кез келген торға, **патша** — кез келген жаққа бір торға, **ат** — «Г» тәрізді секіріп, **пешка** — алға, ал қиғаш алады.']],
   tasks: () => R.shuffle([G.stars('R', 3, 2), G.stars('B', 3, 2), G.stars('N', 3, 2), G.stars('Q', 4, 3), G.stars('K', 3, 2), G.reach('N', true), G.reach('Q', true), G.reach('P', true)])}
 ]},
 {t: ['Взятие и ценность фигур', 'Алу және фигуралардың құны'], d: ['Бьём фигуры и считаем очки', 'Фигураларды алып, ұпай санаймыз'], ls: [
  {id: 'c-capture', t: ['Взятие', 'Алу'], th: [
    ['Если фигура может пойти на поле, где стоит **фигура противника**, она может её **взять (съесть)**: чужая фигура снимается с доски, а твоя встаёт на её место. Свои фигуры брать нельзя.', 'Егер фигура **қарсыластың фигурасы** тұрған торға жүре алса, оны **ала (жей) алады**: қарсыластың фигурасы тақтадан алынып, сенің фигураң оның орнына тұрады. Өз фигураларыңды алуға болмайды.'],
    {d: '8/8/8/n7/8/8/8/R7', ar: ['a1a5'], c: ['Ладья берёт коня.', 'Тура атты алады.']},
    {d: '8/8/8/2n5/3P4/8/8/8', ar: ['d4c5'], c: ['Пешка бьёт по диагонали.', 'Пешка диагональ бойымен алады.']},
    ['Все фигуры бьют так же, как ходят. Только **пешка бьёт по диагонали**.', 'Барлық фигура қалай жүрсе, солай алады. Тек **пешка диагональ бойымен алады**.']],
   tasks: () => rep(7, G.capture)},
  {id: 'c-value', t: ['Ценность фигур', 'Фигуралардың құны'], th: [
    ['Фигуры имеют разную силу. Её считают в пешках: **пешка — 1**, **конь — 3**, **слон — 3**, **ладья — 5**, **ферзь — 9**. **Король бесценен**: его потеря — это проигрыш.', 'Фигуралардың күші әртүрлі. Оны пешкамен есептейді: **пешка — 1**, **ат — 3**, **піл — 3**, **тура — 5**, **уәзір — 9**. **Патша баға жетпес**: оны жоғалту — жеңіліс.'],
    {d: '8/8/8/8/8/8/8/QRBNP3', c: ['Ферзь 9 · ладья 5 · слон 3 · конь 3 · пешка 1', 'Уәзір 9 · тура 5 · піл 3 · ат 3 · пешка 1']},
    ['Если можно взять разные фигуры, обычно выгоднее взять **самую ценную**.', 'Әртүрлі фигураны алуға болса, әдетте **ең құндысын** алған тиімді.']],
   tasks: () => R.shuffle(VALQ).slice(0, 3).map(QQ).concat(rep(4, G.bestCap))},
  {id: 'c-defend', t: ['Защищённые фигуры', 'Қорғалған фигуралар'], th: [
    ['Фигура **защищена**, если её охраняет другая фигура. Если взять защищённую фигуру, твою фигуру съедят в ответ.', 'Егер фигураны басқа фигура күзетсе, ол **қорғалған**. Қорғалған фигураны алсаң, жауап ретінде сенің фигураңды алады.'],
    {d: '8/8/4p3/3p4/8/8/8/n2Q4', ar: ['d1a1'], bad: ['d5'], c: ['Пешка d5 защищена — брать её ферзём плохо. Конь a1 не защищён — бери его!', 'd5 пешкасы қорғалған — оны уәзірмен алу жаман. a1 аты қорғалмаған — соны ал!']},
    ['Перед взятием спроси себя: **«А что потом?»** Брать **незащищённые** фигуры безопасно.', 'Алмас бұрын өзіңнен сұра: **«Сосын не болады?»** **Қорғалмаған** фигураларды алу қауіпсіз.']],
   tasks: () => rep(7, G.safeCap)},
  {id: 'c-special', t: ['Превращение и взятие на проходе', 'Пешканың айналуы және өтіп бара жатқанда алу'], th: [
    ['Дойдя до последней горизонтали, пешка **превращается** в любую фигуру своего цвета, кроме короля. Почти всегда выбирают **ферзя**.', 'Соңғы көлденең сызыққа жеткен пешка патшадан басқа өз түсіндегі кез келген фигураға **айналады**. Әдетте **уәзірді** таңдайды.'],
    {d: '8/4P3/8/8/8/8/8/8', ar: ['e7e8'], c: ['e8 — и пешка становится ферзём!', 'e8 — және пешка уәзірге айналады!']},
    ['**Взятие на проходе.** Если пешка противника с начального поля пошла **на два поля** и встала **рядом** с твоей пешкой, ты можешь взять её так, будто она пошла на одно поле. Сделать это можно **только сразу**, следующим ходом.', '**Өтіп бара жатқанда алу.** Қарсыластың пешкасы бастапқы орнынан **екі торға** жүріп, сенің пешкаңның **қасына** тұрса, оны бір торға жүргендей етіп алуға болады. Мұны **тек бірден**, келесі жүрісте жасауға болады.'],
    {d: '8/8/8/3pP3/8/8/8/8', ar: ['e5d6'], c: ['Чёрные сыграли d7–d5. Белые берут: e5×d6.', 'Қаралар d7–d5 жүрді. Ақтар алады: e5×d6.']}],
   tasks: () => [G.promote(), G.ep(), G.promote(), G.ep(), G.promote(), G.ep()]}
 ]},
 {t: ['Шах, мат и пат', 'Шах, мат және пат'], d: ['Нападаем на короля', 'Патшаға шабуыл'], ls: [
  {id: 'c-check', t: ['Шах', 'Шах'], th: [
    ['**Шах** — это нападение на короля. Королю, которому объявлен шах, нужно **сразу** защититься.', '**Шах** — патшаға шабуыл. Шах жарияланған патша **бірден** қорғануы керек.'],
    {d: '4k3/8/8/8/8/8/8/4R1K1', chk: 'e8', c: ['Ладья e1 объявляет шах королю e8.', 'e1 турасы e8 патшасына шах жариялайды.']}],
   tasks: () => rep(7, G.check)},
  {id: 'c-escape', t: ['Защита от шаха', 'Шахтан қорғану'], th: [
    ['Есть **три способа** защиты от шаха: **уйти** королём на безопасное поле, **закрыться** своей фигурой или **взять** фигуру, которая объявила шах.', 'Шахтан қорғанудың **үш тәсілі** бар: патшамен қауіпсіз торға **кету**, өз фигураңмен **жабылу** немесе шах жариялаған фигураны **алу**.'],
    {d: '4r1k1/8/8/8/8/8/3B4/4K3', chk: 'e1', ar: ['e1f1', 'd2e3'], c: ['Король может уйти (f1) или закрыться слоном (e3).', 'Патша кете алады (f1) немесе пілмен жабыла алады (e3).']},
    {d: '6k1/8/8/8/1b6/8/8/RN2K3', chk: 'e1', ar: ['b1d2'], c: ['Можно уйти королём или закрыться конём (c3 или d2).', 'Патшамен кетуге немесе атпен жабылуға болады (c3 не d2).']},
    ['Ход, после которого твой король остаётся под шахом, **делать нельзя**.', 'Патшаң шахта қалатын жүрісті **жасауға болмайды**.']],
   tasks: () => [G.escape(), G.escape(), G.escape(true), G.escape(), G.escape(true), G.escape(), G.escape(true)]},
  {id: 'c-mate', t: ['Мат', 'Мат'], th: [
    ['**Мат** — это шах, от которого **нет защиты**: нельзя уйти, закрыться или взять. Кто поставил мат — **выиграл** партию.', '**Мат** — **қорғанысы жоқ** шах: кетуге, жабылуға, алуға болмайды. Мат қойған ойыншы ойында **жеңеді**.'],
    {d: 'R3k3/8/4K3/8/8/8/8/8', chk: 'e8', c: ['Мат: ладья бьёт по 8-й горизонтали, король e6 забирает поля d7, e7, f7.', 'Мат: тура 8-көлденең сызықты бақылайды, e6 патшасы d7, e7, f7 торларын жабады.']},
    {d: 'k7/1Q6/2K5/8/8/8/8/8', chk: 'a8', c: ['Мат: ферзя b7 защищает король.', 'Мат: b7 уәзірін патша қорғайды.']}],
   tasks: () => R.shuffle([G.mateQuiz('mate'), G.mateQuiz('mate'), G.mateQuiz('check'), G.mateQuiz('check'), G.mateQuiz('none'), G.mateQuiz('mate'), G.mateQuiz('check'), G.mateQuiz('none')])},
  {id: 'c-stale', t: ['Пат', 'Пат'], th: [
    ['**Пат** — это когда у того, кто должен ходить, **нет ни одного хода**, но шаха нет. Пат — это **ничья**!', '**Пат** — жүруге тиіс ойыншыда **бірде-бір жүріс жоқ**, бірақ шах та жоқ. Пат — **тең ойын**!'],
    {d: 'k7/2Q5/1K6/8/8/8/8/8', c: ['Ход чёрных — пат. Королю a8 некуда ходить, но шаха нет. Белые упустили победу.', 'Қаралардың жүрісі — пат. a8 патшасының жүретін жері жоқ, бірақ шах жоқ. Ақтар жеңісті жіберіп алды.']},
    ['Когда у противника остался один король, будь внимателен: оставляй ему хотя бы один ход, пока не можешь поставить мат.', 'Қарсыласта жалғыз патша қалғанда абай бол: мат қоя алмайынша, оған кем дегенде бір жүріс қалдыр.']],
   tasks: () => [G.mateQuiz('stale'), G.noStale(), G.mateQuiz('stale'), G.noStale(), G.mateQuiz(), G.noStale(), G.noStale()]},
  {id: 'c-castle', t: ['Рокировка', 'Рокировка'], th: [
    ['**Рокировка** — особый ход королём и ладьёй сразу. Король идёт **на два поля** в сторону ладьи, а ладья перепрыгивает через короля и встаёт рядом с ним. Чтобы сделать рокировку, передвинь **короля на два поля**.', '**Рокировка** — патша мен тураның бірге жасайтын ерекше жүрісі. Патша тураға қарай **екі торға** жүреді, ал тура патшаның үстінен секіріп, оның жанына тұрады. Рокировка жасау үшін **патшаны екі торға** жылжыт.'],
    {d: 'r3k2r/8/8/8/8/8/PPP2PPP/R3K2R', ar: ['e1g1', 'h1f1'], c: ['Короткая рокировка (0-0): король на g1, ладья на f1.', 'Қысқа рокировка (0-0): патша g1, тура f1.']},
    {d: 'r3k2r/8/8/8/8/8/PPP2PPP/2KR3R', c: ['После длинной рокировки (0-0-0): король c1, ладья d1.', 'Ұзын рокировкадан (0-0-0) кейін: патша c1, тура d1.']},
    ['Рокировка **запрещена**, если: король или эта ладья **уже ходили**; между ними стоят фигуры; король **под шахом**; король **проходит через битое поле** или встаёт под шах.', 'Рокировка **жасауға болмайды**, егер: патша немесе осы тура **бұрын жүрген** болса; олардың арасында фигура тұрса; патша **шахта** тұрса; патша **шабуылдағы тордан өтсе** немесе шахқа тұрса.']],
   tasks: () => [G.castleMove(), G.castleQ(), G.castleQ(), G.castleMove(), G.castleQ(), G.castleQ(), G.castleQ()]}
 ]},
 {t: ['Мат в один ход', 'Бір жүрісте мат'], d: ['Ферзь, ладья, последняя горизонталь', 'Уәзір, тура, соңғы көлденең сызық'], ls: [
  {id: 'c-m1q', t: ['Мат ферзём', 'Уәзірмен мат'], th: [
    ['Ферзь легко ставит мат, если **король противника прижат к краю**, а твой король или другая фигура помогает. Ищи шах, после которого королю **некуда уйти**, и ферзя нельзя взять.', 'Егер **қарсыластың патшасы шетке қысылса**, ал сенің патшаң не басқа фигураң көмектессе, уәзір оңай мат қояды. Патшаның **кететін жері қалмайтын** және уәзірді алуға болмайтын шахты ізде.'],
    {d: 'k7/7Q/1K6/8/8/8/8/8', ar: ['h7b7'], c: ['♕b7 — мат: ферзя защищает король.', '♕b7 — мат: уәзірді патша қорғайды.']}],
   tasks: () => rep(6, () => G.pz(PZ.m1q))},
  {id: 'c-m1r', t: ['Мат ладьёй', 'Турамен мат'], th: [
    ['Ладья ставит мат на **краю доски**: она отрезает короля по линии, а твой король или другая фигура забирает поля впереди.', 'Тура **тақтаның шетінде** мат қояды: ол патшаны сызық бойынша кеседі, ал сенің патшаң не басқа фигураң алдыңғы торларды жабады.'],
    {d: 'k7/8/1K6/8/8/8/8/7R', ar: ['h1h8'], c: ['♖h8 — мат.', '♖h8 — мат.']}],
   tasks: () => rep(6, () => G.pz(PZ.m1r))},
  {id: 'c-m1back', t: ['Мат на последней горизонтали', 'Соңғы көлденең сызықтағы мат'], th: [
    ['Если король спрятался за своими пешками и **не оставил себе «форточки»**, ладья или ферзь может поставить мат на последней горизонтали.', 'Патша өз пешкаларының артына тығылып, **«терезе» қалдырмаса**, тура немесе уәзір соңғы көлденең сызықта мат қоя алады.'],
    {d: '6k1/5ppp/8/8/8/8/5PPP/4R1K1', ar: ['e1e8'], c: ['♖e8 — мат. Пешки не дают королю уйти.', '♖e8 — мат. Пешкалар патшаға кетуге мүмкіндік бермейді.']},
    ['Чтобы не получить такой мат, вовремя делают «форточку» — ход пешкой h6 (или h3 у белых).', 'Мұндай мат алмау үшін уақытында «терезе» жасайды — h6 пешкасымен жүріс (ақтарда h3).']],
   tasks: () => rep(6, () => G.pz(PZ.m1back))},
  {id: 'c-m1minor', t: ['Маты с конём и слоном', 'Ат пен пілмен мат'], th: [
    ['Конь и слон тоже умеют ставить мат — особенно вместе с другими фигурами. Шах конём **нельзя закрыть**!', 'Ат пен піл де мат қоя алады — әсіресе басқа фигуралармен бірге. Атпен берілген шахты **жабуға болмайды**!'],
    {d: '6rk/6pp/8/6N1/8/8/8/6K1', ar: ['g5f7'], c: ['♘f7 — «спёртый мат»: королю мешают свои же фигуры.', '♘f7 — «қысылған мат»: патшаға өз фигуралары кедергі.']}],
   tasks: () => rep(6, () => G.pz(PZ.m1minor))},
  {id: 'c-m1mix', t: ['Мат в 1 ход: тренировка', 'Бір жүрісте мат: жаттығу'], th: [
    ['Как искать мат: 1) посмотри **все шахи**; 2) для каждого шаха проверь, может ли король **уйти**, **закрыться** или **взять** фигуру. Если ничего не может — это мат!', 'Матты қалай іздеу керек: 1) **барлық шахты** қара; 2) әр шах үшін патша **кете**, **жабыла** немесе фигураны **ала** ала ма — тексер. Ештеңе істей алмаса — бұл мат!']],
   tasks: () => R.shuffle([G.pz(PZ.m1q), G.pz(PZ.m1q), G.pz(PZ.m1r), G.pz(PZ.m1r), G.pz(PZ.m1back), G.pz(PZ.m1back), G.pz(PZ.m1minor), G.pz(PZ.m1minor)])}
 ]},
 {t: ['Простые маты', 'Қарапайым маттар'], d: ['Ставим мат одинокому королю', 'Жалғыз патшаға мат қоямыз'], ls: [
  {id: 'c-rr', t: ['Линейный мат двумя ладьями', 'Екі турамен сызықтық мат'], th: [
    ['Две ладьи ставят мат **«лесенкой»**: одна ладья не пускает короля назад, другая даёт шах на следующей линии. Так короля шаг за шагом прижимают к краю.', 'Екі тура **«баспалдақпен»** мат қояды: бір тура патшаны кері жібермейді, екіншісі келесі сызықта шах береді. Осылайша патшаны біртіндеп шетке қысады.'],
    {d: '3k4/R7/1R6/8/8/8/8/6K1', ar: ['b6b8'], c: ['Ладья a7 держит 7-ю горизонталь, вторая идёт на b8 — мат.', 'a7 турасы 7-көлденең сызықты ұстап тұр, екіншісі b8-ге барады — мат.']},
    ['Если король подходит к ладье — уведи её **подальше** по той же линии.', 'Патша тураға жақындаса — оны сол сызық бойымен **алысқа** апар.'],
    ['Сейчас ты будешь играть против компьютера. Он будет убегать королём в центр.', 'Енді сен компьютерге қарсы ойнайсың. Ол патшасымен орталыққа қашады.']],
   tasks: () => [G.mateplay('rr'), G.mateplay('rr')]},
  {id: 'c-qk', t: ['Мат ферзём и королём', 'Уәзір мен патшамен мат'], th: [
    ['1) Ставь ферзя **ходом коня** от короля противника — так получается «коробочка», которая сжимается с каждым ходом. 2) Когда король на краю, **остановись** и не допусти пата! 3) Подведи **своего короля** и поставь мат.', '1) Уәзірді қарсылас патшасынан **ат жүрісі** қашықтыққа қой — осылайша әр жүріс сайын тарылатын «қорап» шығады. 2) Патша шетке жеткенде **тоқта**, пат болдырма! 3) **Өз патшаңды** әкеліп, мат қой.'],
    {d: '8/8/8/3k4/8/2Q5/8/4K3', hl: ['c3'], c: ['Ферзь c3 стоит ходом коня от короля d5 — получается «коробочка».', 'c3 уәзірі d5 патшасынан ат жүрісі қашықтықта — «қорап» шығады.']},
    {d: 'k7/2Q5/1K6/8/8/8/8/8', c: ['Осторожно: это пат, а не мат!', 'Абай бол: бұл мат емес, пат!']}],
   tasks: () => [G.mateplay('qk'), G.mateplay('qk')]},
  {id: 'c-rk', t: ['Мат ладьёй и королём', 'Тура мен патшамен мат'], th: [
    ['Ладья отрезает короля по линии, а твой король подходит **напротив** короля противника (это называется **оппозиция**). Когда короли стоят друг напротив друга, шах ладьёй по краю — мат.', 'Тура патшаны сызық бойымен кеседі, ал сенің патшаң қарсылас патшасына **қарама-қарсы** келеді (мұны **оппозиция** дейді). Патшалар бір-біріне қарсы тұрғанда, шеттегі турамен шах — мат.'],
    {d: '3k4/8/3K4/8/8/8/8/7R', ar: ['h1h8'], c: ['Короли друг напротив друга — ♖h8, мат.', 'Патшалар бір-біріне қарсы — ♖h8, мат.']},
    ['Если король противника уходит из оппозиции, сделай **выжидательный ход** ладьёй.', 'Қарсылас патшасы оппозициядан кетсе, турамен **күту жүрісін** жаса.']],
   tasks: () => [G.mateplay('rk'), G.mateplay('rk')]}
 ]},
 {t: ['Тактика: вилка и связка', 'Тактика: шанышқы және байлау'], d: ['Двойной удар, связка, сквозной удар', 'Қос соққы, байлау, өтпелі соққы'], ls: [
  {id: 'c-forkn', t: ['Вилка конём', 'Атпен шанышқы'], th: [
    ['**Двойной удар (вилка)** — один ход нападает **сразу на две** фигуры. Противник успеет спасти только одну!', '**Қос соққы (шанышқы)** — бір жүріс **бірден екі** фигураға шабуыл жасайды. Қарсылас тек біреуін ғана құтқара алады!'],
    {d: 'r3k3/8/8/3N4/8/8/8/4K3', ar: ['d5c7'], c: ['♘c7+ — шах королю и нападение на ладью a8.', '♘c7+ — патшаға шах және a8 турасына шабуыл.']},
    ['Найди ход, который выигрывает фигуру, а потом **забери** её.', 'Фигура ұтатын жүрісті тап, сосын оны **ал**.']],
   tasks: () => rep(6, () => G.win(PZ.forkN))},
  {id: 'c-forkq', t: ['Вилка ферзём и пешкой', 'Уәзір мен пешкамен шанышқы'], th: [
    ['Ферзь бьёт во все стороны — ищи шах, который **одновременно нападает** на незащищённую фигуру.', 'Уәзір барлық жаққа соғады — бір мезгілде қорғалмаған фигураға да **шабуыл жасайтын** шахты ізде.'],
    {d: '8/8/2n1b3/8/3P4/8/8/8', ar: ['d4d5'], c: ['d4–d5: пешка нападает на коня и слона.', 'd4–d5: пешка атқа да, пілге де шабуыл жасайды.']}],
   tasks: () => [G.win(PZ.forkQ), G.win(PZ.forkP), G.win(PZ.forkQ), G.win(PZ.forkP), G.win(PZ.forkQ), G.win(PZ.forkP)]},
  {id: 'c-pin', t: ['Связка', 'Байлау'], th: [
    ['**Связка** — фигура не может уйти с линии, потому что за ней стоит **король** (тогда уходить вообще нельзя) или фигура подороже.', '**Байлау** — фигура сызықтан кете алмайды, өйткені оның артында **патша** (онда мүлдем кетуге болмайды) немесе қымбатырақ фигура тұр.'],
    {d: '4k3/8/2n5/8/B7/8/8/4K3', hl: ['a4', 'b5', 'c6', 'd7', 'e8'], c: ['Слон a4 связал коня c6: конь не может уйти — за ним король.', 'a4 пілі c6 атын байлады: ат кете алмайды — артында патша.']},
    ['Связанную фигуру можно атаковать ещё раз — и выиграть её.', 'Байланған фигураға тағы шабуыл жасап, оны ұтып алуға болады.']],
   tasks: () => rep(6, () => G.win(PZ.pin))},
  {id: 'c-skewer', t: ['Сквозной удар', 'Өтпелі соққы'], th: [
    ['**Сквозной удар** — нападение на ценную фигуру (например, короля), за которой на той же линии стоит другая. Король уходит — и мы забираем фигуру за ним.', '**Өтпелі соққы** — құнды фигураға (мысалы, патшаға) шабуыл, оның артында сол сызықта басқа фигура тұр. Патша кетеді — біз оның артындағы фигураны аламыз.'],
    {d: '8/8/8/8/3k3q/8/8/R5K1', ar: ['a1a4'], c: ['♖a4+ — король уходит, и ладья забирает ферзя h4.', '♖a4+ — патша кетеді, тура h4 уәзірін алады.']}],
   tasks: () => rep(6, () => G.win(PZ.skewer))}
 ]},
 {t: ['Тактика: комбинации', 'Тактика: комбинациялар'], d: ['Вскрытый шах, мат в 2 хода', 'Ашық шах, екі жүрісте мат'], ls: [
  {id: 'c-disc', t: ['Вскрытое нападение и двойной шах', 'Ашық шабуыл және қос шах'], th: [
    ['**Вскрытое нападение**: одна фигура отходит и **открывает линию** для другой (ладьи, слона или ферзя). Если при этом открывается шах — это **вскрытый шах**, и отошедшая фигура может напасть на что угодно.', '**Ашық шабуыл**: бір фигура кетіп, басқасына (тураға, пілге не уәзірге) **сызықты ашады**. Егер шах ашылса — бұл **ашық шах**, ал кеткен фигура кез келген нәрсеге шабуыл жасай алады.'],
    {d: '4k3/8/8/8/4N3/8/8/4R1K1', ar: ['e4d6'], c: ['♘d6+ — двойной шах: от него можно только уйти королём.', '♘d6+ — қос шах: одан тек патшамен кетуге болады.']}],
   tasks: () => rep(6, () => G.win(PZ.disc))},
  {id: 'c-combo', t: ['Найди комбинацию', 'Комбинацияны тап'], th: [
    ['Перед каждым ходом проверь: есть ли **шахи**, **взятия** и **нападения**? Ищи вилки, связки, сквозные удары и вскрытые шахи.', 'Әр жүріс алдында тексер: **шахтар**, **алулар** және **шабуылдар** бар ма? Шанышқы, байлау, өтпелі соққы мен ашық шахты ізде.']],
   tasks: () => R.shuffle([G.win(PZ.forkN), G.win(PZ.forkQ), G.win(PZ.pin), G.win(PZ.skewer), G.win(PZ.disc), G.win(PZ.forkN), G.win(PZ.pin), G.win(PZ.forkP)])},
  {id: 'c-m2', t: ['Мат в 2 хода', 'Екі жүрісте мат'], th: [
    ['В задаче на мат в 2 хода первый ход часто **тихий**: он не даёт шах, но отнимает у короля последние поля или подводит новую фигуру. После любого ответа противника ставится мат.', 'Екі жүрісте мат есебінде бірінші жүріс көбіне **тыныш** болады: шах бермейді, бірақ патшаның соңғы торларын алады немесе жаңа фигураны әкеледі. Қарсыластың кез келген жауабынан кейін мат қойылады.']],
   tasks: () => rep(6, G.m2)}
 ]},
 {t: ['Дебют: как начинать партию', 'Дебют: ойынды қалай бастау'], d: ['Центр, развитие, безопасность короля', 'Орталық, даму, патша қауіпсіздігі'], ls: [
  {id: 'c-open', t: ['Три правила дебюта', 'Дебюттің үш ережесі'], th: [
    ['1) **Займи центр** пешками (e4, d4) — фигуры из центра контролируют больше полей. 2) **Развивай фигуры**: выведи коней и слонов, каждую — по одному разу. 3) **Спрячь короля** — сделай рокировку.', '1) Пешкалармен **орталықты ал** (e4, d4) — орталықтағы фигуралар көбірек торды бақылайды. 2) **Фигураларды дамыт**: аттар мен пілдерді шығар, әрқайсысын бір реттен. 3) **Патшаны жасыр** — рокировка жаса.'],
    {d: 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR', hl: ['d4', 'e4', 'd5', 'e5'], c: ['Центр — поля d4, e4, d5, e5.', 'Орталық — d4, e4, d5, e5 торлары.']},
    ['Не выводи **ферзя** слишком рано: противник будет гонять его и развивать фигуры с выигрышем времени.', '**Уәзірді** тым ерте шығарма: қарсылас оны қуалап, уақыт ұтып фигураларын дамытады.']],
   tasks: () => R.shuffle(OPENQ).slice(0, 3).map(QQ).concat(R.shuffle(OPEN.slice(0, 5)).slice(0, 4).map(x => LIST(x)))},
  {id: 'c-scholar', t: ['Детский мат и защита от него', 'Балалар маты және одан қорғану'], th: [
    ['**Детский мат** — ловушка для новичков: ферзь и слон вместе нападают на слабое поле **f7** (у белых — f2), которое защищает только король.', '**Балалар маты** — жаңадан бастаушыларға арналған тұзақ: уәзір мен піл бірге тек патша ғана қорғайтын әлсіз **f7** торына (ақтарда — f2) шабуыл жасайды.'],
    {d: 'r1bqkb1r/pppp1ppp/2n2n2/4p2Q/2B1P3/8/PPPP1PPP/RNB1K1NR', ar: ['h5f7'], c: ['1.e4 e5 2.♗c4 ♘c6 3.♕h5 ♘f6?? 4.♕xf7 — мат.', '1.e4 e5 2.♗c4 ♘c6 3.♕h5 ♘f6?? 4.♕xf7 — мат.']},
    ['Защита простая: **защити поле f7** или закрой линию — например, ходами g6, Фe7, Фf6 или конём на f6, если ферзь стоит на f3.', 'Қорғану оңай: **f7 торын қорға** немесе сызықты жап — мысалы, g6, уәзір e7, уәзір f6 жүрістерімен немесе уәзір f3-те тұрса, атты f6-ға қойып.']],
   tasks: () => [Object.assign(LIST({f: SCHOLAR[0].f, s: SCHOLAR[0].s, q: ['Поставь детский мат!', 'Балалар матын қой!']}), {goal: 'mate1'}),
     LIST(DEFEND[0]), LIST(DEFEND[1]),
     Object.assign(LIST({f: SCHOLAR[1].f, s: SCHOLAR[1].s, q: ['Чёрные ошиблись. Поставь мат!', 'Қаралар қателесті. Мат қой!']}), {goal: 'mate1'}),
     LIST(DEFEND[2])]},
  {id: 'c-develop', t: ['Полезные ходы в дебюте', 'Дебюттегі пайдалы жүрістер'], th: [
    ['Каждый ход в начале партии должен **приносить пользу**: занимать центр, выводить фигуру или готовить рокировку. Ход крайней пешкой (a3, h3) в самом начале обычно мало что даёт.', 'Ойын басындағы әр жүріс **пайда әкелуі** керек: орталықты алу, фигураны шығару немесе рокировкаға дайындалу. Ең басында шеткі пешкамен жүру (a3, h3) әдетте аз пайда береді.']],
   tasks: () => R.shuffle(OPEN.slice(2)).map(x => LIST(x)).concat([QQ(R.pick(OPENQ))])}
 ]},
 {t: ['Эндшпиль', 'Эндшпиль'], d: ['Квадрат, оппозиция, пешка в ферзи', 'Шаршы, оппозиция, пешка уәзірге'], ls: [
  {id: 'c-square', t: ['Правило квадрата', 'Шаршы ережесі'], th: [
    ['Догонит ли король пешку? Мысленно построй **квадрат** от пешки до последней горизонтали. Если король противника **внутри квадрата** (или может шагнуть в него, когда его ход) — он догонит пешку. Если нет — пешка станет ферзём.', 'Патша пешканы қуып жете ме? Пешкадан соңғы көлденең сызыққа дейін ойша **шаршы** сыз. Қарсылас патшасы **шаршының ішінде** болса (немесе өз жүрісінде оған кіре алса) — пешканы қуып жетеді. Әйтпесе пешка уәзір болады.'],
    {d: '8/8/7k/8/2P5/8/8/K7', hl: ['c4', 'd4', 'e4', 'f4', 'g4', 'c5', 'd5', 'e5', 'f5', 'g5', 'c6', 'd6', 'e6', 'f6', 'g6', 'c7', 'd7', 'e7', 'f7', 'g7', 'c8', 'd8', 'e8', 'f8', 'g8'], c: ['Квадрат пешки c4. Король h6 вне квадрата: если ход белых, пешка проходит.', 'c4 пешкасының шаршысы. h6 патшасы шаршыдан тыс: ақтардың жүрісі болса, пешка өтеді.']},
    ['Пешка со 2-й горизонтали может пойти сразу на два поля, поэтому квадрат строят как будто от 3-й горизонтали.', '2-көлденең сызықтағы пешка бірден екі торға жүре алады, сондықтан шаршыны 3-көлденең сызықтан бастап сызады.']],
   tasks: () => rep(7, G.kpkSquare)},
  {id: 'c-oppo', t: ['Оппозиция', 'Оппозиция'], th: [
    ['**Оппозиция** — короли стоят друг напротив друга через одно поле. Тот, кому **не нужно** ходить в такой позиции, «держит оппозицию»: чужой король вынужден уступить дорогу.', '**Оппозиция** — патшалар бір тор арқылы бір-біріне қарама-қарсы тұрады. Мұндай позицияда жүрмеуі **тиіс емес** жақ «оппозицияны ұстайды»: қарсылас патшасы жол беруге мәжбүр.'],
    {d: '3k4/8/3K4/3P4/8/8/8/8', c: ['Король на 6-й горизонтали перед пешкой — выигрыш при любой очереди хода.', '6-көлденең сызықта пешканың алдындағы патша — кімнің жүрісі болса да ұтыс.']},
    ['Главное в эндшпиле «король и пешка против короля» — **вывести своего короля вперёд** пешки и взять оппозицию.', '«Патша мен пешка патшаға қарсы» эндшпилінде ең бастысы — **өз патшаңды пешканың алдына шығарып**, оппозицияны алу.']],
   tasks: () => rep(6, G.kpkKey)},
  {id: 'c-promo', t: ['Проведи пешку в ферзи', 'Пешканы уәзірге жеткіз'], th: [
    ['Иди **королём впереди пешки**. Не торопись двигать пешку — сначала займи ключевые поля перед ней. Не отпускай пешку далеко от короля: чужой король её съест.', '**Патшамен пешканың алдында** жүр. Пешканы жылжытуға асықпа — алдымен оның алдындағы негізгі торларды ал. Пешканы патшадан алыс жіберме: қарсылас патшасы оны алып қояды.']],
   tasks: () => [G.kpkPlay(), G.kpkPlay(), G.kpkPlay()]},
  {id: 'c-exam', t: ['Экзамен шахматной школы', 'Шахмат мектебінің емтиханы'], th: [
    ['Финальная проверка всего, что ты изучил: маты, тактика и эндшпиль. Удачи!', 'Үйренгеннің бәрін соңғы тексеру: маттар, тактика және эндшпиль. Сәттілік!']],
   tasks: () => [G.mateQuiz(), G.pz(PZ.m1q), G.pz(PZ.m1back), G.win(PZ.forkN), G.win(PZ.pin), G.win(PZ.skewer), G.m2(), G.kpkKey()]}
 ]}
];

initCourse();
renderHome();

</script>
</body>
</html>
