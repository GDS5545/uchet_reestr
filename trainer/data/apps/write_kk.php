<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Жазамыз және оқимыз</title>
<style>
:root{--bg1:#1d3557;--bg2:#3a6ea5;--card:#fffdf7;--ink:#1d2433;--muted:#6a7186;--accent:#ffb84d;--accent-ink:#3a2500;--ok:#2fa36b;--bad:#e2574c;--chip:#eef0f5;--pen:#2457c5}
*{box-sizing:border-box}
html,body{margin:0}
html{background:#1d3557}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);background:radial-gradient(circle at 80% 0%,var(--bg2) 0,var(--bg1) 70%) fixed;min-height:100vh;-webkit-tap-highlight-color:transparent}
button{font:inherit;cursor:pointer;border:0}
.wrap{max-width:980px;margin:0 auto;padding:18px 12px 50px}
header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;color:#fff;margin-bottom:14px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px}
.logo b{display:inline-grid;place-items:center;width:38px;height:38px;border-radius:12px;background:var(--accent);font-size:22px}
.hr{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.hr select{background:rgba(255,255,255,.15);color:#fff;border:0;border-radius:10px;padding:8px 10px;font:inherit}
.hr select option{color:#000}
.ib{background:rgba(255,255,255,.15);color:#fff;border-radius:10px;padding:8px 12px;font-weight:700}
.ib.off{opacity:.55}
.screen{display:none}.screen.on{display:block}
h1{color:#fff;margin:4px 0 6px;font-size:30px}
h2.sec{color:#fff;font-size:21px;margin:22px 0 10px}
.sub{color:#d7ecff;margin:0 0 10px;line-height:1.5;font-size:16.5px}
.abc{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:10px}
.lt{background:var(--card);border-radius:18px;padding:10px 6px 8px;display:flex;flex-direction:column;align-items:center;gap:2px;box-shadow:0 6px 18px rgba(0,0,0,.18);transition:transform .15s}
.lt:hover{transform:translateY(-2px)}
.lt b{font-size:34px;line-height:1.05;font-weight:800;color:#24304a}
.lt small{font-size:18px;line-height:1}
.lt .st{color:#f0a020;font-size:13px;letter-spacing:1px}.lt .st i{color:#d6d9e2;font-style:normal}
.wl{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px}
.wt{background:var(--card);border-radius:18px;padding:12px 10px;display:flex;align-items:center;gap:10px;box-shadow:0 6px 18px rgba(0,0,0,.18);text-align:left}
.wt span{font-size:34px;line-height:1}.wt b{font-size:19px;display:block}.wt .st{color:#f0a020;font-size:13px}.wt .st i{color:#d6d9e2;font-style:normal}
.games{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px}
.gt{background:var(--card);border-radius:20px;padding:14px;text-align:left;display:flex;gap:12px;align-items:center;box-shadow:0 6px 18px rgba(0,0,0,.18)}
.gt span{font-size:40px}.gt b{font-size:18px;display:block}.gt small{color:var(--muted)}
.card{background:var(--card);border-radius:26px;padding:16px 14px 20px;box-shadow:0 12px 40px rgba(0,0,0,.25);text-align:center}
.top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px}
.dots{display:flex;gap:6px;justify-content:center;flex:1;flex-wrap:wrap}
.dots i{width:12px;height:12px;border-radius:50%;background:#dde1ea}.dots i.ok{background:var(--ok)}.dots i.cur{background:var(--accent)}
.say{background:#e8f3ff;color:#1e5fa8;border-radius:50%;width:46px;height:46px;font-size:22px;flex:none}
.ins{font-size:23px;font-weight:800;margin:4px 0 8px;line-height:1.25}
.lay{display:flex;gap:14px;align-items:flex-start;justify-content:center;flex-wrap:wrap}
.ref{width:170px;flex:none;display:flex;flex-direction:column;align-items:center;gap:6px;padding:10px;border-radius:20px;background:#f3f6fb}
.ref .big{font-size:84px;font-weight:800;line-height:1;color:#24304a}
.ref .pic{font-size:52px;line-height:1}
.ref .wd{font-size:22px;font-weight:700}.ref .wd u{text-decoration:none;color:#e8771a;font-weight:900}
.padw{flex:1;min-width:250px;max-width:440px}
.pad{width:100%;aspect-ratio:130/170;max-height:62vh;background:#fff;border-radius:22px;box-shadow:inset 0 0 0 3px #e4e8f1;touch-action:none;display:block;user-select:none;-webkit-user-select:none}
.pad.okp{box-shadow:inset 0 0 0 5px #3ccf8e}.pad.badp{box-shadow:inset 0 0 0 5px #e2574c;animation:shake .35s}
.tools{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:10px}
.tb{background:var(--chip);color:var(--ink);border-radius:14px;padding:12px 16px;font-weight:800;font-size:16.5px}
.tb.go{background:var(--accent);color:var(--accent-ink)}
.tb[disabled]{opacity:.45}
.praise{min-height:30px;font-size:21px;font-weight:800;color:var(--ok);margin-top:10px}
.praise.bad{color:var(--bad)}
.strip{display:flex;gap:4px;justify-content:center;flex-wrap:wrap;margin:2px 0 10px}
.strip span{min-width:46px;height:58px;border-radius:12px;display:grid;place-items:center;font-size:36px;font-weight:800;background:#f0f3f8;color:#9aa3b8;padding:0 6px}
.strip span.cur{background:#fff1d6;color:#b26a00;box-shadow:inset 0 0 0 3px var(--accent)}
.strip span.ok{background:#e3f6ec;color:#1f7a4c}
.readw{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin:16px 0}
.readw span{font-size:54px;font-weight:900;color:#9aa3b8;padding:4px 12px;border-radius:16px;transition:all .25s}
.readw span.hi{color:#1c2233;background:#fff1d6;transform:scale(1.08)}
.intro{display:flex;flex-direction:column;align-items:center;gap:6px}
.intro .big{font-size:120px;font-weight:800;line-height:1;color:#24304a}
.intro .pic{font-size:80px;line-height:1}
.intro .wd{font-size:34px;font-weight:800}.intro .wd u{text-decoration:none;color:#e8771a}
.opts{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:8px}
.ob{min-width:96px;height:96px;padding:0 14px;border-radius:24px;background:#fff1d6;color:#3a2500;font-size:50px;font-weight:900;box-shadow:0 5px 0 #e6c48a}
.ob.okb{background:#c9f0da;box-shadow:0 5px 0 #8fd3ae}.ob.badb{background:#ffd9d4;box-shadow:0 5px 0 #f0a59c;animation:shake .35s}
.qpic{font-size:80px;line-height:1.1}.qw{font-size:42px;font-weight:800;letter-spacing:2px}.qw u{text-decoration:none;color:#e8771a}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-8px)}75%{transform:translateX(8px)}}
@keyframes pulse{0%,100%{r:7}50%{r:11}}
.sdot{animation:pulse 1s infinite}
.res{text-align:center}.res .big{font-size:76px;line-height:1;margin:6px 0}
.res .stars{font-size:48px;color:#f0a020;letter-spacing:6px}.res .stars i{color:#d6d9e2;font-style:normal}
.btn{background:var(--accent);color:var(--accent-ink);border-radius:16px;padding:14px 22px;font-weight:800;font-size:18px}
.btn2{background:var(--chip);color:var(--ink);border-radius:16px;padding:14px 22px;font-weight:800;font-size:18px}
.row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:16px}
.back{background:rgba(255,255,255,.15);color:#fff;border-radius:12px;padding:9px 14px;font-weight:700;margin-bottom:12px}
.card .back{background:var(--chip);color:var(--ink)}
.seg{display:inline-flex;background:rgba(255,255,255,.14);border-radius:14px;padding:4px;gap:4px;flex-wrap:wrap}
.seg button{background:none;color:#fff;border-radius:10px;padding:8px 14px;font-weight:800;font-size:15px}
.seg button.on{background:#fff;color:#1d3557}
.segl{color:#d7ecff;font-size:14px;margin-right:8px}
.note{color:#d7ecff;font-size:14px;margin-top:18px;line-height:1.5}
.conf{position:fixed;inset:0;pointer-events:none;overflow:hidden;z-index:50}
.conf i{position:absolute;top:-20px;width:10px;height:16px;border-radius:3px;animation:fall 2.6s linear forwards}
@keyframes fall{to{transform:translateY(110vh) rotate(720deg)}}
@media (max-width:620px){.ref{width:100%;flex-direction:row;justify-content:center;gap:14px;padding:8px}.ref .big{font-size:58px}.ref .pic{font-size:40px}.padw{max-width:360px}.ins{font-size:20px}.intro .big{font-size:96px}.readw span{font-size:42px}.lt b{font-size:30px}}
</style>
</head>
<body>
<div class="wrap">
<header><div class="logo"><b>✍️</b><span id="ttl"></span></div>
  <div class="hr"><button class="ib" id="voiceBtn"></button><select id="profSel"></select><button class="ib" id="addPBtn">+</button></div></header>
<div class="screen on" id="scrHome"></div>
<div class="screen" id="scrL"></div>
<div class="screen" id="scrRes"></div>
</div>
<script>
const LANG = 'kk';
/* ================= контуры печатных букв: штрихи по порядку, каждый — в направлении письма =================
   Большие буквы: поле 0..100 по высоте (верхняя линия y=0, нижняя y=100), хвостики до y=118, точки и краткая над буквой (до y=-22).
   Маленькие: средняя линия y=40, нижняя y=100, выносные вверх до y=0, вниз до y=130.
   '*' в начале штриха — значок над буквой (точки, краткая): проверяется отдельно. */
const UP = {
  'А': ['M50 0 L12 100', 'M50 0 L88 100', 'M27 62 L73 62'],
  'Б': ['M18 0 L18 100', 'M18 0 L76 0', 'M18 45 L52 45 C86 45 86 100 52 100 L18 100'],
  'В': ['M18 0 L18 100', 'M18 0 L50 0 C78 0 78 45 50 45 L18 45', 'M18 45 L54 45 C86 45 86 100 54 100 L18 100'],
  'Г': ['M22 0 L22 100', 'M22 0 L78 0'],
  'Д': ['M34 0 L22 100', 'M34 0 L80 0', 'M80 0 L80 100', 'M8 118 L8 100 L94 100 L94 118'],
  'Е': ['M20 0 L20 100', 'M20 0 L78 0', 'M20 50 L70 50', 'M20 100 L78 100'],
  'Ё': ['M20 0 L20 100', 'M20 0 L78 0', 'M20 50 L70 50', 'M20 100 L78 100', '*M38 -16 L38 -14', '*M62 -16 L62 -14'],
  'Ж': ['M10 0 L50 50 L10 100', 'M50 0 L50 100', 'M90 0 L50 50 L90 100'],
  'З': ['M16 16 C26 -4 76 -4 76 23 C76 41 60 47 42 47 C64 47 84 58 84 76 C84 106 22 106 12 84'],
  'И': ['M18 0 L18 100', 'M82 0 L18 100', 'M82 0 L82 100'],
  'Й': ['M18 0 L18 100', 'M82 0 L18 100', 'M82 0 L82 100', '*M34 -22 C38 -8 62 -8 66 -22'],
  'К': ['M20 0 L20 100', 'M80 0 L22 52', 'M38 38 L84 100'],
  'Л': ['M36 0 L12 100', 'M36 0 L84 0', 'M84 0 L84 100'],
  'М': ['M12 0 L12 100', 'M12 0 L50 72 L88 0', 'M88 0 L88 100'],
  'Н': ['M18 0 L18 100', 'M82 0 L82 100', 'M18 50 L82 50'],
  'О': ['M50 0 A40 50 0 1 0 50 100 A40 50 0 1 0 50 0'],
  'П': ['M18 0 L18 100', 'M18 0 L82 0', 'M82 0 L82 100'],
  'Р': ['M20 0 L20 100', 'M20 0 L52 0 C84 0 84 56 52 56 L20 56'],
  'С': ['M82 18 A38 50 0 1 0 82 82'],
  'Т': ['M10 0 L90 0', 'M50 0 L50 100'],
  'У': ['M10 0 L50 64', 'M90 0 L44 90 Q36 102 18 100'],
  'Ф': ['M50 0 L50 100', 'M50 18 A40 32 0 1 0 50 82 A40 32 0 1 0 50 18'],
  'Х': ['M12 0 L88 100', 'M88 0 L12 100'],
  'Ц': ['M18 0 L18 100', 'M76 0 L76 100', 'M18 100 L92 100 L92 118'],
  'Ч': ['M18 0 L18 42 Q18 60 40 60 L80 60', 'M80 0 L80 100'],
  'Ш': ['M10 0 L10 100', 'M50 0 L50 100', 'M90 0 L90 100', 'M10 100 L90 100'],
  'Щ': ['M10 0 L10 100', 'M48 0 L48 100', 'M86 0 L86 100', 'M10 100 L96 100 L96 118'],
  'Ъ': ['M6 0 L28 0', 'M28 0 L28 100', 'M28 45 L60 45 C92 45 92 100 60 100 L28 100'],
  'Ы': ['M12 0 L12 100', 'M12 45 L40 45 C70 45 70 100 40 100 L12 100', 'M88 0 L88 100'],
  'Ь': ['M22 0 L22 100', 'M22 45 L54 45 C86 45 86 100 54 100 L22 100'],
  'Э': ['M18 18 A38 50 0 1 1 18 82', 'M40 50 L85 50'],
  'Ю': ['M10 0 L10 100', 'M10 50 L36 50', 'M66 0 A30 50 0 1 0 66 100 A30 50 0 1 0 66 0'],
  'Я': ['M82 0 L50 0 C16 0 16 56 50 56 L82 56', 'M82 0 L82 100', 'M54 56 L16 100'],
  // казахские
  'Ә': ['M24 18 A34 50 0 1 1 16 50 L84 50'],
  'Ғ': ['M26 0 L26 100', 'M26 0 L80 0', 'M8 50 L48 50'],
  'Қ': ['M20 0 L20 100', 'M80 0 L22 52', 'M38 38 L80 100 L80 118'],
  'Ң': ['M18 0 L18 100', 'M80 0 L80 100 L92 100 L92 118', 'M18 50 L80 50'],
  'Ө': ['M50 0 A40 50 0 1 0 50 100 A40 50 0 1 0 50 0', 'M12 50 L88 50'],
  'Ұ': ['M12 0 L50 56 L50 100', 'M88 0 L50 56', 'M28 74 L72 74'],
  'Ү': ['M12 0 L50 56 L50 100', 'M88 0 L50 56'],
  'Һ': ['M20 0 L20 100', 'M20 56 Q24 36 50 36 Q80 36 80 60 L80 100'],
  'І': ['M50 0 L50 100']
};
// маленькие, которые пишутся иначе, чем уменьшенные большие
const LOW = {
  'а': ['M26 52 C34 38 72 38 74 58 L74 100', 'M74 66 C56 62 24 66 24 86 C24 104 58 104 74 88'],
  'б': ['M78 2 C48 4 26 16 24 60 C22 92 38 100 52 100 C70 100 80 88 80 72 C80 54 66 46 52 46 C40 46 30 52 25 62'],
  'е': ['M24 70 L78 70 C78 48 64 40 52 40 C34 40 22 54 22 70 C22 90 36 100 54 100 C66 100 74 95 78 87'],
  'ё': ['M24 70 L78 70 C78 48 64 40 52 40 C34 40 22 54 22 70 C22 90 36 100 54 100 C66 100 74 95 78 87', '*M40 24 L40 26', '*M62 24 L62 26'],
  'р': ['M22 40 L22 130', 'M22 54 C30 44 42 40 52 40 C72 40 80 55 80 70 C80 88 70 100 52 100 C40 100 30 95 22 86'],
  'у': ['M18 40 L52 98', 'M84 40 L46 118 Q40 130 22 128'],
  'ф': ['M50 0 L50 130', 'M50 40 A32 30 0 1 0 50 100 A32 30 0 1 0 50 40'],
  'і': ['M50 40 L50 100', '*M50 22 L50 24'],
  'ү': ['M20 40 L50 100 L50 130', 'M80 40 L50 100'],
  'ұ': ['M20 40 L50 100 L50 130', 'M80 40 L50 100', 'M34 112 L66 112'],
  'һ': ['M22 0 L22 100', 'M22 62 Q26 42 50 42 Q78 42 78 64 L78 100']
};
// маленькая = большая, уменьшенная до средней линии (у печатных кириллических так у большинства букв)
function smallCaps(paths){
  const X = x => +(50 + (x - 50) * 0.86).toFixed(2), Y = y => +(40 + y * 0.6).toFixed(2);
  return paths.map(p => {
    const mark = p[0] === '*', s = mark ? p.slice(1) : p;
    const tok = s.match(/[MLCQA]|-?\d+(?:\.\d+)?/g); let out = [], i = 0, cmd = '';
    while(i < tok.length){
      if(/[MLCQA]/.test(tok[i])){ cmd = tok[i++]; out.push(cmd); continue; }
      if(cmd === 'A'){ const [rx, ry, rot, la, sw, x, y] = tok.slice(i, i + 7).map(Number); out.push(+(rx * 0.86).toFixed(2), +(ry * 0.6).toFixed(2), rot, la, sw, X(x), Y(y)); i += 7; }
      else { out.push(X(+tok[i]), Y(+tok[i + 1])); i += 2; }
    }
    return (mark ? '*' : '') + out.join(' ');
  });
}
const ABC = {
  ru: 'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ'.split(''),
  kk: 'АӘБВГҒДЕЁЖЗИЙКҚЛМНҢОӨПРСТУҰҮФХҺЦЧШЩЪЫІЬЭЮЯ'.split('')
};
function glyphPaths(ch){
  if(UP[ch]) return UP[ch];
  if(LOW[ch]) return LOW[ch];
  const U = ch.toUpperCase(); return UP[U] ? smallCaps(UP[U]) : null;
}
// ключ буквы латиницей — для файлов озвучки (voice/<язык>/lt_<ключ>.wav)
const LID = {'А':'a','Ә':'ae','Б':'b','В':'v','Г':'g','Ғ':'gh','Д':'d','Е':'e','Ё':'yo','Ж':'zh','З':'z','И':'i','Й':'ik','К':'k','Қ':'q','Л':'l','М':'m','Н':'n','Ң':'ng','О':'o','Ө':'oe',
  'П':'p','Р':'r','С':'s','Т':'t','У':'u','Ұ':'uu','Ү':'ue','Ф':'f','Х':'h','Һ':'hh','Ц':'ts','Ч':'ch','Ш':'sh','Щ':'sch','Ъ':'hard','Ы':'y','І':'ii','Ь':'soft','Э':'ee','Ю':'yu','Я':'ya'};
// как называется буква (для голоса) и слово-пример с картинкой; '' — пример, где буква внутри слова
const LNAME = {
  ru: {'А':'А','Б':'Бэ','В':'Вэ','Г':'Гэ','Д':'Дэ','Е':'Е','Ё':'Ё','Ж':'Жэ','З':'Зэ','И':'И','Й':'И краткое','К':'Ка','Л':'Эль','М':'Эм','Н':'Эн','О':'О','П':'Пэ','Р':'Эр','С':'Эс','Т':'Тэ','У':'У',
       'Ф':'Эф','Х':'Ха','Ц':'Цэ','Ч':'Че','Ш':'Ша','Щ':'Ща','Ъ':'Твёрдый знак','Ы':'Ы','Ь':'Мягкий знак','Э':'Э','Ю':'Ю','Я':'Я'},
  kk: {}
};
const LWORD = {
  ru: {'А':['арбуз','🍉'],'Б':['банан','🍌'],'В':['волк','🐺'],'Г':['гриб','🍄'],'Д':['дом','🏠'],'Е':['ель','🌲'],'Ё':['ёжик','🦔'],'Ж':['жук','🪲'],'З':['зебра','🦓'],'И':['иголка','🪡'],
       'Й':['йогурт','🥛'],'К':['кот','🐱'],'Л':['лиса','🦊'],'М':['мяч','⚽'],'Н':['нос','👃'],'О':['облако','☁️'],'П':['птица','🐦'],'Р':['рыба','🐟'],'С':['солнце','☀️'],'Т':['торт','🎂'],
       'У':['утка','🦆'],'Ф':['флаг','🚩'],'Х':['хлеб','🍞'],'Ц':['цветок','🌸'],'Ч':['часы','⌚'],'Ш':['шар','🎈'],'Щ':['щенок','🐶'],'Ъ':['подъезд','🏢'],'Ы':['сыр','🧀'],'Ь':['конь','🐴'],
       'Э':['эскимо','🍦'],'Ю':['юла','🪀'],'Я':['яблоко','🍎']},
  kk: {'А':['алма','🍎'],'Ә':['әтеш','🐓'],'Б':['балық','🐟'],'В':['вагон','🚃'],'Г':['гүл','🌷'],'Ғ':['ғарыш','🚀'],'Д':['доп','⚽'],'Е':['есік','🚪'],'Ё':['ёлка','🎄'],'Ж':['жұлдыз','⭐'],
       'З':['зебра','🦓'],'И':['ине','🪡'],'Й':['үй','🏠'],'К':['кітап','📖'],'Қ':['қоян','🐰'],'Л':['лимон','🍋'],'М':['мысық','🐱'],'Н':['нан','🍞'],'Ң':['теңіз','🌊'],'О':['от','🔥'],
       'Ө':['өрік','🍑'],'П':['піл','🐘'],'Р':['раушан','🌹'],'С':['сағат','⌚'],'Т':['түлкі','🦊'],'У':['тау','⛰️'],'Ұ':['ұшақ','✈️'],'Ү':['үкі','🦉'],'Ф':['фламинго','🦩'],'Х':['хат','✉️'],
       'Һ':['гауһар','💎'],'Ц':['цирк','🎪'],'Ч':['чемодан','🧳'],'Ш':['шар','🎈'],'Щ':['щётка','🪥'],'Ъ':['подъезд','🏢'],'Ы':['ыдыс','🥣'],'І':['ірімшік','🧀'],'Ь':['пальто','🧥'],'Э':['экран','📺'],
       'Ю':['аю','🐻'],'Я':['яхта','⛵']}
};
// слова для письма и чтения (слоги — через чёрточку)
const WORDS = {
  ru: [['ма-ма','👩'],['па-па','👨'],['кот','🐱'],['дом','🏠'],['сок','🧃'],['мак','🌺'],['лук','🧅'],['сыр','🧀'],['жук','🪲'],['кит','🐋'],['ры-ба','🐟'],['лу-на','🌙'],['ут-ка','🦆'],['ро-за','🌹'],
       ['ли-са','🦊'],['зи-ма','❄️'],['торт','🎂'],['мяч','⚽'],['я-бло-ко','🍎'],['сол-нце','☀️']],
  kk: [['а-та','👴'],['а-на','👩'],['ә-ке','👨'],['үй','🏠'],['ай','🌙'],['от','🔥'],['су','💧'],['нан','🍞'],['доп','⚽'],['гүл','🌷'],['құс','🐦'],['ит','🐶'],['көл','🏞️'],['ба-ла','👦'],
       ['ал-ма','🍎'],['қо-ян','🐰'],['мы-сық','🐱'],['түл-кі','🦊'],['а-рыс-тан','🦁'],['ке-ме','🚢']]
};

/* ================= геометрия: точки штрихов, обводка, распознавание написанной буквы ================= */
const SVGNS = 'http://www.w3.org/2000/svg';
let _svgHost = null;
function _pathEl(d){
  if(!_svgHost){ _svgHost = document.createElementNS(SVGNS, 'svg'); _svgHost.setAttribute('style', 'position:absolute;width:0;height:0;overflow:hidden'); document.body.appendChild(_svgHost); }
  const p = document.createElementNS(SVGNS, 'path'); p.setAttribute('d', d); _svgHost.appendChild(p); return p;
}
// точки вдоль пути через каждые step единиц
function samplePath(d, step){
  const p = _pathEl(d), L = p.getTotalLength(), n = Math.max(2, Math.ceil(L / (step || 2)) + 1), out = [];
  for(let i = 0; i < n; i++){ const q = p.getPointAtLength(L * i / (n - 1)); out.push({x: q.x, y: q.y}); }
  p.remove(); return {pts: out, len: L};
}
const G_CACHE = {};
function glyph(ch){
  if(G_CACHE[ch]) return G_CACHE[ch];
  const P = glyphPaths(ch); if(!P) return null;
  const strokes = P.map(raw => { const mark = raw[0] === '*', d = mark ? raw.slice(1) : raw, s = samplePath(d, 2); return {d, mark, pts: s.pts, len: s.len}; });
  const all = strokes.flatMap(s => s.pts), body = strokes.filter(s => !s.mark);
  const bb = bbox(all), bbb = bbox(body.flatMap(s => s.pts));
  const g = {ch, strokes, bb, body: bbb, nMarks: strokes.filter(s => s.mark).length, bodyKey: body.map(s => s.d).join('|')};
  g.cloud = cloudOf(body.map(s => s.pts));
  return (G_CACHE[ch] = g);
}
function bbox(pts){ let a = 1e9, b = 1e9, c = -1e9, d = -1e9; for(const p of pts){ if(p.x < a) a = p.x; if(p.y < b) b = p.y; if(p.x > c) c = p.x; if(p.y > d) d = p.y; } return {x0: a, y0: b, x1: c, y1: d, w: c - a, h: d - b}; }
const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
function segDist(p, a, b){ const dx = b.x - a.x, dy = b.y - a.y, l = dx * dx + dy * dy; let t = l ? ((p.x - a.x) * dx + (p.y - a.y) * dy) / l : 0; t = Math.max(0, Math.min(1, t)); return Math.hypot(p.x - a.x - t * dx, p.y - a.y - t * dy); }
function polyDist(p, poly){ if(poly.length === 1) return dist(p, poly[0]); let m = 1e9; for(let i = 1; i < poly.length; i++){ const d = segDist(p, poly[i - 1], poly[i]); if(d < m) m = d; } return m; }
function plen(pts){ let L = 0; for(let i = 1; i < pts.length; i++) L += dist(pts[i - 1], pts[i]); return L; }

/* ---- обводка: подходит ли нарисованный штрих к штриху (или нескольким подряд) образца ---- */
const TR_TOL = 14;   // допуск в единицах буквы (высота большой буквы — 100)
function traceMatch(child, tStrokes){
  // tStrokes: оставшиеся штрихи образца по порядку; вернуть, сколько из них покрыто этим движением (0 — не подошёл)
  if(!child.length) return {n: 0};
  const first = tStrokes[0];
  if(first.mark){
    const c = {x: child.reduce((s, p) => s + p.x, 0) / child.length, y: child.reduce((s, p) => s + p.y, 0) / child.length};
    const tc = {x: first.pts.reduce((s, p) => s + p.x, 0) / first.pts.length, y: first.pts.reduce((s, p) => s + p.y, 0) / first.pts.length};
    return {n: polyDist(c, first.pts) < 16 || dist(c, tc) < 18 ? 1 : 0, rev: false};
  }
  let best = {n: 0};
  for(let k = 1; k <= tStrokes.length; k++){
    const part = tStrokes.slice(0, k); if(part.some(s => s.mark)) break;
    const union = part.flatMap(s => s.pts);
    let sum = 0; for(const p of child){ const d = Math.min(...part.map(s => polyDist(p, s.pts))); sum += d; }
    const mean = sum / child.length;
    const cov = part.map(s => s.pts.filter(q => polyDist(q, child) < TR_TOL).length / s.pts.length);
    if(mean <= TR_TOL * 0.85 && cov.every(c => c >= 0.72)){
      const st = part[0].pts[0], en = part[0].pts[part[0].pts.length - 1];
      best = {n: k, rev: dist(child[0], en) + 4 < dist(child[0], st)};
    } else if(k > 1) break;
  }
  return best;
}

/* ---- распознавание: облако точек ($P), значки над буквой — отдельно ---- */
const NPTS = 48;
function resampleStrokes(strokes, n){
  const total = strokes.reduce((s, st) => s + plen(st), 0) || 1, I = total / (n - 1), out = [];
  let D = 0;
  strokes.forEach(st => {
    if(st.length === 1){ out.push({x: st[0].x, y: st[0].y}); return; }
    let prev = st[0]; out.push({x: prev.x, y: prev.y});
    for(let i = 1; i < st.length; i++){
      let cur = st[i], d = dist(prev, cur);
      while(D + d >= I && d > 0){ const t = (I - D) / d, q = {x: prev.x + t * (cur.x - prev.x), y: prev.y + t * (cur.y - prev.y)}; out.push(q); prev = q; d = dist(prev, cur); D = 0; }
      D += d; prev = cur;
    }
  });
  while(out.length < n) out.push(Object.assign({}, out[out.length - 1]));
  if(out.length > n){ const k = out.length / n, r = []; for(let i = 0; i < n; i++) r.push(out[Math.floor(i * k)]); return r; }
  return out;
}
function cloudOf(strokes){
  const pts = resampleStrokes(strokes.filter(s => s.length), NPTS), b = bbox(pts), s = Math.max(b.w, b.h) || 1;
  const cx = pts.reduce((a, p) => a + p.x, 0) / pts.length, cy = pts.reduce((a, p) => a + p.y, 0) / pts.length;
  return pts.map(p => ({x: (p.x - cx) / s, y: (p.y - cy) / s}));
}
function _cd(A, B, start){
  const n = A.length, used = new Array(n).fill(false); let sum = 0, i = start;
  do{ let m = 1e9, idx = -1; for(let j = 0; j < n; j++) if(!used[j]){ const d = dist(A[i], B[j]); if(d < m){ m = d; idx = j; } }
    used[idx] = true; const w = 1 - ((i - start + n) % n) / n; sum += w * m; i = (i + 1) % n; } while(i !== start);
  return sum;
}
function cloudDist(A, B){ const step = Math.floor(Math.pow(A.length, 0.5)); let m = 1e9; for(let i = 0; i < A.length; i += step) m = Math.min(m, _cd(A, B, i), _cd(B, A, i)); return m / A.length; }
// разделить нарисованное на «тело» буквы и значки над ней (точки, краткая): значок — отдельно стоящий короткий штрих над буквой
function splitMarks(strokes){
  strokes = strokes.filter(s => s.length);
  if(strokes.length < 2) return {body: strokes, marks: []};
  const all = bbox(strokes.flat()), H = Math.max(all.h, all.w * 0.8) || 1;
  const info = strokes.map(s => ({s, b: bbox(s)}));
  const cand = info.filter(o => o.b.h < 0.25 * H && o.b.y1 < all.y0 + 0.35 * H);
  const marks = cand.filter(o => {
    const rest = info.filter(x => x !== o && !cand.includes(x)); if(!rest.length) return false;
    const bb = bbox(rest.flatMap(x => x.s));
    if(o.b.y1 > bb.y0 + 0.06 * bb.h || o.b.w > 0.6 * Math.max(bb.w, 0.3 * bb.h)) return false;
    let m = 1e9; for(const p of o.s) for(const x of rest) for(const q of x.s){ const d = dist(p, q); if(d < m) m = d; }
    return m > 0.025 * H;
  });
  return {body: info.filter(o => !marks.includes(o)).map(o => o.s), marks: marks.map(o => o.s)};
}
// подогнать рамку нарисованного к рамке образца (по осям отдельно) и сравнить «в обе стороны»
function alignTo(strokes, T){
  const b = bbox(strokes.flat()), tb = T.body, H = tb.h || 1;
  let sx = tb.w / (b.w || 1), sy = tb.h / (b.h || 1);
  if(tb.w < .25 * H || b.w < .25 * Math.max(b.h, 1)) sx = sy;
  const cx = (b.x0 + b.x1) / 2, cy = (b.y0 + b.y1) / 2, tx = (tb.x0 + tb.x1) / 2, ty = (tb.y0 + tb.y1) / 2;
  return strokes.map(s => s.map(p => ({x: tx + (p.x - cx) * sx, y: ty + (p.y - cy) * sy})));
}
function acDist(strokes, T){
  const A = alignTo(strokes, T), H = T.body.h || 1;
  if(!T.tpl) T.tpl = T.strokes.filter(s => !s.mark).map(s => s.pts);
  if(!T.tp64) T.tp64 = resampleStrokes(T.tpl, 64);
  const cp = resampleStrokes(A, 64);
  const near = (p, polys) => { let m = 1e9; for(const pl of polys){ const d = polyDist(p, pl); if(d < m) m = d; } return m; };
  const d1 = cp.reduce((s, p) => s + near(p, T.tpl), 0) / cp.length, d2 = T.tp64.reduce((s, p) => s + near(p, A), 0) / T.tp64.length;
  if(!T.tlen) T.tlen = T.tpl.reduce((s, pl) => s + plen(pl), 0);
  acDist.last = {d1: d1 / H, ratio: A.reduce((s, pl) => s + plen(pl), 0) / T.tlen};
  return (d1 + d2) / 2 / H;
}
// оценка похожести: облако точек + подогнанная рамка (меньше — похожее); норма ~1 на каждую часть
const RC = {th: 5.5, k: 1.35};
function recognize(strokes, target, pool, soft){
  const T = glyph(target); if(!T) return {ok: false, why: 'none'};
  let sp = splitMarks(strokes);
  if(!sp.body.length || plen(sp.body.flat()) < 20) return {ok: false, why: 'empty'};
  if(T.nMarks && !sp.marks.length){
    // значок мог коснуться буквы: короткий штрих целиком над остальными — тоже значок
    const fs = strokes.filter(s => s.length), info = fs.map(s => ({s, b: bbox(s)})), H = bbox(fs.flat()).h || 1;
    const m = info.filter(o => { const rest = info.filter(x => x !== o); if(!rest.length) return false; const bb = bbox(rest.flatMap(x => x.s)); return o.b.h < 0.25 * H && o.b.y1 < bb.y0 + 0.1 * bb.h && o.b.w < 0.6 * Math.max(bb.w, 0.3 * bb.h); });
    if(!m.length) return {ok: false, why: 'marks'};
    sp = {body: info.filter(o => !m.includes(o)).map(o => o.s), marks: m.map(o => o.s)};
  }
  if(!T.nMarks && sp.marks.length){
    // лишняя точка/краткая важна, только если есть такая же буква со значком (И/Й, Е/Ё)
    if(pool.some(ch => { const g = glyph(ch); return g && g.nMarks && g.bodyKey === T.bodyKey; })) return {ok: false, why: 'extra'};
    sp = {body: strokes.filter(s => s.length), marks: []};
  }
  const C = cloudOf(sp.body), sc = g => cloudDist(C, g.cloud) / .033 + acDist(sp.body, g) / .045;
  const dT = sc(T), th = soft ? RC.th * 1.3 : RC.th, k = soft ? RC.k * 1.25 : RC.k, ac = acDist.last;
  if(dT > th * 1.6) return {ok: false, why: 'far', dT};
  // каракули: чернил намного больше (или меньше), чем у буквы, или линии далеко от образца
  if(ac.ratio > (soft ? 2.6 : 2.2) || ac.ratio < 0.45) return {ok: false, why: 'messy', dT, ratio: ac.ratio, d1: ac.d1};
  if(ac.d1 > (soft ? 0.14 : 0.11)) return {ok: false, why: 'other', dT, ratio: ac.ratio, d1: ac.d1};
  let best = 1e9, bestCh = '';
  for(const ch of pool){ if(ch === target) continue; const g = glyph(ch); if(!g || g.bodyKey === T.bodyKey) continue; const d = sc(g); if(d < best){ best = d; bestCh = ch; } }
  const ok = dT <= th && dT <= k * best;
  return {ok, dT, best, bestCh, why: ok ? '' : dT > th ? 'far' : 'other'};
}

/* ================= Пишем и читаем: буквы и слова пальцем с экрана, с проверкой и голосом ================= */
const $ = id => document.getElementById(id);
const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const R = {i: (a, b) => a + Math.floor(Math.random() * (b - a + 1)), pick: a => a[Math.floor(Math.random() * a.length)],
  shuffle: a => { a = a.slice(); for(let i = a.length - 1; i > 0; i--){ const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }};
const KK = LANG === 'kk';
const TX = {
  ru: {title:'Пишем и читаем', hTitle:'Пишем буквы и читаем', hSub:'Смотри, как пишется буква, обведи её пальцем и напиши сам — тренажёр проверит. Потом пишем слова и читаем по слогам.',
    caseL:'Какие буквы учим:', secAbc:'🔤 Буквы', secWords:'📝 Слова', secGames:'🎲 Игры', caseBoth:'Аа — большие и маленькие', caseUp:'А — только большие', caseLow:'а — только маленькие',
    back:'← К буквам', insIntro:'Буква {0}', insWatch:'Смотри, как пишется буква {0}', insTrace:'Обведи букву {0} пальцем', insWrite:'Теперь напиши букву {0} сам',
    insWord:'Слово «{0}»', insWordW:'Напиши букву {0}', insRead:'Прочитай слово по слогам', big:'большая', small:'маленькая',
    bErase:'↺ Стереть', bCheck:'✓ Проверить', bShow:'▶ Как писать', bHint:'💡 Подсказка', bRead:'Я прочитал(а)!', bListen:'🔊', bStart:'Начать ✍️',
    hintStart:'Начни с зелёной точки', hintDir:'Хорошо! В следующий раз начинай с зелёной точки',
    wMarks:'Не забудь значок над буквой!', wExtra:'Над этой буквой ничего не пишется.', wOther:'Похоже на другую букву. Посмотри на образец и попробуй ещё!',
    wEmpty:'Сначала напиши букву пальцем.', wMessy:'Немного не так. Пиши аккуратнее — между линейками!', wTrace:'Давай сначала обведём по точкам.',
    ok:['Молодец!','Правильно!','Умница!','Отлично!','Ура!','Супер!'], bad:'Попробуй ещё!', done:'Готово!', doneSub:'Ошибок: {0}',
    again:'Ещё раз', next:'Дальше', toList:'К списку', addName:'Имя ребёнка:',
    lblL:'Пишем: буква «{0}» {1}', lblW:'Пишем: слово «{0}» {1}', lblQ:'Угадай букву: {0} из {1}',
    gQuiz:'Угадай букву', gQuizD:'Послушай и найди пропущенную букву', qQ:'Какая буква пропущена?', best:'лучший результат: {0}',
    voiceOn:'🔊 Голос', voiceOff:'🔇 Голос', noVoice:'На этом устройстве нет русского голоса. Его можно записать на сайте: Админка → Озвучка → «Буквы».',
    parent:'Для родителей: 5–10 минут в день, 1–2 новые буквы. Ребёнок смотрит, как пишется буква, обводит её и пишет сам — тренажёр проверяет. Пишите пальцем или стилусом, на компьютере — мышкой. Звёзды: ★★★ — без ошибок.'},
  kk: {title:'Жазамыз және оқимыз', hTitle:'Әріп жазамыз, оқимыз', hSub:'Әріптің қалай жазылатынын қара, саусағыңмен бастырып жаз, сосын өзің жаз — жаттықтырғыш тексереді. Кейін сөз жазып, буындап оқимыз.',
    caseL:'Қандай әріптерді үйренеміз:', secAbc:'🔤 Әріптер', secWords:'📝 Сөздер', secGames:'🎲 Ойындар', caseBoth:'Аа — бас және кіші әріптер', caseUp:'А — тек бас әріптер', caseLow:'а — тек кіші әріптер',
    back:'← Әріптерге', insIntro:'{0} әрпі', insWatch:'{0} әрпінің жазылуын қара', insTrace:'{0} әрпін саусағыңмен бастырып жаз', insWrite:'Енді {0} әрпін өзің жаз',
    insWord:'«{0}» сөзі', insWordW:'{0} әрпін жаз', insRead:'Сөзді буындап оқы', big:'бас әріп', small:'кіші әріп',
    bErase:'↺ Өшіру', bCheck:'✓ Тексеру', bShow:'▶ Қалай жазылады', bHint:'💡 Көмек', bRead:'Оқыдым!', bListen:'🔊', bStart:'Бастау ✍️',
    hintStart:'Жасыл нүктеден баста', hintDir:'Жақсы! Келесі жолы жасыл нүктеден баста',
    wMarks:'Әріптің үстіндегі белгіні ұмытпа!', wExtra:'Бұл әріптің үстіне ештеңе жазылмайды.', wOther:'Басқа әріпке ұқсайды. Үлгіге қарап, тағы байқап көр!',
    wEmpty:'Алдымен әріпті саусағыңмен жаз.', wMessy:'Сәл басқаша. Сызықтар арасына ұқыпты жаз!', wTrace:'Алдымен нүктелер бойымен бастырып жазайық.',
    ok:['Жарайсың!','Дұрыс!','Тамаша!','Керемет!','Бәрекелді!','Күшті!'], bad:'Тағы байқап көр!', done:'Дайын!', doneSub:'Қате: {0}',
    again:'Тағы бір рет', next:'Келесі', toList:'Тізімге', addName:'Баланың аты:',
    lblL:'Жазу: «{0}» әрпі {1}', lblW:'Жазу: «{0}» сөзі {1}', lblQ:'Әріпті тап: {0}/{1}',
    gQuiz:'Әріпті тап', gQuizD:'Тыңда да, жетіспейтін әріпті тап', qQ:'Қай әріп жетіспейді?', best:'ең жақсы нәтиже: {0}',
    voiceOn:'🔊 Дауыс', voiceOff:'🔇 Дауыс', noVoice:'Бұл құрылғыда қазақ тіліндегі дауыс жоқ. Оны сайтта жазып алуға болады: Әкімші → Дыбыстау → «Әріптер».',
    parent:'Ата-аналарға: күніне 5–10 минут, 1–2 жаңа әріп. Бала әріптің жазылуын қарайды, бастырып жазады, сосын өзі жазады — жаттықтырғыш тексереді. Саусақпен немесе стилуспен, компьютерде — тінтуірмен жазыңыз. Жұлдыздар: ★★★ — қатесіз.'}
};
const t = (k, ...a) => { let s = TX[LANG][k]; if(s == null) s = TX.ru[k]; if(s == null) return k; if(typeof s === 'string') a.forEach((v, i) => { s = s.split('{' + i + '}').join(v); }); return s; };
const TRL = {'а':'a','ә':'ae','б':'b','в':'v','г':'g','ғ':'gh','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','қ':'q','л':'l','м':'m','н':'n','ң':'ng','о':'o','ө':'oe','п':'p','р':'r','с':'s',
  'т':'t','у':'u','ұ':'uu','ү':'ue','ф':'f','х':'h','һ':'hh','ц':'ts','ч':'ch','ш':'sh','щ':'sch','ъ':'','ы':'y','і':'i','ь':'','э':'e','ю':'yu','я':'ya'};
const wKey = w => 'wd_' + w.replace(/-/g, '').toLowerCase().split('').map(c => TRL[c] != null ? TRL[c] : '').join('');
const ltKey = ch => 'lt_' + LID[ch.toUpperCase()];
const ltText = ch => { const U = ch.toUpperCase(), w = LWORD[LANG][U]; return (LNAME[LANG][U] || U) + '. ' + (w ? w[0].charAt(0).toUpperCase() + w[0].slice(1) : '') + '.'; };

/* ---- профили и данные (как у других тренажёров сайта) ---- */
const store = {get(k, d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } }, set(k, v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }};
let profiles = store.get('mmt.profiles', null);
if(!profiles || !profiles.length){ const id = 'p' + Date.now(); profiles = [{id, name: KK ? 'Бала' : 'Ребёнок'}]; store.set('mmt.profiles', profiles); store.set('mmt.cur', id); }
let curId = store.get('mmt.cur', profiles[0].id); if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
let D;
function loadData(){
  profiles = store.get('mmt.profiles', profiles); curId = store.get('mmt.cur', curId); if(!profiles.find(p => p.id === curId)) curId = profiles[0].id;
  D = Object.assign({done: {}, history: [], opts: {}}, store.get('wr.data.' + curId, {}));
  if(!D.done || Array.isArray(D.done)) D.done = {};
  D.opts = Object.assign({sound: true, voice: true, case: 'both'}, D.opts || {});
}
function saveD(){ store.set('wr.data.' + curId, D); }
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
  curId = id; store.set('mmt.cur', id); loadData(); renderHome();
};
const inCase = s => D.opts.case === 'up' ? s.toUpperCase() : s.toLowerCase();

/* ---- звук и голос: записи с сайта (Админка → Озвучка), иначе голос устройства ---- */
let AC = null;
function beep(kind){
  if(!D.opts.sound) return;
  try{
    AC = AC || new (window.AudioContext || window.webkitAudioContext)();
    const notes = {ok: [[660, .09], [880, .14]], bad: [[220, .18]], win: [[523, .1], [659, .1], [784, .1], [1046, .25]], tick: [[880, .04]]}[kind] || [[500, .06]];
    let at = AC.currentTime;
    for(const [f, d] of notes){ const o = AC.createOscillator(), g = AC.createGain(); o.type = kind === 'bad' ? 'triangle' : 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(.1, at); g.gain.exponentialRampToValueAtTime(.001, at + d + .05); o.connect(g); g.connect(AC.destination); o.start(at); o.stop(at + d + .06); at += d; }
  }catch(e){}
}
let VM = {};
function loadVM(){ try{ VM = (JSON.parse(localStorage.getItem('hub.voice') || '{}') || {})[LANG] || {}; }catch(e){ VM = {}; } }
loadVM();
let VOICE = null;
function pickVoice(){ try{ const vs = speechSynthesis.getVoices(), want = KK ? 'kk' : 'ru'; VOICE = vs.find(v => (v.lang || '').toLowerCase().startsWith(want)) || null; }catch(e){ VOICE = null; } renderVoiceBtn(); }
const canVoice = () => Object.keys(VM).length > 0 || !!VOICE;
let playTok = null;
function stopAudio(){ if(playTok && playTok.a){ try{ playTok.a.pause(); }catch(e){} } playTok = null; try{ speechSynthesis.cancel(); }catch(e){} }
function playUrls(urls){
  stopAudio(); const tok = {}; playTok = tok; let i = 0;
  const next = () => { if(playTok !== tok || i >= urls.length) return; const a = new Audio(urls[i++]); tok.a = a; a.onended = () => setTimeout(next, 40); a.onerror = () => next(); const p = a.play(); if(p && p.catch) p.catch(() => {}); };
  next(); return true;
}
function playKeys(keys){ const ks = []; for(const alt of keys){ const k = [].concat(alt).find(x => VM[x]); if(!k) return false; ks.push(k); } return ks.length ? playUrls(ks.map(k => 'voice/' + LANG + '/' + k + '.wav?v=' + VM[k])) : false; }
function say(text, keys){
  if(!D.opts.voice) return;
  if(keys && playKeys(keys)) return;
  if(!VOICE || !text) return;
  try{ speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(text); u.voice = VOICE; u.lang = VOICE.lang; u.rate = .85; u.pitch = 1.1; speechSynthesis.speak(u); }catch(e){}
}
function renderVoiceBtn(){ const b = $('voiceBtn'); if(!b || !D) return; const on = D.opts.voice && canVoice(); b.textContent = on ? t('voiceOn') : t('voiceOff'); b.classList.toggle('off', !on); }
try{ speechSynthesis.onvoiceschanged = pickVoice; }catch(e){}
pickVoice();
$('voiceBtn').onclick = () => { loadVM(); if(!canVoice()){ alert(t('noVoice')); return; } D.opts.voice = !D.opts.voice; saveD(); renderVoiceBtn(); };
const sayLetter = ch => say(ltText(ch), [[ltKey(ch)]]);
const sayOk = () => { const i = R.i(0, 5); say(TX[LANG].ok[i], [['ok_' + i]]); return TX[LANG].ok[i]; };

/* ================= площадка для письма ================= */
const VB = [-15, -32, 130, 170];
function padHTML(){
  const L = (y, st) => '<line x1="-15" x2="115" y1="' + y + '" y2="' + y + '" ' + st + '/>';
  return '<svg class="pad" id="pad" viewBox="' + VB.join(' ') + '">' +
    L(0, 'stroke="#9cc3ea" stroke-width="1.2"') + L(40, 'stroke="#b8d3ee" stroke-width="1" stroke-dasharray="4 4"') + L(100, 'stroke="#5d9bd8" stroke-width="1.6"') + L(130, 'stroke="#e3e8f0" stroke-width="1"') +
    '<g id="gT"></g><g id="gG"></g><g id="gD"></g><g id="gI"></g><g id="gA"></g></svg>';
}
const NS = 'http://www.w3.org/2000/svg';
function el(tag, attrs, parent){ const e = document.createElementNS(NS, tag); for(const k in attrs) e.setAttribute(k, attrs[k]); if(parent) parent.appendChild(e); return e; }
const ptsD = pts => pts.length === 1 ? 'M' + pts[0].x.toFixed(1) + ' ' + pts[0].y.toFixed(1) + ' l0.01 0' : 'M' + pts.map(p => p.x.toFixed(1) + ' ' + p.y.toFixed(1)).join(' L');
let P = null;   // состояние площадки
function padPoint(e){ const s = $('pad'), m = s.getScreenCTM().inverse(), q = s.createSVGPoint(); q.x = e.clientX; q.y = e.clientY; const r = q.matrixTransform(m); return {x: r.x, y: r.y}; }
function padInit(mode, ch, onDone){
  stopAnim();
  P = {mode, ch, g: glyph(ch), idx: 0, ink: [], cur: null, onDone, lock: false, fails: 0, dirHint: false, strokeBad: 0};
  const s = $('pad'); ['gT', 'gG', 'gD', 'gI', 'gA'].forEach(id => $(id).innerHTML = '');
  s.classList.remove('okp', 'badp');
  if(mode === 'trace') drawTrace();
  s.onpointerdown = e => {
    if(!P || P.lock || P.mode === 'watch') return;
    e.preventDefault(); try{ s.setPointerCapture(e.pointerId); }catch(er){}
    P.cur = {pts: [padPoint(e)], el: el('path', {d: '', fill: 'none', stroke: 'var(--pen)', 'stroke-width': 7, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'}, $('gI'))};
    P.cur.el.setAttribute('d', ptsD(P.cur.pts));
  };
  s.onpointermove = e => {
    if(!P || !P.cur) return; e.preventDefault();
    const q = padPoint(e), last = P.cur.pts[P.cur.pts.length - 1]; if(Math.hypot(q.x - last.x, q.y - last.y) < 1.2) return;
    P.cur.pts.push(q); P.cur.el.setAttribute('d', ptsD(P.cur.pts));
  };
  const up = e => { if(!P || !P.cur) return; const c = P.cur; P.cur = null; strokeDone(c); };
  s.onpointerup = up; s.onpointercancel = up; s.onlostpointercapture = up;
}
// обводка: серые пунктиры, текущий штрих — синий с зелёной точкой начала и номером
function drawTrace(){
  const gT = $('gT'), gA = $('gA'); gT.innerHTML = ''; gA.innerHTML = '';
  P.g.strokes.forEach((s, i) => {
    if(i < P.idx) return;
    const cur = i === P.idx;
    el('path', {d: s.d, fill: 'none', stroke: cur ? '#7fb0f0' : '#d5dbe6', 'stroke-width': s.mark && s.len < 6 ? 12 : 11, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-dasharray': s.mark && s.len < 6 ? '' : '0.1 7'}, gT);
  });
  const s = P.g.strokes[P.idx]; if(!s) return;
  const p0 = s.pts[0], p1 = s.pts[Math.min(s.pts.length - 1, 6)], ang = Math.atan2(p1.y - p0.y, p1.x - p0.x);
  if(!(s.mark && s.len < 6)) el('path', {d: 'M' + (p0.x + Math.cos(ang) * 18 - Math.cos(ang - .5) * 7) + ' ' + (p0.y + Math.sin(ang) * 18 - Math.sin(ang - .5) * 7) + ' L' + (p0.x + Math.cos(ang) * 18) + ' ' + (p0.y + Math.sin(ang) * 18) + ' L' + (p0.x + Math.cos(ang) * 18 - Math.cos(ang + .5) * 7) + ' ' + (p0.y + Math.sin(ang) * 18 - Math.sin(ang + .5) * 7), fill: 'none', stroke: '#2a8a55', 'stroke-width': 3, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'}, gA);
  el('circle', {cx: p0.x, cy: p0.y, r: 8, fill: '#3ccf8e', class: 'sdot'}, gA);
  const tx = el('text', {x: p0.x - 3.6, y: p0.y + 4.2, 'font-size': 11, 'font-weight': 800, fill: '#fff'}, gA); tx.textContent = P.idx + 1;
}
function strokeDone(c){
  const pts = c.pts, len = plen(pts);
  if(P.mode === 'trace'){
    const rest = P.g.strokes.slice(P.idx);
    if(len < 4 && !(rest[0] && rest[0].mark)){ c.el.remove(); return; }
    const r = traceMatch(pts, rest);
    if(r.n){
      c.el.remove();
      for(let k = 0; k < r.n; k++){ const s = P.g.strokes[P.idx + k]; el('path', {d: s.d, fill: 'none', stroke: '#2fa36b', 'stroke-width': 8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'}, $('gD')); }
      P.idx += r.n; P.strokeBad = 0; beep('tick');
      if(r.rev && !P.dirHint){ P.dirHint = true; praise(t('hintDir'), false); }
      if(P.idx >= P.g.strokes.length){ $('gT').innerHTML = ''; $('gA').innerHTML = ''; padSuccess(); } else drawTrace();
    } else {
      c.el.setAttribute('stroke', '#e2574c'); beep('bad'); L.bad++; P.strokeBad++;
      praise(P.strokeBad >= 2 ? t('hintStart') : t('bad'), true);
      setTimeout(() => c.el.remove(), 450);
      if(P.strokeBad >= 3){ P.strokeBad = 0; replayStroke(P.idx); }
    }
    return;
  }
  if(P.mode === 'write'){ if(len < 2 && pts.length < 2 && !P.ink.length){ /* точка тоже штрих */ } P.ink.push({pts, el: c.el}); const b = $('bCheck'); if(b) b.disabled = false; }
}
function padSuccess(){
  P.lock = true; $('pad').classList.add('okp'); beep('ok'); praise(sayOk(), false);
  setTimeout(() => { if(P && P.onDone) P.onDone(); }, 1100);
}
function praise(txt, bad){ const p = $('praise'); if(p){ p.textContent = txt || ''; p.classList.toggle('bad', !!bad); } }
// проверка написанного
function checkWrite(){
  if(!P || P.lock) return;
  if(!P.ink.length){ praise(t('wEmpty'), true); return; }
  const pool = (D.opts.case === 'low' || P.ch !== P.ch.toUpperCase() ? ABC[LANG].map(c => c.toLowerCase()) : ABC[LANG]);
  const r = recognize(P.ink.map(s => s.pts), P.ch, pool, P.fails >= 2);
  if(r.ok){ P.ink.forEach(s => s.el.setAttribute('stroke', '#2fa36b')); padSuccess(); return; }
  P.fails++; L.bad++; beep('bad');
  const msg = {marks: 'wMarks', extra: 'wExtra', other: 'wOther', messy: 'wMessy', far: 'wOther', empty: 'wEmpty'}[r.why] || 'wOther';
  praise(t(msg), true); say(t('bad'), [['bad']]);
  const s = $('pad'); s.classList.remove('badp'); void s.getBoundingClientRect(); s.classList.add('badp');
  P.ink.forEach(x => x.el.setAttribute('stroke', '#e2574c'));
  // показать образец на секунду
  const gG = $('gG'); gG.innerHTML = ''; P.g.strokes.forEach(st => el('path', {d: st.d, fill: 'none', stroke: 'rgba(47,163,107,.35)', 'stroke-width': 10, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'}, gG));
  P.lock = true;
  setTimeout(() => {
    if(!P) return; gG.innerHTML = ''; eraseInk(); P.lock = false; s.classList.remove('badp');
    if(P.fails >= 3){ praise(t('wTrace'), false); toTrace(); }
  }, 1500);
}
function eraseInk(){ if(!P) return; P.ink.forEach(s => s.el.remove()); P.ink = []; $('gI').innerHTML = ''; const b = $('bCheck'); if(b) b.disabled = true; }
function toTrace(){ const cb = P.onDone, ch = P.ch; padInit('trace', ch, cb); L.steps[L.si].t = 'trace'; renderStepHead(); }
// показ: штрихи рисуются по очереди «ручкой»
let ANIM = null;
function stopAnim(){ if(ANIM){ cancelAnimationFrame(ANIM.raf); clearTimeout(ANIM.to); ANIM = null; } }
function animate(ch, onEnd, only){
  stopAnim();
  const g = glyph(ch), gA = $('gA'), gD = $('gD'); gA.innerHTML = ''; if(only == null) gD.innerHTML = '';
  const list = only == null ? g.strokes.map((s, i) => i) : [only];
  const tok = ANIM = {raf: 0, to: 0}; let k = 0;
  const one = () => {
    if(ANIM !== tok) return;
    if(k >= list.length){ ANIM = null; if(onEnd) onEnd(); return; }
    const i = list[k++], s = g.strokes[i], dot = s.mark && s.len < 6;
    const path = el('path', {d: s.d, fill: 'none', stroke: only == null ? '#ff9a3d' : '#5ea8ff', 'stroke-width': dot ? 12 : 8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'}, only == null ? gD : gA);
    const L0 = Math.max(path.getTotalLength(), .1); path.style.strokeDasharray = L0; path.style.strokeDashoffset = L0;
    const p0 = s.pts[0]; const num = el('text', {x: p0.x + 6, y: p0.y - 6, 'font-size': 12, 'font-weight': 800, fill: '#b26a00'}, gA); num.textContent = i + 1;
    const pen = el('circle', {r: 6, fill: '#1e5fa8', cx: p0.x, cy: p0.y}, gA);
    const dur = Math.max(dot ? 200 : 420, L0 / 150 * 1000), t0 = performance.now();
    const step = now => {
      if(ANIM !== tok) return;
      const f = Math.min(1, (now - t0) / dur), q = path.getPointAtLength(L0 * f);
      path.style.strokeDashoffset = L0 * (1 - f); pen.setAttribute('cx', q.x); pen.setAttribute('cy', q.y);
      if(f < 1) tok.raf = requestAnimationFrame(step); else { pen.remove(); tok.to = setTimeout(one, 260); }
    };
    tok.raf = requestAnimationFrame(step);
  };
  one();
}
function replayStroke(i){ P.lock = true; animate(P.ch, () => { $('gA').innerHTML = ''; if(P){ P.lock = false; drawTrace(); } }, i); }

/* ================= уроки ================= */
let L = null;
function show(id){ ['scrHome', 'scrL', 'scrRes'].forEach(s => $(s).classList.toggle('on', s === id)); window.scrollTo(0, 0); }
const starsHTML = n => '★'.repeat(n) + '<i>' + '★'.repeat(3 - n) + '</i>';
function caseList(){ return D.opts.case === 'up' ? ['up'] : D.opts.case === 'low' ? ['low'] : ['up', 'low']; }
function startLetter(ch){
  const steps = [{t: 'intro'}];
  caseList().forEach(c => { const g = c === 'up' ? ch : ch.toLowerCase(); steps.push({t: 'watch', g}, {t: 'trace', g}, {t: 'write', g}); });
  L = {kind: 'letter', id: ch, steps, si: 0, bad: 0, t0: Date.now()}; renderStep();
}
function startWord(i){
  const [w, e] = WORDS[LANG][i], word = inCase(w.replace(/-/g, ''));
  const steps = [{t: 'wintro'}].concat(word.split('').map((g, k) => ({t: 'write', g, k})), [{t: 'read'}]);
  L = {kind: 'word', id: i, w: inCase(w), word, emoji: e, steps, si: 0, bad: 0, t0: Date.now()}; renderStep();
}
function stepDots(){ return '<div class="dots">' + L.steps.filter(s => !/intro/.test(s.t)).map((s, i) => { const k = L.steps.filter(x => !/intro/.test(x.t)).indexOf(L.steps[L.si]); return '<i class="' + (i < k ? 'ok' : i === k ? 'cur' : '') + '"></i>'; }).join('') + '</div>'; }
function refHTML(g){
  if(L.kind === 'word'){
    return '<div class="ref"><div class="pic">' + L.emoji + '</div><div class="big">' + esc(g) + '</div></div>';
  }
  const U = L.id, w = LWORD[LANG][U] || ['', ''], word = w[0], i = word.toLowerCase().indexOf(U.toLowerCase());
  const wd = i < 0 ? esc(word) : esc(word.slice(0, i)) + '<u>' + esc(word.charAt(i)) + '</u>' + esc(word.slice(i + 1));
  return '<div class="ref"><div class="big">' + esc(g) + '</div><div class="pic">' + w[1] + '</div><div class="wd">' + (i === 0 ? '<u>' + esc(word.charAt(0).toUpperCase()) + '</u>' + esc(word.slice(1)) : wd) + '</div></div>';
}
function insText(st){
  const g = st.g, kind = g === g.toUpperCase() ? t('big') : t('small');
  if(st.t === 'watch') return t('insWatch', g) + ' (' + kind + ')';
  if(st.t === 'trace') return t('insTrace', g);
  if(st.t === 'write') return L.kind === 'word' ? t('insWordW', g) : t('insWrite', g);
  return '';
}
function renderStepHead(){ const st = L.steps[L.si], h = $('ins'); if(h) h.textContent = insText(st); const tl = $('tools'); if(tl) tl.innerHTML = toolsHTML(st); bindTools(); }
function toolsHTML(st){
  if(st.t === 'watch') return '<button class="tb" id="bShow">' + t('bShow') + '</button>';
  if(st.t === 'trace') return '<button class="tb" id="bShow">' + t('bShow') + '</button>';
  return '<button class="tb" id="bErase">' + t('bErase') + '</button>' + (L.kind === 'word' ? '<button class="tb" id="bHint">' + t('bHint') + '</button>' : '<button class="tb" id="bShow">' + t('bShow') + '</button>') +
    '<button class="tb go" id="bCheck" disabled>' + t('bCheck') + '</button>';
}
function bindTools(){
  const st = L.steps[L.si];
  if($('bShow')) $('bShow').onclick = () => { if(!P) return; if(st.t === 'write'){ P.lock = true; animate(P.ch, () => { $('gD').innerHTML = ''; $('gA').innerHTML = ''; P.lock = false; }); } else if(st.t === 'trace'){ replayStroke(P.idx); } else animate(P.ch, nextStepSoon); };
  if($('bErase')) $('bErase').onclick = () => { eraseInk(); praise('', false); };
  if($('bCheck')) $('bCheck').onclick = checkWrite;
  if($('bHint')) $('bHint').onclick = () => { L.bad++; toTrace(); };
}
const topBar = () => '<div class="top"><button class="back" id="bBack" style="margin:0">' + t('back') + '</button>' + stepDots() + '<button class="say" id="bSay" title="🔊">🔊</button></div>';
function renderStep(){
  stopAnim(); stopAudio(); P = null;
  const st = L.steps[L.si];
  if(st.t === 'intro'){
    const U = L.id, w = LWORD[LANG][U] || ['', ''];
    $('scrL').innerHTML = '<div class="card">' + topBar() + '<div class="intro"><div class="ins">' + esc(t('insIntro', U)) + '</div><div class="big">' + esc(caseList().map(c => c === 'up' ? U : U.toLowerCase()).join('')) + '</div>' +
      '<div class="pic">' + w[1] + '</div><div class="wd">' + refHTML(U).match(/<div class="wd">([\s\S]*?)<\/div>/)[1] + '</div>' +
      '<div class="row"><button class="btn" id="bGo">' + t('bStart') + '</button></div></div></div>';
    bindTop(); $('bGo').onclick = nextStep; show('scrL'); setTimeout(() => sayLetter(U), 250); return;
  }
  if(st.t === 'wintro'){
    const syl = L.w.split('-');
    $('scrL').innerHTML = '<div class="card">' + topBar() + '<div class="intro"><div class="ins">' + esc(t('insWord', L.word)) + '</div><div class="pic">' + L.emoji + '</div>' +
      '<div class="readw" id="rw">' + syl.map(s => '<span>' + esc(s) + '</span>').join('') + '</div><div class="row"><button class="btn" id="bGo">' + t('bStart') + '</button></div></div></div>';
    bindTop(); $('bGo').onclick = nextStep; show('scrL'); setTimeout(readWord, 300); return;
  }
  if(st.t === 'read'){
    const syl = L.w.split('-');
    $('scrL').innerHTML = '<div class="card">' + topBar() + '<div class="ins">' + esc(t('insRead')) + '</div><div class="qpic">' + L.emoji + '</div><div class="readw" id="rw">' + syl.map(s => '<span>' + esc(s) + '</span>').join('') + '</div>' +
      '<div class="row"><button class="btn2" id="bAgainR">🔊</button><button class="btn" id="bGo">' + t('bRead') + '</button></div></div>';
    bindTop(); $('bAgainR').onclick = readWord; $('bGo').onclick = () => finish(); show('scrL'); setTimeout(readWord, 300); return;
  }
  const strip = L.kind === 'word' ? '<div class="strip">' + L.word.split('').map((c, k) => '<span class="' + (k < st.k ? 'ok' : k === st.k ? 'cur' : '') + '">' + esc(c) + '</span>').join('') + '</div>' : '';
  $('scrL').innerHTML = '<div class="card">' + topBar() + strip + '<div class="ins" id="ins"></div><div class="lay">' + refHTML(st.g) + '<div class="padw">' + padHTML() + '<div class="tools" id="tools"></div><div class="praise" id="praise"></div></div></div></div>';
  bindTop(); show('scrL');
  padInit(st.t === 'watch' ? 'watch' : st.t, st.g, nextStep); renderStepHead();
  if(st.t === 'watch'){ say(t('insWatch', st.g), [['wr_watch'], [ltKey(st.g)]]); setTimeout(() => { if(P && P.mode === 'watch') animate(st.g, nextStepSoon); }, 500); }
  if(st.t === 'trace') say(t('insTrace', st.g), [['wr_trace']]);
  if(st.t === 'write' && L.kind === 'letter') say(t('insWrite', st.g), [['wr_self']]);
  if(st.t === 'write' && L.kind === 'word' && st.k === 0) say(L.word, [[wKey(L.w)]]);
}
function bindTop(){
  $('bBack').onclick = () => { stopAnim(); stopAudio(); renderHome(); };
  $('bSay').onclick = () => { const st = L.steps[L.si]; if(L.kind === 'word') readWord(); else sayLetter(L.id); };
}
function nextStepSoon(){ setTimeout(() => { if(L && L.steps[L.si] && L.steps[L.si].t === 'watch') nextStep(); }, 700); }
function nextStep(){ if(!L) return; L.si++; if(L.si >= L.steps.length) finish(); else renderStep(); }
// чтение по слогам: подсветка по очереди + голос (запись слова или голос устройства по слогам)
function readWord(){
  const box = $('rw'); if(!box) return; const sp = [...box.children], syl = L.w.split('-');
  const hasClip = !!VM[wKey(L.w)];
  if(hasClip) say(L.word, [[wKey(L.w)]]);
  let i = 0;
  const tick = () => {
    if(!$('rw')) return;
    sp.forEach((s, k) => s.classList.toggle('hi', k === i));
    if(i < sp.length){ if(!hasClip && VOICE && D.opts.voice){ try{ speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(syl[i]); u.voice = VOICE; u.lang = VOICE.lang; u.rate = .7; speechSynthesis.speak(u); }catch(e){} } i++; setTimeout(tick, 850); }
    else { sp.forEach(s => s.classList.add('hi')); if(!hasClip) setTimeout(() => say(L.word.toLowerCase(), null), 150); }
  };
  tick();
}

/* ---- «Угадай букву»: голос + картинка, слово с пропуском ---- */
function startQuiz(){
  const learned = ABC[LANG].filter(c => D.done['L' + c]);
  const base = learned.length >= 4 ? learned : ABC[LANG];
  const qs = R.shuffle(base).slice(0, 10);
  while(qs.length < 10) qs.push(R.pick(ABC[LANG]));
  L = {kind: 'quiz', id: 'quiz', qs, qi: 0, bad: 0, good: 0, first: 0, t0: Date.now(), steps: []};
  quizQ();
}
function quizQ(){
  L.qbad = false;
  const U = L.qs[L.qi], w = LWORD[LANG][U] || ['', '❓'], word = w[0], i = Math.max(0, word.toLowerCase().indexOf(U.toLowerCase()));
  const shown = (i === 0 ? '_' + word.slice(1) : word.slice(0, i) + '_' + word.slice(i + 1));
  const opts = R.shuffle([U].concat(R.shuffle(ABC[LANG].filter(c => c !== U)).slice(0, 3)));
  const disp = c => D.opts.case === 'low' ? c.toLowerCase() : c;
  $('scrL').innerHTML = '<div class="card"><div class="top"><button class="back" id="bBack" style="margin:0">' + t('back') + '</button><div class="dots">' + L.qs.map((x, k) => '<i class="' + (k < L.qi ? 'ok' : k === L.qi ? 'cur' : '') + '"></i>').join('') + '</div><button class="say" id="bSay">🔊</button></div>' +
    '<div class="ins">' + esc(t('qQ')) + '</div><div class="qpic">' + w[1] + '</div><div class="qw">' + esc(i === 0 ? shown.charAt(0).toUpperCase() + shown.slice(1) : shown) + '</div>' +
    '<div class="opts">' + opts.map(c => '<button class="ob" data-q="' + esc(c) + '">' + esc(disp(c)) + '</button>').join('') + '</div><div class="praise" id="praise"></div></div>';
  $('bBack').onclick = () => { stopAudio(); renderHome(); };
  $('bSay').onclick = () => sayLetter(U);
  document.querySelectorAll('[data-q]').forEach(b => b.onclick = () => {
    if(L.lock) return;
    if(b.dataset.q === U){ L.lock = true; b.classList.add('okb'); beep('ok'); L.good++; praise(sayOk(), false);
      const qw = document.querySelector('.qw'), full = word.charAt(0).toUpperCase() + word.slice(1); if(qw) qw.innerHTML = esc(full.slice(0, i)) + '<u>' + esc(full.charAt(i)) + '</u>' + esc(full.slice(i + 1));
      if(!L.qbad) L.first++;
      setTimeout(() => { L.lock = false; L.qi++; if(L.qi >= L.qs.length) finish(); else quizQ(); }, 1300); }
    else { b.classList.add('badb'); beep('bad'); L.bad++; L.qbad = true; praise(t('bad'), true); setTimeout(() => b.classList.remove('badb'), 500); }
  });
  show('scrL'); setTimeout(() => sayLetter(U), 300);
}

/* ---- итог и история (опыт XP начисляет главная страница по полю pts) ---- */
function finish(){
  stopAnim(); P = null;
  const stars = L.bad === 0 ? 3 : L.bad <= 2 ? 2 : L.bad <= 4 ? 1 : 0;
  const key = L.kind === 'letter' ? 'L' + L.id : L.kind === 'word' ? 'W' + L.id : 'quiz';
  let label;
  if(L.kind === 'quiz'){ D.done.quiz = Math.max(D.done.quiz || 0, L.first); label = t('lblQ', L.first, 10); }
  else { D.done[key] = Math.max(D.done[key] || 0, stars); label = L.kind === 'letter' ? t('lblL', L.id, stars ? '★'.repeat(stars) : '—') : t('lblW', L.word, stars ? '★'.repeat(stars) : '—'); }
  D.history.unshift({date: Date.now(), ex: L.kind, id: L.kind === 'word' ? L.word : L.id, stars, score: Math.max(0, 100 - L.bad * 10), bad: L.bad, pts: 5 + 5 * stars, sec: Math.round((Date.now() - L.t0) / 1000), label});
  D.history = D.history.slice(0, 150); saveD();
  beep('win'); if(stars >= 2) confetti();
  let nxt = null;
  if(L.kind === 'letter'){ const A = ABC[LANG], i = A.indexOf(L.id); if(i >= 0 && i < A.length - 1) nxt = () => startLetter(A[i + 1]); }
  else if(L.kind === 'word'){ if(L.id < WORDS[LANG].length - 1) nxt = () => startWord(L.id + 1); }
  const again = L.kind === 'letter' ? () => startLetter(L.id) : L.kind === 'word' ? () => startWord(L.id) : startQuiz;
  $('scrRes').innerHTML = '<div class="card res"><div class="big">' + (stars >= 2 ? '🏆' : '✍️') + '</div><h2 style="margin:6px 0">' + esc(t('done')) + '</h2>' +
    '<div class="stars">' + starsHTML(stars) + '</div><p style="color:var(--muted);font-size:17px">' + esc(L.kind === 'quiz' ? label : t('doneSub', L.bad)) + '</p>' +
    '<div class="row"><button class="btn2" id="rAgain">' + esc(t('again')) + '</button>' + (nxt ? '<button class="btn" id="rNext">' + esc(t('next')) + ' →</button>' : '') +
    '<button class="btn2" id="rList">' + esc(t('toList')) + '</button></div></div>';
  show('scrRes'); say(t('done'), [['done']]);
  $('rAgain').onclick = again; if(nxt) $('rNext').onclick = nxt; $('rList').onclick = renderHome;
}
function confetti(){
  const box = document.createElement('div'); box.className = 'conf';
  const cols = ['#ffb84d','#3ccf8e','#5ea8ff','#ff6b8a','#b48cff','#ffe066'];
  for(let i = 0; i < 60; i++){ const p = document.createElement('i'); p.style.cssText = 'left:' + (Math.random() * 100) + '%;background:' + cols[i % 6] + ';animation-delay:' + (Math.random() * .5).toFixed(2) + 's'; box.appendChild(p); }
  document.body.appendChild(box); setTimeout(() => box.remove(), 3400);
}

/* ---- главный экран ---- */
function renderHome(){
  stopAnim(); stopAudio(); P = null; L = null; loadVM();
  $('ttl').textContent = t('title'); renderProfiles(); renderVoiceBtn();
  const cs = D.opts.case, lt = ch => cs === 'up' ? ch : cs === 'low' ? ch.toLowerCase() : ch + ch.toLowerCase();
  const st = n => '<span class="st">' + (n ? '★'.repeat(n) + '<i>' + '★'.repeat(3 - n) + '</i>' : '&nbsp;') + '</span>';
  let h = '<h1>' + esc(t('hTitle')) + '</h1><p class="sub">' + esc(t('hSub')) + '</p>' +
    '<div><span class="segl">' + esc(t('caseL')) + '</span><span class="seg">' + [['both', 'Аа', t('caseBoth')], ['up', 'А', t('caseUp')], ['low', 'а', t('caseLow')]].map(([v, n, ti]) => '<button data-case="' + v + '" title="' + esc(ti) + '" class="' + (cs === v ? 'on' : '') + '">' + n + '</button>').join('') + '</span></div>';
  h += '<h2 class="sec">' + esc(t('secAbc')) + '</h2><div class="abc">' + ABC[LANG].map(ch => '<button class="lt" data-l="' + ch + '"><b>' + esc(lt(ch)) + '</b><small>' + ((LWORD[LANG][ch] || [])[1] || '') + '</small>' + st(D.done['L' + ch] || 0) + '</button>').join('') + '</div>';
  h += '<h2 class="sec">' + esc(t('secWords')) + '</h2><div class="wl">' + WORDS[LANG].map(([w, e], i) => '<button class="wt" data-w="' + i + '"><span>' + e + '</span><div><b>' + esc(inCase(w.replace(/-/g, ''))) + '</b>' + st(D.done['W' + i] || 0) + '</div></button>').join('') + '</div>';
  h += '<h2 class="sec">' + esc(t('secGames')) + '</h2><div class="games"><button class="gt" id="gQuiz"><span>🔊</span><div><b>' + esc(t('gQuiz')) + '</b><small>' + esc(D.done.quiz ? t('best', D.done.quiz + '/10') : t('gQuizD')) + '</small></div></button></div>';
  h += '<p class="note">' + esc(t('parent')) + '</p>';
  $('scrHome').innerHTML = h;
  document.querySelectorAll('[data-l]').forEach(b => b.onclick = () => startLetter(b.dataset.l));
  document.querySelectorAll('[data-w]').forEach(b => b.onclick = () => startWord(+b.dataset.w));
  $('gQuiz').onclick = startQuiz;
  document.querySelectorAll('[data-case]').forEach(b => b.onclick = () => { D.opts.case = b.dataset.case; saveD(); renderHome(); });
  show('scrHome');
}
window.loadData = loadData; window.renderHome = renderHome;

renderHome();

</script>
</body>
</html>
