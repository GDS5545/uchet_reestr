<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Логика</title>
<style>
:root{--bg1:#1b1838;--bg2:#3d2f6e;--card:#fbfaf6;--ink:#1d2421;--muted:#66706b;--accent:#ffb84d;--accent-ink:#3a2500;--ok:#2fa36b;--bad:#e2574c;--chip:#eceee9;--line:#e2e4de;
  --light:#efdcb6;--dark:#b88762;--sel:rgba(255,213,0,.55);--last:rgba(255,200,60,.38)}
*{box-sizing:border-box}
html,body{margin:0}
html{background:#1b1838}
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
.sub{color:#d8d2f2;margin:0 0 14px;line-height:1.5}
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
.opts{display:flex;gap:16px;flex-wrap:wrap;color:#d8d2f2;margin:12px 4px;font-size:14px}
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

/* поле головоломки */
.gwrap{width:100%;max-width:500px;margin:0 auto;user-select:none;-webkit-user-select:none}
.grid{display:grid;aspect-ratio:1;width:100%;background:#fff;border:3px solid #2b2a4a;border-radius:10px;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,.25)}
.cell{position:relative;display:grid;place-items:center;border-right:1px solid #cfd2e0;border-bottom:1px solid #cfd2e0;font-weight:700;color:#2f5bd3;cursor:pointer;min-width:0;min-height:0;overflow:hidden;background:#fff}
.cell.br{border-right:3px solid #2b2a4a}.cell.bb{border-bottom:3px solid #2b2a4a}
.cell.giv{color:#1d1b33;font-weight:800}
.cell.peer{background:#eef0fb}.cell.same{background:#d9defb}.cell.sel{background:#ffe7b0}
.cell.hl{background:#dff3ff}.cell.tgt{background:#ffe7b0;box-shadow:inset 0 0 0 3px #f0a020}
.cell.wrong{color:#e2574c;background:#fde3e1}.cell.ok{background:#dff6ea}
.cell .nt{position:absolute;inset:2px;display:grid;font-weight:600;color:#7a7f96;line-height:1}
.cell .nt span{display:grid;place-items:center}
.cell .cg{position:absolute;left:3px;top:1px;font-weight:800;color:#3d2f6e;line-height:1.05;font-size:.36em;white-space:nowrap}
.g3 .cell,.g4 .cell{font-size:clamp(24px,8vw,44px)}.g5 .cell,.g6 .cell{font-size:clamp(20px,6.2vw,34px)}.g9 .cell{font-size:clamp(16px,4.6vw,27px)}
.g3 .cell .cg,.g4 .cell .cg{font-size:clamp(11px,2.6vw,15px)}.g5 .cell .cg,.g6 .cell .cg{font-size:clamp(10px,2.3vw,13px)}
.g9 .cell .nt{font-size:clamp(7px,1.6vw,10px)}.g6 .cell .nt,.g5 .cell .nt{font-size:clamp(8px,2vw,12px)}.g4 .cell .nt,.g3 .cell .nt{font-size:clamp(9px,2.4vw,14px)}
.grid.mini{max-width:230px;border-width:2px;box-shadow:none}
.grid.mini .cell{font-size:18px;cursor:default}.grid.mini .cell .cg{font-size:9px}
.pad{display:grid;gap:6px;grid-template-columns:repeat(5,1fr)}
.pad button{background:#fff;border:2px solid var(--line);border-radius:12px;padding:10px 0;font-size:22px;font-weight:800;color:#2b2a4a}
.pad button:active{background:var(--chip)}
.pad button.done{opacity:.35}
.tools{display:flex;gap:6px;flex-wrap:wrap}
.tools button{background:var(--chip);border-radius:10px;padding:9px 11px;font-weight:700;color:var(--ink)}
.tools button.on{background:var(--accent);color:var(--accent-ink)}
.stat{display:flex;gap:14px;flex-wrap:wrap;font-weight:700;color:var(--muted)}
.lvls{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
.lvc{background:var(--card);border-radius:16px;padding:14px;text-align:left;color:var(--ink);display:flex;gap:12px;align-items:center}
.lvc .ic{flex:none;width:48px;height:48px;border-radius:12px;background:var(--chip);display:grid;place-items:center;font-weight:900;font-size:16px}
.lvc b{display:block}.lvc small{color:var(--muted)}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div class="logo"><b>🧩</b><span id="appTitle"></span></div>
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
      <div class="tlayout">
        <div><div class="gwrap" id="gWrap"></div></div>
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
/* ================= генераторы головоломок ================= */
const PZL = (() => {
  const rnd = n => Math.floor(Math.random() * n);
  const shuffle = a => { a = a.slice(); for(let i = a.length - 1; i > 0; i--){ const j = rnd(i + 1); [a[i], a[j]] = [a[j], a[i]]; } return a; };
  const bits = m => { let c = 0; while(m){ m &= m - 1; c++; } return c; };
  const low = m => { for(let d = 1; d <= 9; d++) if(m & (1 << d)) return d; return 0; };
  const BOX = {4: [2, 2], 6: [2, 3], 9: [3, 3]};

  /* ---------- судоку ---------- */
  const unitCache = {};
  function units(N){
    if(unitCache[N]) return unitCache[N];
    const [br, bc] = BOX[N], U = [], peers = [];
    for(let r = 0; r < N; r++){ const u = []; for(let c = 0; c < N; c++) u.push(r * N + c); U.push(u); }
    for(let c = 0; c < N; c++){ const u = []; for(let r = 0; r < N; r++) u.push(r * N + c); U.push(u); }
    for(let R = 0; R < N; R += br) for(let C = 0; C < N; C += bc){ const u = []; for(let r = R; r < R + br; r++) for(let c = C; c < C + bc; c++) u.push(r * N + c); U.push(u); }
    for(let i = 0; i < N * N; i++){ const s = new Set(); U.forEach(u => { if(u.includes(i)) u.forEach(x => { if(x !== i) s.add(x); }); }); peers.push([...s]); }
    const boxOf = i => Math.floor(Math.floor(i / N) / br) * (N / bc) + Math.floor((i % N) / bc);
    return unitCache[N] = {U, peers, boxOf, rows: U.slice(0, N), cols: U.slice(N, 2 * N), boxes: U.slice(2 * N)};
  }
  const full = N => ((1 << (N + 1)) - 2);
  // число решений (не больше limit)
  function sdCount(g, N, limit){
    g = g.slice(); const {peers} = units(N); let cnt = 0;
    const cand = i => { let m = full(N); for(const p of peers[i]) if(g[p]) m &= ~(1 << g[p]); return m; };
    (function rec(){
      if(cnt >= limit) return;
      let best = -1, bm = 0, bc = 99;
      for(let i = 0; i < g.length; i++) if(!g[i]){ const m = cand(i), c = bits(m); if(c < bc){ bc = c; best = i; bm = m; if(!c) return; if(c === 1) break; } }
      if(best < 0){ cnt++; return; }
      for(let d = 1; d <= N; d++) if(bm & (1 << d)){ g[best] = d; rec(); g[best] = 0; if(cnt >= limit) return; }
    })();
    return cnt;
  }
  function sdFull(N){
    const g = new Array(N * N).fill(0), {peers} = units(N);
    (function rec(i){
      if(i === g.length) return true;
      for(const d of shuffle([...Array(N).keys()].map(x => x + 1))){ if(peers[i].some(p => g[p] === d)) continue; g[i] = d; if(rec(i + 1)) return true; }
      g[i] = 0; return false;
    })(0);
    return g;
  }
  // логическое решение: 1 — только «одиночки», 2 — пары и указывающие цифры, 3 — не решается этими приёмами
  function sdGrade(puz, N){
    const {U, peers, boxes, rows, cols} = units(N), g = puz.slice(), cand = new Array(N * N).fill(0);
    for(let i = 0; i < g.length; i++) if(!g[i]){ let m = full(N); for(const p of peers[i]) if(g[p]) m &= ~(1 << g[p]); cand[i] = m; }
    const place = (i, d) => { g[i] = d; cand[i] = 0; for(const p of peers[i]) cand[p] &= ~(1 << d); };
    let level = 1;
    for(let guard = 0; guard < 500; guard++){
      if(g.every(x => x)) return level;
      let did = false;
      for(let i = 0; i < g.length; i++) if(!g[i] && bits(cand[i]) === 1){ place(i, low(cand[i])); did = true; }
      if(did) continue;
      for(const u of U) for(let d = 1; d <= N; d++){
        if(u.some(i => g[i] === d)) continue;
        const pl = u.filter(i => !g[i] && (cand[i] & (1 << d)));
        if(pl.length === 1){ place(pl[0], d); did = true; }
        if(!pl.length) return 3;
      }
      if(did) continue;
      // уровень 2: открытые пары
      for(const u of U){
        const two = u.filter(i => !g[i] && bits(cand[i]) === 2);
        for(let a = 0; a < two.length; a++) for(let b = a + 1; b < two.length; b++) if(cand[two[a]] === cand[two[b]]){
          for(const i of u) if(i !== two[a] && i !== two[b] && !g[i] && (cand[i] & cand[two[a]])){ cand[i] &= ~cand[two[a]]; did = true; }
        }
      }
      // указывающие цифры и «захват» линией
      for(const bx of boxes) for(let d = 1; d <= N; d++){
        const pl = bx.filter(i => !g[i] && (cand[i] & (1 << d))); if(pl.length < 2) continue;
        const r0 = Math.floor(pl[0] / N), c0 = pl[0] % N;
        if(pl.every(i => Math.floor(i / N) === r0)) for(const i of rows[r0]) if(!bx.includes(i) && (cand[i] & (1 << d))){ cand[i] &= ~(1 << d); did = true; }
        if(pl.every(i => i % N === c0)) for(const i of cols[c0]) if(!bx.includes(i) && (cand[i] & (1 << d))){ cand[i] &= ~(1 << d); did = true; }
      }
      for(const ln of rows.concat(cols)) for(let d = 1; d <= N; d++){
        const pl = ln.filter(i => !g[i] && (cand[i] & (1 << d))); if(pl.length < 2) continue;
        const b0 = units(N).boxOf(pl[0]);
        if(pl.every(i => units(N).boxOf(i) === b0)) for(const i of boxes[b0]) if(!ln.includes(i) && (cand[i] & (1 << d))){ cand[i] &= ~(1 << d); did = true; }
      }
      if(did){ level = 2; continue; }
      return 3;
    }
    return 3;
  }
  // уровни: [N, минимум подсказок, максимум, нужный уровень логики]
  const SD_LV = [[4, 8, 10, 1], [6, 16, 20, 1], [9, 36, 40, 1], [9, 29, 33, 1], [9, 24, 30, 2], [9, 22, 27, 3]];
  function sudoku(lv){
    const [N, mn, mx, need] = SD_LV[lv];
    for(let attempt = 0; attempt < 60; attempt++){
      const sol = sdFull(N), puz = sol.slice();
      const target = mn + rnd(mx - mn + 1);
      const order = shuffle([...Array(N * N).keys()]);
      let clues = N * N;
      for(const i of order){
        if(clues <= target) break;
        const j = N * N - 1 - i;  // симметрия
        const v1 = puz[i], v2 = puz[j];
        if(!v1) continue;
        puz[i] = 0; if(j !== i) puz[j] = 0;
        if(sdCount(puz, N, 2) !== 1){ puz[i] = v1; puz[j] = v2; continue; }
        clues -= (j !== i && v2) ? 2 : 1;
      }
      if(clues > mx) continue;
      const gr = sdGrade(puz, N);
      if(gr !== need && !(need === 1 && gr === 1)) continue;
      return {kind: 'sudoku', N, lv, puz, sol};
    }
    return null;
  }
  /* ---------- кен-кен ---------- */
  const KK_LV = [[3, '+'], [4, '+-'], [5, '+-*'], [6, '+-*/']];
  function latin(N){
    const g = new Array(N * N).fill(0);
    (function rec(i){
      if(i === g.length) return true;
      const r = Math.floor(i / N), c = i % N;
      for(const d of shuffle([...Array(N).keys()].map(x => x + 1))){
        let ok = true; for(let k = 0; k < N; k++){ if(g[r * N + k] === d || g[k * N + c] === d){ ok = false; break; } }
        if(!ok) continue; g[i] = d; if(rec(i + 1)) return true;
      }
      g[i] = 0; return false;
    })(0);
    return g;
  }
  function cages(N, sol, ops){
    const id = new Array(N * N).fill(-1), list = [];
    for(const start of shuffle([...Array(N * N).keys()])){
      if(id[start] >= 0) continue;
      const r = Math.random(), want = N === 3 ? (r < .25 ? 1 : r < .8 ? 2 : 3) : (r < .1 ? 1 : r < .6 ? 2 : r < .9 ? 3 : 4);
      const cells = [start]; id[start] = list.length;
      while(cells.length < want){
        const fr = [];
        for(const x of cells){ const xr = Math.floor(x / N), xc = x % N; for(const [dr, dc] of [[1, 0], [-1, 0], [0, 1], [0, -1]]){ const nr = xr + dr, nc = xc + dc; if(nr >= 0 && nr < N && nc >= 0 && nc < N && id[nr * N + nc] < 0) fr.push(nr * N + nc); } }
        if(!fr.length) break;
        const nx = fr[rnd(fr.length)]; id[nx] = list.length; cells.push(nx);
      }
      list.push({cells: cells.sort((a, b) => a - b)});
    }
    for(const cg of list){
      const v = cg.cells.map(i => sol[i]);
      if(v.length === 1){ cg.op = ''; cg.t = v[0]; continue; }
      const can = [];
      if(ops.includes('+')) can.push('+');
      if(ops.includes('*')) can.push('*');
      if(v.length === 2){
        const a = Math.max(...v), b = Math.min(...v);
        if(ops.includes('-')) can.push('-', '-');
        if(ops.includes('/') && a % b === 0) can.push('/', '/', '/');
      }
      let op = can[rnd(can.length)];
      if(op === '*' && v.reduce((s, x) => s * x, 1) > 120) op = '+';
      cg.op = op;
      const a = Math.max(...v), b = Math.min(...v);
      cg.t = op === '+' ? v.reduce((s, x) => s + x, 0) : op === '*' ? v.reduce((s, x) => s * x, 1) : op === '-' ? a - b : a / b;
    }
    return {id, list};
  }
  function cageOk(cg, vals, complete){
    if(cg.op === '') return !complete || vals[0] === cg.t;
    if(cg.op === '+'){ const s = vals.reduce((a, b) => a + b, 0); return complete ? s === cg.t : s < cg.t; }
    if(cg.op === '*'){ const p = vals.reduce((a, b) => a * b, 1); return complete ? p === cg.t : cg.t % p === 0; }
    if(!complete) return true;
    const a = Math.max(...vals), b = Math.min(...vals);
    return cg.op === '-' ? a - b === cg.t : a === b * cg.t;
  }
  function kkCount(N, cg, limit){
    const g = new Array(N * N).fill(0); let cnt = 0;
    const of = cg.id;
    (function rec(i){
      if(cnt >= limit) return;
      if(i === g.length){ cnt++; return; }
      const r = Math.floor(i / N), c = i % N, C = cg.list[of[i]];
      for(let d = 1; d <= N; d++){
        let ok = true; for(let k = 0; k < N; k++){ if((k < c && g[r * N + k] === d) || (k < r && g[k * N + c] === d)){ ok = false; break; } }
        if(!ok) continue;
        g[i] = d;
        const filled = C.cells.filter(x => x <= i), vals = filled.map(x => g[x]);
        if(cageOk(C, vals, filled.length === C.cells.length)) rec(i + 1);
        g[i] = 0;
        if(cnt >= limit) return;
      }
    })(0);
    return cnt;
  }
  function kenken(lv){
    const [N, ops] = KK_LV[lv];
    for(let attempt = 0; attempt < 400; attempt++){
      const sol = latin(N), cg = cages(N, sol, ops);
      if(cg.list.filter(c => c.op === '').length > Math.ceil(N / 2)) continue;
      if(kkCount(N, cg, 2) === 1) return {kind: 'kenken', N, lv, sol, puz: new Array(N * N).fill(0), cages: cg.list.map(c => ({cells: c.cells, op: c.op, t: c.t})), cid: cg.id};
    }
    return null;
  }
  return {units, sdCount, sdFull, sdGrade, sudoku, kenken, latin, cageOk, kkCount, SD_LV, KK_LV, bits, shuffle, rnd, BOX};
})();


/* ================= общее ================= */
const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const L2 = x => Array.isArray(x) ? (LANG === 'kk' ? (x[1] != null ? x[1] : x[0]) : x[0]) : x;
const md = s => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/\n/g, '<br>');
const R = {i: n => Math.floor(Math.random() * n), pick: a => a[Math.floor(Math.random() * a.length)], shuffle: a => PZL.shuffle(a)};
const OPS = {'+': '+', '-': '−', '*': '×', '/': '÷', '': ''};
const TX = {
  ru: {title:'Логика', hTitle:'Судоку и кен-кен', hSub:'Логические головоломки с цифрами: учимся приёмам и решаем головоломки разной сложности.',
    mSchool:'🎓 Учимся', mSud:'🔢 Судоку', mKen:'➗ Кен-кен', progTxt:'Пройдено уроков: {0} из {1}', lessonsN:'уроков: {0}',
    back:'← Назад', start:'Начать упражнения', next:'Дальше', check:'Проверить',
    okMsg:['Верно!','Отлично!','Молодец!','Точно!','Здорово!'], wrong:'Не так. Попробуй ещё раз.', solShown:'Посмотри правильный ответ и запомни его.',
    passed:'Урок пройден!', notPassed:'Пока не получилось', need:'Чтобы открыть следующий урок, нужна хотя бы одна звезда.', again:'Ещё раз', toList:'К урокам', nextLesson:'Следующий урок',
    optUnlock:'Открыть все уроки (для учителя)', optSound:'Звук', optErr:'Сразу показывать ошибки', addName:'Имя ученика:', errsTxt:'ошибок: {0}',
    notes:'✏️ Заметки', erase:'⌫ Стереть', hint:'💡 Подсказка', undo:'↶ Отменить', time:'⏱ {0}', errs:'❌ {0}', hints:'💡 {0}',
    solved:'Решено! 🎉', resTime:'Время: {0}', resErr:'Ошибок: {0}', resHint:'Подсказок: {0}', newP:'Новая головоломка', toLevels:'К уровням', resume:'Продолжить начатую', loading:'Готовлю головоломку…',
    sdLv:['4×4 — для малышей','6×6 — разминка','9×9 · Лёгкий','9×9 · Средний','9×9 · Сложный','9×9 · Эксперт'],
    sdLvD:['цифры 1–4','цифры 1–6','только простые приёмы','меньше подсказок','нужны заметки и пары','для настоящих мастеров'],
    kkLv:['3×3 · сложение','4×4 · + и −','5×5 · + − ×','6×6 · все действия'], kkLvD:['для начала','вычитание','умножение','и деление тоже'],
    lvStat:'решено: {0}{1}', best:' · лучшее: {0}',
    sdP:'Заполни поле: в каждой строке, столбце и квадрате каждая цифра — один раз.', kkP:'Заполни поле: в строках и столбцах цифры не повторяются, области дают нужный результат.',
    cellP:'Какая цифра должна стоять в выделенной клетке?', placeP:'В выделенном квадрате цифра {0} может стоять только в одной клетке. Нажми на неё!',
    lastHint:'В выделенной строке, столбце или квадрате не хватает одной цифры.', singleHint:'Посмотри, какие цифры уже есть в строке, столбце и квадрате этой клетки.', placeHint:'Цифра {0} уже есть в некоторых строках и столбцах — туда её ставить нельзя.',
    pairQ:'Область из двух клеток «{0}» в поле {1}×{1}. Какая пара чисел подходит?', and:'и',
    lblL:'Логика, урок «{0}»: {1}%{2}', lblS:'Судоку {0}: решено за {1}', lblK:'Кен-кен {0}: решено за {1}', lblX:' (ошибок: {0}, подсказок: {1})'},
  kk: {title:'Логика', hTitle:'Судоку және кен-кен', hSub:'Сандармен логикалық басқатырғыштар: тәсілдерді үйреніп, әртүрлі деңгейдегі басқатырғыштарды шешеміз.',
    mSchool:'🎓 Үйренеміз', mSud:'🔢 Судоку', mKen:'➗ Кен-кен', progTxt:'Өтілген сабақ: {0} / {1}', lessonsN:'сабақ: {0}',
    back:'← Артқа', start:'Жаттығуды бастау', next:'Әрі қарай', check:'Тексеру',
    okMsg:['Дұрыс!','Керемет!','Жарайсың!','Дәл таптың!','Тамаша!'], wrong:'Олай емес. Тағы байқап көр.', solShown:'Дұрыс жауабын қара да, есіңе сақта.',
    passed:'Сабақ өтілді!', notPassed:'Әзірге шықпады', need:'Келесі сабақты ашу үшін кемінде бір жұлдыз керек.', again:'Тағы бір рет', toList:'Сабақтарға', nextLesson:'Келесі сабақ',
    optUnlock:'Барлық сабақты ашу (мұғалімге)', optSound:'Дыбыс', optErr:'Қателерді бірден көрсету', addName:'Оқушының аты:', errsTxt:'қате: {0}',
    notes:'✏️ Белгілер', erase:'⌫ Өшіру', hint:'💡 Кеңес', undo:'↶ Қайтару', time:'⏱ {0}', errs:'❌ {0}', hints:'💡 {0}',
    solved:'Шешілді! 🎉', resTime:'Уақыт: {0}', resErr:'Қате: {0}', resHint:'Кеңес: {0}', newP:'Жаңа басқатырғыш', toLevels:'Деңгейлерге', resume:'Бастағанды жалғастыру', loading:'Басқатырғыш дайындалуда…',
    sdLv:['4×4 — кішкентайларға','6×6 — жаттығу','9×9 · Жеңіл','9×9 · Орташа','9×9 · Қиын','9×9 · Сарапшы'],
    sdLvD:['1–4 сандары','1–6 сандары','тек қарапайым тәсілдер','кеңес азырақ','белгілер мен жұптар керек','нағыз шеберлерге'],
    kkLv:['3×3 · қосу','4×4 · + және −','5×5 · + − ×','6×6 · барлық амал'], kkLvD:['бастау үшін','азайту','көбейту','бөлу де бар'],
    lvStat:'шешілді: {0}{1}', best:' · ең жақсы: {0}',
    sdP:'Торды толтыр: әр жолда, бағанда және шаршыда әр сан бір рет.', kkP:'Торды толтыр: жолдар мен бағандарда сандар қайталанбайды, аймақтар керекті нәтиже береді.',
    cellP:'Белгіленген торға қай сан тұруы керек?', placeP:'Белгіленген шаршыда {0} саны тек бір торға тұра алады. Соны бас!',
    lastHint:'Белгіленген жолда, бағанда не шаршыда бір сан жетпейді.', singleHint:'Осы тордың жолында, бағанында және шаршысында қандай сандар бар екенін қара.', placeHint:'{0} саны кейбір жолдар мен бағандарда бар — оны ол жерге қоюға болмайды.',
    pairQ:'{1}×{1} торындағы екі торлы «{0}» аймағы. Қай сандар жұбы сәйкес келеді?', and:'және',
    lblL:'Логика, «{0}» сабағы: {1}%{2}', lblS:'Судоку {0}: {1} ішінде шешілді', lblK:'Кен-кен {0}: {1} ішінде шешілді', lblX:' (қате: {0}, кеңес: {1})'}
};
const t = (k, ...a) => { let s = TX[LANG][k]; if(s == null) s = TX.ru[k]; if(s == null) return k; if(typeof s === 'string') a.forEach((v, i) => { s = s.split('{' + i + '}').join(v); }); return s; };
const fmtT = s => Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');

/* ================= профили и данные ================= */
const store = {get(k, d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } }, set(k, v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }};
let profiles = store.get('mmt.profiles', null);
if(!profiles || !profiles.length){ const id = 'p' + Date.now(); profiles = [{id, name: LANG === 'kk' ? 'Оқушы' : 'Ученик'}]; store.set('mmt.profiles', profiles); store.set('mmt.cur', id); }
let curId = store.get('mmt.cur', profiles[0].id); if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let D;
function loadData(){
  D = Object.assign({done: {}, history: [], opts: {}, st: {}, cur: {}}, store.get('lg.data.' + curId, {}));
  if(!D.done || Array.isArray(D.done)) D.done = {};
  D.opts = Object.assign({sound: true, unlock: false, showErr: true}, D.opts || {}); D.st = D.st || {}; D.cur = D.cur || {};
}
function saveD(){ store.set('lg.data.' + curId, D); }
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
    const notes = {tap: [[600, .05]], ok: [[660, .09], [880, .14]], bad: [[220, .18]], win: [[523, .1], [659, .1], [784, .1], [1046, .25]]}[kind] || [[500, .06]];
    let at = AC.currentTime;
    for(const [f, d] of notes){ const o = AC.createOscillator(), g = AC.createGain(); o.type = kind === 'bad' ? 'triangle' : 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(.12, at); g.gain.exponentialRampToValueAtTime(.001, at + d + .05); o.connect(g); g.connect(AC.destination); o.start(at); o.stop(at + d + .06); at += d; }
  }catch(e){}
}

/* ================= отрисовка поля ================= */
// m: {N, kind, puz, user, sol, notes, cages, cid}; o: {sel, hl:[], tgt, mini, showErr}
function gridHTML(m, o){
  o = o || {};
  const N = m.N, br = m.kind === 'sudoku' ? PZL.BOX[N] : null;
  const val = i => m.puz[i] || (m.user && m.user[i]) || 0;
  const selV = o.sel != null && o.sel >= 0 ? val(o.sel) : 0;
  const peerOf = i => o.sel != null && o.sel >= 0 && i !== o.sel && (Math.floor(i / N) === Math.floor(o.sel / N) || i % N === o.sel % N || (br && PZL.units(N).boxOf(i) === PZL.units(N).boxOf(o.sel)));
  const head = {};
  if(m.cages) m.cages.forEach(c => { head[c.cells[0]] = c.t + OPS[c.op]; });
  let h = '<div class="grid g' + N + (o.mini ? ' mini' : '') + '" style="grid-template-columns:repeat(' + N + ',minmax(0,1fr));grid-template-rows:repeat(' + N + ',minmax(0,1fr))">';
  for(let i = 0; i < N * N; i++){
    const r = Math.floor(i / N), c = i % N, v = val(i);
    let cls = 'cell';
    if(c < N - 1 && (br ? (c + 1) % br[1] === 0 : m.cid[i] !== m.cid[i + 1])) cls += ' br';
    if(r < N - 1 && (br ? (r + 1) % br[0] === 0 : m.cid[i] !== m.cid[i + N])) cls += ' bb';
    if(m.puz[i]) cls += ' giv';
    if(o.hl && o.hl.includes(i)) cls += ' hl';
    if(peerOf(i)) cls += ' peer';
    if(selV && v === selV && i !== o.sel) cls += ' same';
    if(o.sel === i) cls += ' sel';
    if(o.tgt === i) cls += ' tgt';
    if(!m.puz[i] && v && o.showErr && m.sol && v !== m.sol[i]) cls += ' wrong';
    if(o.good && o.good.includes(i)) cls += ' ok';
    let inner = v ? String(v) : '';
    if(!v && m.notes && m.notes[i]){
      const k = N <= 4 ? 2 : 3;
      inner = '<span class="nt" style="grid-template-columns:repeat(' + k + ',1fr)">' + [...Array(N).keys()].map(d => '<span>' + (m.notes[i] & (1 << (d + 1)) ? d + 1 : '') + '</span>').join('') + '</span>';
    }
    if(head[i]) inner = '<span class="cg">' + head[i] + '</span>' + inner;
    h += '<div class="' + cls + '" data-i="' + i + '">' + inner + '</div>';
  }
  return h + '</div>';
}

/* ================= экраны ================= */
function show(id){ document.querySelectorAll('.screen').forEach(s => s.classList.toggle('on', s.id === id)); window.scrollTo(0, 0); }
document.addEventListener('click', e => { if(e.target.closest('[data-home]')){ P = null; renderHome(); } });
let homeMode = 'school', openGroup = null;
const LESSONS = [];
function initCourse(){ COURSE.forEach((gr, gi) => gr.ls.forEach(l => { l.gr = gi; l.idx = LESSONS.length; LESSONS.push(l); })); }
const starsOf = l => (D.done[l.id] || {}).stars || 0;
const isOpen = l => D.opts.unlock || l.idx === 0 || (LESSONS[l.idx - 1].gr !== l.gr ? true : starsOf(LESSONS[l.idx - 1]) >= 1);
const SDP = [5, 10, 15, 20, 25, 30], KKP = [5, 10, 15, 20];
const mkModel = z => ({kind: z.kind, N: z.N, lv: z.lv, puz: z.puz.slice(), sol: z.sol.slice(), user: new Array(z.N * z.N).fill(0), notes: new Array(z.N * z.N).fill(0), cages: z.cages || null, cid: z.cid || null});

function renderHome(){
  show('scrHome'); renderProfiles();
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('appTitle').textContent = t('title'); $('hTitle').textContent = t('hTitle'); $('hSub').textContent = t('hSub');
  $('modes').innerHTML = [['school', t('mSchool')], ['sudoku', t('mSud')], ['kenken', t('mKen')]].map(([k, l]) => '<button data-mode="' + k + '" class="' + (homeMode === k ? 'on' : '') + '">' + l + '</button>').join('');
  $('modes').onclick = e => { const b = e.target.closest('[data-mode]'); if(b){ homeMode = b.dataset.mode; renderHome(); } };
  const body = $('homeBody');
  if(homeMode === 'school'){
    const done = LESSONS.filter(l => starsOf(l) >= 1).length;
    if(openGroup === null){ const cur = LESSONS.find(l => starsOf(l) < 1); openGroup = cur ? cur.gr : 0; }
    let h = '<div class="prog"><span>' + t('progTxt', done, LESSONS.length) + '</span><div class="pbar"><i style="width:' + Math.round(done / LESSONS.length * 100) + '%"></i></div></div>';
    COURSE.forEach((gr, gi) => {
      const all = gr.ls.every(l => starsOf(l) >= 1), st = gr.ls.reduce((s, l) => s + starsOf(l), 0);
      h += '<div class="lvl' + (all ? ' done' : ' cur') + (openGroup === gi ? ' open' : '') + '"><button class="lvlh" data-gr="' + gi + '"><span class="num">' + (all ? '✓' : gr.i) + '</span><span><b>' + esc(L2(gr.t)) + '</b><small>' + esc(L2(gr.d)) + ' · ' + t('lessonsN', gr.ls.length) + ' · ★ ' + st + '/' + gr.ls.length * 3 + '</small></span><span class="chev">' + (openGroup === gi ? '▴' : '▾') + '</span></button><div class="lessons">' +
        gr.ls.map(l => '<button class="les" data-les="' + l.idx + '"' + (isOpen(l) ? '' : ' disabled') + '><b>' + esc(L2(l.t)) + '</b><span class="st">' + (isOpen(l) ? '★'.repeat(starsOf(l)) + '<span style="color:#ccc">' + '★'.repeat(3 - starsOf(l)) + '</span>' : '🔒') + '</span></button>').join('') + '</div></div>';
    });
    h += '<div class="opts"><label><input type="checkbox" id="optUnlock"' + (D.opts.unlock ? ' checked' : '') + '> ' + t('optUnlock') + '</label><label><input type="checkbox" id="optSound"' + (D.opts.sound ? ' checked' : '') + '> ' + t('optSound') + '</label><label><input type="checkbox" id="optErr"' + (D.opts.showErr ? ' checked' : '') + '> ' + t('optErr') + '</label></div>';
    body.innerHTML = h;
    body.onclick = e => {
      const g = e.target.closest('[data-gr]'); if(g){ openGroup = openGroup === +g.dataset.gr ? -1 : +g.dataset.gr; renderHome(); return; }
      const les = e.target.closest('[data-les]'); if(les && !les.disabled) openLesson(LESSONS[+les.dataset.les]);
    };
  } else {
    const kind = homeMode, names = t(kind === 'sudoku' ? 'sdLv' : 'kkLv'), descs = t(kind === 'sudoku' ? 'sdLvD' : 'kkLvD');
    const cur = D.cur[kind];
    let h = cur ? '<div class="btns" style="margin:0 0 12px"><button class="big-btn" id="resumeB">▶ ' + t('resume') + ' · ' + esc(names[cur.m.lv]) + '</button></div>' : '';
    h += '<div class="lvls">' + names.map((n, lv) => { const st = D.st[kind + '-' + lv] || {n: 0}; const N = kind === 'sudoku' ? PZL.SD_LV[lv][0] : PZL.KK_LV[lv][0];
      return '<button class="lvc" data-lv="' + lv + '"><span class="ic">' + N + '×' + N + '</span><span><b>' + esc(n) + '</b><small>' + esc(descs[lv]) + ' · ' + t('lvStat', st.n, st.best ? t('best', fmtT(st.best)) : '') + '</small></span></button>'; }).join('') + '</div>';
    h += '<div class="opts"><label><input type="checkbox" id="optErr"' + (D.opts.showErr ? ' checked' : '') + '> ' + t('optErr') + '</label><label><input type="checkbox" id="optSound"' + (D.opts.sound ? ' checked' : '') + '> ' + t('optSound') + '</label></div>';
    body.innerHTML = h;
    body.onclick = e => {
      if(e.target.id === 'resumeB'){ startFree(kind, cur.m.lv, true); return; }
      const b = e.target.closest('[data-lv]'); if(b) startFree(kind, +b.dataset.lv, false);
    };
  }
  if($('optUnlock')) $('optUnlock').onchange = e => { D.opts.unlock = e.target.checked; saveD(); renderHome(); };
  if($('optSound')) $('optSound').onchange = e => { D.opts.sound = e.target.checked; saveD(); };
  if($('optErr')) $('optErr').onchange = e => { D.opts.showErr = e.target.checked; saveD(); };
}

/* ================= игровое поле ================= */
let P = null;   // текущая партия: {mode, m, sel, notesMode, errs, hints, undo, sec, done, task}
function render(){
  if(!P) return;
  const T = P.task || {};
  $('gWrap').innerHTML = gridHTML(P.m, {sel: P.sel, showErr: P.mode === 'free' ? D.opts.showErr : true, hl: T.hl, tgt: T.type === 'cell' ? T.tgt : undefined, good: P.good});
  if(P.mode === 'free' || T.type === 'solve') $('pStat').innerHTML = '<span>' + t('time', fmtT(P.sec)) + '</span><span>' + t('errs', P.errs) + '</span><span>' + t('hints', P.hints) + '</span>';
  else $('pStat').innerHTML = '';
  if(T.type === 'quiz') return;
  if(T.type === 'place'){ $('tExtra').innerHTML = ''; return; }
  const N = P.m.N, cnt = d => P.m.puz.concat([]).map((v, i) => v || P.m.user[i]).filter((v, i) => v === d && v === P.m.sol[i]).length;
  $('tExtra').innerHTML = '<div class="pad" style="grid-template-columns:repeat(' + (N <= 6 ? N : 5) + ',1fr)">' + [...Array(N).keys()].map(k => '<button data-d="' + (k + 1) + '" class="' + (cnt(k + 1) >= N ? 'done' : '') + '">' + (k + 1) + '</button>').join('') + '</div>' +
    (T.type === 'cell' ? '' : '<div class="tools" style="margin-top:8px"><button data-tool="notes" class="' + (P.notesMode ? 'on' : '') + '">' + t('notes') + '</button><button data-tool="erase">' + t('erase') + '</button><button data-tool="undo">' + t('undo') + '</button><button data-tool="hint">' + t('hint') + '</button></div>');
}
$('gWrap').addEventListener('click', e => {
  const c = e.target.closest('[data-i]'); if(!c || !P || P.done) return;
  const i = +c.dataset.i, T = P.task || {};
  if(T.type === 'place'){ placeAnswer(i); return; }
  if(T.type === 'cell') return;
  P.sel = i; beep('tap'); render();
});
$('tExtra').addEventListener('click', e => {
  if(!P || P.done) return;
  const d = e.target.closest('[data-d]'); if(d){ put(+d.dataset.d); return; }
  const tl = e.target.closest('[data-tool]'); if(!tl) return;
  const k = tl.dataset.tool;
  if(k === 'notes'){ P.notesMode = !P.notesMode; render(); }
  if(k === 'erase') erase();
  if(k === 'undo') undo();
  if(k === 'hint') hint();
});
document.addEventListener('keydown', e => {
  if(!P || P.done || !$('scrPlay').classList.contains('on')) return;
  const N = P.m.N, T = P.task || {};
  if(/^[1-9]$/.test(e.key) && +e.key <= N){ put(+e.key); e.preventDefault(); return; }
  if(T.type === 'cell' || T.type === 'place' || T.type === 'quiz') return;
  if(e.key === 'Backspace' || e.key === 'Delete' || e.key === '0'){ erase(); e.preventDefault(); return; }
  if(e.key === 'n' || e.key === 'т'){ P.notesMode = !P.notesMode; render(); return; }
  const mv = {ArrowUp: -N, ArrowDown: N, ArrowLeft: -1, ArrowRight: 1}[e.key];
  if(mv){ const s = P.sel < 0 ? 0 : P.sel; const n = s + mv; if(n >= 0 && n < N * N && !(Math.abs(mv) === 1 && Math.floor(n / N) !== Math.floor(s / N))) P.sel = n; render(); e.preventDefault(); }
});
const peersOf = (m, i) => { const N = m.N; const out = []; for(let k = 0; k < N * N; k++){ if(k === i) continue; if(Math.floor(k / N) === Math.floor(i / N) || k % N === i % N || (m.kind === 'sudoku' && PZL.units(N).boxOf(k) === PZL.units(N).boxOf(i))) out.push(k); } return out; };
function put(d){
  const T = P.task || {}, m = P.m;
  if(T.type === 'cell'){ cellAnswer(d); return; }
  const i = P.sel; if(i == null || i < 0 || m.puz[i]) return;
  if(P.notesMode){ if(m.user[i]) return; P.undo.push({i, v: m.user[i], n: m.notes[i]}); m.notes[i] ^= (1 << d); render(); saveCur(); return; }
  P.undo.push({i, v: m.user[i], n: m.notes[i]});
  if(m.user[i] === d){ m.user[i] = 0; render(); saveCur(); return; }
  m.user[i] = d; m.notes[i] = 0;
  if(d === m.sol[i]){ beep('tap'); for(const p of peersOf(m, i)) m.notes[p] &= ~(1 << d); }
  else if(P.mode === 'task' || D.opts.showErr){ P.errs++; beep('bad'); if(P.mode === 'task') S.errs++; }
  render(); saveCur(); checkWin();
}
function erase(){ const m = P.m, i = P.sel; if(i == null || i < 0 || m.puz[i]) return; P.undo.push({i, v: m.user[i], n: m.notes[i]}); m.user[i] = 0; m.notes[i] = 0; render(); saveCur(); }
function undo(){ const u = P.undo.pop(); if(!u) return; P.m.user[u.i] = u.v; P.m.notes[u.i] = u.n; P.sel = u.i; render(); saveCur(); }
function hint(){
  const m = P.m; let i = P.sel;
  if(i == null || i < 0 || m.puz[i] || m.user[i] === m.sol[i]){ const c = [...Array(m.N * m.N).keys()].filter(k => !m.puz[k] && m.user[k] !== m.sol[k]); if(!c.length) return; i = c[R.i(c.length)]; }
  P.undo.push({i, v: m.user[i], n: m.notes[i]}); m.user[i] = m.sol[i]; m.notes[i] = 0; P.sel = i; P.hints++;
  for(const p of peersOf(m, i)) m.notes[p] &= ~(1 << m.sol[i]);
  render(); saveCur(); checkWin();
}
const solvedNow = m => m.sol.every((v, i) => (m.puz[i] || m.user[i]) === v);
function checkWin(){
  if(!solvedNow(P.m)) return;
  P.done = true; P.good = [...Array(P.m.N * P.m.N).keys()]; render(); beep('win');
  if(P.mode === 'task'){ taskOk(); return; }
  const m = P.m, kind = m.kind, base = (kind === 'sudoku' ? SDP : KKP)[m.lv], pts = Math.max(2, base - 2 * P.hints);
  const key = kind + '-' + m.lv, st = D.st[key] = D.st[key] || {n: 0}; st.n++; if(!P.hints && (!st.best || P.sec < st.best)) st.best = P.sec;
  const nm = t(kind === 'sudoku' ? 'sdLv' : 'kkLv')[m.lv];
  D.history.unshift({date: Date.now(), ex: kind, n: m.N, lv: m.lv, sec: P.sec, errs: P.errs, hints: P.hints, pts,
    label: t(kind === 'sudoku' ? 'lblS' : 'lblK', nm, fmtT(P.sec)) + (P.errs || P.hints ? t('lblX', P.errs, P.hints) : '')});
  D.history = D.history.slice(0, 200); delete D.cur[kind]; saveD();
  setTimeout(() => {
    show('scrResult');
    $('resCard').innerHTML = '<h2>' + t('solved') + '</h2><div class="stars">🧩</div><div class="pct">' + esc(nm) + '</div><p>' + t('resTime', fmtT(P.sec)) + ' · ' + t('resErr', P.errs) + ' · ' + t('resHint', P.hints) + ' · +' + pts + ' XP</p>' +
      '<div class="btns" style="justify-content:center"><button class="big-btn" id="newB">' + t('newP') + '</button><button class="btn2" data-home="1">' + t('toLevels') + '</button></div>';
    const lv = m.lv; $('newB').onclick = () => startFree(kind, lv, false);
  }, 900);
}
function saveCur(){ if(P && P.mode === 'free' && !P.done){ D.cur[P.m.kind] = {m: P.m, errs: P.errs, hints: P.hints, sec: P.sec}; saveD(); } }
setInterval(() => { if(P && !P.done && $('scrPlay').classList.contains('on') && !document.hidden){ P.sec++; const s = $('pStat').querySelector('span'); if(s && (P.mode === 'free' || (P.task || {}).type === 'solve')) s.textContent = t('time', fmtT(P.sec)); if(P.sec % 10 === 0) saveCur(); } }, 1000);

function startFree(kind, lv, resume){
  show('scrPlay');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('pTitle').textContent = (kind === 'sudoku' ? 'Судоку' : 'Кен-кен') + ' · ' + t(kind === 'sudoku' ? 'sdLv' : 'kkLv')[lv];
  $('tDots').innerHTML = ''; $('tFb').innerHTML = ''; $('tBtns').innerHTML = '';
  $('tPrompt').textContent = t(kind === 'sudoku' ? 'sdP' : 'kkP');
  const cur = D.cur[kind];
  if(resume && cur){ P = {mode: 'free', m: cur.m, sel: -1, notesMode: false, errs: cur.errs || 0, hints: cur.hints || 0, undo: [], sec: cur.sec || 0, done: false}; render(); return; }
  $('gWrap').innerHTML = '<p class="muted" style="text-align:center;padding:40px 0">' + t('loading') + '</p>'; $('tExtra').innerHTML = ''; $('pStat').innerHTML = '';
  setTimeout(() => {
    const z = kind === 'sudoku' ? PZL.sudoku(lv) : PZL.kenken(lv);
    P = {mode: 'free', m: mkModel(z), sel: -1, notesMode: false, errs: 0, hints: 0, undo: [], sec: 0, done: false};
    render(); saveCur();
  }, 30);
}

/* ================= уроки ================= */
let L = null, S = null;
function openLesson(l){
  L = l; show('scrLesson');
  document.querySelectorAll('[data-home]').forEach(b => b.textContent = t('back'));
  $('lTitle').textContent = L2(COURSE[l.gr].t) + ' · ' + L2(l.t);
  let h = '', figs = [];
  const flush = () => { if(figs.length){ h += '<div class="diag">' + figs.join('') + '</div>'; figs = []; } };
  for(const it of l.th){
    if(Array.isArray(it)){ flush(); h += '<p>' + md(L2(it)) + '</p>'; }
    else figs.push('<figure>' + gridHTML(it.m, {mini: true, hl: it.hl, good: it.good}) + (it.c ? '<figcaption>' + md(L2(it.c)) + '</figcaption>' : '') + '</figure>');
  }
  flush();
  $('lTheory').innerHTML = h;
  $('startBtn').textContent = t('start');
  $('startBtn').onclick = () => startTasks(l.tasks().filter(Boolean));
}
function startTasks(tasks){
  S = {tasks, i: 0, errs: 0, failed: 0, res: [], t0: Date.now()};
  show('scrPlay');
  $('pTitle').textContent = L2(COURSE[L.gr].t) + ' · ' + L2(L.t);
  showTask();
}
const okMsg = () => R.pick(t('okMsg'));
function fb(txt, cls){ $('tFb').className = 'fb ' + (cls || ''); $('tFb').innerHTML = txt || ''; }
function renderDots(){ $('tDots').innerHTML = S.tasks.map((_, i) => '<i class="' + (S.res[i] || (i === S.i ? 'cur' : '')) + '"></i>').join(''); }
function setButtons(list){ $('tBtns').innerHTML = list.map(([id, txt, big]) => '<button class="' + (big ? 'big-btn' : 'btn2') + '" id="' + id + '">' + txt + '</button>').join(''); }
function showTask(){
  const T = S.tasks[S.i]; T.tries = 0;
  renderDots(); fb(''); setButtons([]);
  $('tPrompt').textContent = T.prompt;
  const m = T.m || {N: 4, kind: 'sudoku', puz: new Array(16).fill(0), sol: new Array(16).fill(1), user: new Array(16).fill(0), notes: null};
  P = {mode: 'task', task: T, m, sel: T.type === 'cell' ? T.tgt : -1, notesMode: false, errs: 0, hints: 0, undo: [], sec: 0, done: false};
  if(T.type === 'quiz'){
    $('gWrap').innerHTML = T.m ? gridHTML(T.m, {hl: T.hl}) : '';
    $('pStat').innerHTML = '';
    $('tExtra').innerHTML = '<div class="qopts">' + T.opts.map((o, i) => '<button data-qo="' + i + '">' + esc(o) + '</button>').join('') + '</div>';
    $('tExtra').onclick = e => {
      const b = e.target.closest('[data-qo]'); if(!b || P.done) return;
      if(+b.dataset.qo === T.ans){ b.classList.add('ok'); P.done = true; taskOk(); }
      else { b.classList.add('bad'); taskBad(t('wrong'), () => $('tExtra').querySelectorAll('button')[T.ans].classList.add('ok'), T.opts.length <= 2 ? 1 : 2); }
    };
    return;
  }
  $('tExtra').onclick = null;
  render();
}
function cellAnswer(d){
  const T = P.task;
  if(d === P.m.sol[T.tgt]){ P.m.user[T.tgt] = d; P.done = true; P.good = [T.tgt]; render(); taskOk(); }
  else { P.m.user[T.tgt] = d; render(); P.m.user[T.tgt] = 0; taskBad(T.hint || t('wrong'), () => { P.m.user[T.tgt] = P.m.sol[T.tgt]; P.good = [T.tgt]; render(); }); }
}
function placeAnswer(i){
  const T = P.task;
  if(i === T.tgt){ P.m.user[i] = T.d; P.done = true; P.good = [i]; render(); taskOk(); }
  else { taskBad(T.hint || t('wrong'), () => { P.m.user[T.tgt] = T.d; P.good = [T.tgt]; render(); }); }
}
function nextBtn(){ setButtons([['nextBtn', t('next'), true]]); $('nextBtn').onclick = nextTask; }
function taskOk(){
  P.done = true; S.res[S.i] = 'ok'; beep('ok'); renderDots();
  fb('✅ ' + okMsg(), 'ok'); nextBtn();
}
function taskBad(msg, reveal, maxTries){
  const T = S.tasks[S.i]; T.tries++; S.errs++; beep('bad');
  if(T.tries >= (maxTries || 3)){ P.done = true; S.failed++; S.res[S.i] = 'bad'; renderDots(); fb('❌ ' + esc(msg) + '<br>' + esc(t('solShown')), 'bad'); if(reveal) reveal(); nextBtn(); }
  else fb('❌ ' + esc(msg), 'bad');
}
function nextTask(){ S.i++; if(S.i >= S.tasks.length) finishTasks(); else showTask(); }
function finishTasks(){
  const n = S.tasks.length, e = S.errs, f = S.failed;
  const stars = f === 0 && e === 0 ? 3 : f === 0 && e <= 2 ? 2 : f <= Math.floor(n / 3) ? 1 : 0;
  const pct = Math.max(0, Math.round(100 * (n - f) / n - 4 * e));
  const prev = D.done[L.id] || {stars: 0, pct: 0};
  D.done[L.id] = {stars: Math.max(prev.stars, stars), pct: Math.max(prev.pct || 0, pct)};
  D.history.unshift({date: Date.now(), ex: 'lesson', lesson: L.id, stars, score: pct, bad: e, pts: 5 + 5 * stars, sec: Math.round((Date.now() - S.t0) / 1000),
    label: t('lblL', L2(L.t), pct, stars ? ' ' + '★'.repeat(stars) : '')});
  D.history = D.history.slice(0, 200); saveD(); P = null;
  const nxt = LESSONS[L.idx + 1];
  if(stars) beep('win');
  show('scrResult');
  $('resCard').innerHTML = '<h2 style="margin:0">' + (stars ? t('passed') : t('notPassed')) + '</h2><div class="stars">' + '★'.repeat(stars) + '☆'.repeat(3 - stars) + '</div><div class="pct">' + pct + '% · ' + t('errsTxt', e) + '</div>' +
    (stars ? '' : '<p>' + t('need') + '</p>') +
    '<div class="btns" style="justify-content:center"><button class="btn2" id="againB">' + t('again') + '</button>' + (stars && nxt ? '<button class="big-btn" id="nextB">' + t('nextLesson') + '</button>' : '') + '<button class="btn2" data-home="1">' + t('toList') + '</button></div>';
  $('againB').onclick = () => startTasks(L.tasks().filter(Boolean));
  if($('nextB')) $('nextB').onclick = () => { openGroup = nxt.gr; openLesson(nxt); };
}

/* ================= генераторы заданий для уроков ================= */
const Q = (q, opts, a, m, hl) => ({type: 'quiz', prompt: L2(q), opts: opts.map(L2), ans: a, m, hl});
const G = {
  solve(kind, lv){ const z = kind === 'sudoku' ? PZL.sudoku(lv) : PZL.kenken(lv); return {type: 'solve', m: mkModel(z), prompt: t(kind === 'sudoku' ? 'sdP' : 'kkP')}; },
  // в строке/столбце/квадрате не хватает одной цифры
  last(N){
    const sol = PZL.sdFull(N), puz = sol.map(v => Math.random() < .5 ? v : 0), {U} = PZL.units(N);
    const u = R.pick(U), tgt = R.pick(u);
    for(const i of u) puz[i] = i === tgt ? 0 : sol[i];
    const m = mkModel({kind: 'sudoku', N, lv: 0, puz, sol});
    return {type: 'cell', m, tgt, hl: u.filter(i => i !== tgt), prompt: t('cellP'), hint: t('lastHint')};
  },
  // клетке подходит только одна цифра (но ряд/столбец/квадрат не почти полные)
  single(N){
    for(let k = 0; k < 50; k++){
      const z = PZL.sudoku(N === 9 ? 2 : 1); if(!z) continue;
      const {peers, U} = PZL.units(z.N);
      const cand = [...Array(z.N * z.N).keys()].filter(i => {
        if(z.puz[i]) return false;
        const used = new Set(peers[i].map(p => z.puz[p]).filter(Boolean));
        if(z.N - used.size !== 1) return false;
        return U.filter(u => u.includes(i)).every(u => u.filter(x => !z.puz[x]).length >= 2);
      });
      if(!cand.length) continue;
      const tgt = R.pick(cand), N2 = z.N;
      const hl = [...Array(N2 * N2).keys()].filter(i => i !== tgt && peers[tgt].includes(i));
      return {type: 'cell', m: mkModel(z), tgt, hl, prompt: t('cellP'), hint: t('singleHint')};
    }
  },
  // цифре в квадрате подходит только одна клетка
  hidden(N){
    for(let k = 0; k < 80; k++){
      const z = PZL.sudoku(N === 9 ? 2 : 1); if(!z) continue;
      const {peers, boxes} = PZL.units(z.N);
      const can = (i, d) => !z.puz[i] && !peers[i].some(p => z.puz[p] === d);
      const opts = [];
      boxes.forEach(bx => { for(let d = 1; d <= z.N; d++){ if(bx.some(i => z.puz[i] === d)) continue; const pl = bx.filter(i => can(i, d));
        if(pl.length === 1 && bx.filter(i => !z.puz[i]).length >= 3){ const nc = [...Array(z.N).keys()].filter(x => can(pl[0], x + 1)).length; if(nc >= 2) opts.push({bx, d, tgt: pl[0]}); } } });
      if(!opts.length) continue;
      const o = R.pick(opts);
      return {type: 'place', m: mkModel(z), tgt: o.tgt, d: o.d, hl: o.bx, prompt: t('placeP', o.d), hint: t('placeHint', o.d)};
    }
  },
  // пары чисел для области кен-кен
  pairQ(N, op){
    for(let k = 0; k < 200; k++){
      const a = 1 + R.i(N), b = 1 + R.i(N); if(a <= b) continue;
      if(op === '/' && a % b) continue;
      const tg = op === '+' ? a + b : op === '-' ? a - b : op === '*' ? a * b : a / b;
      const fits = (x, y) => x !== y && (op === '+' ? x + y === tg : op === '-' ? Math.abs(x - y) === tg : op === '*' ? x * y === tg : Math.max(x, y) === Math.min(x, y) * tg);
      const wrong = [];
      for(let x = 1; x <= N; x++) for(let y = x + 1; y <= N; y++) if(!fits(x, y)) wrong.push([x, y]);
      if(wrong.length < 3) continue;
      const pairs = R.shuffle([[b, a]].concat(R.shuffle(wrong).slice(0, 3)));
      return {type: 'quiz', prompt: t('pairQ', tg + OPS[op], N), opts: pairs.map(p => p[0] + ' ' + t('and') + ' ' + p[1]), ans: pairs.findIndex(p => p[0] === b && p[1] === a)};
    }
  }
};
const rep = (n, f) => Array.from({length: n}, () => f());
// примеры для теории
const EX4 = {kind: 'sudoku', N: 4, puz: [1, 2, 3, 4, 3, 4, 1, 2, 2, 1, 4, 3, 4, 3, 2, 1], sol: [1, 2, 3, 4, 3, 4, 1, 2, 2, 1, 4, 3, 4, 3, 2, 1]};
const EX6L = {kind: 'sudoku', N: 6, puz: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 3, 6, 0, 1, 2, 5, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], sol: new Array(36).fill(0)};
const EXK = (() => { const sol = [1, 2, 3, 3, 1, 2, 2, 3, 1];
  const cages = [{cells: [0, 1], op: '+', t: 3}, {cells: [2, 5], op: '+', t: 5}, {cells: [3, 6], op: '+', t: 5}, {cells: [4], op: '', t: 1}, {cells: [7, 8], op: '+', t: 4}];
  const cid = new Array(9).fill(0); cages.forEach((c, k) => c.cells.forEach(i => { cid[i] = k; }));
  return {kind: 'kenken', N: 3, puz: sol.slice(), sol, cages, cid}; })();

const COURSE = [
 {i: '🔢', t: ['Судоку', 'Судоку'], d: ['Правила и главные приёмы', 'Ережелер мен негізгі тәсілдер'], ls: [
  {id: 'l-sdrules', t: ['Правила судоку', 'Судоку ережелері'], th: [
    ['**Судоку** — поле из клеток, разделённое на квадраты (блоки). Нужно заполнить все пустые клетки цифрами так, чтобы в **каждой строке**, **каждом столбце** и **каждом квадрате** каждая цифра встречалась **ровно один раз**.', '**Судоку** — шаршыларға (блоктарға) бөлінген торлар алаңы. Барлық бос торды сандармен толтыру керек: **әр жолда**, **әр бағанда** және **әр шаршыда** әр сан **дәл бір рет** кездесуі тиіс.'],
    {m: EX4, c: ['Решённое судоку 4×4: проверь любую строку, столбец и квадрат.', 'Шешілген 4×4 судоку: кез келген жолды, бағанды және шаршыны тексер.']},
    ['В судоку 4×4 ставят цифры 1–4, в 6×6 — 1–6, в классическом 9×9 — 1–9. Считать не нужно — только думать! Чтобы поставить цифру, нажми на клетку, а потом на цифру внизу.', '4×4 судокуда 1–4 сандары, 6×6-да 1–6, классикалық 9×9-да 1–9 қойылады. Санаудың қажеті жоқ — тек ойлану керек! Сан қою үшін торды, сосын төмендегі санды бас.']],
   tasks: () => [Q(['Сколько раз цифра может встретиться в одной строке судоку?', 'Судокудың бір жолында сан неше рет кездесе алады?'], [['Ровно один раз', 'Дәл бір рет'], ['Два раза', 'Екі рет'], ['Сколько угодно', 'Қанша болса да']], 0),
     Q(['Какие цифры ставят в судоку 6×6?', '6×6 судокуға қандай сандар қойылады?'], ['1–4', '1–6', '1–9', '0–6'], 1),
     G.solve('sudoku', 0), G.solve('sudoku', 0), G.solve('sudoku', 0)]},
  {id: 'l-sdlast', t: ['Последняя свободная клетка', 'Соңғы бос тор'], th: [
    ['Если в строке, столбце или квадрате заполнены все клетки, кроме одной, — в пустую клетку ставим **ту цифру, которой не хватает**.', 'Егер жолда, бағанда немесе шаршыда бір тордан басқасының бәрі толса — бос торға **жетпей тұрған санды** қоямыз.'],
    {m: EX6L, hl: [12, 13, 15, 16, 17], c: ['В строке есть 3, 6, 1, 2, 5. Не хватает 4 — её и ставим.', 'Жолда 3, 6, 1, 2, 5 бар. 4 жетпейді — соны қоямыз.']}],
   tasks: () => [G.last(4), G.last(6), G.last(6), G.last(9), G.last(9), G.last(9)]},
  {id: 'l-sdsingle', t: ['Единственная цифра для клетки', 'Торға жалғыз сан'], th: [
    ['Выбери пустую клетку и посмотри, какие цифры уже есть в её **строке**, **столбце** и **квадрате**. Если свободной осталась только одна цифра — она и стоит в клетке.', 'Бос торды таңда да, оның **жолында**, **бағанында** және **шаршысында** қандай сандар бар екенін қара. Тек бір сан бос қалса — сол торға сол сан тұрады.'],
    ['Подсветка помогает: выделенные клетки — это соседи по строке, столбцу и квадрату.', 'Жарықтандыру көмектеседі: белгіленген торлар — жол, баған және шаршы бойынша көршілер.']],
   tasks: () => [G.single(6), G.single(6), G.single(9), G.single(9), G.single(9), G.single(9)]},
  {id: 'l-sdhidden', t: ['Единственное место для цифры', 'Санға жалғыз орын'], th: [
    ['Возьми **цифру** и **квадрат**, где её ещё нет. Посмотри, в какие клетки квадрата цифра **не может** встать: в той же строке или столбце она уже стоит. Если осталась одна клетка — цифра стоит там.', 'Әлі жоқ **санды** және **шаршыны** ал. Шаршының қай торларына сан **тұра алмайтынын** қара: сол жолда не бағанда ол бар. Бір тор қалса — сан сонда тұрады.']],
   tasks: () => [G.hidden(6), G.hidden(6), G.hidden(9), G.hidden(9), G.hidden(9), G.hidden(9)]},
  {id: 'l-sd6', t: ['Судоку 6×6', 'Судоку 6×6'], th: [
    ['Используй оба приёма по очереди: ищи **клетку**, куда подходит одна цифра, и **цифру**, у которой одно место. Кнопка **«Заметки»** позволяет записать в клетку маленькие цифры-варианты.', 'Екі тәсілді кезекпен қолдан: бір сан ғана сәйкес келетін **торды** және бір ғана орны бар **санды** ізде. **«Белгілер»** батырмасы торға кішкентай нұсқа-сандарды жазуға мүмкіндік береді.']],
   tasks: () => [G.solve('sudoku', 1), G.solve('sudoku', 1)]},
  {id: 'l-sd9', t: ['Первое судоку 9×9', 'Алғашқы 9×9 судоку'], th: [
    ['Классическое судоку 9×9: квадраты 3×3, цифры 1–9. Начинай с цифр, которых на поле **больше всего**, — им легче найти место. Если застрял, проверь каждую строку на «последнюю клетку».', 'Классикалық 9×9 судоку: 3×3 шаршылар, 1–9 сандары. Алаңда **ең көп** кездесетін сандардан баста — оларға орын табу оңай. Тоқтап қалсаң, әр жолды «соңғы торға» тексер.']],
   tasks: () => [G.solve('sudoku', 2)]}
 ]},
 {i: '➗', t: ['Кен-кен', 'Кен-кен'], d: ['Головоломка со счётом', 'Есептеуі бар басқатырғыш'], ls: [
  {id: 'l-kkrules', t: ['Правила кен-кен', 'Кен-кен ережелері'], th: [
    ['**Кен-кен** похож на судоку без квадратов: в каждой **строке** и **столбце** каждая цифра встречается ровно один раз. Поле разделено жирными линиями на **области**.', '**Кен-кен** шаршысыз судокуға ұқсайды: әр **жолда** және **бағанда** әр сан дәл бір рет кездеседі. Алаң жуан сызықтармен **аймақтарға** бөлінген.'],
    {m: EXK, c: ['В углу области — число и знак. «5+»: цифры области в сумме дают 5.', 'Аймақ бұрышында — сан мен таңба. «5+»: аймақтағы сандардың қосындысы 5.']},
    ['Область из **одной** клетки — подсказка: просто впиши это число.', '**Бір** торлы аймақ — кеңес: сол санды жаза сал.']],
   tasks: () => [G.pairQ(4, '+'), G.pairQ(5, '+'), G.solve('kenken', 0), G.solve('kenken', 0), G.solve('kenken', 0)]},
  {id: 'l-kkminus', t: ['Вычитание и деление', 'Азайту және бөлу'], th: [
    ['Знак **«−»**: из большего числа вычитаем меньшее. «3−» в поле 4×4 — это 4 и 1. Знак **«÷»**: большее делим на меньшее. «2÷» — это 1 и 2 или 2 и 4. Порядок цифр в клетках может быть любым.', '**«−»** таңбасы: үлкен саннан кішісін азайтамыз. 4×4 алаңындағы «3−» — бұл 4 пен 1. **«÷»** таңбасы: үлкенін кішісіне бөлеміз. «2÷» — бұл 1 мен 2 немесе 2 мен 4. Торлардағы сандардың реті кез келген болуы мүмкін.']],
   tasks: () => [G.pairQ(4, '-'), G.pairQ(6, '-'), G.pairQ(6, '/'), G.solve('kenken', 1), G.solve('kenken', 1)]},
  {id: 'l-kkmult', t: ['Умножение', 'Көбейту'], th: [
    ['Знак **«×»**: перемножаем все цифры области. «12×» на две клетки в поле 4×4 — это 3 и 4. Разложи число на множители и подумай, какие цифры подходят.', '**«×»** таңбасы: аймақтағы барлық санды көбейтеміз. 4×4 алаңындағы екі торлы «12×» — бұл 3 пен 4. Санды көбейткіштерге жіктеп, қай сандар сәйкес келетінін ойла.']],
   tasks: () => [G.pairQ(4, '*'), G.pairQ(5, '*'), G.pairQ(6, '*'), G.solve('kenken', 2), G.solve('kenken', 2)]},
  {id: 'l-kk6', t: ['Кен-кен 6×6', 'Кен-кен 6×6'], th: [
    ['Самое сложное поле — все четыре действия. Начинай с областей из одной клетки и с тех, где вариантов мало: например, «2÷» или очень большое произведение.', 'Ең қиын алаң — төрт амалдың бәрі. Бір торлы аймақтардан және нұсқасы аз аймақтардан баста: мысалы, «2÷» немесе өте үлкен көбейтінді.']],
   tasks: () => [G.solve('kenken', 3)]}
 ]}
];

initCourse();
renderHome();

</script>
</body>
</html>
