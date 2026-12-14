<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Кішкентайлар</title>
<style>
:root{--bg1:#123a5c;--bg2:#2b7bb0;--card:#fffdf7;--ink:#1d2433;--muted:#6a7186;--accent:#ffb84d;--accent-ink:#3a2500;--ok:#2fa36b;--bad:#e2574c;--chip:#eef0f5}
*{box-sizing:border-box}
html,body{margin:0}
html{background:#123a5c}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);background:radial-gradient(circle at 80% 0%,var(--bg2) 0,var(--bg1) 70%) fixed;min-height:100vh;-webkit-tap-highlight-color:transparent;user-select:none;-webkit-user-select:none}
button{font:inherit;cursor:pointer;border:0}
.wrap{max-width:980px;margin:0 auto;padding:18px 12px 50px}
header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;color:#fff;margin-bottom:14px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px}
.logo b{display:inline-grid;place-items:center;width:38px;height:38px;border-radius:12px;background:var(--accent);font-size:22px}
.hr{display:flex;gap:6px;align-items:center}
.hr select{background:rgba(255,255,255,.15);color:#fff;border:0;border-radius:10px;padding:8px 10px;font:inherit}
.hr select option{color:#000}
.ib{background:rgba(255,255,255,.15);color:#fff;border-radius:10px;padding:8px 12px;font-weight:700}
.ib.off{opacity:.55}
.screen{display:none}.screen.on{display:block}
h1{color:#fff;margin:4px 0 6px;font-size:30px}
.sub{color:#d7ecff;margin:0 0 16px;line-height:1.5;font-size:16.5px}
.prog{color:#fff;font-weight:700;margin-bottom:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.pbar{flex:1;min-width:160px;height:12px;background:rgba(255,255,255,.18);border-radius:999px;overflow:hidden}
.pbar i{display:block;height:100%;background:var(--accent)}
.les{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px}
.lb{background:var(--card);border-radius:22px;padding:16px 14px;text-align:left;display:flex;flex-direction:column;gap:6px;box-shadow:0 8px 24px rgba(0,0,0,.18);transition:transform .15s}
.lb:hover{transform:translateY(-2px)}
.lb .ic{font-size:40px;line-height:1}
.lb b{font-size:17.5px}
.lb small{color:var(--muted)}
.lb .st{color:#f0a020;font-size:20px;letter-spacing:2px}
.lb .st i{color:#d6d9e2;font-style:normal}
.qcard{background:var(--card);border-radius:26px;padding:18px 16px 22px;box-shadow:0 12px 40px rgba(0,0,0,.25);text-align:center}
.qtop{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}
.dots{display:flex;gap:6px;justify-content:center;flex:1}
.dots i{width:12px;height:12px;border-radius:50%;background:#dde1ea}.dots i.ok{background:var(--ok)}.dots i.cur{background:var(--accent)}
.qtxt{font-size:24px;font-weight:800;margin:6px 0 4px;display:flex;align-items:center;justify-content:center;gap:10px}
.say{background:#e8f3ff;color:#1e5fa8;border-radius:50%;width:44px;height:44px;font-size:22px;flex:none}
.pic{min-height:150px;display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;margin:10px 0 16px;font-size:44px;line-height:1.15}
.grp{display:flex;flex-wrap:wrap;gap:4px;justify-content:center;max-width:280px;padding:10px;border-radius:20px;background:#f3f6fb}
.grp.pick{cursor:pointer;border:4px solid transparent;transition:transform .12s}
.grp.pick:active{transform:scale(.97)}
.grp.pick.okp{border-color:var(--ok);background:#e3f6ec}.grp.pick.badp{border-color:var(--bad)}
.gone{opacity:.25;position:relative}
.pic:empty{display:none}
/* слоги: дерево, яблоки, корзина */
.sylhead{display:flex;align-items:center;justify-content:center;gap:14px;flex-wrap:wrap;margin:4px 0 8px;min-height:74px}
.sylpic{font-size:56px;line-height:1}.sylpic .cimg{width:70px;height:70px}
.slots{display:flex;gap:6px}.sl{min-width:58px;height:54px;padding:0 8px;border-radius:14px;border:3px dashed #b9c3d6;display:grid;place-items:center;font-size:26px;font-weight:900;color:#1e5fa8;background:#fff}
.sl.ok{border:3px solid #3ccf8e;background:#e8f8ef;color:#1f7a4c}.sl.q{border-color:#ffb84d;background:#fff6e2;color:#b26a00}
.sylfound{font-size:17px;color:#41485c}.sylundo{padding:8px 12px;font-size:15px}
.scene{position:relative;width:100%;max-width:580px;margin:0 auto;aspect-ratio:5/4}
.scene .tree{position:absolute;left:12%;top:0;width:88%;height:100%}
.apl{position:absolute;width:14%;aspect-ratio:1/1;min-width:50px;transform:translate(-50%,0);border:0;border-radius:46% 46% 50% 50%;cursor:pointer;
  background:radial-gradient(circle at 34% 30%,#c6f58f 0,#7dd33c 30%,#43a51b 72%,#2f8a12 100%);box-shadow:0 4px 0 rgba(0,0,0,.18),inset 0 -4px 8px rgba(0,0,0,.15);display:grid;place-items:center;padding:0;transition:transform .12s}
.apl::before{content:'';position:absolute;top:-9%;left:52%;width:24%;height:16%;background:#3d9a17;border-radius:0 80% 0 80%;transform:rotate(-20deg)}
.apl::after{content:'';position:absolute;top:-11%;left:46%;width:5%;height:16%;background:#7a3f18;border-radius:3px}
.apl:active{transform:translate(-50%,2px) scale(.96)}
.aplt{color:#fff;font-weight:900;font-size:clamp(15px,3.6vw,26px);text-shadow:0 2px 2px rgba(0,0,0,.35);line-height:1}
.apl.shk{animation:shake .35s;background:radial-gradient(circle at 34% 30%,#ffd0c8 0,#ff7a6b 40%,#d9473a 100%)}
.bskw{position:absolute;left:0;bottom:0;width:30%}
.bsk{width:100%;display:block}
.bskin{position:absolute;left:6%;right:6%;bottom:62%;display:flex;flex-wrap:wrap-reverse;justify-content:center;gap:2px;font-size:clamp(20px,4.6vw,34px);line-height:1}
.bskin .cimg{width:34px;height:34px}
.bskwords{display:flex;flex-wrap:wrap;gap:4px;justify-content:center;margin-top:4px}.bskwords span{background:#fff;border-radius:8px;padding:2px 6px;font-size:13px;font-weight:800;color:#1f7a4c}
.sylpw{display:flex;flex-direction:column;align-items:center;gap:8px}.sylw{display:flex;gap:6px;font-size:40px;font-weight:900;color:#1c2233;letter-spacing:1px}
.ob.apla{border-radius:46% 46% 50% 50%;background:radial-gradient(circle at 34% 30%,#c6f58f 0,#7dd33c 30%,#43a51b 72%,#2f8a12 100%);box-shadow:0 5px 0 #2a7a10;min-width:96px;height:96px}
.ob.apla .aplt{font-size:28px}.ob.apla.okb{box-shadow:0 0 0 5px #3ccf8e}.ob.apla.badb{box-shadow:0 0 0 5px #e2574c}
.ch{color:#fff;font-size:21px;margin:4px 0 10px}
.cimg{width:56px;height:56px;object-fit:cover;border-radius:12px;display:block}
.grp.imgs{max-width:340px}.grp.imgs span{display:inline-block;margin:2px}
.ob.pob{min-width:112px;height:112px;background:#fff;box-shadow:0 5px 0 #d9dde8;border:3px solid #eef0f5;font-size:60px;padding:0 8px}
.ob.pob .cimg{width:92px;height:92px}
.ob.pob.okb{border-color:#3ccf8e}.ob.pob.badb{border-color:#e2574c}
.otx{font-size:40px}.otx.long{font-size:22px;line-height:1.15}
.op{font-size:44px;font-weight:900;color:#5a6276}
.dotsN{font-size:34px;letter-spacing:4px;color:#e8932a;word-break:break-all;max-width:330px}
.nline{display:flex;gap:6px;justify-content:center;flex-wrap:wrap}
.nline span{width:46px;height:52px;border-radius:12px;background:#f0f3f8;display:grid;place-items:center;font-size:26px;font-weight:800;color:#8a93a8}
.nline span.hi{background:#fff1d6;color:#b26a00;border:3px solid var(--accent)}
.nline span.q{background:#e8f3ff;color:#1e5fa8;border:3px dashed #5ea8ff}
.opts{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.ob{min-width:92px;height:92px;padding:0 14px;border-radius:24px;background:#fff1d6;color:#3a2500;font-size:44px;font-weight:900;box-shadow:0 5px 0 #e6c48a;transition:transform .1s}
.ob:active{transform:translateY(3px);box-shadow:0 2px 0 #e6c48a}
.ob.okb{background:#c9f0da;box-shadow:0 5px 0 #8fd3ae}
.ob.badb{background:#ffd9d4;box-shadow:0 5px 0 #f0a59c;animation:shake .35s}
.ob svg{width:62px;height:62px;display:block}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-8px)}75%{transform:translateX(8px)}}
.praise{min-height:34px;font-size:22px;font-weight:800;color:var(--ok);margin-top:14px}
.praise.bad{color:var(--bad)}
.res{text-align:center}
.res .big{font-size:76px;line-height:1;margin:6px 0}
.res .stars{font-size:48px;color:#f0a020;letter-spacing:6px}
.res .stars i{color:#d6d9e2;font-style:normal}
.btn{background:var(--accent);color:var(--accent-ink);border-radius:16px;padding:14px 22px;font-weight:800;font-size:18px}
.btn2{background:var(--chip);color:var(--ink);border-radius:16px;padding:14px 22px;font-weight:800;font-size:18px}
.row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:16px}
.back{background:rgba(255,255,255,.15);color:#fff;border-radius:12px;padding:9px 14px;font-weight:700;margin-bottom:12px}
.note{color:#d7ecff;font-size:14px;margin-top:14px;line-height:1.5}
.conf{position:fixed;inset:0;pointer-events:none;overflow:hidden;z-index:50}
.conf i{position:absolute;top:-20px;width:10px;height:16px;border-radius:3px;animation:fall 2.6s linear forwards}
@keyframes fall{to{transform:translateY(110vh) rotate(720deg)}}
@media (max-width:560px){.sylw{font-size:32px}.sl{min-width:48px;height:46px;font-size:22px}.sylpic{font-size:46px}.scene{aspect-ratio:4/4.2}.ob.pob{min-width:96px;height:96px;font-size:50px}.ob.pob .cimg{width:78px;height:78px}.cimg{width:46px;height:46px}.les{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.lb{padding:12px 11px;border-radius:18px}.lb .ic{font-size:32px}.lb b{font-size:15.5px}.lb .st{font-size:17px}h1{font-size:25px}.qtxt{font-size:20px}.pic{font-size:36px;min-height:120px}.ob{min-width:78px;height:80px;font-size:38px;border-radius:20px}.grp{max-width:150px;padding:8px}}
</style>
</head>
<body>
<div class="wrap">
<header><div class="logo"><b>🐣</b><span id="ttl"></span></div>
  <div class="hr"><button class="ib" id="voiceBtn"></button><select id="profSel"></select><button class="ib" id="addPBtn">+</button></div></header>
<div class="screen on" id="scrHome"></div>
<div class="screen" id="scrQ"></div>
<div class="screen" id="scrRes"></div>
</div>
<script>
const LANG = 'kk';
/* ================= Малыши 4–6: счёт, цифры, фигуры — с картинками и голосом ================= */
const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const R = {i: (a, b) => a + Math.floor(Math.random() * (b - a + 1)), pick: a => a[Math.floor(Math.random() * a.length)],
  shuffle: a => { a = a.slice(); for(let i = a.length - 1; i > 0; i--){ const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }};
const KK = LANG === 'kk';
const TX = {
  ru: {title:'Малыши 4–6', hTitle:'Малыши: считаем и играем', hSub:'Для детей 4–6 лет: считаем предметы, узнаём цифры и фигуры, сравниваем, складываем на картинках. Задание можно послушать — нажмите 🔊.',
    prog:'Пройдено заданий: {0} из {1}', back:'← К заданиям', again:'Ещё раз', next:'Следующее задание', toList:'К заданиям', addName:'Имя ребёнка:',
    voiceOn:'🔊 Голос', voiceOff:'🔇 Голос', noVoice:'На этом устройстве нет русского голоса — задания показываются только текстом.',
    ok:['Молодец!','Правильно!','Умница!','Отлично!','Ура!','Супер!'], bad:'Попробуй ещё!', done:'Задание пройдено!', doneSub:'Ошибок: {0}',
    parent:'Для родителей: занимайтесь вместе 5–10 минут. Хвалите за старание, а не только за ответ. Звёзды: ★★★ — без ошибок, ★★ — 1–2 ошибки, ★ — 3–4.',
    lbl:'Малыши, «{0}»: {1}', qCount:'Сколько {0}?', qDig:'Найди цифру {0}', qMore:'Где больше {0}?', qLess:'Где меньше {0}?', qAdd:'Сколько всего {0}?', qSub:'Сколько осталось?',
    qAfter:'Какое число идёт после числа {0}?', qBefore:'Какое число стоит перед числом {0}?', qPat:'Что будет дальше?', qComp:'{0} — это {1} и сколько ещё?', qShape:'Найди {0}', custom:'Дополнительные задания', qCountAny:'Сколько здесь?'},
  kk: {title:'Кішкентайлар 4–6', hTitle:'Кішкентайлар: санаймыз және ойнаймыз', hSub:'4–6 жастағы балаларға: заттарды санаймыз, цифрлар мен пішіндерді танимыз, салыстырамыз, суретпен қосамыз. Тапсырманы тыңдауға болады — 🔊 басыңыз.',
    prog:'Өтілген тапсырма: {0} / {1}', back:'← Тапсырмаларға', again:'Тағы бір рет', next:'Келесі тапсырма', toList:'Тапсырмаларға', addName:'Баланың аты:',
    voiceOn:'🔊 Дауыс', voiceOff:'🔇 Дауыс', noVoice:'Бұл құрылғыда қазақ тіліндегі дауыс жоқ — тапсырмалар тек мәтінмен көрсетіледі.',
    ok:['Жарайсың!','Дұрыс!','Тамаша!','Керемет!','Бәрекелді!','Күшті!'], bad:'Тағы байқап көр!', done:'Тапсырма орындалды!', doneSub:'Қате: {0}',
    parent:'Ата-аналарға: бірге 5–10 минут айналысыңыз. Тек жауап үшін емес, талпынысы үшін де мақтаңыз. Жұлдыздар: ★★★ — қатесіз, ★★ — 1–2 қате, ★ — 3–4.',
    lbl:'Кішкентайлар, «{0}»: {1}', qCount:'Неше {0} бар?', qDig:'{0} санын тап', qMore:'Қай жерде {0} көп?', qLess:'Қай жерде {0} аз?', qAdd:'Барлығы неше {0}?', qSub:'Неше қалды?',
    qAfter:'{0} санынан кейін қай сан келеді?', qBefore:'{0} санының алдында қай сан тұр?', qPat:'Әрі қарай не болады?', qComp:'{0} дегеніміз {1} және тағы нешеу?', qShape:'{0} тап', custom:'Қосымша тапсырмалар', qCountAny:'Мұнда нешеу?'}
};
const t = (k, ...a) => { let s = TX[LANG][k]; if(s == null) s = TX.ru[k]; if(s == null) return k; if(typeof s === 'string') a.forEach((v, i) => { s = s.split('{' + i + '}').join(v); }); return s; };
const WORDS = {ru: ['ноль','один','два','три','четыре','пять','шесть','семь','восемь','девять','десять'], kk: ['нөл','бір','екі','үш','төрт','бес','алты','жеті','сегіз','тоғыз','он']};
const W = n => WORDS[LANG][n] || String(n);
const Wcap = n => { const w = W(n); return w.charAt(0).toUpperCase() + w.slice(1); };
// предметы: эмодзи, «сколько кого» (рус.), казахское название
const OBJ = [['🍎','яблок','алма','apple'],['⭐','звёздочек','жұлдыз','star'],['🐟','рыбок','балық','fish'],['🚗','машинок','көлік','car'],['⚽','мячей','доп','ball'],['🌸','цветочков','гүл','flower'],
  ['🐥','цыплят','балапан','chick'],['🦋','бабочек','көбелек','butterfly'],['🎈','шариков','шар','balloon'],['🍓','клубничек','құлпынай','strawberry'],['🐞','божьих коровок','қанқызы','ladybug'],['🍪','печенек','печенье','cookie']];
// записанные фразы: слоты по порядку, в каждом — варианты файлов (берётся первый записанный)
const NUMV = n => [['num_' + n]];
const objV = (kind, o) => [[kind + '_' + o[3], kind + '_any']];
const objName = o => KK ? o[2] : o[1];
const SHAPES = {
  circle:   {ru:'круг', kk:'Дөңгелекті', svg:c => '<circle cx="50" cy="50" r="40" fill="'+c+'"/>'},
  square:   {ru:'квадрат', kk:'Шаршыны', svg:c => '<rect x="12" y="12" width="76" height="76" rx="6" fill="'+c+'"/>'},
  triangle: {ru:'треугольник', kk:'Үшбұрышты', svg:c => '<polygon points="50,8 92,88 8,88" fill="'+c+'"/>'},
  star:     {ru:'звезду', kk:'Жұлдызды', svg:c => '<polygon points="50,6 61,38 95,38 67,58 78,92 50,71 22,92 33,58 5,38 39,38" fill="'+c+'"/>'},
  heart:    {ru:'сердечко', kk:'Жүректі', svg:c => '<path d="M50 88 L12 50 A20 20 0 0 1 50 22 A20 20 0 0 1 88 50 Z" fill="'+c+'"/>'},
  rect:     {ru:'прямоугольник', kk:'Тіктөртбұрышты', svg:c => '<rect x="6" y="26" width="88" height="48" rx="6" fill="'+c+'"/>'}
};
const COLORS = ['#ff6b6b','#4dabf7','#51cf66','#fcc419','#b197fc','#ff922b'];
const shapeSvg = (k, c) => '<svg viewBox="0 0 100 100">' + SHAPES[k].svg(c) + '</svg>';

/* ---- генераторы вопросов: {q (текст/голос), pic (html), opts [{v, html}], ans, mode} ---- */
function numOpts(ans, lo, hi, n){
  const set = new Set([ans]);
  while(set.size < n){ const v = R.i(Math.max(lo, ans - 3), Math.min(hi, ans + 3)); set.add(v); if(hi - lo + 1 < n) break; }
  return R.shuffle([...set]).map(v => ({v, html: String(v)}));
}
const many = (e, n, cls) => Array.from({length: n}, () => '<span' + (cls ? ' class="' + cls + '"' : '') + '>' + e + '</span>').join('');
const grp = (inner, extra) => '<div class="grp' + (extra || '') + '">' + inner + '</div>';
const GEN = {
  count(max, nOpt){ return () => { const o = R.pick(OBJ), n = R.i(1, max); return {q: t('qCount', objName(o)), v: objV('count', o), pic: grp(many(o[0], n)), opts: numOpts(n, 1, max, nOpt), ans: n}; }; },
  dig(){ const n = R.i(0, 9); const set = new Set([n]); while(set.size < 4) set.add(R.i(0, 9));
    return {q: t('qDig', KK ? Wcap(n) : W(n)), v: KK ? NUMV(n).concat([['dig_tail']]) : [['dig_head']].concat(NUMV(n)), pic: '<div class="dotsN">' + (n ? '●'.repeat(n) : '○') + '</div>', opts: R.shuffle([...set]).map(v => ({v, html: String(v)})), ans: n}; },
  more(){ const o = R.pick(OBJ); let a = R.i(1, 9), b = R.i(1, 9); while(a === b) b = R.i(1, 9); const less = Math.random() < .4;
    return {q: t(less ? 'qLess' : 'qMore', objName(o)), v: objV(less ? 'less' : 'more', o), mode: 'groups', groups: [grp(many(o[0], a), ' pick'), grp(many(o[0], b), ' pick')], ans: (less ? a < b : a > b) ? 0 : 1}; },
  shape(){ const keys = R.shuffle(Object.keys(SHAPES)).slice(0, 4), ans = R.pick(keys), cols = R.shuffle(COLORS);
    return {q: KK ? t('qShape', SHAPES[ans].kk) : t('qShape', SHAPES[ans].ru), v: [['shape_' + ans]], pic: '', opts: keys.map((k, i) => ({v: k, html: shapeSvg(k, cols[i])})), ans}; },
  pat(){ const sets = [['🔴','🔵'],['🍎','🍌'],['⭐','🌙'],['🐱','🐶'],['🟢','🟡','🔴'],['🚗','🚌','🚲']]; const s = R.pick(sets);
    const kind = s.length === 3 ? 'abc' : R.pick(['ab', 'aab', 'abb']);
    const unit = kind === 'abc' ? [0, 1, 2] : kind === 'ab' ? [0, 1] : kind === 'aab' ? [0, 0, 1] : [0, 1, 1];
    const len = unit.length * 2 + R.i(0, unit.length - 1), seq = Array.from({length: len}, (_, i) => s[unit[i % unit.length]]), ans = s[unit[len % unit.length]];
    const pool = R.shuffle([...new Set([...s, R.pick(['🟣','🍇','☀️','🐸'])])]).slice(0, 3); if(!pool.includes(ans)) pool[0] = ans;
    return {q: t('qPat'), v: [['pat']], pic: '<div>' + seq.join(' ') + ' <span style="color:#5ea8ff">❓</span></div>', opts: R.shuffle(pool).map(v => ({v, html: v})), ans}; },
  neigh(){ const after = Math.random() < .6, n = after ? R.i(1, 9) : R.i(2, 10), ans = after ? n + 1 : n - 1;
    const line = Array.from({length: 10}, (_, i) => i + 1).map(v => '<span class="' + (v === n ? 'hi' : v === ans ? 'q' : '') + '">' + (v === ans ? '?' : v) + '</span>').join('');
    const tail = after ? 'after' : 'before';
    return {q: t(after ? 'qAfter' : 'qBefore', KK ? Wcap(n) : W(n)), v: KK ? NUMV(n).concat([[tail + '_tail']]) : [[tail + '_head']].concat(NUMV(n)), pic: '<div class="nline">' + line + '</div>', opts: numOpts(ans, 1, 10, 3), ans}; },
  add(max, nOpt){ return () => { const o = R.pick(OBJ), a = R.i(1, max - 1), b = R.i(1, max - a);
    return {q: t('qAdd', objName(o)), v: objV('add', o), pic: grp(many(o[0], a)) + '<span class="op">+</span>' + grp(many(o[0], b)), opts: numOpts(a + b, 1, max, nOpt), ans: a + b}; }; },
  sub(){ const o = R.pick(OBJ), a = R.i(2, 5), b = R.i(1, a - 1);
    return {q: t('qSub'), v: [['sub']], pic: grp(many(o[0], a - b) + many(o[0], b, 'gone')), opts: numOpts(a - b, 0, 5, 3), ans: a - b}; },
  comp(){ const n = R.i(3, 10), a = R.i(1, n - 1);
    return {q: t('qComp', KK ? Wcap(n) : Wcap(n), W(a)), v: NUMV(n).concat([['comp_mid']], NUMV(a), [['comp_tail']]), pic: '<div class="dotsN"><span style="color:#e8932a">' + '●'.repeat(a) + '</span><span style="color:#5ea8ff">' + '●'.repeat(n - a) + '</span></div><div style="font-size:34px;font-weight:900">' + n + ' = ' + a + ' + ?</div>', opts: numOpts(n - a, 1, 9, 3), ans: n - a}; }
};
const LESSONS = [
  {id:'c5', ic:'🍎', t:['Считаем до 5','5-ке дейін санаймыз'], g: GEN.count(5, 3)},
  {id:'shape', ic:'🔺', t:['Фигуры','Пішіндер'], g: GEN.shape},
  {id:'dig', ic:'🔢', t:['Цифры','Цифрлар'], g: GEN.dig},
  {id:'more', ic:'⚖️', t:['Больше или меньше','Көп пе, аз ба'], g: GEN.more},
  {id:'c10', ic:'⭐', t:['Считаем до 10','10-ға дейін санаймыз'], g: GEN.count(10, 4)},
  {id:'pat', ic:'🧩', t:['Что дальше?','Әрі қарай не?'], g: GEN.pat},
  {id:'next', ic:'🏠', t:['Соседи чисел','Көрші сандар'], g: GEN.neigh},
  {id:'add5', ic:'➕', t:['Сложение до 5','5-ке дейін қосу'], g: GEN.add(5, 3)},
  {id:'sub5', ic:'➖', t:['Вычитание до 5','5-ке дейін азайту'], g: GEN.sub},
  {id:'comp', ic:'🔟', t:['Состав числа','Санның құрамы'], g: GEN.comp},
  {id:'add10', ic:'🎈', t:['Сложение до 10','10-ға дейін қосу'], g: GEN.add(10, 4)}
];
const LT = l => KK ? l.t[1] : l.t[0];
const QN = 8;
/* ---- свои задания из конструктора (админ — для всех, учитель — для своих учеников) ---- */
function customLessons(){
  let arr = []; try{ arr = (JSON.parse(localStorage.getItem('hub.tl') || '{}') || {}).lessons || []; }catch(e){}
  return arr.filter(l => (l.lang === 'both' || l.lang === LANG) && (l.qs || []).length).map(l => ({id: 'c_' + l.id, ic: l.icon || '⭐', t: [l.title, l.title], custom: true, qs: l.qs}));
}
const allLessons = () => LESSONS.concat(customLessons());
const nQ = L => L.custom ? L.qs.length : (L.n || QN);
const picOne = p => p.img ? '<img class="cimg" src="media/img/' + esc(p.img) + '" alt="">' : esc(p.e || '');
function customQ(cq){
  const url = cq.snd ? 'media/snd/' + cq.snd : '';
  if(/^syl/.test(cq.t)) return sylCustomQ(cq, url);
  if(cq.t === 'count'){
    const n = +cq.n || 1;
    return {q: cq.text || t('qCountAny'), url, pic: grp(many(picOne(cq.pic), n), cq.pic.img ? ' imgs' : ''), opts: numOpts(n, 1, Math.max(10, n), n > 5 ? 4 : 3), ans: n};
  }
  const opts = cq.opts.map((o, i) => o.txt != null ? {v: i, html: '<span class="otx' + (String(o.txt).length > 3 ? ' long' : '') + '">' + esc(o.txt) + '</span>'} : {v: i, html: picOne(o), pob: true});
  return {q: cq.text, url, pic: cq.pic ? grp(many(picOne(cq.pic), cq.pn || 1), cq.pic.img ? ' imgs' : '') : '', opts: R.shuffle(opts), ans: cq.ans};
}

/* ---- профили и данные (как в других тренажёрах) ---- */
const store = {get(k, d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } }, set(k, v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }};
let profiles = store.get('mmt.profiles', null);
if(!profiles || !profiles.length){ const id = 'p' + Date.now(); profiles = [{id, name: KK ? 'Бала' : 'Ребёнок'}]; store.set('mmt.profiles', profiles); store.set('mmt.cur', id); }
let curId = store.get('mmt.cur', profiles[0].id); if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let D;
function loadData(){
  D = Object.assign({done: {}, history: [], opts: {}}, store.get('tn.data.' + curId, {}));
  if(!D.done || Array.isArray(D.done)) D.done = {};
  D.opts = Object.assign({sound: true, voice: true}, D.opts || {});
}
function saveD(){ store.set('tn.data.' + curId, D); }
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

/* ---- звук и голос ---- */
let AC = null;
function beep(kind){
  if(!D.opts.sound) return;
  try{
    AC = AC || new (window.AudioContext || window.webkitAudioContext)();
    const notes = {ok: [[660, .09], [880, .14]], bad: [[220, .18]], win: [[523, .1], [659, .1], [784, .1], [1046, .25]]}[kind] || [[500, .06]];
    let at = AC.currentTime;
    for(const [f, d] of notes){ const o = AC.createOscillator(), g = AC.createGain(); o.type = kind === 'bad' ? 'triangle' : 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(.12, at); g.gain.exponentialRampToValueAtTime(.001, at + d + .05); o.connect(g); g.connect(AC.destination); o.start(at); o.stop(at + d + .06); at += d; }
  }catch(e){}
}
// записи с сайта (Админка → Озвучка): voice/<язык>/<ключ>.wav, список — в localStorage от главной страницы
let VM = {};
function loadVM(){ try{ VM = (JSON.parse(localStorage.getItem('hub.voice') || '{}') || {})[LANG] || {}; }catch(e){ VM = {}; } }
loadVM();
const hasClips = () => Object.keys(VM).length > 0;
const canVoice = () => hasClips() || !!VOICE;
let playTok = null;
function stopAudio(){ if(playTok && playTok.a){ try{ playTok.a.pause(); }catch(e){} } playTok = null; try{ speechSynthesis.cancel(); }catch(e){} }
function playUrls(urls){
  stopAudio(); const tok = {}; playTok = tok; let i = 0;
  const next = () => { if(playTok !== tok || i >= urls.length) return; const a = new Audio(urls[i++]); tok.a = a;
    a.onended = () => setTimeout(next, 40); a.onerror = () => next(); const p = a.play(); if(p && p.catch) p.catch(() => {}); };
  next(); return true;
}
function playSlots(slots){
  if(!slots || !slots.length) return false;
  const keys = [];
  for(const sl of slots){ const k = sl.find(x => VM[x]); if(!k) return false; keys.push(k); }
  return playUrls(keys.map(k => 'voice/' + LANG + '/' + k + '.wav?v=' + VM[k]));
}
let VOICE = null;
function pickVoice(){
  try{
    const vs = speechSynthesis.getVoices(), want = KK ? 'kk' : 'ru';
    VOICE = vs.find(v => (v.lang || '').toLowerCase().startsWith(want)) || null;
  }catch(e){ VOICE = null; }
  renderVoiceBtn();
}
try{ speechSynthesis.onvoiceschanged = pickVoice; }catch(e){}
pickVoice();
function say(text, slots){
  if(!D.opts.voice) return;
  if(playSlots(slots)) return;
  if(!VOICE) return;
  try{ speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(text.replace(/<[^>]+>/g, '')); u.voice = VOICE; u.lang = VOICE.lang; u.rate = .9; u.pitch = 1.1; speechSynthesis.speak(u); }catch(e){}
}
function renderVoiceBtn(){ const b = $('voiceBtn'); if(!b) return; const on = D && D.opts.voice && canVoice(); b.textContent = on ? t('voiceOn') : t('voiceOff'); b.classList.toggle('off', !on); }
$('voiceBtn').onclick = () => { loadVM(); if(!canVoice()){ alert(t('noVoice')); return; } D.opts.voice = !D.opts.voice; saveD(); renderVoiceBtn(); };

/* ---- экраны ---- */
function show(id){ ['scrHome', 'scrQ', 'scrRes'].forEach(s => $(s).classList.toggle('on', s === id)); window.scrollTo(0, 0); }
const starsHTML = n => '★'.repeat(n) + '<i>' + '★'.repeat(3 - n) + '</i>';
function renderHome(){
  renderProfiles(); renderVoiceBtn();
  $('ttl').textContent = t('title');
  const done = LESSONS.filter(l => (D.done[l.id] || 0) >= 1).length, cust = customLessons();
  const card = l => '<button class="lb" data-les="' + l.id + '"><span class="ic">' + esc(l.ic) + '</span><b>' + esc(LT(l)) + '</b><span class="st">' + starsHTML(D.done[l.id] || 0) + '</span></button>';
  $('scrHome').innerHTML = '<h1>' + esc(t('hTitle')) + '</h1><p class="sub">' + esc(t('hSub')) + '</p>' +
    '<div class="prog"><span>' + esc(t('prog', done, LESSONS.length)) + '</span><div class="pbar"><i style="width:' + Math.round(done / LESSONS.length * 100) + '%"></i></div></div>' +
    (cust.length ? '<h2 class="ch">' + esc(t('custom')) + '</h2><div class="les" style="margin-bottom:18px">' + cust.map(card).join('') + '</div>' : '') +
    '<h2 class="ch">🔢 ' + esc(t('secMath')) + '</h2><div class="les" style="margin-bottom:18px">' + LESSONS.filter(l => !l.sec).map(card).join('') + '</div>' +
    '<h2 class="ch">📖 ' + esc(t('secSyl')) + '</h2><div class="les">' + LESSONS.filter(l => l.sec === 'syl').map(card).join('') + '</div>' +
    '<p class="note">' + esc(t('parent')) + (canVoice() ? '' : '<br>' + esc(t('noVoice'))) + '</p>';
  show('scrHome');
}
document.addEventListener('click', e => { const b = e.target.closest('[data-les]'); if(b) startLesson(b.dataset.les); });

let S = null;
function startLesson(id){
  const L = allLessons().find(l => l.id === id); if(!L) return;
  loadVM();
  S = {L, i: 0, bad: 0, t0: Date.now(), q: null, missed: false, okd: []};
  nextQ();
}
function nextQ(){
  const total = nQ(S.L);
  if(S.i >= total) return finish();
  let q, guard = 0;
  if(S.L.custom) q = customQ(S.L.qs[S.i]);
  else do { q = S.L.g(); guard++; } while(S.q && guard < 6 && JSON.stringify(q.ans) === JSON.stringify(S.q.ans) && q.q === S.q.q);
  S.q = q; S.missed = false; S.lock = false;
  const dots = Array.from({length: total}, (_, i) => '<i class="' + (i < S.i ? 'ok' : i === S.i ? 'cur' : '') + '"></i>').join('');
  let body = '<button class="back" id="qBack">' + esc(t('back')) + '</button><div class="qcard"><div class="qtop"><span style="font-size:28px">' + esc(S.L.ic) + '</span><div class="dots">' + dots + '</div><span style="width:28px"></span></div>' +
    '<div class="qtxt"><span>' + esc(q.q) + '</span><button class="say" id="sayBtn" title="🔊">🔊</button></div>';
  if(q.mode === 'syl') body += '<div id="sylBox"></div>';
  else if(q.mode === 'groups') body += '<div class="pic">' + q.groups.map((g, i) => g.replace('class="grp pick"', 'class="grp pick" data-g="' + i + '"')).join('') + '</div>';
  else body += '<div class="pic">' + q.pic + '</div><div class="opts">' + q.opts.map(o => '<button class="ob' + (o.pob ? ' pob' : '') + (o.apl ? ' apla' : '') + '" data-v="' + esc(o.v) + '">' + o.html + '</button>').join('') + '</div>';
  body += '<div class="praise" id="praise"></div></div>';
  $('scrQ').innerHTML = body; show('scrQ');
  if(q.mode === 'syl'){ sylStart(q); sylRender(); }
  $('qBack').onclick = () => { stopAudio(); renderHome(); };
  const speak = () => { if(q.url) playUrls([q.url]); else say(q.q, q.v); };
  $('sayBtn').onclick = () => { if(!q.url && !canVoice()) alert(t('noVoice')); else { const was = D.opts.voice; D.opts.voice = true; speak(); D.opts.voice = was; } };
  if(D.opts.voice) speak();
  // подгрузить записи следующего вопроса заранее не нужно: браузер кэширует файлы после первого раза
}
function answer(v, el){
  if(!S || S.lock) return;
  const ok = String(v) === String(S.q.ans);
  if(ok){
    S.lock = true; el.classList.add(S.q.mode === 'groups' ? 'okp' : 'okb'); beep('ok');
    const oks = t('ok'), pi = Math.floor(Math.random() * oks.length), p = oks[pi]; $('praise').className = 'praise'; $('praise').textContent = '🎉 ' + p + (S.q.after ? '  ' + S.q.after : '');
    if(S.q.sayAfter && !hasClips()) say(S.q.sayAfter); else say(p, [['ok_' + pi].concat(oks.map((_, j) => 'ok_' + j))]);
    S.i++; setTimeout(nextQ, S.q.after ? 1900 : 1100);
  } else {
    if(!S.missed){ S.missed = true; S.bad++; }
    el.classList.remove('badb', 'badp'); void el.offsetWidth; el.classList.add(S.q.mode === 'groups' ? 'badp' : 'badb'); beep('bad');
    $('praise').className = 'praise bad'; $('praise').textContent = t('bad'); say(t('bad'), [['bad']]);
  }
}
document.addEventListener('click', e => {
  const o = e.target.closest('.ob[data-v]'); if(o) return answer(o.dataset.v, o);
  const g = e.target.closest('.grp.pick[data-g]'); if(g) return answer(+g.dataset.g, g);
});
function finish(){
  const stars = S.bad === 0 ? 3 : S.bad <= 2 ? 2 : S.bad <= 4 ? 1 : 0;
  const total = nQ(S.L), pct = Math.round(total / (total + S.bad) * 100);
  D.done[S.L.id] = Math.max(D.done[S.L.id] || 0, stars);
  D.history.unshift({date: Date.now(), ex: 'lesson', lesson: S.L.id, stars, score: pct, bad: S.bad, pts: 5 + 5 * stars, sec: Math.round((Date.now() - S.t0) / 1000),
    label: t('lbl', LT(S.L), stars ? '★'.repeat(stars) : '—')});
  D.history = D.history.slice(0, 150); saveD();
  beep('win'); if(stars >= 2) confetti();
  const list = allLessons(), idx = list.findIndex(l => l.id === S.L.id), nx = list[idx + 1];
  $('scrRes').innerHTML = '<div class="qcard res"><div class="big">' + (stars >= 2 ? '🏆' : '🐥') + '</div><h2 style="margin:6px 0">' + esc(t('done')) + '</h2>' +
    '<div class="stars">' + starsHTML(stars) + '</div><p style="color:var(--muted);font-size:17px">' + esc(t('doneSub', S.bad)) + '</p>' +
    '<div class="row"><button class="btn2" id="rAgain">' + esc(t('again')) + '</button>' + (nx ? '<button class="btn" id="rNext">' + esc(t('next')) + ' ' + esc(nx.ic) + '</button>' : '') +
    '<button class="btn2" id="rList">' + esc(t('toList')) + '</button></div></div>';
  show('scrRes'); say(t('done'), [['done']]);
  $('rAgain').onclick = () => startLesson(S.L.id);
  if(nx) $('rNext').onclick = () => startLesson(nx.id);
  $('rList').onclick = renderHome;
}
function confetti(){
  const box = document.createElement('div'); box.className = 'conf';
  const cols = ['#ffb84d','#3ccf8e','#5ea8ff','#ff6b8a','#b48cff','#ffe066'];
  for(let i = 0; i < 60; i++){ const p = document.createElement('i'); p.style.cssText = 'left:' + (Math.random() * 100) + '%;background:' + cols[i % 6] + ';animation-delay:' + (Math.random() * .5).toFixed(2) + 's'; box.appendChild(p); }
  document.body.appendChild(box); setTimeout(() => box.remove(), 3400);
}
window.loadData = loadData; window.renderHome = renderHome;
// для главной страницы: обновить список своих заданий и открыть задание из конструктора («Пройти»)
window.tlRefresh = () => { if($('scrHome').classList.contains('on')) renderHome(); };
window.startCustom = id => { startLesson('c_' + id); };


/* ================= Буындар · Слоги: дерево слов, собери слово, сколько слогов, потерянный слог ================= */
// слова разбиты на слоги по школьным правилам; картинка — эмодзи
const SYLB = {
  kk: {
    fruit: [['ал-ма','🍎'],['ал-мұрт','🍐'],['жү-зім','🍇'],['ө-рік','🍑'],['жаң-ғақ','🥜'],['ба-нан','🍌'],['ли-мон','🍋'],['қар-быз','🍉'],['қа-уын','🍈'],['ши-е','🍒'],['құл-пы-най','🍓'],['а-пель-син','🍊'],['ки-ви','🥝']],
    animal: [['мы-сық','🐱'],['қо-ян','🐰'],['а-ю','🐻'],['түл-кі','🦊'],['а-рыс-тан','🦁'],['жыл-қы','🐴'],['си-ыр','🐮'],['тү-йе','🐫'],['қас-қыр','🐺'],['тыш-қан','🐭'],['ба-лық','🐟'],['та-уық','🐔'],['май-мыл','🐵'],['жол-ба-рыс','🐯'],['ба-қа','🐸'],['піл','🐘'],['ит','🐶']],
    veg: [['сә-біз','🥕'],['кар-топ','🥔'],['қи-яр','🥒'],['қы-за-нақ','🍅'],['пи-яз','🧅'],['жү-ге-рі','🌽'],['қы-рық-қа-бат','🥬']],
    thing: [['кі-тап','📚'],['қа-лам','✏️'],['са-ғат','⏰'],['кө-лік','🚗'],['ұ-шақ','✈️'],['ке-ме','🚢'],['қу-ыр-шақ','🪆'],['жұл-дыз','⭐'],['а-ғаш','🌳'],['доп','⚽'],['үй','🏠'],['гүл','🌸'],['күн','☀️'],['шар','🎈']]
  },
  ru: {
    fruit: [['яб-ло-ко','🍎'],['гру-ша','🍐'],['ви-но-град','🍇'],['пер-сик','🍑'],['ба-нан','🍌'],['ли-мон','🍋'],['ар-буз','🍉'],['ды-ня','🍈'],['виш-ня','🍒'],['клуб-ни-ка','🍓'],['а-пель-син','🍊'],['ки-ви','🥝'],['о-рех','🥜']],
    animal: [['кош-ка','🐱'],['за-яц','🐰'],['ли-са','🦊'],['мед-ведь','🐻'],['ло-шадь','🐴'],['ко-ро-ва','🐮'],['вер-блюд','🐫'],['мыш-ка','🐭'],['ры-ба','🐟'],['ку-ри-ца','🐔'],['ля-гуш-ка','🐸'],['со-ба-ка','🐶'],['лев','🦁'],['слон','🐘'],['волк','🐺']],
    veg: [['мор-ковь','🥕'],['кар-тош-ка','🥔'],['о-гу-рец','🥒'],['по-ми-дор','🍅'],['ку-ку-ру-за','🌽'],['ка-пус-та','🥬'],['лук','🧅']],
    thing: [['кни-га','📚'],['ка-ран-даш','✏️'],['ча-сы','⏰'],['ма-ши-на','🚗'],['са-мо-лёт','✈️'],['ко-рабль','🚢'],['кук-ла','🪆'],['звез-да','⭐'],['де-ре-во','🌳'],['ша-рик','🎈'],['солн-це','☀️'],['лу-на','🌙'],['цве-ток','🌸'],['мяч','⚽'],['дом','🏠']]
  }
};
Object.assign(TX.ru, {secMath:'Счёт и фигуры', secSyl:'Слоги — читаем по слогам', qSylTree:'Собери с дерева названия {0}', qSylBuild:'Собери слово из слогов', qSylCount:'Сколько слогов в слове?', qSylMiss:'Какой слог потерялся?',
  sylThemes:{fruit:'фруктов', animal:'животных', veg:'овощей', thing:'предметов'}, sylFound:'Найдено слов: {0} из {1}', sylUndo:'⌫ Вернуть слог', qSylTreeAny:'Собери с дерева слова', sylNo:'Такого слова нет — попробуй другой слог', sylThis:'Собери: '});
Object.assign(TX.kk, {secMath:'Санау және пішіндер', secSyl:'Буындар — буындап оқимыз', qSylTree:'Ағаштағы буындардан {0} атауын құрастыр', qSylBuild:'Буындардан сөз құра', qSylCount:'Сөзде неше буын бар?', qSylMiss:'Қай буын жоғалды?',
  sylThemes:{fruit:'жемістердің', animal:'жануарлардың', veg:'көкөністердің', thing:'заттардың'}, sylFound:'Табылған сөздер: {1} ішінен {0}', sylUndo:'⌫ Буынды қайтару', qSylTreeAny:'Ағаштағы буындардан сөздер құрастыр', sylNo:'Ондай сөз жоқ — басқа буынды байқап көр', sylThis:'Құрастыр: '});
const sylBank = () => SYLB[LANG] || SYLB.ru;
const sylWord = ([w, e]) => ({syl: w.split('-'), w: w.replace(/-/g, ''), pic: {e}});
const sylAll = () => Object.values(sylBank()).flat();
function sylDistract(words, k){
  const used = new Set(words.flatMap(x => x.syl.map(s => s.toLowerCase())));
  const pool = [...new Set(sylAll().flatMap(([w]) => w.split('-')))].filter(s => !used.has(s.toLowerCase()));
  return R.shuffle(pool).slice(0, k);
}
// дерево: ребёнок сам находит слова (как в методичке «жемістер ағашы»)
function sylTreeQ(theme, n){
  // не больше 14 слогов на дереве (+2 лишних), чтобы яблоки не налезали друг на друга
  const words = []; let cnt = 0;
  for(const x of R.shuffle(sylBank()[theme]).filter(x => x[0].includes('-'))){ const k = x[0].split('-').length; if(words.length < n && cnt + k <= 14){ words.push(sylWord(x)); cnt += k; } }
  return {mode: 'syl', free: true, q: t('qSylTree', TT('sylThemes')[theme]), words, extra: sylDistract(words, 2)};
}
function sylBuildQ(){
  const w = sylWord(R.pick(sylAll().filter(x => x[0].split('-').length >= 2)));
  return {mode: 'syl', free: false, q: t('qSylBuild'), words: [w], extra: sylDistract([w], 3)};
}
const sylPicWord = (w, hideIdx) => '<div class="sylpw"><div class="sylpic">' + picOne(w.pic) + '</div><div class="sylw">' +
  (hideIdx == null ? esc(w.w) : w.syl.map((s, i) => '<span class="' + (i === hideIdx ? 'sl q' : 'sl') + '">' + (i === hideIdx ? '?' : esc(s)) + '</span>').join('')) + '</div></div>';
function sylCountQ(w){
  w = w || sylWord(R.pick(sylAll().filter(x => x[0].split('-').length <= 4)));
  const n = w.syl.length;
  return {q: t('qSylCount'), pic: sylPicWord(w), opts: [1, 2, 3, 4].map(v => ({v, html: String(v)})), ans: n, after: w.syl.join(' · ') + ' ' + '👏'.repeat(n), sayAfter: w.w};
}
function sylMissQ(w, idx, extra){
  w = w || sylWord(R.pick(sylAll().filter(x => x[0].split('-').length >= 2)));
  idx = idx == null || idx < 0 || idx >= w.syl.length ? R.i(0, w.syl.length - 1) : idx;
  const right = w.syl[idx], others = (extra && extra.length ? extra.filter(s => s !== right) : sylDistract([w], 6)).slice(0, 2);
  const opts = R.shuffle([right].concat(others)).map(s => ({v: s, html: '<span class="aplt">' + esc(s) + '</span>', apl: true}));
  return {q: t('qSylMiss'), pic: sylPicWord(w, idx), opts, ans: right, after: w.syl.join(' · '), sayAfter: w.w};
}
const TT = k => TX[LANG][k] || TX.ru[k];
LESSONS.push(
  {id:'syl_tree', sec:'syl', ic:'🌳', t:['Фруктовое дерево','Жемістер ағашы'], n: 2, g: () => sylTreeQ('fruit', 4)},
  {id:'syl_words', sec:'syl', ic:'🌲', t:['Дерево слов','Сөз ағашы'], n: 2, g: () => sylTreeQ(R.pick(['animal', 'veg', 'thing']), 4)},
  {id:'syl_build', sec:'syl', ic:'🧩', t:['Собери слово','Сөз құра'], n: 6, g: sylBuildQ},
  {id:'syl_count', sec:'syl', ic:'👏', t:['Сколько слогов?','Неше буын?'], g: () => sylCountQ()},
  {id:'syl_miss', sec:'syl', ic:'❓', t:['Потерянный слог','Жоғалған буын'], g: () => sylMissQ()}
);

/* ---- сцена: дерево с яблоками-слогами и корзина ---- */
const TREE_SVG = '<svg class="tree" viewBox="0 0 500 400" aria-hidden="true">' +
  '<path d="M262 250 C258 300 250 345 222 372 L360 372 C330 345 322 300 318 250 Z" fill="#9b5a2c"/><path d="M286 300 l0 55" stroke="#7a3f18" stroke-width="10" stroke-linecap="round"/>' +
  '<rect x="200" y="366" width="180" height="16" rx="8" fill="#7a3f18" opacity=".55"/>' +
  [[290,150,150,'#7fd13b'],[170,180,95,'#7fd13b'],[420,185,90,'#7fd13b'],[230,85,90,'#8bdc45'],[350,80,95,'#8bdc45'],[300,250,105,'#6cc32c'],[180,255,70,'#5ab424'],[420,255,75,'#5ab424']]
    .map(([x, y, r, c]) => '<circle cx="' + x + '" cy="' + y + '" r="' + r + '" fill="' + c + '"/>').join('') +
  [[200,130,22],[380,140,26],[300,200,30],[250,60,14],[440,230,18],[150,220,16]].map(([x, y, r]) => '<circle cx="' + x + '" cy="' + y + '" r="' + r + '" fill="#4fa61f" opacity=".55"/>').join('') + '</svg>';
const BASKET_SVG = '<svg class="bsk" viewBox="0 0 200 150" aria-hidden="true"><path d="M30 55 Q100 -25 170 55" fill="none" stroke="#a8692f" stroke-width="10" stroke-linecap="round"/>' +
  '<path d="M14 58 L186 58 L166 140 Q100 152 34 140 Z" fill="#c98a45"/>' + [72, 88, 104, 120].map(y => '<path d="M' + (20 + (y - 58) * .22) + ' ' + y + ' L' + (180 - (y - 58) * .22) + ' ' + y + '" stroke="#a8692f" stroke-width="5"/>').join('') +
  [40, 65, 90, 115, 140, 165].map(x => '<path d="M' + x + ' 60 L' + (100 + (x - 100) * .8) + ' 140" stroke="#b67a3a" stroke-width="4"/>').join('') + '<rect x="10" y="52" width="180" height="12" rx="6" fill="#a8692f"/></svg>';
// места для яблок внутри кроны (в % от сцены)
// ровная сетка 4×4 со сдвигом рядов (как яблоки на дереве), пятый ряд — если слогов больше 16
const APL_SLOTS = [[46,4],[62,3],[78,6],[33,21],[49,20],[65,20],[82,23],[30,39],[47,38],[64,38],[81,40],[33,56],[50,56],[67,56],[84,58],[45,72],[62,73],[79,71]];
function sylStart(q){
  const apples = R.shuffle(q.words.flatMap(w => w.syl).concat(q.extra || []));
  const slots = R.shuffle(APL_SLOTS.slice()).slice(0, apples.length);
  S.sy = {q, wi: 0, got: [], stack: [], done: [], missW: false, apples: apples.map((s, i) => ({s, used: false, x: (slots[i] || [50, 30])[0] + R.i(-1, 1), y: (slots[i] || [50, 30])[1] + R.i(-1, 1)}))};
}
function sylTarget(){
  const y = S.sy, q = y.q;
  if(!q.free){
    const w = q.words[y.wi];
    return '<div class="sylhead"><div class="sylpic">' + picOne(w.pic) + '</div><div class="slots">' + w.syl.map((s, i) => '<span class="sl' + (i < y.got.length ? ' ok' : '') + '">' + (i < y.got.length ? esc(y.got[i]) : '') + '</span>').join('') + '</div></div>';
  }
  return '<div class="sylhead"><div class="sylfound"><b>' + esc(t('sylFound', y.done.length, q.words.length)) + '</b></div><div class="slots">' +
    (y.got.length ? y.got.map(s => '<span class="sl ok">' + esc(s) + '</span>').join('') : '<span class="sl"></span><span class="sl"></span>') + '</div>' +
    (y.got.length ? '<button class="btn2 sylundo" data-sylundo="1">' + esc(t('sylUndo')) + '</button>' : '') + '</div>';
}
function sylSceneHTML(){
  const y = S.sy;
  return sylTarget() + '<div class="scene">' + TREE_SVG + y.apples.map((a, i) => a.used ? '' : '<button class="apl" data-ai="' + i + '" style="left:' + a.x + '%;top:' + a.y + '%"><span class="aplt">' + esc(a.s) + '</span></button>').join('') +
    '<div class="bskw"><div class="bskin">' + y.done.map(w => '<span title="' + esc(w.w) + '">' + picOne(w.pic) + '</span>').join('') + '</div>' + BASKET_SVG +
    '<div class="bskwords">' + y.done.map(w => '<span>' + esc(w.syl.join('-')) + '</span>').join('') + '</div></div></div>';
}
function sylRender(){ const b = $('sylBox'); if(b) b.innerHTML = sylSceneHTML(); }
function sylWordDone(w){
  const y = S.sy; y.done.push(w); y.got = []; y.stack = []; y.missW = false; beep('ok'); say(w.w);
  if(y.done.length >= y.q.words.length){
    S.lock = true; sylRender();
    const oks = t('ok'), p = oks[Math.floor(Math.random() * oks.length)]; $('praise').className = 'praise'; $('praise').textContent = '🎉 ' + p;
    S.i++; setTimeout(nextQ, 1700); return;
  }
  if(!y.q.free) y.wi++;
  sylRender();
}
function sylTap(i){
  const y = S.sy; if(!y || S.lock) return; const a = y.apples[i]; if(!a || a.used) return;
  const bad = el => { if(!y.missW){ y.missW = true; S.bad++; } beep('bad'); if(el){ el.classList.remove('shk'); void el.offsetWidth; el.classList.add('shk'); } $('praise').className = 'praise bad'; $('praise').textContent = y.q.free ? t('sylNo') : t('bad'); };
  const el = document.querySelector('.apl[data-ai="' + i + '"]');
  const seq = y.got.concat([a.s]), low = s => s.toLowerCase();
  if(!y.q.free){
    const w = y.q.words[y.wi];
    if(low(w.syl[y.got.length]) !== low(a.s)) return bad(el);
    a.used = true; y.got.push(a.s); y.stack.push(i); $('praise').textContent = '';
    if(y.got.length === w.syl.length) return sylWordDone(w);
    return sylRender();
  }
  const left = y.q.words.filter(w => !y.done.includes(w));
  const cand = left.filter(w => seq.length <= w.syl.length && seq.every((s, k) => low(w.syl[k]) === low(s)));
  if(!cand.length) return bad(el);
  a.used = true; y.got.push(a.s); y.stack.push(i); $('praise').textContent = '';
  const full = cand.find(w => w.syl.length === seq.length);
  if(full) return sylWordDone(full);
  sylRender();
}
function sylUndo(){
  const y = S.sy; if(!y || !y.stack.length) return;
  y.got.pop(); y.apples[y.stack.pop()].used = false; $('praise').textContent = '';
  sylRender();
}
// свои задания из конструктора
function sylCustomQ(cq, url){
  const W = x => ({syl: String(x.w || '').split('-').filter(Boolean), w: String(x.w || '').replace(/-/g, ''), pic: x.pic || {e: ''}});
  if(cq.t === 'syl'){ const words = (cq.words || []).map(W).filter(w => w.syl.length);
    return {mode: 'syl', free: !!cq.free, q: cq.text || t(cq.free ? 'qSylTreeAny' : 'qSylBuild'), url, words, extra: cq.extra && cq.extra.length ? cq.extra : (cq.free ? [] : sylDistract(words, 2))}; }
  if(cq.t === 'sylcount') return Object.assign(sylCountQ(W(cq)), cq.text ? {q: cq.text} : {}, {url});
  if(cq.t === 'sylmiss') return Object.assign(sylMissQ(W(cq), cq.miss, cq.extra), cq.text ? {q: cq.text} : {}, {url});
  return null;
}
document.addEventListener('click', e => {
  const a = e.target.closest('.apl[data-ai]'); if(a){ sylTap(+a.dataset.ai); return; }
  if(e.target.closest('[data-sylundo]')) sylUndo();
});

renderHome();

</script>
</body>
</html>
