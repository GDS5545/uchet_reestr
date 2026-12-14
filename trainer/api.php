<?php
/*
 * Серверная часть тренажёров: аккаунты, тарифы и сроки доступа, ученики, классы,
 * история результатов, уведомления администратору (Telegram, почта), админ-панель.
 * Один файл, PHP 7.4+ с PDO (SQLite или MySQL).
 * Запросы — POST с JSON в теле: api.php?a=<действие>
 * Страница активации по ссылке из уведомления — GET/POST api.php?a=approve
 */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');

$CFG = require __DIR__ . '/config.php';
date_default_timezone_set($CFG['timezone'] ?? 'Asia/Almaty');
const DAY = 86400000;

$action = (string)($_GET['a'] ?? '');
$isPage = in_array($action, ['approve', 'doc', 'page_view'], true);
if (!$isPage) {
  header('Content-Type: application/json; charset=utf-8');
  header('Access-Control-Allow-Origin: ' . ($CFG['cors_origin'] ?? '*'));
  header('Access-Control-Allow-Methods: POST, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type');
  header('Cache-Control: no-store');
  if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
}

$AFTER = null;   // задача после ответа (рассылка отчётов), если сервер умеет отдавать ответ раньше
function out(array $a): void {
  global $AFTER;
  echo json_encode(['ok' => true] + $a, JSON_UNESCAPED_UNICODE);
  if ($AFTER && function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); try { ($AFTER)(); } catch (Throwable $e) { error_log('trainer after: ' . $e->getMessage()); } }
  exit;
}
function fail(string $code, int $http = 400, array $extra = []): void { http_response_code($http); echo json_encode(['ok' => false, 'error' => $code] + $extra, JSON_UNESCAPED_UNICODE); exit; }
set_exception_handler(function ($e) use ($isPage) {
  error_log('trainer api: ' . $e->getMessage());
  if ($e instanceof PDOException && !$isPage && stripos($e->getMessage(), 'driver') !== false) fail('db_driver', 500);
  if ($e instanceof PDOException && !$isPage && (stripos($e->getMessage(), 'unable to open') !== false || stripos($e->getMessage(), 'readonly') !== false)) fail('db_write', 500);
  if ($isPage) { http_response_code(500); echo 'Ошибка сервера'; exit; }
  fail('server_error', 500);
});

$in = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($in)) $in = [];
if ($action === '') $action = (string)($in['a'] ?? '');

/* ================= база ================= */
$isMy = ($CFG['db'] ?? 'sqlite') === 'mysql';
// где лежит база SQLite: 'auto' — папка trainer-data рядом с папкой сайта (её не видно из интернета),
// а если туда писать нельзя — файл со случайным именем в data/ (nginx не читает .htaccess)
function sqlitePath(): string {
  global $CFG;
  $p = (string)($CFG['sqlite_path'] ?? 'auto');
  if ($p !== 'auto') return $p;
  $outside = dirname(__DIR__) . '/trainer-data';
  if (is_dir($outside) && is_writable($outside)) return $outside . '/trainer.sqlite';
  if (!is_dir($outside) && @is_writable(dirname(__DIR__)) && @mkdir($outside, 0750)) return $outside . '/trainer.sqlite';
  return __DIR__ . '/data/' . ($CFG['db_secret_name'] ?? 'db') . '.sqlite';
}
// самопроверка сервера (без подключения к базе)
if ($action === 'diag') {
  $path = sqlitePath();
  echo json_encode(['ok' => true, 'php' => PHP_VERSION, 'php_ok' => version_compare(PHP_VERSION, '7.4', '>='),
    'pdo_drivers' => class_exists('PDO') ? PDO::getAvailableDrivers() : [], 'db' => $CFG['db'] ?? 'sqlite',
    'db_outside_site' => strpos($path, __DIR__) !== 0, 'db_dir_writable' => is_writable(dirname($path)) || (!is_dir(dirname($path)) && is_writable(dirname(dirname($path)))),
    'db_exists' => is_file($path), 'apps_ok' => is_file(__DIR__ . '/data/apps/math_ru.php'), 'curl' => function_exists('curl_init'),
    'openssl' => extension_loaded('openssl'), 'mbstring' => function_exists('mb_substr')], JSON_UNESCAPED_UNICODE);
  exit;
}
$P = $isMy ? ($CFG['mysql']['prefix'] ?? 'trn_') : '';
if ($isMy) {
  $m = $CFG['mysql'];
  $db = new PDO("mysql:host={$m['host']};dbname={$m['name']};charset=utf8mb4", $m['user'], $m['pass']);
} else {
  $path = sqlitePath();
  if (!is_dir(dirname($path))) mkdir(dirname($path), 0750, true);
  $db = new PDO('sqlite:' . $path);
  $db->exec('PRAGMA journal_mode=WAL;');
}
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$AI = $isMy ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
$TXT = $isMy ? 'MEDIUMTEXT' : 'TEXT';
$STR = $isMy ? 'VARCHAR(190)' : 'TEXT';
$tail = $isMy ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
foreach ([
  "CREATE TABLE IF NOT EXISTS {$P}users (id $AI, login $STR NOT NULL UNIQUE, pass $STR NOT NULL, role $STR NOT NULL, name $STR NOT NULL, created BIGINT NOT NULL)$tail",
  "CREATE TABLE IF NOT EXISTS {$P}students (id $AI, owner_id INT NOT NULL, grp $STR NOT NULL DEFAULT '', name $STR NOT NULL, user_id INT NULL, created BIGINT NOT NULL)$tail",
  "CREATE TABLE IF NOT EXISTS {$P}tokens (token VARCHAR(64) PRIMARY KEY, user_id INT NOT NULL, created BIGINT NOT NULL, used BIGINT NOT NULL)$tail",
  "CREATE TABLE IF NOT EXISTS {$P}results (id $AI, student_id INT NOT NULL, app VARCHAR(10) NOT NULL, uid VARCHAR(40) NOT NULL, data $TXT NOT NULL, created BIGINT NOT NULL, UNIQUE (student_id, app, uid))$tail",
  "CREATE TABLE IF NOT EXISTS {$P}states (student_id INT NOT NULL, app VARCHAR(10) NOT NULL, data $TXT NOT NULL, updated BIGINT NOT NULL, PRIMARY KEY (student_id, app))$tail",
  "CREATE TABLE IF NOT EXISTS {$P}fails (ip VARCHAR(64) NOT NULL, ts BIGINT NOT NULL)$tail",
  "CREATE TABLE IF NOT EXISTS {$P}plans (id $AI, name $STR NOT NULL, days INT NOT NULL, price $STR NOT NULL DEFAULT '', roles $STR NOT NULL DEFAULT 'parent,teacher,student', auto INT NOT NULL DEFAULT 0, active INT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0)$tail",
  "CREATE TABLE IF NOT EXISTS {$P}settings (k VARCHAR(64) PRIMARY KEY, v $TXT NOT NULL)$tail",
] as $sql) $db->exec($sql);

function q(string $sql, array $args = []): PDOStatement { global $db; $s = $db->prepare($sql); $s->execute($args); return $s; }
// новые колонки пользователей: статус, срок доступа, тариф, заявка, контакт
function ensureColumn(string $table, string $col, string $def): void {
  global $db, $isMy, $P;
  $cols = $isMy ? array_column(q("SHOW COLUMNS FROM {$P}$table")->fetchAll(), 'Field')
                : array_column(q("PRAGMA table_info({$P}$table)")->fetchAll(), 'name');
  if (in_array($col, $cols, true)) return;
  try { $db->exec("ALTER TABLE {$P}$table ADD COLUMN $col $def"); }
  catch (Throwable $e) {   // параллельные запросы сразу после обновления: колонку мог добавить соседний запрос
    $cols = $isMy ? array_column(q("SHOW COLUMNS FROM {$P}$table")->fetchAll(), 'Field') : array_column(q("PRAGMA table_info({$P}$table)")->fetchAll(), 'name');
    if (!in_array($col, $cols, true)) throw $e;
  }
}
ensureColumn('users', 'status', "VARCHAR(16) NOT NULL DEFAULT 'pending'");
ensureColumn('users', 'until', 'BIGINT NULL');
ensureColumn('users', 'plan_id', 'INT NULL');
ensureColumn('users', 'req_plan_id', 'INT NULL');
ensureColumn('users', 'req_at', 'BIGINT NULL');
ensureColumn('users', 'contact', "VARCHAR(190) NOT NULL DEFAULT ''");
ensureColumn('users', 'trial_used', 'INT NOT NULL DEFAULT 0');
ensureColumn('students', 'until', 'BIGINT NULL');   // личный срок доступа ученика (не позже срока владельца)
ensureColumn('tokens', 'expires', 'BIGINT NULL');   // срок жизни входа (для ссылок «на один день»)
ensureColumn('students', 'plink', 'VARCHAR(64) NULL');   // постоянная личная ссылка ученика (работает в дни занятий класса)
$db->exec("CREATE TABLE IF NOT EXISTS {$P}class_rules (id $AI, owner_id INT NOT NULL, grp $STR NOT NULL DEFAULT '', kind VARCHAR(8) NOT NULL, val VARCHAR(40) NOT NULL DEFAULT '', until VARCHAR(10) NOT NULL DEFAULT '')$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}links (token VARCHAR(64) PRIMARY KEY, owner_id INT NOT NULL, student_id INT NOT NULL, expires BIGINT NOT NULL, created BIGINT NOT NULL)$tail");
ensureColumn('users', 'tg_chat', 'VARCHAR(64) NULL');
ensureColumn('users', 'tg_lang', "VARCHAR(4) NOT NULL DEFAULT 'ru'");
ensureColumn('users', 'tg_code', 'VARCHAR(40) NULL');
ensureColumn('users', 'report_last', 'BIGINT NULL');
ensureColumn('users', 'consent_at', 'BIGINT NULL');
ensureColumn('users', 'board_off', 'INT NOT NULL DEFAULT 0');
ensureColumn('students', 'games_open', 'INT NOT NULL DEFAULT 0');   // игры-награды открыты досрочно
ensureColumn('users', 'games_open', 'INT NOT NULL DEFAULT 0');      // админ открыл игры для учётной записи (и всех её учеников)
ensureColumn('users', 'paid_at', 'BIGINT NULL');                    // клиент отметил оплату через Kaspi
ensureColumn('users', 'pay_note', "VARCHAR(190) NOT NULL DEFAULT ''");
ensureColumn('users', 'ref_code', 'VARCHAR(16) NULL');              // «приведи друга»: свой код приглашения
ensureColumn('users', 'ref_by', 'INT NULL');                        // кто пригласил
ensureColumn('users', 'ref_paid', 'INT NOT NULL DEFAULT 0');        // бонус за приглашение уже начислен
ensureColumn('users', 'promo_code', 'VARCHAR(40) NULL');            // последний применённый промокод
ensureColumn('users', 'sub_id', 'VARCHAR(20) NULL');                // какая подписка (вариант доступа); пусто — «Полная»
ensureColumn('plans', 'sub_id', "VARCHAR(20) NOT NULL DEFAULT 'full'");
// статистика, журнал ошибок, оплаты, турниры
$db->exec("CREATE TABLE IF NOT EXISTS {$P}visits (day VARCHAR(10) NOT NULL, dev VARCHAR(32) NOT NULL, PRIMARY KEY (day, dev))$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}events (day VARCHAR(10) NOT NULL, kind VARCHAR(24) NOT NULL, n INT NOT NULL DEFAULT 0, PRIMARY KEY (day, kind))$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}pays (id $AI, user_id INT NOT NULL, plan_id INT NULL, days INT NOT NULL, at BIGINT NOT NULL)$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}errlog (id $AI, at BIGINT NOT NULL, first_at BIGINT NOT NULL, msg VARCHAR(300) NOT NULL, src VARCHAR(190) NOT NULL DEFAULT '', line INT NOT NULL DEFAULT 0, app VARCHAR(20) NOT NULL DEFAULT '', url VARCHAR(190) NOT NULL DEFAULT '', ua VARCHAR(190) NOT NULL DEFAULT '', uid INT NULL, ip VARCHAR(64) NOT NULL DEFAULT '', n INT NOT NULL DEFAULT 1)$tail");
// конструктор заданий для «Малышей»: задания (вопросы в JSON) и загруженные картинки/озвучка
$db->exec("CREATE TABLE IF NOT EXISTS {$P}tlessons (id $AI, owner_id INT NOT NULL, lang VARCHAR(4) NOT NULL DEFAULT 'both', title $STR NOT NULL, icon VARCHAR(16) NOT NULL DEFAULT '', data $TXT NOT NULL, published INT NOT NULL DEFAULT 0, ord INT NOT NULL DEFAULT 0, created BIGINT NOT NULL, updated BIGINT NOT NULL)$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}tmedia (name VARCHAR(64) NOT NULL PRIMARY KEY, owner_id INT NOT NULL, kind VARCHAR(4) NOT NULL, size INT NOT NULL, created BIGINT NOT NULL)$tail");
// промокоды на доступ: срок (0 — бессрочно), лимит активаций (0 — без ограничения), для каких ролей, до какой даты действует
$db->exec("CREATE TABLE IF NOT EXISTS {$P}promos (id $AI, code VARCHAR(40) NOT NULL UNIQUE, days INT NOT NULL DEFAULT 0, max_uses INT NOT NULL DEFAULT 0, used INT NOT NULL DEFAULT 0, roles $STR NOT NULL DEFAULT 'parent,teacher,student', valid_to BIGINT NULL, note $STR NOT NULL DEFAULT '', active INT NOT NULL DEFAULT 1, created BIGINT NOT NULL)$tail");
ensureColumn('promos', 'sub_id', "VARCHAR(20) NOT NULL DEFAULT 'full'");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}promo_uses (promo_id INT NOT NULL, user_id INT NOT NULL, at BIGINT NOT NULL, until BIGINT NULL, PRIMARY KEY (promo_id, user_id))$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}tours (id $AI, owner_id INT NOT NULL, grp $STR NOT NULL DEFAULT '', name $STR NOT NULL, t_from BIGINT NOT NULL, t_to BIGINT NOT NULL, created BIGINT NOT NULL)$tail");
ensureColumn('users', 'remind_off', 'INT NOT NULL DEFAULT 0');    // родитель отключил вечерние напоминания
ensureColumn('users', 'remind_last', 'BIGINT NULL');
// задания от учителя/родителя: «N занятий в тренажёре до даты» — для одного ученика, класса или всех
// страницы из конструктора: data — опубликованная версия, draft — черновик (JSON с блоками)
$db->exec("CREATE TABLE IF NOT EXISTS {$P}pages (id $AI, slug VARCHAR(60) NOT NULL UNIQUE, data $TXT NULL, draft $TXT NULL, published INT NOT NULL DEFAULT 0, created BIGINT NOT NULL, updated BIGINT NOT NULL)$tail");
$db->exec("CREATE TABLE IF NOT EXISTS {$P}tasks (id $AI, owner_id INT NOT NULL, grp $STR NOT NULL DEFAULT '', student_id INT NULL, app VARCHAR(10) NOT NULL, cnt INT NOT NULL, due BIGINT NOT NULL, note $STR NOT NULL DEFAULT '', created BIGINT NOT NULL)$tail");

function now(): int { return (int)round(microtime(true) * 1000); }
function str($v, int $max = 100): string { return mb_substr(trim((string)$v), 0, $max); }
function setting(string $k, $def = '') { global $P; $r = q("SELECT v FROM {$P}settings WHERE k = ?", [$k])->fetch(); return $r ? $r['v'] : $def; }
function setSetting(string $k, string $v): void {
  global $P, $isMy;
  q($isMy ? "INSERT INTO {$P}settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)"
          : "INSERT INTO {$P}settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v", [$k, $v]);
}
function secret(): string { $s = setting('secret'); if ($s === '') { $s = bin2hex(random_bytes(32)); setSetting('secret', $s); } return $s; }

// тарифы по умолчанию — при первом запуске
if (!q("SELECT COUNT(*) c FROM {$P}plans")->fetch()['c']) {
  foreach ([['Пробный — 7 дней', 7, 'бесплатно', 1, 0], ['1 месяц', 30, '', 0, 1], ['3 месяца', 90, '', 0, 2], ['1 год', 365, '', 0, 3]] as $p)
    q("INSERT INTO {$P}plans (name, days, price, roles, auto, active, sort) VALUES (?,?,?,?,?,1,?)", [$p[0], $p[1], $p[2], 'parent,teacher,student', $p[3], $p[4]]);
}

/* ================= пользователи и доступ ================= */
function ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '?'), 0, 64); }
function throttle(): void {
  global $P;
  q("DELETE FROM {$P}fails WHERE ts < ?", [now() - 15 * 60 * 1000]);
  if ((int)q("SELECT COUNT(*) c FROM {$P}fails WHERE ip = ?", [ip()])->fetch()['c'] >= 10) fail('too_many_attempts', 429);
}
function newToken(int $uid): string {
  global $P;
  $t = bin2hex(random_bytes(32));
  q("INSERT INTO {$P}tokens (token, user_id, created, used) VALUES (?,?,?,?)", [$t, $uid, now(), now()]);
  return $t;
}
function userRow(int $id): ?array { global $P; $u = q("SELECT * FROM {$P}users WHERE id = ?", [$id])->fetch(); return $u ?: null; }
function me(bool $required = true): ?array {
  global $in, $P;
  $t = (string)($in['token'] ?? '');
  if (!preg_match('/^[a-f0-9]{64}$/', $t)) { if ($required) fail('auth', 401); return null; }
  $u = q("SELECT u.*, t.expires AS tok_expires FROM {$P}tokens t JOIN {$P}users u ON u.id = t.user_id WHERE t.token = ?", [$t])->fetch();
  if ($u && $u['tok_expires'] !== null && (int)$u['tok_expires'] <= now()) { q("DELETE FROM {$P}tokens WHERE token = ?", [$t]); $u = false; }
  if (!$u) { if ($required) fail('auth', 401); return null; }
  unset($u['tok_expires']);
  q("UPDATE {$P}tokens SET used = ? WHERE token = ?", [now(), $t]);
  $u['id'] = (int)$u['id'];
  return $u;
}
function pubUser(array $u): array { return ['id' => (int)$u['id'], 'login' => $u['login'], 'role' => $u['role'], 'name' => $u['name'], 'contact' => $u['contact'] ?? '', 'tg' => !empty($u['tg_chat']),
  'remind' => empty($u['remind_off']), 'board_off' => !empty($u['board_off']), 'games_open' => !empty($u['games_open'])]; }
function isAdult(array $u): bool { return in_array($u['role'], ['parent', 'teacher', 'admin'], true); }
// чей срок доступа действует: ученик с логином от родителя/учителя пользуется их доступом
function accountFor(array $u): array {
  global $P;
  if ($u['role'] === 'student') {
    $s = q("SELECT owner_id FROM {$P}students WHERE user_id = ?", [$u['id']])->fetch();
    if ($s && (int)$s['owner_id'] !== (int)$u['id']) { $o = userRow((int)$s['owner_id']); if ($o) return $o; }
  }
  return $u;
}
function access(array $u): array {
  global $P;
  $acc = accountFor($u);
  $own = (int)$acc['id'] === (int)$u['id'];
  if ($acc['role'] === 'admin') return ['active' => true, 'status' => 'active', 'until' => null, 'own' => true, 'sub' => 'full'];
  $until = $acc['until'] !== null ? (int)$acc['until'] : null;
  if (!$own && $u['role'] === 'student') {   // личный срок ученика ограничивает срок учителя
    $su = q("SELECT until FROM {$P}students WHERE user_id = ? LIMIT 1", [$u['id']])->fetch();
    if ($su && $su['until'] !== null && ($until === null || (int)$su['until'] < $until)) $until = (int)$su['until'];
  }
  $active = $acc['status'] === 'active' && ($until === null || $until > now());
  $status = $acc['status'] === 'active' && !$active ? 'expired' : $acc['status'];
  $plan = $acc['plan_id'] ? q("SELECT name FROM {$P}plans WHERE id = ?", [$acc['plan_id']])->fetch() : null;
  $req = $acc['req_plan_id'] ? q("SELECT id, name, price FROM {$P}plans WHERE id = ?", [$acc['req_plan_id']])->fetch() : null;
  return ['active' => $active, 'status' => $status, 'until' => $until, 'own' => $own, 'plan' => $plan ? $plan['name'] : null, 'sub' => subOk($acc['sub_id'] ?? 'full'),
          'request' => $req ? ['id' => (int)$req['id'], 'name' => $req['name'], 'price' => $req['price'], 'paid' => $acc['paid_at'] ? (int)$acc['paid_at'] : null, 'note' => $acc['pay_note'] ?? ''] : null,
          'owner_name' => $own ? null : $acc['name']];
}
function endOfDay(string $date): ?int {   // 'YYYY-MM-DD' -> конец этого дня (мс), пусто -> null
  if ($date === '') return null;
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('bad_date');
  $t = strtotime($date . ' 23:59:59'); if ($t === false) fail('bad_date');
  return $t * 1000;
}
// у ученика должна быть учётная запись; если её нет — создаём с недоступным (случайным) паролем
function ensureStudentUser(array $s): int {
  global $P, $db;
  if ($s['user_id']) return (int)$s['user_id'];
  do { $login = 'u' . random_int(10000, 99999); } while (q("SELECT id FROM {$P}users WHERE login = ?", [$login])->fetch());
  q("INSERT INTO {$P}users (login, pass, role, name, created, status) VALUES (?,?,?,?,?,?)", [$login, password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT), 'student', $s['name'], now(), 'active']);
  $id = (int)$db->lastInsertId();
  q("UPDATE {$P}students SET user_id = ? WHERE id = ?", [$id, $s['id']]);
  return $id;
}
function requireAccess(array $u): void { if (!access($u)['active']) fail('no_access', 403); }
function student(array $u, $sid): array {
  global $P;
  $s = q("SELECT * FROM {$P}students WHERE id = ?", [(int)$sid])->fetch();
  if (!$s || ((int)$s['owner_id'] !== $u['id'] && (int)$s['user_id'] !== $u['id'])) fail('not_found', 404);
  return $s;
}
function myStudents(array $u): array {
  global $P;
  $rows = q("SELECT s.id, s.name, s.grp, s.owner_id, s.user_id, s.until, s.games_open, u.login, u.games_open u_open, o.games_open o_open FROM {$P}students s LEFT JOIN {$P}users u ON u.id = s.user_id LEFT JOIN {$P}users o ON o.id = s.owner_id
             WHERE s.owner_id = ? OR s.user_id = ? ORDER BY s.grp, s.name", [$u['id'], $u['id']])->fetchAll();
  return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'grp' => $r['grp'],
    'until' => $r['until'] !== null ? (int)$r['until'] : null, 'login' => ((int)$r['user_id'] === $u['id']) ? null : $r['login'], 'self' => (int)$r['user_id'] === $u['id'], 'games_open' => (int)$r['games_open'] === 1 || (int)$r['u_open'] === 1 || (int)$r['o_open'] === 1, 'games_by' => (int)$r['u_open'] === 1 || (int)$r['o_open'] === 1 ? 'admin' : ((int)$r['games_open'] === 1 ? 'owner' : null), 'own' => (int)$r['owner_id'] === $u['id']], $rows);
}
function session(array $u, ?string $token = null): array {
  $r = ['user' => pubUser($u), 'students' => myStudents($u), 'access' => access($u), 'ref' => refInfo($u)];
  if ($token) $r['token'] = $token;
  return $r;
}
function validLogin(string $l): bool { return (bool)preg_match('/^[a-z0-9._-]{3,32}$/', $l); }
function kidPassword(): string {
  $c = 'bcdfghkmnprstvz'; $v = 'aeiou';
  return $c[random_int(0, 14)] . $v[random_int(0, 4)] . $c[random_int(0, 14)] . $v[random_int(0, 4)] . random_int(10, 99);
}
function plansFor(?string $role, ?array $u = null, bool $all = false): array {
  global $P;
  $rows = q("SELECT * FROM {$P}plans " . ($all ? '' : 'WHERE active = 1 ') . "ORDER BY sort, id")->fetchAll();
  $out = [];
  foreach ($rows as $p) {
    $roles = array_filter(explode(',', $p['roles']));
    if ($role && !in_array($role, $roles, true)) continue;
    if (!$all && $u && (int)$p['auto'] && (int)$u['trial_used']) continue; // пробный — один раз
    $out[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'days' => (int)$p['days'], 'price' => $p['price'], 'sub' => subOk($p['sub_id'] ?? 'full'),
              'roles' => array_values($roles), 'auto' => (bool)(int)$p['auto'], 'active' => (bool)(int)$p['active'], 'sort' => (int)$p['sort']];
  }
  return $out;
}
function planById($id): ?array { global $P; $p = q("SELECT * FROM {$P}plans WHERE id = ?", [(int)$id])->fetch(); return $p ?: null; }
// активировать или продлить: срок прибавляется к остатку, если доступ ещё действует
function activate(int $uid, int $days, ?int $planId, ?string $subId = null): int {
  global $P;
  $u = userRow($uid);
  $pl0 = $planId ? planById($planId) : null;
  $cur = subOk($u['sub_id'] ?? 'full'); $sub = $subId !== null ? subOk($subId) : ($pl0 ? subOk($pl0['sub_id'] ?? 'full') : $cur);
  $live = $u['status'] === 'active' && $u['until'] !== null && (int)$u['until'] > now();
  $base = ($live && $sub === $cur) ? (int)$u['until'] : now();   // та же подписка — дни прибавляются; другая — с сегодняшнего дня
  $until = $days > 0 ? $base + $days * DAY : null;
  q("UPDATE {$P}users SET status = 'active', until = ?, plan_id = ?, sub_id = ?, req_plan_id = NULL, req_at = NULL, paid_at = NULL, pay_note = '' WHERE id = ?", [$until, $planId, $sub, $uid]);
  $pl = $planId ? planById($planId) : null;
  if ($pl && !(int)$pl['auto']) { onPaid($uid, $pl, $days); $until = userRow($uid)['until']; $until = $until !== null ? (int)$until : null; }
  return $until ?? 0;
}
function roleRu(string $r): string { return ['parent' => 'Родитель', 'teacher' => 'Учитель', 'student' => 'Ученик', 'admin' => 'Админ'][$r] ?? $r; }
function fmtDate(?int $ms): string { return $ms ? date('d.m.Y', (int)($ms / 1000)) : 'бессрочно'; }

/* ================= уведомления ================= */
function baseUrl(): string {
  global $CFG;
  if (!empty($CFG['site_url'])) return rtrim($CFG['site_url'], '/') . '/';
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
  $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
  return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/';
}
function approveLink(int $uid): string {
  $exp = now() + 14 * DAY;
  $sig = hash_hmac('sha256', "$uid|$exp", secret());
  return baseUrl() . "api.php?a=approve&u=$uid&e=$exp&s=$sig";
}
function httpPost(string $url, array $fields): string {
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12]);
    $r = curl_exec($c); $err = curl_error($c); curl_close($c);
    if ($r === false) throw new Exception('http: ' . $err);
    return (string)$r;
  }
  $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => http_build_query($fields), 'timeout' => 12, 'ignore_errors' => true]]);
  $r = @file_get_contents($url, false, $ctx);
  if ($r === false) throw new Exception('http: нет связи с ' . parse_url($url, PHP_URL_HOST));
  return $r;
}
function tgCall(string $method, array $fields): array {
  $token = setting('tg_token');
  if ($token === '') throw new Exception('Не указан токен бота');
  global $CFG;
  $base = rtrim($CFG['tg_api'] ?? 'https://api.telegram.org', '/');
  $r = json_decode(httpPost("$base/bot$token/$method", $fields), true);
  if (!is_array($r) || empty($r['ok'])) throw new Exception('Telegram: ' . ($r['description'] ?? 'нет ответа'));
  return $r;
}
function tgSend(string $text, ?string $btnText = null, ?string $btnUrl = null): void {
  foreach (array_filter(array_map('trim', explode(',', setting('tg_chats')))) as $chat) {
    $f = ['chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true'];
    if ($btnUrl) $f['reply_markup'] = json_encode(['inline_keyboard' => [[['text' => $btnText, 'url' => $btnUrl]]]]);
    tgCall('sendMessage', $f);
  }
}
function mailEnc(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }
function sendMail(string $to, string $subject, string $body): void {
  $host = setting('smtp_host'); $from = setting('smtp_from') ?: setting('smtp_user');
  $fromName = setting('smtp_name') ?: 'Тренажёры';
  if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) throw new Exception('Неверный адрес почты');
  $msgId = '<' . bin2hex(random_bytes(8)) . '@' . preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . '>';
  $headers = "From: " . mailEnc($fromName) . " <$from>\r\nTo: <$to>\r\nSubject: " . mailEnc($subject) . "\r\nDate: " . date('r') .
             "\r\nMessage-ID: $msgId\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
  $data = chunk_split(base64_encode($body));
  if ($host === '') {
    if (!$from) throw new Exception('Не указан адрес отправителя');
    if (!mail($to, mailEnc($subject), $data, "From: " . mailEnc($fromName) . " <$from>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64"))
      throw new Exception('Функция mail() на хостинге не сработала — укажите SMTP');
    return;
  }
  $port = (int)(setting('smtp_port') ?: 465); $sec = setting('smtp_secure') ?: 'ssl';
  $fp = @stream_socket_client(($sec === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $errno, $errstr, 15);
  if (!$fp) throw new Exception("SMTP: нет соединения с $host:$port ($errstr)");
  stream_set_timeout($fp, 15);
  $read = function () use ($fp) { $d = ''; while (($l = fgets($fp, 515)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $d; };
  $cmd = function (?string $c, string $ok) use ($fp, $read) {
    if ($c !== null) fwrite($fp, $c . "\r\n");
    $r = $read();
    if (strpos($ok, substr($r, 0, 1)) === false) throw new Exception('SMTP: ' . trim($r));
    return $r;
  };
  $cmd(null, '2');
  $ehlo = 'EHLO ' . preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
  $cmd($ehlo, '2');
  if ($sec === 'tls') { $cmd('STARTTLS', '2'); stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT); $cmd($ehlo, '2'); }
  if (setting('smtp_user') !== '') { $cmd('AUTH LOGIN', '3'); $cmd(base64_encode(setting('smtp_user')), '3'); $cmd(base64_encode(setting('smtp_pass')), '2'); }
  $cmd("MAIL FROM:<$from>", '2'); $cmd("RCPT TO:<$to>", '2'); $cmd('DATA', '3');
  fwrite($fp, $headers . "\r\n" . $data . "\r\n.\r\n"); $cmd(null, '2');
  fwrite($fp, "QUIT\r\n"); fclose($fp);
}
// уведомить администратора; ошибки не мешают регистрации, но записываются
function notifyAdmin(string $title, array $u, ?array $plan): array {
  $lines = [$title, 'Имя: ' . $u['name'], 'Роль: ' . roleRu($u['role']), 'Логин: ' . $u['login'],
            'Контакт: ' . ($u['contact'] ?: '—'), 'Тариф: ' . ($plan ? $plan['name'] . ($plan['price'] !== '' ? ' (' . $plan['price'] . ')' : '') . (count(subsCfg()) > 1 ? ' · ' . subName($plan['sub_id'] ?? 'full') : '') : '—')];
  $link = approveLink((int)$u['id']);
  $errors = [];
  if (setting('tg_token') !== '' && setting('tg_chats') !== '') {
    try { tgSend(implode("\n", array_map('htmlspecialchars', $lines)), '✅ Активировать: подписка и срок', $link); }
    catch (Throwable $e) { $errors[] = $e->getMessage(); }
  }
  if (setting('admin_email') !== '') {
    try { sendMail(setting('admin_email'), $title . ': ' . $u['name'], implode("\n", $lines) . "\n\nАктивировать: $link\n"); }
    catch (Throwable $e) { $errors[] = $e->getMessage(); }
  }
  if ($errors) setSetting('notify_error', date('d.m.Y H:i') . ' — ' . implode('; ', $errors));
  return $errors;
}
function notifyUser(array $u, string $subject, string $text): void {
  if (!filter_var($u['contact'] ?? '', FILTER_VALIDATE_EMAIL)) return;
  if (setting('smtp_host') === '' && setting('smtp_from') === '') return;
  try { sendMail($u['contact'], $subject, $text . "\n\n" . baseUrl() . "\n"); } catch (Throwable $e) { setSetting('notify_error', date('d.m.Y H:i') . ' — ' . $e->getMessage()); }
}
function userActivatedMail(int $uid, int $until): void {
  $u = userRow($uid);
  notifyUser($u, 'Кабинет активирован', "Здравствуйте, {$u['name']}!\n\nВаш кабинет в тренажёрах активирован " . ($until ? 'до ' . fmtDate($until) : 'бессрочно') . ".\nЛогин: {$u['login']}");
}

/* ================= еженедельные отчёты в Telegram ================= */
function botName(): string {
  $n = setting('tg_bot');
  if ($n === '' && setting('tg_token') !== '') { try { $r = tgCall('getMe', []); $n = (string)($r['result']['username'] ?? ''); setSetting('tg_bot', $n); } catch (Throwable $e) {} }
  return $n;
}
function tgTo(string $chat, string $text): void { tgCall('sendMessage', ['chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true']); }
function cronKey(): string { $k = setting('cron_key'); if ($k === '') { $k = bin2hex(random_bytes(12)); setSetting('cron_key', $k); } return $k; }
function L(string $lang, string $k, ...$a) {
  static $T = [
    'ru' => ['title' => '📊 <b>Отчёт за неделю: %s</b>', 'days' => '📅 Дней с занятиями: %d из 7 · занятий: %d',
      'math' => '± Устный счёт: %d %s, %d %s, точность %d%%', 'up' => ' (↑%d)', 'down' => ' (↓%d)',
      'fast' => '⚡ Быстрый счёт и чтение: %d %s', 'wpm' => '📖 Скорость чтения: %d сл/мин', 'wpm_best' => ' (рекорд недели)',
      'schulte' => '🔢 Таблиц Шульте: %d', 'abacus' => '🧮 Ментальная арифметика: %d %s', 'ab_lvl' => ', пройден уровень %d из 10', 'weak' => '🎯 Повторить: %s', 'none' => '😴 На этой неделе занятий не было. Даже 5 минут в день дают заметный результат.',
      'great' => '🌟 Отличная неделя!', 'until' => '⏳ Доступ до %s — продлить можно в кабинете.', 'expired' => '⌛ Срок доступа закончился — продлить можно в кабинете.',
      'linked' => "✅ Telegram подключён.\nКаждую неделю сюда будет приходить отчёт о занятиях: %s.\n\nКоманды: /report — отчёт сейчас, /stop — отключить.",
      'hello' => "Здравствуйте! Это бот тренажёров.\nЧтобы получать отчёты о занятиях ребёнка, откройте сайт → «Кабинет» → «Подключить Telegram».",
      'stopped' => 'Отчёты отключены. Подключить снова можно в кабинете на сайте.', 'notlinked' => 'Этот чат не подключён. Откройте сайт → «Кабинет» → «Подключить Telegram».',
      'badcode' => 'Ссылка устарела. Откройте кабинет на сайте и нажмите «Подключить Telegram» ещё раз.',
      'lvl' => '🏅 Уровень %d «%s» · опыт %d (+%d за неделю)', 'streak' => '🔥 Серия: %d %s подряд', 'streak_best' => ' (рекорд — %d)',
      'task' => '📋 %s: %d из %d', 'task_ok' => ' ✅', 'task_late' => ' (срок до %s)',
      'rem' => '🔥 <b>%s</b> занимается %d %s подряд, а сегодня занятия ещё не было.', 'rem_tail' => 'Хватит 10 минут, чтобы не прервать серию 💪',
      'dn' => ['день', 'дня', 'дней'], 'app_math' => 'Устный счёт', 'app_fast' => 'Быстрый счёт и чтение', 'app_abacus' => 'Ментальная арифметика', 'app_chess' => 'Шахматы', 'app_logic' => 'Судоку и кен-кен', 'app_togyz' => 'Тоғыз құмалақ', 'app_tiny' => 'Малыши 4–6', 'app_write' => 'Пишем и читаем', 'write' => '✍️ Пишем и читаем: занятий — %d, звёзд — %d', 'tiny' => '🐣 Малыши: занятий — %d, звёзд — %d', 'togyz' => '⚫ Тоғыз құмалақ: занятий — %d', 'tq_g' => ', партий с компьютером: %d (побед: %d)', 'logic' => '🧩 Логика: занятий — %d', 'lg_s' => ' (решено судоку: %d, кен-кен: %d)',
      'chess' => '♞ Шахматы: занятий — %d', 'ch_lv' => ', пройдено ступеней школы: %d из 10', 'ch_pz' => ', решено задач: %d', 'ch_g' => ', партий с компьютером: %d (побед: %d)',
      'app_any' => 'Любой тренажёр',
      'lvln' => ['Новичок', 'Ученик', 'Старатель', 'Знаток', 'Умник', 'Мастер счёта', 'Эксперт', 'Чемпион', 'Гроссмейстер', 'Легенда'],
      'tests' => ['тест', 'теста', 'тестов'], 'ex' => ['пример', 'примера', 'примеров'], 'sess' => ['занятие', 'занятия', 'занятий'], 'les' => ['урок', 'урока', 'уроков'],
      'months' => ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря']],
    'kk' => ['title' => '📊 <b>Апталық есеп: %s</b>', 'days' => '📅 Сабақ болған күндер: %d / 7 · сабақ: %d',
      'math' => '± Ауызша есеп: %d %s, %d %s, дәлдік %d%%', 'up' => ' (↑%d)', 'down' => ' (↓%d)',
      'fast' => '⚡ Жылдам есеп және оқу: %d %s', 'wpm' => '📖 Оқу жылдамдығы: %d сөз/мин', 'wpm_best' => ' (апта рекорды)',
      'schulte' => '🔢 Шульте кестелері: %d', 'abacus' => '🧮 Менталды арифметика: %d %s', 'ab_lvl' => ', %d-деңгей (10-нан) өтілді', 'weak' => '🎯 Қайталау керек: %s', 'none' => '😴 Осы аптада сабақ болмады. Күніне 5 минут та жақсы нәтиже береді.',
      'great' => '🌟 Керемет апта!', 'until' => '⏳ Қолжетімділік %s дейін — кабинетте ұзартуға болады.', 'expired' => '⌛ Қолжетімділік мерзімі аяқталды — кабинетте ұзартуға болады.',
      'linked' => "✅ Telegram қосылды.\nӘр апта сайын осында сабақтар туралы есеп келеді: %s.\n\nПәрмендер: /report — есеп қазір, /stop — өшіру.",
      'hello' => "Сәлеметсіз бе! Бұл жаттықтырғыштар боты.\nБаланың сабақтары туралы есеп алу үшін сайтта «Кабинет» → «Telegram қосу» басыңыз.",
      'stopped' => 'Есептер өшірілді. Қайта қосу — сайттағы кабинетте.', 'notlinked' => 'Бұл чат қосылмаған. Сайтта «Кабинет» → «Telegram қосу» басыңыз.',
      'badcode' => 'Сілтеме ескірген. Сайттағы кабинетте «Telegram қосу» батырмасын қайта басыңыз.',
      'lvl' => '🏅 %d-деңгей «%s» · тәжірибе %d (аптада +%d)', 'streak' => '🔥 Қатарынан: %d %s', 'streak_best' => ' (рекорд — %d)',
      'task' => '📋 %s: %d / %d', 'task_ok' => ' ✅', 'task_late' => ' (%s дейін)',
      'rem' => '🔥 <b>%s</b> қатарынан %d %s жаттығып келеді, ал бүгін әлі сабақ болған жоқ.', 'rem_tail' => 'Қатарды үзбеу үшін 10 минут жеткілікті 💪',
      'dn' => ['күн', 'күн', 'күн'], 'app_math' => 'Ауызша есеп', 'app_fast' => 'Жылдам есеп және оқу', 'app_abacus' => 'Менталды арифметика', 'app_chess' => 'Шахмат', 'app_logic' => 'Судоку және кен-кен', 'app_togyz' => 'Тоғыз құмалақ', 'app_tiny' => 'Кішкентайлар 4–6', 'app_write' => 'Жазу және оқу', 'write' => '✍️ Жазу және оқу: сабақ — %d, жұлдыз — %d', 'tiny' => '🐣 Кішкентайлар: сабақ — %d, жұлдыз — %d', 'togyz' => '⚫ Тоғыз құмалақ: сабақ саны — %d', 'tq_g' => ', компьютермен ойын: %d (жеңіс: %d)', 'logic' => '🧩 Логика: сабақ саны — %d', 'lg_s' => ' (шешілген судоку: %d, кен-кен: %d)',
      'chess' => '♞ Шахмат: сабақ саны — %d', 'ch_lv' => ', мектептің %d сатысы өтілді (10-нан)', 'ch_pz' => ', шешілген есеп: %d', 'ch_g' => ', компьютермен ойын: %d (жеңіс: %d)',
      'app_any' => 'Кез келген жаттықтырғыш',
      'lvln' => ['Жаңадан бастаушы', 'Оқушы', 'Талпынушы', 'Білгір', 'Зерек', 'Есеп шебері', 'Сарапшы', 'Чемпион', 'Гроссмейстер', 'Аңыз'],
      'tests' => ['тест', 'тест', 'тест'], 'ex' => ['мысал', 'мысал', 'мысал'], 'sess' => ['сабақ', 'сабақ', 'сабақ'], 'les' => ['сабақ', 'сабақ', 'сабақ'],
      'months' => ['қаңтар','ақпан','наурыз','сәуір','мамыр','маусым','шілде','тамыз','қыркүйек','қазан','қараша','желтоқсан']],
  ];
  $s = $T[$lang][$k] ?? $T['ru'][$k];
  return $a ? vsprintf($s, $a) : $s;
}
function plural(string $lang, string $k, int $n): string {
  $f = L($lang, $k);
  $m10 = $n % 10; $m100 = $n % 100;
  return $f[($m10 === 1 && $m100 !== 11) ? 0 : (($m10 >= 2 && $m10 <= 4 && ($m100 < 10 || $m100 >= 20)) ? 1 : 2)];
}
function factText(string $fx): string {
  $p = explode(':', $fx); if (count($p) < 3) return '';
  [$op, $k, $o] = [$p[0], (int)$p[1], (int)$p[2]];
  return ['mul' => "$o × $k", 'div' => ($k * $o) . " ÷ $k", 'add' => "$o + $k", 'sub' => "$o − $k"][$op] ?? '';
}
function weekStats(int $sid, int $from, int $to): array {
  global $P;
  $st = ['days' => [], 'n' => 0, 'math' => 0, 'ex' => 0, 'ok' => 0, 'fast' => 0, 'wpm' => 0, 'schulte' => 0, 'ab' => 0, 'ab_level' => -1, 'ch' => 0, 'ch_lv' => 0, 'ch_pz' => 0, 'ch_g' => 0, 'ch_w' => 0, 'lg' => 0, 'lg_sd' => 0, 'lg_kk' => 0, 'tq' => 0, 'tq_g' => 0, 'tq_w' => 0, 'tn' => 0, 'tn_st' => 0, 'wr' => 0, 'wr_st' => 0];
  foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 1500", [$sid])->fetchAll() as $r) {
    $d = json_decode($r['data'], true); $t = (int)($d['date'] ?? 0);
    if ($t < $from || $t >= $to) continue;
    $st['n']++; $st['days'][date('Y-m-d', intdiv($t, 1000))] = 1;
    if ($r['app'] === 'math') { $st['math']++; $st['ex'] += (int)($d['total'] ?? 0); $st['ok'] += (int)($d['correct'] ?? 0); }
    elseif ($r['app'] === 'abacus') { $st['ab']++; if ((int)($d['stars'] ?? 0) >= 1) $st['ab_level'] = max($st['ab_level'], (int)($d['level'] ?? 0)); }
    elseif ($r['app'] === 'tiny') { $st['tn']++; $st['tn_st'] += (int)($d['stars'] ?? 0); }
    elseif ($r['app'] === 'write') { $st['wr']++; $st['wr_st'] += (int)($d['stars'] ?? 0); }
    elseif ($r['app'] === 'togyz') { $st['tq']++; if (($d['ex'] ?? '') === 'game') { $st['tq_g']++; if (($d['res'] ?? '') === 'w') $st['tq_w']++; } }
    elseif ($r['app'] === 'logic') { $st['lg']++; $ex = (string)($d['ex'] ?? ''); if ($ex === 'sudoku') $st['lg_sd']++; if ($ex === 'kenken') $st['lg_kk']++; }
    elseif ($r['app'] === 'chess') {
      $st['ch']++; $st['ch_lv'] = max($st['ch_lv'], (int)($d['lvdone'] ?? 0));
      if (($d['ex'] ?? '') === 'pz') $st['ch_pz'] += (int)($d['ok'] ?? 0);
      if (($d['ex'] ?? '') === 'game') { $st['ch_g']++; if (($d['res'] ?? '') === 'w') $st['ch_w']++; }
    }
    else {
      $st['fast']++;
      $ex = (string)($d['ex'] ?? '');
      if ($ex === 'speed') {
        $w = isset($d['value']) ? (int)$d['value'] : (preg_match('/(\d+)\s*(сл\/мин|сөз\/мин)/u', (string)($d['label'] ?? ''), $m) ? (int)$m[1] : 0);
        $st['wpm'] = max($st['wpm'], $w);
      }
      if ($ex === 'schulte') $st['schulte']++;
    }
  }
  $st['days'] = count($st['days']);
  return $st;
}
function weakOf(int $sid): array {
  global $P;
  $r = q("SELECT data FROM {$P}states WHERE student_id = ? AND app = 'math'", [$sid])->fetch();
  $facts = $r ? (json_decode($r['data'], true)['facts'] ?? []) : [];
  if (!is_array($facts)) return [];
  uasort($facts, fn($a, $b) => ((int)($b['lvl'] ?? 0) <=> (int)($a['lvl'] ?? 0)) ?: ((int)($b['t'] ?? 0) <=> (int)($a['t'] ?? 0)));
  $out = [];
  foreach ($facts as $fx => $f) { if ((int)($f['lvl'] ?? 0) < 2) break; $tx = factText((string)$fx); if ($tx) $out[] = $tx; if (count($out) >= 4) break; }
  return $out;
}
/* ================= игра: опыт, уровни, серия дней, рейтинг, задания ================= */
// Правила начисления — те же, что в index.html (GAME.xpOf / GAME.add). Меняя здесь, поменяйте и там.
const LEVELS = [0, 50, 150, 300, 500, 800, 1200, 1700, 2400, 3300];
function xpOf(string $app, array $d): int {
  if ($app === 'math') { $ok = (int)($d['correct'] ?? 0); $tot = (int)($d['total'] ?? 0); return $ok + (($tot >= 5 && $ok === $tot) ? 5 : 0); }
  if ($app === 'abacus') return 5 + 5 * (int)($d['stars'] ?? 0);
  if ($app === 'logic' || $app === 'togyz' || $app === 'tiny' || $app === 'write') return max(0, min(50, (int)round((float)($d['pts'] ?? 5))));
  if ($app === 'chess') {
    $ex = (string)($d['ex'] ?? '');
    if ($ex === 'lesson') return 5 + 5 * (int)($d['stars'] ?? 0);
    if ($ex === 'pz') return 2 * (int)($d['ok'] ?? 0);
    if ($ex === 'game') { $r = (string)($d['res'] ?? ''); return $r === 'w' ? 10 + 5 * (int)($d['lvl'] ?? 1) : ($r === 'd' ? 8 : 5); }
    return 5;
  }
  return 10;
}
function xpBetween(int $sid, int $from, int $to): int {
  global $P; $x = 0;
  foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 1500", [$sid])->fetchAll() as $r) {
    $d = json_decode($r['data'], true); $t = (int)($d['date'] ?? 0); if (is_array($d) && $t >= $from && $t < $to) $x += xpOf($r['app'], $d);
  }
  return $x;
}
function levelOf(int $xp): int { $l = 0; foreach (LEVELS as $i => $v) if ($xp >= $v) $l = $i; return $l + 1; }
function weekStart(): int { return strtotime('monday this week') * 1000; }
function gameEmpty(): array { return ['xp' => 0, 'n' => 0, 'mok' => 0, 'perf' => 0, 'sch' => 0, 'rd' => 0, 'wpm' => 0, 'ab3' => 0, 'abl' => -1, 'chl' => 0, 'chw' => 0, 'chw4' => 0, 'chp' => 0, 'lgn' => 0, 'lg9' => 0, 'lgk' => 0, 'tqw' => 0, 'tqw3' => 0, 'tqtz' => 0, 'tnn' => 0, 'tn3' => 0, 'wrn' => 0, 'wr3' => 0, 'days' => [], 'last' => 0, 'wxp' => 0, 'wk' => weekStart()]; }
function gameAdd(array &$g, string $app, array $d): void {
  $t = (int)($d['date'] ?? 0); if (!$t) return;
  $x = xpOf($app, $d);
  $g['xp'] += $x; $g['n']++; $g['last'] = max($g['last'], $t);
  if ($t >= $g['wk']) $g['wxp'] += $x;
  $k = date('Y-m-d', intdiv($t, 1000)); $g['days'][$k] = ($g['days'][$k] ?? 0) | (['math' => 1, 'fast' => 2, 'abacus' => 4, 'chess' => 8, 'logic' => 16, 'togyz' => 32, 'tiny' => 64, 'write' => 128][$app] ?? 2);
  if ($app === 'math') { $ok = (int)($d['correct'] ?? 0); $tot = (int)($d['total'] ?? 0); $g['mok'] += $ok; if ($tot >= 10 && $ok === $tot) $g['perf']++; }
  elseif ($app === 'abacus') { $s = (int)($d['stars'] ?? 0); if ($s >= 3) $g['ab3']++; if ($s >= 1) $g['abl'] = max($g['abl'], (int)($d['level'] ?? 0)); }
  elseif ($app === 'tiny') { $g['tnn']++; if ((int)($d['stars'] ?? 0) >= 3) $g['tn3']++; }
  elseif ($app === 'write') { $g['wrn'] = ($g['wrn'] ?? 0) + 1; if ((int)($d['stars'] ?? 0) >= 3) $g['wr3'] = ($g['wr3'] ?? 0) + 1; }
  elseif ($app === 'togyz') {
    if (($d['ex'] ?? '') === 'game') { if (($d['res'] ?? '') === 'w') { $g['tqw']++; if ((int)($d['lvl'] ?? 0) >= 3) $g['tqw3']++; } if (!empty($d['tz'])) $g['tqtz']++; }
  }
  elseif ($app === 'logic') {
    $ex = (string)($d['ex'] ?? '');
    if ($ex === 'sudoku' || $ex === 'kenken') { $g['lgn']++; if ($ex === 'sudoku' && (int)($d['n'] ?? 0) === 9) $g['lg9']++; if ($ex === 'kenken') $g['lgk']++; }
  }
  elseif ($app === 'chess') {
    $g['chl'] = max($g['chl'], (int)($d['lvdone'] ?? 0));
    if (($d['ex'] ?? '') === 'game' && ($d['res'] ?? '') === 'w') { $g['chw']++; if ((int)($d['lvl'] ?? 0) >= 4) $g['chw4']++; }
    if (($d['ex'] ?? '') === 'pz') $g['chp'] += (int)($d['ok'] ?? 0);
  }
  else {
    $ex = (string)($d['ex'] ?? '');
    if ($ex === 'schulte') $g['sch']++;
    if (in_array($ex, ['speed', 'rsvp', 'wedge', 'flashw'], true)) $g['rd']++;
    $cmp = $d['cmp'] ?? null;
    if ($ex === 'speed' && ($cmp === null || (int)$cmp >= 67)) $g['wpm'] = max($g['wpm'], (int)($d['value'] ?? 0));
  }
}
function gameAgg(int $sid): array {
  global $P;
  $g = gameEmpty();
  foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ?", [$sid])->fetchAll() as $r) { $d = json_decode($r['data'], true); if (is_array($d)) gameAdd($g, $r['app'], $d); }
  return $g;
}
// серия: [текущая, лучшая, занимался ли сегодня]; текущая — до вчера, если сегодня ещё не занимался
function streakOf(array $days): array {
  $t = strtotime('today'); $today = isset($days[date('Y-m-d', $t)]);
  if (!$today) $t = strtotime('-1 day', $t);
  $cur = 0; while (isset($days[date('Y-m-d', $t)])) { $cur++; $t = strtotime('-1 day', $t); }
  $keys = array_keys($days); sort($keys); $best = 0; $run = 0; $prev = null;
  foreach ($keys as $k) { $ts = strtotime($k); $run = ($prev !== null && date('Y-m-d', strtotime('+1 day', $prev)) === $k) ? $run + 1 : 1; $best = max($best, $run); $prev = $ts; }
  return [$cur, max($best, $cur), $today];
}
function firstName(string $n): string { $p = preg_split('/\s+/u', trim($n)); return $p[0] ?? $n; }
// рейтинг недели: ученики одного учителя/родителя из того же класса
function boardOf(int $owner, string $grp, ?int $meSid): array {
  global $P;
  $wk = weekStart(); $out = [];
  foreach (q("SELECT id, name FROM {$P}students WHERE owner_id = ? AND grp = ?", [$owner, $grp])->fetchAll() as $s) {
    $x = 0; $n = 0;
    foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 1000", [$s['id']])->fetchAll() as $r) {
      $d = json_decode($r['data'], true); if (!is_array($d) || (int)($d['date'] ?? 0) < $wk) continue; $x += xpOf($r['app'], $d); $n++;
    }
    $out[] = ['name' => $meSid === null ? $s['name'] : firstName($s['name']), 'xp' => $x, 'n' => $n, 'me' => $meSid !== null && (int)$s['id'] === $meSid];
  }
  usort($out, fn($a, $b) => ($b['xp'] <=> $a['xp']) ?: strcmp($a['name'], $b['name']));
  return $out;
}
// задания, которые касаются ученика
function tasksOfStudent(array $s, int $since): array {
  global $P;
  return q("SELECT * FROM {$P}tasks WHERE owner_id = ? AND due >= ? AND (student_id = ? OR (student_id IS NULL AND (grp = '' OR grp = ?))) ORDER BY due",
    [(int)$s['owner_id'], $since, (int)$s['id'], (string)$s['grp']])->fetchAll();
}
function taskDone(array $t, int $sid): int {
  global $P;
  $n = 0;
  $rows = $t['app'] === 'any' ? q("SELECT data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 2000", [$sid])
                              : q("SELECT data FROM {$P}results WHERE student_id = ? AND app = ? ORDER BY id DESC LIMIT 2000", [$sid, $t['app']]);
  foreach ($rows->fetchAll() as $r) { $d = json_decode($r['data'], true); $dt = (int)($d['date'] ?? 0); if ($dt >= (int)$t['created'] && $dt <= (int)$t['due']) $n++; }
  return $n;
}
function pubTask(array $t): array {
  return ['id' => (int)$t['id'], 'app' => $t['app'], 'cnt' => (int)$t['cnt'], 'due' => (int)$t['due'], 'note' => $t['note'], 'grp' => $t['grp'],
          'student_id' => $t['student_id'] !== null ? (int)$t['student_id'] : null, 'created' => (int)$t['created']];
}
/* ---- вечернее напоминание родителям: серия дней вот-вот прервётся ---- */
function remindAt(): int { return strtotime('today ' . sprintf('%02d:00', (int)setting('remind_hour', '18'))) * 1000; }
function remindDue(): bool {
  return setting('tg_token') !== '' && setting('remind_on', '1') === '1' && now() >= remindAt() && (int)setting('remind_last_run', '0') < remindAt();
}
function runReminders(): array {
  global $P;
  if ((int)setting('remind_lock', '0') > now() - 10 * 60 * 1000) return ['sent' => 0];
  setSetting('remind_lock', (string)now());
  $at = remindAt(); $sent = 0;
  foreach (q("SELECT * FROM {$P}users WHERE tg_chat IS NOT NULL AND tg_chat <> '' AND status <> 'blocked' AND remind_off = 0")->fetchAll() as $u) {
    $u['id'] = (int)$u['id'];
    if ((int)$u['remind_last'] >= $at || !access($u)['active']) continue;
    if ($u['role'] === 'student' && !access($u)['own']) continue;
    $lang = $u['tg_lang'] === 'kk' ? 'kk' : 'ru'; $lines = [];
    foreach (q("SELECT id, name FROM {$P}students WHERE owner_id = ? OR user_id = ? ORDER BY name", [$u['id'], $u['id']])->fetchAll() as $s) {
      [$cur, , $today] = streakOf(gameAgg((int)$s['id'])['days']);
      if (!$today && $cur >= 2) $lines[] = L($lang, 'rem', htmlspecialchars($s['name']), $cur, plural($lang, 'dn', $cur));
    }
    if (count($lines) > 15) continue;   // у учителя с большим классом — не засыпаем сообщениями
    q("UPDATE {$P}users SET remind_last = ? WHERE id = ?", [now(), $u['id']]);
    if (!$lines) continue;
    try { tgTo((string)$u['tg_chat'], implode("\n\n", $lines) . "\n\n" . L($lang, 'rem_tail') . "\n🔗 " . baseUrl()); $sent++; }
    catch (Throwable $e) { if (stripos($e->getMessage(), 'blocked') !== false) q("UPDATE {$P}users SET tg_chat = NULL WHERE id = ?", [$u['id']]); }
  }
  setSetting('remind_last_run', (string)$at);
  setSetting('remind_lock', '0');
  return ['sent' => $sent];
}
// фоновые рассылки после ответа: отчёты по расписанию и вечерние напоминания
function scheduleJobs(): void {
  global $AFTER;
  $r = reportsDue(); $m = remindDue(); $b = backupDue(); $d = dailyDue(); $mt = setting('maint_day') !== today();
  if ($r || $m || $b || $d || $mt) $AFTER = function () use ($r, $m, $b, $d, $mt) {
    if ($mt) maintenance();
    if ($d) runDaily();
    if ($r) runReports(false);
    if ($m) runReminders();
    if ($b) { try { runBackupTg(false); } catch (Throwable $e) {} }
  };
}

/* ================= v2: «приведи друга», статистика, журнал ошибок, ночная копия, задача дня, турниры ================= */
function insIgnore(): string { global $isMy; return $isMy ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO'; }
function today(): string { return date('Y-m-d'); }
// счётчик событий за день (проверка уровня, «поделиться», дуэли, источники переходов)
function evAdd(string $kind, int $n = 1, ?string $day = null): void {
  global $P; $day = $day ?? today();
  if (!q("UPDATE {$P}events SET n = n + ? WHERE day = ? AND kind = ?", [$n, $day, $kind])->rowCount())
    q(insIgnore() . " {$P}events (day, kind, n) VALUES (?,?,?)", [$day, $kind, $n]);
}

/* ---- приведи друга: у родителя/учителя своя ссылка; после первой оплаты друга обоим +N дней ---- */
function refDays(): int { return max(1, min(90, (int)setting('ref_days', '7'))); }
function refCode(array $u): string {
  global $P;
  if (!empty($u['ref_code'])) return (string)$u['ref_code'];
  $a = 'abcdefghkmnpqrstuvwxyz23456789';
  do { $c = ''; for ($i = 0; $i < 6; $i++) $c .= $a[random_int(0, strlen($a) - 1)]; } while (q("SELECT id FROM {$P}users WHERE ref_code = ?", [$c])->fetch());
  q("UPDATE {$P}users SET ref_code = ? WHERE id = ?", [$c, $u['id']]);
  return $c;
}
function refInfo(array $u): ?array {
  global $P;
  if (setting('ref_on', '1') !== '1' || !in_array($u['role'], ['parent', 'teacher'], true)) return null;
  return ['code' => refCode($u), 'days' => refDays(),
          'invited' => (int)q("SELECT COUNT(*) c FROM {$P}users WHERE ref_by = ?", [$u['id']])->fetch()['c'],
          'paid' => (int)q("SELECT COUNT(*) c FROM {$P}users WHERE ref_by = ? AND ref_paid = 1", [$u['id']])->fetch()['c']];
}
// добавить дни к доступу (к остатку, если доступ ещё действует)
function addDays(int $uid, int $days): void {
  global $P;
  $u = userRow($uid);
  if (!$u || $u['status'] === 'blocked' || $u['role'] === 'admin') return;
  if ($u['status'] === 'active' && $u['until'] === null) return;   // бессрочный доступ — добавлять нечего
  $base = ($u['status'] === 'active' && (int)$u['until'] > now()) ? (int)$u['until'] : now();
  q("UPDATE {$P}users SET status = 'active', until = ? WHERE id = ?", [$base + $days * DAY, $uid]);
}
/* ---- промокоды на доступ ---- */
function promoNorm(string $c): string { return mb_strtoupper(preg_replace('/[^\p{L}\p{N}_-]/u', '', trim($c))); }
function promoFind(string $code): ?array { global $P; $c = promoNorm($code); if ($c === '') return null; $r = q("SELECT * FROM {$P}promos WHERE code = ?", [$c])->fetch(); return $r ?: null; }
function promoPub(array $r): array {
  return ['id' => (int)$r['id'], 'code' => $r['code'], 'days' => (int)$r['days'], 'max' => (int)$r['max_uses'], 'used' => (int)$r['used'],
          'roles' => array_values(array_filter(explode(',', $r['roles']))), 'valid_to' => $r['valid_to'] !== null ? (int)$r['valid_to'] : null,
          'note' => $r['note'], 'active' => (int)$r['active'] === 1, 'created' => (int)$r['created'], 'sub' => subOk($r['sub_id'] ?? 'full')];
}
// проверить, что промокод можно применить (ничего не меняет)
function promoCheck(?array $p, string $role, ?array $u = null): void {
  global $P;
  if (!$p || !(int)$p['active']) fail('promo_bad');
  if ($u && q("SELECT 1 FROM {$P}promo_uses WHERE promo_id = ? AND user_id = ?", [(int)$p['id'], (int)$u['id']])->fetch()) fail('promo_again');
  if ($p['valid_to'] !== null && (int)$p['valid_to'] < now()) fail('promo_expired');
  if ((int)$p['max_uses'] > 0 && (int)$p['used'] >= (int)$p['max_uses']) fail('promo_used_up');
  if (!in_array($role, explode(',', $p['roles']), true)) fail('promo_role');
  if ($u) {
    if ($u['status'] === 'blocked') fail('blocked', 403);
    if ($u['status'] === 'active' && $u['until'] === null) fail('promo_forever');
  }
}
// занять одну активацию (атомарно: два человека не смогут занять последнюю одновременно)
function promoTake(array $p): void {
  global $P;
  if (q("UPDATE {$P}promos SET used = used + 1 WHERE id = ? AND active = 1 AND (max_uses = 0 OR used < max_uses)", [(int)$p['id']])->rowCount() < 1) fail('promo_used_up');
}
// открыть полный доступ: дни прибавляются к остатку, если доступ ещё действует; 0 дней — бессрочно
function promoGive(array $p, int $uid): ?int {
  global $P;
  $u = userRow($uid); $days = (int)$p['days'];
  $sub = subOk($p['sub_id'] ?? 'full'); $cur = subOk($u['sub_id'] ?? 'full');
  $base = ($u['status'] === 'active' && $u['until'] !== null && (int)$u['until'] > now() && $sub === $cur) ? (int)$u['until'] : now();
  $until = $days > 0 ? $base + $days * DAY : null;
  q("UPDATE {$P}users SET status = 'active', until = ?, promo_code = ?, sub_id = ? WHERE id = ?", [$until, $p['code'], $sub, $uid]);
  q("INSERT INTO {$P}promo_uses (promo_id, user_id, at, until) VALUES (?,?,?,?)", [(int)$p['id'], $uid, now(), $until]);
  evAdd('promo');
  return $until;
}
function promoList(): array {
  global $P;
  $uses = [];
  foreach (q("SELECT pu.promo_id, pu.at, pu.until, u.name, u.login, u.role FROM {$P}promo_uses pu LEFT JOIN {$P}users u ON u.id = pu.user_id ORDER BY pu.at DESC")->fetchAll() as $r)
    $uses[(int)$r['promo_id']][] = ['name' => $r['name'] ?? '—', 'login' => $r['login'] ?? '', 'role' => $r['role'] ?? '', 'at' => (int)$r['at'], 'until' => $r['until'] !== null ? (int)$r['until'] : null];
  return array_map(fn($r) => promoPub($r) + ['uses' => $uses[(int)$r['id']] ?? []], q("SELECT * FROM {$P}promos ORDER BY id DESC")->fetchAll());
}

// оплаченная активация: запись для статистики и бонус за приглашение
function onPaid(int $uid, array $plan, int $days): void {
  global $P;
  q("INSERT INTO {$P}pays (user_id, plan_id, days, at) VALUES (?,?,?,?)", [$uid, (int)$plan['id'], $days, now()]);
  $u = userRow($uid);
  if (!$u || empty($u['ref_by']) || (int)$u['ref_paid'] || setting('ref_on', '1') !== '1') return;
  $d = refDays();
  q("UPDATE {$P}users SET ref_paid = 1 WHERE id = ?", [$uid]);
  addDays($uid, $d); addDays((int)$u['ref_by'], $d);
  evAdd('ref_paid');
  $r = userRow((int)$u['ref_by']);
  if ($r && !empty($r['tg_chat']) && setting('tg_token') !== '') {
    $kk = $r['tg_lang'] === 'kk';
    $txt = $kk ? "🎁 Сіздің сілтемеңіз арқылы <b>" . htmlspecialchars($u['name']) . "</b> қосылды. Сізге де, оған да +$d күн қосылды. Бізді ұсынғаныңызға рахмет!"
               : "🎁 По вашей ссылке подключился(-ась) <b>" . htmlspecialchars($u['name']) . "</b>. Вам и ему(ей) добавлено +$d дн. доступа. Спасибо, что рекомендуете нас!";
    try { tgTo((string)$r['tg_chat'], $txt); } catch (Throwable $e) {}
  }
}

/* ---- журнал ошибок браузера ---- */
function errPrune(): void {
  global $P;
  $r = q("SELECT id FROM {$P}errlog ORDER BY id DESC LIMIT 1 OFFSET 300")->fetch();
  if ($r) q("DELETE FROM {$P}errlog WHERE id <= ?", [(int)$r['id']]);
}

/* ---- резервная копия ---- */
function backupData(): array {
  global $P;
  $dump = ['made' => date('c'), 'site' => baseUrl(), 'tables' => []];
  foreach (['users', 'students', 'results', 'states', 'plans', 'tasks', 'tours', 'pays', 'tlessons', 'tmedia', 'promos', 'promo_uses', 'pages', 'settings'] as $tb) {
    try { $rows = q("SELECT * FROM {$P}$tb")->fetchAll(); } catch (Throwable $e) { continue; }
    if ($tb === 'users') foreach ($rows as &$r) { unset($r['pass'], $r['tg_code']); } unset($r);
    if ($tb === 'settings') $rows = array_values(array_filter($rows, fn($r) => !in_array($r['k'], ['tg_token', 'smtp_pass', 'secret', 'tg_hook_secret', 'cron_key'], true)));
    $dump['tables'][$tb] = $rows;
  }
  return $dump;
}
function httpPostMultipart(string $url, array $fields, string $fileField, string $fileName, string $data): string {
  $b = '----trn' . bin2hex(random_bytes(8)); $body = '';
  foreach ($fields as $k => $v) $body .= "--$b\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
  $body .= "--$b\r\nContent-Disposition: form-data; name=\"$fileField\"; filename=\"$fileName\"\r\nContent-Type: application/octet-stream\r\n\r\n$data\r\n--$b--\r\n";
  $ct = "multipart/form-data; boundary=$b";
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => ["Content-Type: $ct"], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $r = curl_exec($c); $err = curl_error($c); curl_close($c);
    if ($r === false) throw new Exception('http: ' . $err);
    return (string)$r;
  }
  $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: $ct\r\n", 'content' => $body, 'timeout' => 60, 'ignore_errors' => true]]);
  $r = @file_get_contents($url, false, $ctx);
  if ($r === false) throw new Exception('http: нет связи с ' . parse_url($url, PHP_URL_HOST));
  return $r;
}
function tgSendDoc(string $chat, string $name, string $data, string $caption): void {
  global $CFG;
  $token = setting('tg_token'); if ($token === '') throw new Exception('Не указан токен бота');
  $base = rtrim($CFG['tg_api'] ?? 'https://api.telegram.org', '/');
  $r = json_decode(httpPostMultipart("$base/bot$token/sendDocument", ['chat_id' => $chat, 'caption' => $caption], 'document', $name, $data), true);
  if (!is_array($r) || empty($r['ok'])) throw new Exception('Telegram: ' . ($r['description'] ?? 'нет ответа'));
}
function backupAt(): int { return strtotime('today ' . sprintf('%02d:00', (int)setting('backup_hour', '3'))) * 1000; }
function backupDue(): bool {
  return setting('backup_tg', '0') === '1' && setting('tg_token') !== '' && setting('tg_chats') !== '' && now() >= backupAt() && (int)setting('backup_last_run', '0') < backupAt();
}
function runBackupTg(bool $force = false): array {
  if (!$force && (int)setting('backup_lock', '0') > now() - 10 * 60 * 1000) return ['sent' => 0];
  setSetting('backup_lock', (string)now());
  if (!$force) setSetting('backup_last_run', (string)backupAt());
  $d = backupData();
  $json = json_encode($d, JSON_UNESCAPED_UNICODE);
  $gz = function_exists('gzencode') ? gzencode($json, 9) : false;
  $name = 'backup-' . date('Y-m-d') . ($gz !== false ? '.json.gz' : '.json');
  $cap = '🗄 Резервная копия ' . preg_replace('~^https?://~', '', rtrim(baseUrl(), '/')) . ' · ' . date('d.m.Y H:i') .
         "\nПользователей: " . count($d['tables']['users'] ?? []) . ', учеников: ' . count($d['tables']['students'] ?? []) . ', занятий: ' . count($d['tables']['results'] ?? []);
  $sent = 0; $err = '';
  foreach (array_filter(array_map('trim', explode(',', setting('tg_chats')))) as $chat) {
    try { tgSendDoc($chat, $name, $gz !== false ? $gz : $json, $cap); $sent++; } catch (Throwable $e) { $err = $e->getMessage(); }
  }
  setSetting('backup_lock', '0');
  setSetting('backup_info', date('d.m.Y H:i') . ($sent ? ' — отправлено (' . round(strlen($gz !== false ? $gz : $json) / 1024) . ' КБ)' : ' — ошибка: ' . $err));
  if (!$sent && $err !== '') throw new Exception($err);
  return ['sent' => $sent];
}

/* ---- задача дня в Telegram-канал (на казахском и русском, ответ под спойлером) ---- */
function dailyPuzzle(string $date): array {
  mt_srand(crc32('tolqyn' . $date));
  $type = (int)date('z', strtotime($date)) % 6;
  $r = fn($a, $b) => mt_rand($a, $b);
  if ($type === 0) {
    $a = $r(21, 79); $b = $r(12, 49); $c = $r(11, $a + $b - 10); $ans = $a + $b - $c;
    return ['ru' => ["Посчитай в уме: <b>$a + $b − $c</b> = ?", (string)$ans], 'kk' => ["Ойша есепте: <b>$a + $b − $c</b> = ?", (string)$ans], 'icon' => '🧠'];
  }
  if ($type === 1) {
    $x = $r(3, 9); $y = $r(4, 9); $p = $x * $y;
    return ['ru' => ["Какое число спряталось в окошке?\n<b>□ × $y = $p</b>", (string)$x], 'kk' => ["Терезеде қандай сан жасырынған?\n<b>□ × $y = $p</b>", (string)$x], 'icon' => '✖️'];
  }
  if ($type === 2) {
    $v = $r(0, 2);
    if ($v === 0) { $s = $r(2, 9); $d = $r(3, 9); $seq = []; for ($i = 0; $i < 5; $i++) $seq[] = $s + $i * $d; $ans = $s + 5 * $d; }
    elseif ($v === 1) { $s = $r(1, 5); $d = $r(2, 4); $seq = [$s]; for ($i = 0; $i < 4; $i++) $seq[] = $seq[$i] + $d + $i; $ans = $seq[4] + $d + 4; }
    else { $s = $r(1, 3); $m = $r(2, 3); $seq = [$s]; for ($i = 1; $i < 5; $i++) $seq[] = $seq[$i - 1] * $m; $ans = $seq[4] * $m; }
    $l = implode(', ', $seq);
    return ['ru' => ["Продолжи ряд: <b>$l, …</b>", (string)$ans], 'kk' => ["Қатарды жалғастыр: <b>$l, …</b>", (string)$ans], 'icon' => '🔢'];
  }
  if ($type === 3) {
    $v = $r(0, 2);
    if ($v === 0) { $k = $r(2, 5); $m = $r(3, 7); $rest = $r(2, 9); $a = $k * $m + $rest;
      return ['ru' => ["В коробке $a конфет. Каждому из $m друзей дали по $k конфеты. Сколько конфет осталось в коробке?", (string)$rest],
              'kk' => ["Қорапта $a кәмпит бар. $m досының әрқайсысына $k кәмпиттен берді. Қорапта неше кәмпит қалды?", (string)$rest], 'icon' => '🍬']; }
    if ($v === 1) { $b = $r(8, 14); $d = $r(2, 6); $a = 2 * $b + $d;
      return ['ru' => ["В классе $a учеников. Девочек на $d больше, чем мальчиков. Сколько в классе мальчиков?", (string)$b],
              'kk' => ["Сыныпта $a оқушы бар. Қыздар ұлдардан $d артық. Сыныпта неше ұл бар?", (string)$b], 'icon' => '🏫']; }
    $sp = [40, 50, 60, 70, 80][$r(0, 4)]; $h = $r(2, 5);
    return ['ru' => ["Автобус едет со скоростью $sp км в час. Сколько километров он проедет за $h ч?", ($sp * $h) . ' км'],
            'kk' => ["Автобус сағатына $sp км жылдамдықпен жүреді. Ол $h сағатта неше километр жүреді?", ($sp * $h) . ' км'], 'icon' => '🚌'];
  }
  if ($type === 4) {
    $k = $r(3, 9); $pool = range(2, 10); shuffle($pool); $nums = array_map(fn($i) => $i * $k, array_slice($pool, 0, 4));
    do { $odd = $k * $r(2, 10) + $r(1, $k - 1); } while (in_array($odd, $nums, true));
    $all = $nums; $all[] = $odd; shuffle($all); $l = implode(', ', $all);
    return ['ru' => ["Какое число лишнее? <b>$l</b>", "$odd (остальные делятся на $k)"], 'kk' => ["Қай сан артық? <b>$l</b>", "$odd (қалғандары $k-ға бөлінеді)"], 'icon' => '🔍'];
  }
  $a = $r(2, 9); $b = $r(2, 9); $c = $r(2, 6);
  if ($r(0, 1)) { $ans = $a + $b * $c; $e = "$a + $b × $c"; }
  else { $d = $r(1, ($a + $b) * $c - 1); $ans = ($a + $b) * $c - $d; $e = "($a + $b) × $c − $d"; }
  return ['ru' => ["Реши по порядку действий: <b>$e</b> = ?", (string)$ans], 'kk' => ["Амалдар ретімен шеш: <b>$e</b> = ?", (string)$ans], 'icon' => '🧮'];
}
function dailyText(string $date): string {
  $p = dailyPuzzle($date); mt_srand(); $lang = setting('daily_lang', 'both'); $dd = date('d.m', strtotime($date)); $parts = [];
  if ($lang !== 'ru') $parts[] = $p['icon'] . " <b>Күн есебі</b> · $dd\n" . $p['kk'][0] . "\n\nЖауабы: <tg-spoiler>" . $p['kk'][1] . '</tg-spoiler>';
  if ($lang !== 'kk') $parts[] = $p['icon'] . " <b>Задача дня</b> · $dd\n" . $p['ru'][0] . "\n\nОтвет: <tg-spoiler>" . $p['ru'][1] . '</tg-spoiler>';
  $tail = $lang === 'kk' ? '👉 Көбірек есептер мен жаттықтырғыштар:' : ($lang === 'ru' ? '👉 Больше задач и тренажёров:' : '👉 Көбірек есептер · Больше задач:');
  return implode("\n\n➖➖➖\n\n", $parts) . "\n\n$tail " . baseUrl() . '?src=tg';
}
function dailyAt(): int { return strtotime('today ' . sprintf('%02d:00', (int)setting('daily_hour', '8'))) * 1000; }
function dailyDue(): bool {
  return setting('daily_on', '0') === '1' && setting('tg_token') !== '' && setting('daily_chat') !== '' && now() >= dailyAt() && (int)setting('daily_last_run', '0') < dailyAt();
}
function sendDaily(string $chat): void {
  $lang = setting('daily_lang', 'both');
  $btn = $lang === 'kk' ? '▶ Сайтта шешу' : ($lang === 'ru' ? '▶ Решать на сайте' : '▶ Сайтта шешу · Решать на сайте');
  tgCall('sendMessage', ['chat_id' => $chat, 'text' => dailyText(today()), 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true',
    'reply_markup' => json_encode(['inline_keyboard' => [[['text' => $btn, 'url' => baseUrl() . '?src=tg&go=check']]]])]);
}
function runDaily(): array {
  if ((int)setting('daily_lock', '0') > now() - 10 * 60 * 1000) return ['sent' => 0];
  setSetting('daily_lock', (string)now()); setSetting('daily_last_run', (string)dailyAt());
  try { sendDaily(setting('daily_chat')); $ok = 1; setSetting('daily_info', date('d.m.Y H:i') . ' — опубликовано'); }
  catch (Throwable $e) { $ok = 0; setSetting('daily_info', date('d.m.Y H:i') . ' — ошибка: ' . $e->getMessage()); }
  setSetting('daily_lock', '0');
  return ['sent' => $ok];
}
// раз в день: чистка старых посещений и журнала ошибок
function maintenance(): void {
  global $P;
  setSetting('maint_day', today());
  q("DELETE FROM {$P}visits WHERE day < ?", [date('Y-m-d', strtotime('-200 days'))]);
  errPrune();
}

/* ---- турниры класса: кто больше наберёт XP за период ---- */
function tourStand(array $t, ?int $meSid): array {
  global $P;
  $rows = $t['grp'] === '' ? q("SELECT id, name FROM {$P}students WHERE owner_id = ?", [(int)$t['owner_id']])->fetchAll()
                           : q("SELECT id, name FROM {$P}students WHERE owner_id = ? AND grp = ?", [(int)$t['owner_id'], $t['grp']])->fetchAll();
  $out = [];
  foreach ($rows as $s) {
    $x = 0; $n = 0;
    foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 2000", [$s['id']])->fetchAll() as $r) {
      $d = json_decode($r['data'], true); $dt = (int)($d['date'] ?? 0);
      if (is_array($d) && $dt >= (int)$t['t_from'] && $dt <= (int)$t['t_to']) { $x += xpOf($r['app'], $d); $n++; }
    }
    $out[] = ['sid' => (int)$s['id'], 'name' => $meSid === null ? $s['name'] : firstName($s['name']), 'xp' => $x, 'n' => $n, 'me' => $meSid !== null && (int)$s['id'] === $meSid];
  }
  usort($out, fn($a, $b) => ($b['xp'] <=> $a['xp']) ?: strcmp($a['name'], $b['name']));
  $place = 0; $prev = null; foreach ($out as $i => &$o) { if ($o['xp'] !== $prev) { $place = $i + 1; $prev = $o['xp']; } $o['place'] = $o['xp'] > 0 ? $place : null; } unset($o);
  if ($meSid !== null) foreach ($out as &$o) if (!$o['me']) unset($o['sid']); unset($o);
  return $out;
}
function pubTour(array $t, ?int $meSid): array {
  return ['id' => (int)$t['id'], 'name' => $t['name'], 'grp' => $t['grp'], 'from' => (int)$t['t_from'], 'to' => (int)$t['t_to'], 'stand' => tourStand($t, $meSid)];
}

/* ---- озвучка «Малышей»: записанные фразы лежат в voice/<язык>/<ключ>.wav ---- */
function voiceDir(): string { return __DIR__ . '/voice'; }
function voiceManifest(): array {
  $out = [];
  foreach (['kk', 'ru'] as $l) { $m = []; foreach (glob(voiceDir() . "/$l/*.wav") ?: [] as $f) $m[basename($f, '.wav')] = filemtime($f); $out[$l] = (object)$m; }
  return $out;
}

/* ---- конструктор заданий «Малышей» ---- */
function mediaDir(): string { return __DIR__ . '/media'; }
function tlPic($p): ?array {
  // картинка: эмодзи {e} или загруженный файл {img}
  if (!is_array($p)) return null;
  if (isset($p['img']) && preg_match('/^[a-f0-9]{20}\.jpg$/', (string)$p['img'])) return ['img' => (string)$p['img']];
  $e = trim((string)($p['e'] ?? ''));
  if ($e !== '' && mb_strlen($e) <= 8) return ['e' => $e];
  return null;
}
// слово со слогами через дефис: «ал-ма», «яб-ло-ко»
function tlWord($w, int $min = 1): ?string {
  $w = preg_replace('/\s+/u', '', (string)$w); $w = preg_replace('/[–—·]+/u', '-', $w); $w = trim(preg_replace('/-+/', '-', $w), '-');
  if ($w === '' || !preg_match('/^[\p{L}-]+$/u', $w)) return null;
  $syl = explode('-', $w);
  if (count($syl) < $min || count($syl) > 6) return null;
  foreach ($syl as $x) if (mb_strlen($x) > 8) return null;
  return $w;
}
function tlSylList($a, int $max): array {
  $a = is_array($a) ? $a : preg_split('/[,\s]+/u', (string)$a);
  $out = []; foreach ($a as $x) { $x = trim((string)$x); if ($x !== '' && preg_match('/^\p{L}{1,8}$/u', $x)) $out[] = $x; }
  return array_slice(array_values(array_unique($out)), 0, $max);
}
function tlClean(array $in): array {
  $qs = [];
  foreach (array_slice(is_array($in['qs'] ?? null) ? $in['qs'] : [], 0, 30) as $q) {
    if (!is_array($q)) continue;
    $t = in_array($q['t'] ?? '', ['choice', 'count', 'pick', 'syl', 'sylcount', 'sylmiss'], true) ? $q['t'] : 'choice';
    $o = ['t' => $t, 'text' => str($q['text'] ?? '', 140)];
    if (!empty($q['snd']) && preg_match('/^[a-f0-9]{20}\.wav$/', (string)$q['snd'])) $o['snd'] = (string)$q['snd'];
    if ($t === 'syl') {
      // дерево слогов: несколько слов (по картинке или «найди сам») + лишние слоги
      $words = [];
      foreach (array_slice(is_array($q['words'] ?? null) ? $q['words'] : [], 0, 8) as $x) {
        if (!is_array($x) || !($w = tlWord($x['w'] ?? ''))) continue;
        $one = ['w' => $w]; if ($pic = tlPic($x['pic'] ?? null)) $one['pic'] = $pic; $words[] = $one;
      }
      if (!$words) continue;
      $o['words'] = $words; $o['free'] = !empty($q['free']); $o['extra'] = tlSylList($q['extra'] ?? [], 8);
      $qs[] = $o; continue;
    }
    if ($t === 'sylcount' || $t === 'sylmiss') {
      $w = tlWord($q['w'] ?? '', $t === 'sylmiss' ? 2 : 1); if (!$w) continue;
      $o['w'] = $w; if ($pic = tlPic($q['pic'] ?? null)) $o['pic'] = $pic;
      if ($t === 'sylmiss') { $o['miss'] = max(-1, min(count(explode('-', $w)) - 1, (int)($q['miss'] ?? -1))); $o['extra'] = tlSylList($q['extra'] ?? [], 6); }
      $qs[] = $o; continue;
    }
    if ($t === 'count') {
      $pic = tlPic($q['pic'] ?? null); if (!$pic) continue;
      $o['pic'] = $pic; $o['n'] = max(1, min(20, (int)($q['n'] ?? 3)));
    } else {
      if ($t === 'choice' && ($pic = tlPic($q['pic'] ?? null))) { $o['pic'] = $pic; $o['pn'] = max(1, min(12, (int)($q['pn'] ?? 1))); }
      $opts = [];
      foreach (array_slice(is_array($q['opts'] ?? null) ? $q['opts'] : [], 0, 4) as $op) {
        if (!is_array($op)) continue;
        if ($t === 'choice' && isset($op['txt']) && trim((string)$op['txt']) !== '') { $opts[] = ['txt' => str($op['txt'], 24)]; continue; }
        $pp = tlPic($op); if ($pp) $opts[] = $pp;
      }
      if (count($opts) < 2) continue;
      $o['opts'] = $opts; $o['ans'] = max(0, min(count($opts) - 1, (int)($q['ans'] ?? 0)));
    }
    if ($t !== 'count' && $o['text'] === '') continue;
    $qs[] = $o;
  }
  return $qs;
}
function tlPub(array $r, bool $full = true): array {
  $o = ['id' => (int)$r['id'], 'title' => $r['title'], 'icon' => $r['icon'], 'lang' => $r['lang'], 'published' => (int)$r['published'] === 1, 'ord' => (int)$r['ord'], 'updated' => (int)$r['updated'], 'owner' => (int)$r['owner_id']];
  $o['qs'] = json_decode($r['data'], true) ?: [];
  return $o;
}
// задания, которые видит этот посетитель: опубликованные админом — всем; учителя — его ученикам (и ему самому)
function tlFeed(?array $u): array {
  global $P;
  $owners = array_map(fn($r) => (int)$r['id'], q("SELECT id FROM {$P}users WHERE role = 'admin'")->fetchAll());
  if ($u) {
    if ($u['role'] === 'teacher') $owners[] = (int)$u['id'];
    foreach (q("SELECT owner_id FROM {$P}students WHERE user_id = ?", [$u['id']])->fetchAll() as $r) $owners[] = (int)$r['owner_id'];
  }
  $owners = array_values(array_unique($owners)); if (!$owners) return [];
  $in = implode(',', array_fill(0, count($owners), '?'));
  $rows = q("SELECT * FROM {$P}tlessons WHERE published = 1 AND owner_id IN ($in) ORDER BY ord, id", $owners)->fetchAll();
  return array_map(fn($r) => tlPub($r), $rows);
}

/* ---- меню: что видно посетителям (all — всем, auth — после входа, admin — скрыто, видит только админ) ---- */
const MENU_KEYS = ['math', 'fast', 'abacus', 'tiny', 'write', 'chess', 'logic', 'togyz', 'plan', 'check', 'duel'];
function menuCfg(): array {
  $m = json_decode(setting('menu', '{}'), true); $out = [];
  foreach (MENU_KEYS as $k) $out[$k] = in_array($m[$k] ?? 'all', ['all', 'auth', 'paid', 'admin'], true) ? ($m[$k] ?? 'all') : 'all';
  return $out;
}
/* ---- кому что показывать: гость (g) / без подписки (f) / с подпиской (p) × раздел → открыто / демо / с замком / скрыто ---- */
const DEMO_KEYS = ['math', 'fast', 'abacus', 'tiny', 'write', 'chess', 'logic', 'togyz'];
const ACC_LV = ['open', 'demo', 'lock', 'hide'];
// пока админ не сохранил таблицу — собираем её из прежних настроек (меню, «занятия без входа», «игры без входа») + демо-режим тренажёров
function accDefault(): array {
  $menu = menuCfg(); $gm = setting('guest_mode', '1') === '1'; $gg = setting('guest_games', '0') === '1';
  $N = ['math' => 3, 'fast' => 3, 'abacus' => 2, 'tiny' => 3, 'write' => 3, 'chess' => 2, 'logic' => 3, 'togyz' => 2];
  $out = [];
  foreach (MENU_KEYS as $k) {
    if (in_array($k, ['math', 'fast', 'abacus', 'tiny', 'write'], true)) { $g = $gm ? 'demo' : 'lock'; $f = $gm ? 'demo' : 'lock'; }
    elseif (in_array($k, ['chess', 'logic', 'togyz'], true)) { $g = $gg ? 'open' : 'lock'; $f = 'lock'; }
    else { $g = 'open'; $f = 'open'; }
    $p = 'open';
    $mode = $menu[$k] ?? 'all';
    if ($mode === 'auth') $g = 'hide';
    elseif ($mode === 'paid') { $g = 'lock'; $f = 'lock'; }
    elseif ($mode === 'admin') { $g = $f = $p = 'hide'; }
    $out[$k] = ['g' => $g, 'f' => $f, 'p' => $p, 'n' => $N[$k] ?? 0];
  }
  return $out;
}
function accClean($m): array {
  $out = accDefault();
  $subs = array_values(array_filter(subsCfg(), fn($x) => $x['id'] !== 'full'));
  if (!is_array($m)) { foreach ($out as $k => $d) foreach ($subs as $sb) $out[$k]['p_' . $sb['id']] = $d['p']; return $out; }
  foreach ($out as $k => $d) {
    $x = is_array($m[$k] ?? null) ? $m[$k] : [];
    foreach (['g', 'f', 'p'] as $a) {
      $v = (string)($x[$a] ?? $d[$a]);
      if (!in_array($v, ACC_LV, true)) $v = $d[$a];
      if ($v === 'demo' && !in_array($k, DEMO_KEYS, true)) $v = 'open';     // демо — только у тренажёров и игр
      if ($a === 'p' && !in_array($v, ['open', 'hide'], true)) $v = 'open'; // с подпиской — открыто или скрыто
      $out[$k][$a] = $v;
    }
    $out[$k]['n'] = in_array($k, DEMO_KEYS, true) ? max(1, min(50, (int)($x['n'] ?? $d['n']))) : 0;
    foreach ($subs as $sb) {   // свои подписки: открыто / демо / с замком / скрыто (по умолчанию — как «Полная»)
      $kk = 'p_' . $sb['id']; $v = (string)($x[$kk] ?? $out[$k]['p']);
      if (!in_array($v, ACC_LV, true) || ($v === 'demo' && !in_array($k, DEMO_KEYS, true))) $v = $out[$k]['p'];
      $out[$k][$kk] = $v;
    }
  }
  return $out;
}
function accCfg(): array {
  static $c = null;
  if ($c === null) { $raw = setting('access', ''); $c = accClean($raw === '' ? null : json_decode($raw, true)); }
  return $c;
}
/* ---- меню: названия, значки, цвета, порядок, разделы, свои ссылки (Админка → «🎨 Меню») ---- */
function navDefault(): array {
  $sec = ['math' => 'tr', 'fast' => 'tr', 'abacus' => 'tr', 'tiny' => 'tr', 'write' => 'tr', 'chess' => 'gm', 'logic' => 'gm', 'togyz' => 'gm', 'plan' => 'more', 'check' => 'more', 'duel' => 'more'];
  $items = [];
  foreach ($sec as $k => $sc) $items[] = ['k' => $k, 'sec' => $sc, 'ru' => '', 'kk' => '', 'dru' => '', 'dkk' => '', 'e' => '', 'img' => '', 'col' => '', 'bar' => in_array($k, ['math', 'fast', 'abacus'], true) ? 1 : 0, 'url' => ''];
  return ['logo' => ['e' => '', 'img' => ''], 'bg' => '', 'acc' => '', 'more' => ['e' => '', 'ru' => '', 'kk' => ''],
          'secs' => [['id' => 'tr', 'ru' => '', 'kk' => ''], ['id' => 'gm', 'ru' => '', 'kk' => ''], ['id' => 'more', 'ru' => '', 'kk' => '']], 'items' => $items];
}
function navStr($v, int $n): string { return mb_substr(trim(preg_replace('/[\x00-\x1F<>]/u', '', (string)$v)), 0, $n); }
function navCol($v): string { return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$v) ? strtolower((string)$v) : ''; }
function navImg($v): string { return preg_match('/^[a-f0-9]{20}\.(jpg|png)$/', (string)$v) ? (string)$v : ''; }
function navEmo($v): string { return mb_substr(trim(preg_replace('/[\x00-\x1F<>"\'&]/u', '', (string)$v)), 0, 8); }
function navClean($m): array {
  $d = navDefault(); if (!is_array($m)) return $d;
  $out = ['logo' => ['e' => navEmo($m['logo']['e'] ?? ''), 'img' => navImg($m['logo']['img'] ?? '')], 'bg' => navCol($m['bg'] ?? ''), 'acc' => navCol($m['acc'] ?? ''),
          'more' => ['e' => navEmo($m['more']['e'] ?? ''), 'ru' => navStr($m['more']['ru'] ?? '', 20), 'kk' => navStr($m['more']['kk'] ?? '', 20)], 'secs' => [], 'items' => []];
  $ids = [];
  foreach (array_slice(is_array($m['secs'] ?? null) ? $m['secs'] : [], 0, 8) as $sc) {
    $id = preg_match('/^(tr|gm|more|s[0-9]{1,6})$/', (string)($sc['id'] ?? '')) ? (string)$sc['id'] : '';
    if ($id === '' || in_array($id, $ids, true)) continue;
    $ids[] = $id; $out['secs'][] = ['id' => $id, 'ru' => navStr($sc['ru'] ?? '', 40), 'kk' => navStr($sc['kk'] ?? '', 40)];
  }
  if (!$out['secs']) $out['secs'] = $d['secs'];
  $first = $out['secs'][0]['id']; $seen = []; $links = 0; $bar = 0;
  foreach (is_array($m['items'] ?? null) ? $m['items'] : [] as $it) {
    $k = (string)($it['k'] ?? '');
    $isLink = (bool)preg_match('/^l[0-9]{1,8}$/', $k);
    if (!$isLink && !in_array($k, MENU_KEYS, true)) continue;
    if (in_array($k, $seen, true)) continue;
    $url = '';
    if ($isLink) { $url = trim((string)($it['url'] ?? '')); if ($links >= 10 || !preg_match('#^((https?://|tel:|mailto:)\S{3,}|\?p=[a-z0-9][a-z0-9-]{1,59})$#i', $url) || strlen($url) > 300) continue; $links++; }
    $seen[] = $k;
    $b = !empty($it['bar']) && $k !== 'plan' && $bar < 3 ? 1 : 0; $bar += $b;
    $out['items'][] = ['k' => $k, 'sec' => in_array((string)($it['sec'] ?? ''), $ids, true) ? (string)$it['sec'] : $first,
      'ru' => navStr($it['ru'] ?? '', 40), 'kk' => navStr($it['kk'] ?? '', 40), 'dru' => navStr($it['dru'] ?? '', 60), 'dkk' => navStr($it['dkk'] ?? '', 60),
      'e' => navEmo($it['e'] ?? ''), 'img' => navImg($it['img'] ?? ''), 'col' => navCol($it['col'] ?? ''), 'bar' => $b, 'url' => $url];
  }
  foreach ($d['items'] as $it) if (!in_array($it['k'], $seen, true)) { $it['sec'] = in_array($it['sec'], $ids, true) ? $it['sec'] : $first; $it['bar'] = 0; $out['items'][] = $it; }   // встроенные разделы не теряются
  return $out;
}
function navCfg(): array { $raw = setting('nav', ''); return $raw === '' ? navDefault() : navClean(json_decode($raw, true)); }
/* ---- страницы (конструктор, как Elementor): блоки в JSON, тексты на двух языках ---- */
const PG_RESERVED = ['admin', 'api', 'cab', 'learn', 'media', 'voice', 'data', 'page', 'pages', 'oferta', 'privacy', 'login', 'lock', 'doc-offer', 'doc-privacy'];
const PG_SYS = ['home', 'login', 'lock', 'doc-offer', 'doc-privacy'];   // страницы сайта, которые есть всегда: главная, вход, экраны «по подписке», документы
function pgSlugOk(string $s): bool { return (bool)preg_match('/^[a-z0-9][a-z0-9-]{1,59}$/', $s); }
// форматированный текст: только простые теги, у ссылок — только адрес
function pgHtml(string $h): string {
  $h = strip_tags($h, '<b><strong><i><em><u><s><a><br><p><ul><ol><li><h2><h3><h4><mark><div>');
  return preg_replace_callback('#<(/?)([a-z0-9]+)([^>]*)>#i', function ($m) {
    $tag = strtolower($m[2]);
    if ($m[1] === '/') return "</$tag>";
    if ($tag === 'a') {
      $href = preg_match('#href\s*=\s*("([^"]*)"|\'([^\']*)\')#i', $m[3], $x) ? html_entity_decode($x[2] !== '' ? $x[2] : ($x[3] ?? ''), ENT_QUOTES) : '';
      if (!preg_match('#^(https?://|mailto:|tel:|\?p=|\#|\{URL\}$|[a-z0-9_-]+\.php(\?[a-z0-9=&_-]*)?$)#i', $href)) return '<a>';
      return '<a href="' . htmlspecialchars($href, ENT_QUOTES) . '"' . (stripos($href, 'http') === 0 ? ' target="_blank" rel="noopener"' : '') . '>';
    }
    return "<$tag>";
  }, $h);
}
function pgClean($v, int $depth = 0, bool $html = false) {
  if ($depth > 9) return null;
  if (is_array($v)) {
    if (!$v) return [];
    $list = array_keys($v) === range(0, count($v) - 1); $out = []; $i = 0;
    foreach ($v as $k => $x) {
      if (++$i > 300) break;
      if ($list) { $out[] = pgClean($x, $depth + 1, $html); continue; }
      $k = (string)$k; if (!preg_match('/^[A-Za-z0-9_]{1,24}$/', $k)) continue;
      $out[$k] = pgClean($x, $depth + 1, $html || $k === 'html');
    }
    return $out;
  }
  if (is_bool($v) || is_int($v) || is_float($v) || $v === null) return $v;
  $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', mb_substr((string)$v, 0, 20000));
  return $html ? pgHtml($s) : $s;
}
function pgTitle(?array $d, string $l = 'ru'): string { $t = $d['title'] ?? []; return is_array($t) ? (string)(($t[$l] ?? '') !== '' ? $t[$l] : ($t['ru'] ?? '')) : ''; }
function pgOut(array $r, bool $draft): array {
  $js = $draft && $r['draft'] ? $r['draft'] : $r['data'];
  return ['id' => (int)$r['id'], 'slug' => $r['slug'], 'published' => (int)$r['published'] === 1 && (bool)$r['data'], 'has_draft' => (bool)$r['draft'],
          'has_data' => (bool)$r['data'], 'updated' => (int)$r['updated'], 'data' => $js ? json_decode($js, true) : null];
}
function pgList(): array {
  global $P; $out = [];
  foreach (q("SELECT * FROM {$P}pages ORDER BY CASE WHEN slug = 'home' THEN 0 ELSE 1 END, updated DESC")->fetchAll() as $r) {
    $d = json_decode($r['draft'] ?: ($r['data'] ?: '{}'), true) ?: [];
    $out[] = ['id' => (int)$r['id'], 'slug' => $r['slug'], 'title' => pgTitle($d), 'title_kk' => pgTitle($d, 'kk'), 'nav' => $d['nav'] ?? 'site',
              'published' => (int)$r['published'] === 1 && (bool)$r['data'], 'has_draft' => (bool)$r['draft'], 'has_data' => (bool)$r['data'],
              'blocks' => is_array($d['blocks'] ?? null) ? count($d['blocks']) : 0, 'updated' => (int)$r['updated']];
  }
  return $out;
}
function pgHome(): ?array { return pgSys('home'); }
function pgSys(string $slug): ?array {
  global $P;
  $r = q("SELECT data FROM {$P}pages WHERE slug = ? AND published = 1", [$slug])->fetch();
  return $r && $r['data'] ? json_decode($r['data'], true) : null;
}
// документ из конструктора: заголовки, текст, отступы, картинки
function pgDocHtml(array $d, string $l): string {
  $L = fn($x) => is_array($x) ? (string)(($x[$l] ?? '') !== '' ? $x[$l] : ($x['ru'] ?? '')) : (string)$x;
  $h = '';
  foreach (($d['blocks'] ?? []) as $b) {
    if (!is_array($b) || !empty($b['off'])) continue; $c = is_array($b['c'] ?? null) ? $b['c'] : [];
    switch ($b['t'] ?? '') {
      case 'head': { $lv = in_array($c['lvl'] ?? '', ['h1', 'h3'], true) ? $c['lvl'] : 'h2'; $h .= "<$lv>" . nl2br(htmlspecialchars($L($c['text'] ?? ''))) . "</$lv>"; if ($L($c['sub'] ?? '') !== '') $h .= '<p class="ed">' . htmlspecialchars($L($c['sub'])) . '</p>'; break; }
      case 'text': $h .= pgHtml($L($c['html'] ?? '')); break;
      case 'space': $h .= '<div style="height:' . (['s' => 10, 'l' => 50][$c['h'] ?? ''] ?? 24) . 'px"></div>'; break;
      case 'img': { $n = (string)($c['src'] ?? ''); if (preg_match('/^[a-f0-9]{20}\.(jpg|png)$/', $n)) $h .= '<p><img src="media/img/' . $n . '" alt="" style="max-width:100%;border-radius:12px"></p>'; break; }
    }
  }
  return $h;
}
// общий стиль сайта: шрифты, цвета, кнопки, скругления, размеры заголовков
const TH_FONTS = ['system', 'inter', 'roboto', 'montserrat', 'nunito', 'rubik', 'pt', 'opensans', 'manrope', 'comfortaa', 'golos'];
function themeClean($t): array {
  if (!is_array($t)) return [];
  $o = [];
  $hex = fn($v) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtolower($v) : null;
  $num = fn($v, $a, $b) => is_numeric($v) ? max($a, min($b, (int)round((float)$v))) : null;
  foreach (['font', 'hfont'] as $k) if (isset($t[$k]) && in_array($t[$k], TH_FONTS, true)) $o[$k] = $t[$k];
  foreach (['acc', 'acc2', 'bg1', 'bg2', 'card'] as $k) if (($v = $hex($t[$k] ?? null)) !== null) $o[$k] = $v;
  foreach (['rad' => [0, 40], 'brad' => [0, 40], 'h1' => [24, 72], 'h2' => [18, 52], 'hw' => [400, 900], 'ts' => [13, 22]] as $k => [$a, $b]) if (($v = $num($t[$k] ?? null, $a, $b)) !== null) $o[$k] = $v;
  if (isset($t['bsize']) && in_array($t['bsize'], ['s', 'm', 'l'], true)) $o['bsize'] = $t['bsize'];
  foreach (['bup', 'bsh', 'site'] as $k) if (!empty($t[$k])) $o[$k] = true;
  return $o;
}
function themeCfg(): ?array { $t = themeClean(json_decode(setting('theme', ''), true)); return $t ?: null; }
// текст страницы для поисковиков и превью (без оформления)
function pgPlain($v, array &$acc, int $depth = 0, string $l = 'ru'): void {
  if ($depth > 9 || count($acc) > 400) return;
  if (!is_array($v)) return;
  foreach ($v as $k => $x) {
    if (is_array($x) && (isset($x['ru']) || isset($x['kk'])) && !is_array($x['ru'] ?? null)) { $t = trim(html_entity_decode(strip_tags((string)(($x[$l] ?? '') !== '' ? $x[$l] : ($x['ru'] ?? ''))))); if ($t !== '') $acc[] = $t; }
    elseif (is_array($x)) pgPlain($x, $acc, $depth + 1, $l);
  }
}

/* ---- страницы для Google (learn/ru, learn/kk): тексты меняются в админке, файлы пересобираются ---- */
function seoDef(): array { static $d = null; if ($d === null) $d = json_decode(<<<'JSON'
{"pages": [{"id": "math", "go": "math", "ru": {"slug": "ustnyj-schet", "title": "Тренажёр устного счёта для детей онлайн — бесплатно", "desc": "Онлайн-тренажёр устного счёта для 1–6 классов: сложение, вычитание, умножение, деление, работа над ошибками. На русском и казахском, на телефоне и компьютере.", "h1": "Тренажёр устного счёта для детей", "intro": ["Устный счёт — основа всей школьной математики. Если ребёнок считает медленно, он тратит силы на арифметику и не успевает думать о самой задаче. Короткие ежедневные тренировки по 10 минут быстро доводят счёт до автоматизма.", "Тренажёр сам подбирает примеры, запоминает ошибки и даёт их снова в режиме «Тренировать мои ошибки» — пока они не перестанут вызывать затруднения."], "feat": ["Сложение и вычитание до 20 и до 100, с переходом через десяток", "Таблица умножения и деление: можно выбрать конкретные множители", "Готовые темы: «Таблица умножения», «Сложение до 20», «+ и − до 100», «Всё вперемешку»", "«Сложные вопросы» — неизвестное в любом месте: «? × 4 = 28»", "Вопросы текстом и спринт на время", "«Тренировать мои ошибки» — повторение трудных примеров", "Карта таблицы умножения: видно, что ребёнок знает, а что путает"], "how": ["Выберите действие и количество примеров (10 — хорошее начало)", "Решайте: ответы вводятся кнопками на экране или с клавиатуры", "После теста тренажёр покажет ошибки и предложит их исправить", "Занимайтесь каждый день по 10 минут — серия дней и опыт растут"], "faq": [["С какого класса подходит?", "С 1 класса: можно начать со сложения до 10 и постепенно перейти к таблице умножения и большим числам."], ["Это бесплатно?", "Тренажёр можно открыть и попробовать без регистрации. Для истории занятий, отчётов родителям и уровней есть бесплатный пробный период."], ["Как быстро выучить таблицу умножения?", "По 10 минут в день: сначала 2–5, потом 6–9. «Карта таблицы» покажет, какие примеры ещё путаются, — их тренажёр будет давать чаще."]]}, "kk": {"slug": "auyzsha-esep", "title": "Балаларға арналған ауызша есеп жаттықтырғышы — онлайн", "desc": "1–6 сыныптарға арналған онлайн ауызша есеп жаттықтырғышы: қосу, азайту, көбейту, бөлу, қателермен жұмыс. Қазақ және орыс тілдерінде, телефонда және компьютерде.", "h1": "Балаларға арналған ауызша есеп жаттықтырғышы", "intro": ["Ауызша есеп — мектеп математикасының негізі. Бала баяу санаса, күшін арифметикаға жұмсайды да, есептің өзін ойлауға үлгермейді. Күн сайынғы 10 минуттық қысқа жаттығулар есепті тез автоматизмге жеткізеді.", "Жаттықтырғыш мысалдарды өзі таңдайды, қателерді есте сақтайды және оларды «Қателерімді жаттықтыру» режимінде қайта береді — олар оңай болғанша."], "feat": ["20-ға және 100-ге дейін қосу мен азайту, ондықтан өту", "Көбейту кестесі және бөлу: нақты көбейткіштерді таңдауға болады", "Дайын тақырыптар: «Көбейту кестесі», «20-ға дейін қосу», «100-ге дейін + және −», «Аралас»", "«Күрделі сұрақтар» — белгісіз кез келген жерде: «? × 4 = 28»", "Мәтінмен берілген сұрақтар және уақытқа спринт", "«Қателерімді жаттықтыру» — қиын мысалдарды қайталау", "Көбейту кестесінің картасы: бала нені біледі, нені шатастырады"], "how": ["Амалды және мысал санын таңдаңыз (10 — жақсы бастама)", "Шешіңіз: жауаптар экрандағы батырмалармен немесе пернетақтамен енгізіледі", "Тесттен кейін жаттықтырғыш қателерді көрсетіп, түзетуді ұсынады", "Күн сайын 10 минут айналысыңыз — қатарынан күндер мен тәжірибе өседі"], "faq": [["Қай сыныптан бастап жарайды?", "1-сыныптан: 10-ға дейін қосудан бастап, біртіндеп көбейту кестесіне және үлкен сандарға өтуге болады."], ["Бұл тегін бе?", "Жаттықтырғышты тіркелусіз ашып көруге болады. Сабақ тарихы, ата-анаға есеп және деңгейлер үшін тегін сынақ кезеңі бар."], ["Көбейту кестесін қалай тез жаттауға болады?", "Күніне 10 минуттан: алдымен 2–5, содан кейін 6–9. «Кесте картасы» әлі шатасатын мысалдарды көрсетеді — жаттықтырғыш оларды жиірек береді."]]}}, {"id": "table", "go": "math", "ru": {"slug": "tablica-umnozheniya", "title": "Таблица умножения: тренажёр для детей онлайн", "desc": "Как выучить таблицу умножения за несколько недель: онлайн-тренажёр с картой ошибок, повторением трудных примеров и отчётами родителям. Бесплатный пробный период.", "h1": "Таблица умножения — тренажёр с картой ошибок", "intro": ["Таблицу умножения не нужно зубрить строчками. Гораздо быстрее — решать перемешанные примеры каждый день и чаще возвращаться к тем, где ребёнок ошибается.", "Тренажёр ведёт «карту таблицы»: каждый пример подсвечивается зелёным, если ребёнок отвечает уверенно и быстро, и оранжевым или красным, если путает или долго думает."], "feat": ["Выбор множителей: только 2–5, только 7 и 8 или всё сразу", "Деление по таблице — отдельной темой", "Карта таблицы умножения 10×10 с цветом по каждому примеру", "Повторение примеров с ошибками", "Режим «Спринт»: время на ответ сокращается с каждым верным ответом", "Еженедельный отчёт родителю в Telegram: точность и прогресс"], "how": ["Начните с таблицы на 2, 3, 4 и 5", "Каждый день — один тест из 10–20 примеров", "Раз в неделю откройте «Карту таблицы» и посмотрите, что ещё красное", "Когда всё зелёное — включите «Спринт» и деление"], "faq": [["Сколько времени нужно, чтобы выучить таблицу?", "При занятиях по 10 минут в день большинству детей хватает 3–6 недель."], ["Что делать, если ребёнок путает 7 × 8 и 6 × 9?", "Выберите в тренажёре только эти множители. Трудные примеры будут попадаться чаще, пока ответ не станет автоматическим."], ["Можно ли на казахском?", "Да, весь тренажёр работает на казахском и русском, язык переключается одной кнопкой."]]}, "kk": {"slug": "kobeytu-kestesi", "title": "Көбейту кестесі: балаларға арналған онлайн жаттықтырғыш", "desc": "Көбейту кестесін бірнеше аптада қалай жаттауға болады: қателер картасы, қиын мысалдарды қайталау және ата-анаға есеп беретін онлайн жаттықтырғыш.", "h1": "Көбейту кестесі — қателер картасы бар жаттықтырғыш", "intro": ["Көбейту кестесін жол-жолымен жаттаудың қажеті жоқ. Күн сайын аралас мысалдар шешіп, бала қателесетін мысалдарға жиі қайта оралу әлдеқайда тиімді.", "Жаттықтырғыш «кесте картасын» жүргізеді: бала сенімді әрі жылдам жауап берсе, мысал жасыл түспен, шатастырса немесе ұзақ ойланса — сары не қызыл түспен белгіленеді."], "feat": ["Көбейткіштерді таңдау: тек 2–5, тек 7 мен 8 немесе барлығы", "Кесте бойынша бөлу — жеке тақырып", "Әр мысал түспен белгіленген 10×10 көбейту кестесінің картасы", "Қате мысалдарды қайталау", "«Спринт» режимі: әр дұрыс жауаптан кейін уақыт азаяды", "Ата-анаға апта сайын Telegram-да есеп: дәлдік пен жетістік"], "how": ["2, 3, 4 және 5-ке көбейтуден бастаңыз", "Күн сайын 10–20 мысалдан бір тест", "Аптасына бір рет «Кесте картасын» ашып, әлі қызыл не барын қараңыз", "Бәрі жасыл болғанда — «Спринт» пен бөлуді қосыңыз"], "faq": [["Кестені жаттауға қанша уақыт керек?", "Күніне 10 минуттан айналысса, көп балаларға 3–6 апта жетеді."], ["Бала 7 × 8 пен 6 × 9-ды шатастырса не істеу керек?", "Жаттықтырғышта тек осы көбейткіштерді таңдаңыз. Қиын мысалдар жауап автоматты болғанша жиірек түседі."], ["Қазақ тілінде бар ма?", "Иә, бүкіл жаттықтырғыш қазақ және орыс тілдерінде жұмыс істейді, тіл бір батырмамен ауыстырылады."]]}}, {"id": "abacus", "go": "abacus", "ru": {"slug": "mentalnaya-arifmetika", "title": "Ментальная арифметика онлайн для детей — 51 урок", "desc": "Курс ментальной арифметики онлайн: абакус на экране, 11 уровней, 51 урок — от знакомства с косточками до флеш-анзана. На казахском и русском.", "h1": "Ментальная арифметика онлайн: курс на абакусе", "intro": ["Ментальная арифметика учит считать в уме с помощью воображаемого абакуса (соробана). Сначала ребёнок двигает косточки на экране, потом представляет их и считает многозначные числа без бумаги.", "Курс идёт по шагам: следующий урок открывается, когда текущий пройден хотя бы на одну звезду. Так ребёнок не перепрыгивает через важные приёмы."], "feat": ["11 уровней и 51 урок с объяснением и упражнениями", "Числа на абакусе, формулы «через 5» (младшие друзья) и «через 10» (старшие друзья)", "Флеш-анзан: числа появляются на доли секунды", "Умножение и деление на абакусе", "Звёзды за каждый урок и уровни опыта"], "how": ["Начните с урока «Знакомство с абакусом», даже если ребёнок уже считает", "Проходите 1–2 урока в день, не больше", "Возвращайтесь к урокам, где меньше трёх звёзд", "Через пару недель попробуйте флеш-анзан"], "faq": [["С какого возраста?", "С 5–6 лет. Для малышей есть отдельный раздел со счётом на картинках."], ["Нужен ли настоящий абакус?", "Нет, абакус есть на экране. Настоящий можно использовать дополнительно, но это не обязательно."], ["Чем это отличается от кружка?", "Тот же курс можно проходить дома в удобное время, а родитель видит прогресс и получает отчёт в Telegram."]]}, "kk": {"slug": "mentaldy-arifmetika", "title": "Менталды арифметика онлайн балаларға — 51 сабақ", "desc": "Онлайн менталды арифметика курсы: экрандағы абакус, 11 деңгей, 51 сабақ — тастармен танысудан флеш-анзанға дейін. Қазақ және орыс тілдерінде.", "h1": "Менталды арифметика онлайн: абакуспен курс", "intro": ["Менталды арифметика ойдағы абакустың (соробанның) көмегімен ойша санауға үйретеді. Алдымен бала экрандағы тастарды жылжытады, кейін оларды елестетіп, көп таңбалы сандарды қағазсыз санайды.", "Курс қадаммен жүреді: ағымдағы сабақ кемінде бір жұлдызға өтілгенде, келесісі ашылады. Сөйтіп бала маңызды тәсілдерден секіріп өтпейді."], "feat": ["Түсіндірмесі мен жаттығулары бар 11 деңгей және 51 сабақ", "Абакустағы сандар, «5 арқылы» (кіші достар) және «10 арқылы» (үлкен достар) формулалары", "Флеш-анзан: сандар секундтың бір бөлігінде көрінеді", "Абакуста көбейту және бөлу", "Әр сабаққа жұлдыздар және тәжірибе деңгейлері"], "how": ["Бала санай алса да, «Абакуспен танысу» сабағынан бастаңыз", "Күніне 1–2 сабақтан артық өтпеңіз", "Үш жұлдыздан аз сабақтарға қайта оралыңыз", "Екі аптадан кейін флеш-анзанды байқап көріңіз"], "faq": [["Қай жастан бастап?", "5–6 жастан. Кішкентайларға суретпен санайтын жеке бөлім бар."], ["Нағыз абакус керек пе?", "Жоқ, абакус экранда бар. Нағызын қосымша пайдалануға болады, бірақ міндетті емес."], ["Үйірмеден айырмашылығы неде?", "Сол курсты үйде ыңғайлы уақытта өтуге болады, ал ата-ана жетістікті көріп, Telegram-да есеп алады."]]}}, {"id": "read", "go": "fast", "ru": {"slug": "skorochtenie", "title": "Скорочтение и быстрый счёт для детей — тренажёр онлайн", "desc": "Упражнения на скорость чтения с проверкой понимания, таблицы Шульте, бегущие слова и флеш-счёт. Онлайн-тренажёр для школьников на русском и казахском.", "h1": "Скорочтение и быстрый счёт: упражнения для школьников", "intro": ["Быстро читать — значит не только видеть слова, но и понимать текст. Поэтому в тренажёре скорость чтения засчитывается только вместе с ответами на вопросы по тексту.", "Упражнения расширяют поле зрения, тренируют внимание и скорость реакции, а флеш-счёт и цепочки примеров ускоряют счёт в уме."], "feat": ["Замер скорости чтения в словах в минуту с вопросами на понимание", "Таблицы Шульте разного размера", "Бегущие слова, слова-вспышки, клиновидная таблица", "Флеш-счёт и «минута счёта»", "Цепочки примеров и приёмы быстрого счёта", "График роста скорости чтения в кабинете родителя"], "how": ["Начните с замера скорости чтения — это точка отсчёта", "Каждый день — одна таблица Шульте и одно упражнение на чтение", "Раз в неделю повторяйте замер скорости", "Для счёта — 1–2 минуты флеш-счёта в день"], "faq": [["Какая нормальная скорость чтения?", "Ориентиры зависят от класса: к концу 2 класса — около 70–80 слов в минуту, к 4 классу — 100–120. Важнее рост от недели к неделе."], ["Что такое таблица Шульте?", "Таблица с перемешанными числами, которые нужно найти по порядку. Тренирует внимание и периферическое зрение."], ["Есть тексты на казахском?", "Да, упражнения на чтение есть на казахском и русском языках."]]}, "kk": {"slug": "zhyldam-oku", "title": "Балаларға жылдам оқу және жылдам есеп — онлайн жаттықтырғыш", "desc": "Түсінуді тексеретін жылдам оқу жаттығулары, Шульте кестелері, жүгірме сөздер және флеш-есеп. Қазақ және орыс тілдеріндегі онлайн жаттықтырғыш.", "h1": "Жылдам оқу және жылдам есеп: оқушыларға жаттығулар", "intro": ["Жылдам оқу — сөздерді көру ғана емес, мәтінді түсіну де. Сондықтан жаттықтырғышта оқу жылдамдығы мәтін бойынша сұрақтарға жауаппен бірге ғана есептеледі.", "Жаттығулар көру аясын кеңейтеді, зейін мен реакция жылдамдығын жаттықтырады, ал флеш-есеп пен мысалдар тізбегі ойша санауды жылдамдатады."], "feat": ["Түсінуге сұрақтары бар оқу жылдамдығын минутына сөзбен өлшеу", "Әртүрлі өлшемдегі Шульте кестелері", "Жүгірме сөздер, жарқ еткен сөздер, сына тәрізді кесте", "Флеш-есеп және «есеп минуты»", "Мысалдар тізбегі және жылдам санау тәсілдері", "Ата-ана кабинетінде оқу жылдамдығының өсу графигі"], "how": ["Оқу жылдамдығын өлшеуден бастаңыз — бұл бастапқы нүкте", "Күн сайын бір Шульте кестесі және оқуға бір жаттығу", "Аптасына бір рет жылдамдықты қайта өлшеңіз", "Есеп үшін — күніне 1–2 минут флеш-есеп"], "faq": [["Оқудың қалыпты жылдамдығы қандай?", "Сыныпқа байланысты: 2-сыныптың соңында — минутына шамамен 70–80 сөз, 4-сыныпта — 100–120. Ең маңыздысы — аптадан аптаға өсу."], ["Шульте кестесі деген не?", "Аралас сандар жазылған кесте, оларды ретімен табу керек. Зейін мен шеткі көруді жаттықтырады."], ["Қазақша мәтіндер бар ма?", "Иә, оқу жаттығулары қазақ және орыс тілдерінде бар."]]}}, {"id": "tiny", "go": "tiny", "ru": {"slug": "schet-dlya-doshkolnikov", "title": "Счёт для дошкольников 4–6 лет — онлайн-задания с картинками", "desc": "Математика для малышей 4–6 лет: считаем предметы, учим цифры и фигуры, «больше — меньше», сложение на картинках. С голосовой подсказкой, на русском и казахском.", "h1": "Счёт для дошкольников: задания с картинками и голосом", "intro": ["Малыши учатся через игру и картинки. В разделе «Малыши 4–6» ребёнок считает яблоки и машинки, находит цифры и фигуры, сравнивает группы и складывает на картинках.", "Задание можно послушать: телефон или компьютер прочитает вопрос вслух (если на устройстве есть голос на нужном языке). Взрослому достаточно быть рядом и хвалить."], "feat": ["11 заданий: счёт до 5 и до 10, цифры, фигуры, «больше — меньше»", "«Что дальше?» — продолжаем узор", "«Соседи чисел» и состав числа", "Сложение до 5 и до 10, вычитание до 5 на картинках", "Слоги: «дерево слов» (собери названия фруктов в корзину), «собери слово», «сколько слогов», «потерянный слог»", "Крупные кнопки, звёзды и похвала за каждый ответ"], "how": ["Сядьте рядом с ребёнком, 5–10 минут в день", "Начните с «Считаем до 5» и «Фигуры»", "Если ребёнок ошибся — пусть попробует ещё раз, без спешки", "Когда задания даются легко, переходите к абакусу"], "faq": [["С какого возраста?", "С 4 лет. Если ребёнок ещё не знает цифр, начните со счёта предметов."], ["Ребёнку нужно уметь читать?", "Нет. Вопрос можно послушать, а ответы — это картинки и крупные цифры."], ["Почему нет голоса?", "Голос берётся из телефона или компьютера. Если на устройстве нет казахского голоса, задания показываются текстом — взрослый может прочитать вопрос."]]}, "kk": {"slug": "mektep-zhasyna-deiingi-esep", "title": "Мектеп жасына дейінгі 4–6 жастағы балаларға санау — суретті тапсырмалар", "desc": "4–6 жастағы кішкентайларға математика: заттарды санаймыз, цифрлар мен пішіндерді үйренеміз, «көп — аз», суретпен қосу. Дауыспен, қазақ және орыс тілдерінде.", "h1": "Мектеп жасына дейінгі балаларға санау: суретті және дауысты тапсырмалар", "intro": ["Кішкентайлар ойын мен сурет арқылы үйренеді. «Кішкентайлар 4–6» бөлімінде бала алма мен көліктерді санайды, цифрлар мен пішіндерді табады, топтарды салыстырады және суретпен қосады.", "Тапсырманы тыңдауға болады: телефон немесе компьютер сұрақты дауыстап оқиды (құрылғыда сол тілдегі дауыс болса). Үлкенге жанында отырып, мақтап отыру жеткілікті."], "feat": ["11 тапсырма: 5-ке және 10-ға дейін санау, цифрлар, пішіндер, «көп — аз»", "«Әрі қарай не?» — өрнекті жалғастырамыз", "«Көрші сандар» және санның құрамы", "Суретпен 5-ке және 10-ға дейін қосу, 5-ке дейін азайту", "Буындар: «жемістер ағашы» (жеміс атауларын себетке жина), «сөз құра», «неше буын», «жоғалған буын»", "Үлкен батырмалар, жұлдыздар және әр жауапқа мақтау"], "how": ["Баланың жанында отырыңыз, күніне 5–10 минут", "«5-ке дейін санаймыз» және «Пішіндерден» бастаңыз", "Бала қателессе — асықпай, тағы байқап көрсін", "Тапсырмалар оңай болғанда абакусқа өтіңіз"], "faq": [["Қай жастан бастап?", "4 жастан. Бала цифрларды әлі білмесе, заттарды санаудан бастаңыз."], ["Бала оқи білуі керек пе?", "Жоқ. Сұрақты тыңдауға болады, ал жауаптар — суреттер мен үлкен цифрлар."], ["Неге дауыс жоқ?", "Дауыс телефоннан немесе компьютерден алынады. Құрылғыда қазақша дауыс болмаса, тапсырмалар мәтінмен көрсетіледі — үлкен адам сұрақты оқып бере алады."]]}}, {"id": "chess", "go": "chess", "ru": {"slug": "shahmaty-dlya-detej", "title": "Шахматы для детей с нуля — онлайн-школа и задачи", "desc": "Шахматная школа для детей онлайн: 10 ступеней от шахматной доски до мата, задачи по темам и игра с компьютером. На русском и казахском.", "h1": "Шахматы для детей: школа с нуля, задачи и игра с компьютером", "intro": ["Шахматы учат думать на несколько ходов вперёд, сосредотачиваться и спокойно принимать поражения. Наша школа ведёт ребёнка от знакомства с доской до матов и простых комбинаций.", "В тренажёрах шахматы — игра-награда: они открываются, когда ребёнок наберёт опыт в тренажёрах счёта. Это хорошая мотивация заниматься каждый день."], "feat": ["10 ступеней: доска и координаты, ходы фигур, взятие, шах, мат и пат", "Упражнения после каждого урока с проверкой хода", "Задачи по темам: мат в один ход, взятие фигуры", "Игра с компьютером на 6 уровнях — от «Новичка» до «Мастера»", "Звёзды за уроки и значки за победы"], "how": ["Проходите по одной ступени за раз", "После урока решайте задачи по той же теме", "Играйте с компьютером на самом лёгком уровне, затем повышайте", "Разбирайте проигранные партии вместе с ребёнком"], "faq": [["С какого возраста можно учить шахматы?", "Обычно с 5–6 лет, когда ребёнок может 10–15 минут удерживать внимание."], ["Почему шахматы закрыты?", "Это игра-награда: она открывается на определённом уровне опыта. Родитель или учитель может открыть её досрочно."], ["Нужен ли тренер?", "Для начала — нет: школа объясняет правила и даёт упражнения. Для турниров позже пригодится тренер."]]}, "kk": {"slug": "shakhmat-baldarga", "title": "Балаларға шахмат нөлден — онлайн мектеп және есептер", "desc": "Балаларға арналған онлайн шахмат мектебі: тақтадан матқа дейін 10 саты, тақырыптық есептер және компьютермен ойын. Қазақ және орыс тілдерінде.", "h1": "Балаларға шахмат: нөлден мектеп, есептер және компьютермен ойын", "intro": ["Шахмат бірнеше жүріс алға ойлауға, зейін қоюға және жеңілісті сабырмен қабылдауға үйретеді. Біздің мектеп баланы тақтамен танысудан бастап матқа және қарапайым комбинацияларға дейін жеткізеді.", "Жаттықтырғыштарда шахмат — сыйлық ойын: бала есеп жаттықтырғыштарында тәжірибе жинағанда ашылады. Бұл күн сайын айналысуға жақсы түрткі."], "feat": ["10 саты: тақта мен координаттар, фигуралардың жүрісі, алу, шах, мат және пат", "Әр сабақтан кейін жүрісті тексеретін жаттығулар", "Тақырыптық есептер: бір жүрісте мат, фигураны алу", "Компьютермен 6 деңгейде ойын — «Бастаушыдан» «Шеберге» дейін", "Сабақтарға жұлдыздар және жеңістерге белгілер"], "how": ["Бір уақытта бір сатыдан өтіңіз", "Сабақтан кейін сол тақырып бойынша есептер шешіңіз", "Компьютермен ең жеңіл деңгейде ойнаңыз, кейін жоғарылатыңыз", "Ұтылған ойындарды баламен бірге талдаңыз"], "faq": [["Шахматты қай жастан үйретуге болады?", "Әдетте 5–6 жастан, бала 10–15 минут зейінін ұстай алғанда."], ["Шахмат неге жабық?", "Бұл сыйлық ойын: белгілі бір тәжірибе деңгейінде ашылады. Ата-ана немесе мұғалім оны мерзімінен бұрын аша алады."], ["Жаттықтырушы керек пе?", "Бастау үшін — жоқ: мектеп ережелерді түсіндіріп, жаттығулар береді. Кейін турнирлер үшін жаттықтырушы керек болады."]]}}, {"id": "logic", "go": "logic", "ru": {"slug": "sudoku-dlya-detej", "title": "Судоку и кен-кен для детей — с обучением приёмам", "desc": "Судоку 4×4, 6×6 и 9×9 и кен-кен для детей: уроки по приёмам решения и головоломки разной сложности. Развивает логику и счёт.", "h1": "Судоку и кен-кен для детей: учимся решать, а не угадывать", "intro": ["Судоку и кен-кен — числовые головоломки, которые развивают логику, внимание и терпение. Кен-кен заодно тренирует счёт: в каждой клетке-группе нужно получить заданную сумму или произведение.", "Сначала ребёнок проходит короткие уроки по приёмам («последняя свободная клетка», «единственное число»), а потом решает головоломки по силам — у каждой ровно одно решение."], "feat": ["Уроки по приёмам решения судоку и кен-кен", "Судоку 4×4, 6×6 и 9×9", "Кен-кен с действиями + − × ÷", "Подсказки и проверка ошибок", "Головоломки с единственным решением"], "how": ["Пройдите уроки по порядку", "Начните с судоку 4×4, затем 6×6", "Когда маленькие решаются легко — переходите к 9×9", "Кен-кен — для тех, кто уверенно знает таблицу умножения"], "faq": [["С какого возраста судоку?", "Судоку 4×4 — с 6–7 лет, 9×9 — обычно с 9–10 лет."], ["Это помогает в учёбе?", "Да: тренирует логическое мышление и внимание, а кен-кен — ещё и устный счёт."], ["Почему раздел закрыт?", "Логика — игра-награда, открывается на 3-м уровне опыта. Родитель может открыть её досрочно."]]}, "kk": {"slug": "sudoku-baldarga", "title": "Балаларға судоку және кен-кен — тәсілдерді үйретумен", "desc": "Балаларға 4×4, 6×6 және 9×9 судоку мен кен-кен: шешу тәсілдері бойынша сабақтар және әртүрлі деңгейдегі басқатырғыштар. Логика мен есепті дамытады.", "h1": "Балаларға судоку және кен-кен: болжамай, шешуді үйренеміз", "intro": ["Судоку мен кен-кен — логиканы, зейінді және шыдамдылықты дамытатын сандық басқатырғыштар. Кен-кен есепті де жаттықтырады: әр топта берілген қосынды не көбейтінді шығуы керек.", "Алдымен бала тәсілдер бойынша қысқа сабақтардан өтеді («соңғы бос тор», «жалғыз сан»), содан кейін шамасы келетін басқатырғыштарды шешеді — әрқайсысының бір ғана шешімі бар."], "feat": ["Судоку мен кен-кенді шешу тәсілдері бойынша сабақтар", "4×4, 6×6 және 9×9 судоку", "+ − × ÷ амалдары бар кен-кен", "Кеңестер және қателерді тексеру", "Бір ғана шешімі бар басқатырғыштар"], "how": ["Сабақтарды ретімен өтіңіз", "4×4 судокудан бастаңыз, содан кейін 6×6", "Кішілері оңай шешілгенде — 9×9-ға өтіңіз", "Кен-кен — көбейту кестесін сенімді білетіндерге"], "faq": [["Судоку қай жастан?", "4×4 судоку — 6–7 жастан, 9×9 — әдетте 9–10 жастан."], ["Бұл оқуға көмектесе ме?", "Иә: логикалық ойлау мен зейінді жаттықтырады, ал кен-кен — ауызша есепті де."], ["Бөлім неге жабық?", "Логика — сыйлық ойын, тәжірибенің 3-деңгейінде ашылады. Ата-ана оны мерзімінен бұрын аша алады."]]}}, {"id": "togyz", "go": "togyz", "ru": {"slug": "togyz-kumalak", "title": "Тоғыз құмалақ онлайн — научиться играть с нуля", "desc": "Тоғыз құмалақ для детей и взрослых: школа из 6 уроков — ходы, взятие на чётное, тұздық, — игра с компьютером на 5 уровнях и вдвоём. На казахском и русском.", "h1": "Тоғыз құмалақ онлайн: правила, уроки и игра с компьютером", "intro": ["Тоғыз құмалақ — казахская национальная игра «девять камешков». Каждый ход — это счёт: нужно предсказать, куда упадёт последний камень, и сделать в лунке соперника чётное число.", "Школа объясняет правила по шагам, а потом можно играть с компьютером — от «Новичка» до «Мастера» — или вдвоём на одном устройстве."], "feat": ["6 уроков: ходы, куда падает последний камень, взятие на чётное, тұздық", "Упражнения после каждого урока", "Игра с компьютером: 5 уровней", "Игра вдвоём на одном экране", "Подсказки и отмена хода"], "how": ["Пройдите уроки по порядку — это 20–30 минут", "Сыграйте с компьютером на уровне «Новичок»", "Повышайте уровень после нескольких побед", "Играйте вдвоём с родителями или друзьями"], "faq": [["Сложно ли научиться?", "Правила простые, их можно освоить за один вечер. Мастерство приходит с практикой."], ["Что такое тұздық?", "Лунка соперника, которая становится вашей: если последний камень сделал в ней ровно 3. В партии можно сделать только один тұздық."], ["Чем полезна игра?", "Тренирует устный счёт, планирование и внимание — и знакомит с казахской культурой."]]}, "kk": {"slug": "togyz-kumalak-oinau", "title": "Тоғыз құмалақ онлайн — нөлден ойнап үйрену", "desc": "Балалар мен үлкендерге тоғыз құмалақ: 6 сабақтан тұратын мектеп — жүрістер, жұп санға алу, тұздық, — компьютермен 5 деңгейлі ойын және екеулеп ойнау.", "h1": "Тоғыз құмалақ онлайн: ережелер, сабақтар және компьютермен ойын", "intro": ["Тоғыз құмалақ — қазақтың ұлттық ойыны. Әр жүріс — есеп: соңғы құмалақтың қайда түсетінін болжап, қарсыластың отауында жұп сан жасау керек.", "Мектеп ережелерді қадаммен түсіндіреді, содан кейін компьютермен — «Бастаушыдан» «Шеберге» дейін — немесе бір құрылғыда екеулеп ойнауға болады."], "feat": ["6 сабақ: жүрістер, соңғы құмалақ қайда түседі, жұп санға алу, тұздық", "Әр сабақтан кейін жаттығулар", "Компьютермен ойын: 5 деңгей", "Бір экранда екеулеп ойнау", "Кеңестер және жүрісті қайтару"], "how": ["Сабақтарды ретімен өтіңіз — бұл 20–30 минут", "Компьютермен «Бастаушы» деңгейінде ойнаңыз", "Бірнеше жеңістен кейін деңгейді көтеріңіз", "Ата-анамен немесе достармен екеулеп ойнаңыз"], "faq": [["Үйрену қиын ба?", "Ережелері қарапайым, бір кеште үйренуге болады. Шеберлік тәжірибемен келеді."], ["Тұздық деген не?", "Қарсыластың сізге айналатын отауы: соңғы құмалақ онда дәл 3 жасаса. Бір ойында тек бір тұздық жасауға болады."], ["Ойынның пайдасы қандай?", "Ауызша есепті, жоспарлауды және зейінді жаттықтырады — әрі қазақ мәдениетімен таныстырады."]]}}, {"id": "check", "go": "check", "ru": {"slug": "proverka-urovnya-scheta", "title": "Проверка уровня счёта ребёнка за 5 минут — бесплатно", "desc": "Бесплатная онлайн-проверка: 15 примеров по программе 1–5 класса. Результат по темам, скорость ответа и советы, что тренировать. Без регистрации.", "h1": "Проверьте уровень счёта ребёнка за 5 минут", "intro": ["Короткая проверка показывает, где ребёнок считает уверенно, а где ему трудно: сложение и вычитание, таблица умножения, деление, порядок действий, числовые ряды.", "Учитывается не только правильность, но и скорость: если ребёнок отвечает верно, но долго думает, счёт ещё не доведён до автоматизма — это видно в результате."], "feat": ["15 примеров по программе выбранного класса", "Результат по темам с процентами и временем", "Оценка скорости: автоматизм, уверенно или медленно", "Конкретные советы: какой тренажёр и какую тему включить", "Без регистрации; результатом можно поделиться"], "how": ["Выберите класс ребёнка", "Пусть ребёнок решает сам, без подсказок", "Если не знает — кнопка «Не знаю», это нормально", "Посмотрите разбор и начните с одной темы"], "faq": [["Сколько времени занимает?", "Обычно 3–6 минут."], ["Нужно ли регистрироваться?", "Нет. Регистрация нужна только чтобы сохранять занятия и получать отчёты."], ["Как часто проходить?", "Раз в 2–4 недели — так виден прогресс."]]}, "kk": {"slug": "esep-dengeiin-tekseru", "title": "Баланың есеп деңгейін 5 минутта тексеру — тегін", "desc": "Тегін онлайн тексеру: 1–5 сынып бағдарламасы бойынша 15 мысал. Тақырыптар бойынша нәтиже, жауап жылдамдығы және нені жаттықтыру керегі туралы кеңестер. Тіркелусіз.", "h1": "Баланың есеп деңгейін 5 минутта тексеріңіз", "intro": ["Қысқа тексеру бала қай жерде сенімді санайтынын, қай жерде қиналатынын көрсетеді: қосу мен азайту, көбейту кестесі, бөлу, амалдар реті, сан қатарлары.", "Тек дұрыстығы емес, жылдамдығы да ескеріледі: бала дұрыс жауап берсе де ұзақ ойланса, есеп әлі автоматизмге жетпеген — бұл нәтижеде көрінеді."], "feat": ["Таңдалған сынып бағдарламасы бойынша 15 мысал", "Пайыз бен уақыт көрсетілген тақырыптық нәтиже", "Жылдамдық бағасы: автоматизм, сенімді немесе баяу", "Нақты кеңестер: қай жаттықтырғыш пен қай тақырыпты қосу керек", "Тіркелусіз; нәтижемен бөлісуге болады"], "how": ["Баланың сыныбын таңдаңыз", "Бала көмексіз, өзі шешсін", "Білмесе — «Білмеймін» батырмасы, бұл қалыпты жағдай", "Талдауды қарап, бір тақырыптан бастаңыз"], "faq": [["Қанша уақыт алады?", "Әдетте 3–6 минут."], ["Тіркелу керек пе?", "Жоқ. Тіркелу тек сабақтарды сақтау және есеп алу үшін керек."], ["Қаншалықты жиі өту керек?", "2–4 аптада бір рет — сонда жетістік көрінеді."]]}}], "ui": {"ru": {"lang": "ru", "other": "kk", "otherName": "Қазақша", "brand": "Tolqyn — тренажёры для детей", "feat": "Что внутри", "how": "Как заниматься", "faq": "Частые вопросы", "cta": "Открыть тренажёр", "cta2": "🎯 Проверить уровень за 5 минут", "more": "Другие тренажёры", "common": "Все тренажёры работают на казахском и русском, на телефоне и компьютере, даже без интернета. Родитель видит прогресс и раз в неделю получает отчёт в Telegram. Есть бесплатный пробный период.", "home": "На главную", "idxTitle": "Тренажёры для детей: счёт, чтение, логика — Tolqyn", "idxH1": "Онлайн-тренажёры для детей", "idxDesc": "Устный счёт, таблица умножения, ментальная арифметика, скорочтение, счёт для дошкольников, шахматы, судоку и тоғыз құмалақ — на казахском и русском."}, "kk": {"lang": "kk", "other": "ru", "otherName": "Русский", "brand": "Tolqyn — балаларға арналған жаттықтырғыштар", "feat": "Ішінде не бар", "how": "Қалай айналысу керек", "faq": "Жиі қойылатын сұрақтар", "cta": "Жаттықтырғышты ашу", "cta2": "🎯 Деңгейді 5 минутта тексеру", "more": "Басқа жаттықтырғыштар", "common": "Барлық жаттықтырғыштар қазақ және орыс тілдерінде, телефонда және компьютерде, тіпті интернетсіз де жұмыс істейді. Ата-ана жетістікті көріп, апта сайын Telegram-да есеп алады. Тегін сынақ кезеңі бар.", "home": "Басты бетке", "idxTitle": "Балаларға арналған жаттықтырғыштар: есеп, оқу, логика — Tolqyn", "idxH1": "Балаларға арналған онлайн жаттықтырғыштар", "idxDesc": "Ауызша есеп, көбейту кестесі, менталды арифметика, жылдам оқу, мектеп жасына дейінгілерге санау, шахмат, судоку және тоғыз құмалақ — қазақ және орыс тілдерінде."}}}
JSON, true); return $d; }
function seoSite(): string { $s = baseUrl(); return preg_match('~^https?://(127\.|localhost|192\.168\.)~', $s) ? $s : preg_replace('~^http://~', 'https://', $s); }
function seoData(): array {
  $d = seoDef(); $ov = json_decode(setting('seo', ''), true); if (!is_array($ov)) return $d;
  foreach (['ru', 'kk'] as $l) foreach ((array)($ov['ui'][$l] ?? []) as $k => $v) if (isset($d['ui'][$l][$k]) && !in_array($k, ['lang', 'other'], true) && is_string($v)) $d['ui'][$l][$k] = $v;
  foreach ($d['pages'] as &$p) foreach (['ru', 'kk'] as $l) { $o = $ov['pages'][$p['id']][$l] ?? null; if (is_array($o)) $p[$l] = seoClean($o, $p[$l]); }
  unset($p); return $d;
}
function seoClean(array $o, array $def): array {
  $s = fn($v, $n) => mb_substr(trim(preg_replace('/[\x00-\x1F]/u', ' ', (string)$v)), 0, $n);
  $L = fn($v, $n, $max) => array_values(array_filter(array_map(fn($x) => $s($x, $n), array_slice(is_array($v) ? $v : [], 0, $max)), fn($x) => $x !== ''));
  $r = ['slug' => $def['slug']];                                   // адрес страницы не меняется (его уже знает Google)
  foreach (['title' => 120, 'desc' => 300, 'h1' => 150] as $k => $n) $r[$k] = $s($o[$k] ?? $def[$k], $n) ?: $def[$k];
  $r['intro'] = $L($o['intro'] ?? $def['intro'], 1500, 8); $r['feat'] = $L($o['feat'] ?? $def['feat'], 400, 20); $r['how'] = $L($o['how'] ?? $def['how'], 400, 20);
  $r['faq'] = [];
  foreach (array_slice(is_array($o['faq'] ?? null) ? $o['faq'] : $def['faq'], 0, 20) as $qa) { $q = $s($qa[0] ?? '', 300); $a = $s($qa[1] ?? '', 1500); if ($q !== '' && $a !== '') $r['faq'][] = [$q, $a]; }
  return $r;
}
function seoMerge(array &$d, array $in): void {
  $id = (string)($in['id'] ?? ''); $data = is_array($in['data'] ?? null) ? $in['data'] : [];
  if ($id === '_ui') { foreach (['ru', 'kk'] as $l) foreach ((array)($data[$l] ?? []) as $k => $v) if (isset($d['ui'][$l][$k]) && !in_array($k, ['lang', 'other'], true) && is_string($v) && trim($v) !== '') $d['ui'][$l][$k] = mb_substr(trim($v), 0, 400); return; }
  foreach ($d['pages'] as &$p) if ($p['id'] === $id) foreach (['ru', 'kk'] as $l) if (is_array($data[$l] ?? null)) $p[$l] = seoClean($data[$l], $p[$l]);
  unset($p);
}
function seoBuild(array $d): array {
  $SITE = seoSite(); $e = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES);
  $CSS = '*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#16213a;color:#1c2233;line-height:1.6}
header{background:#0f1729;padding:12px 16px}header .w{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}header a{color:#fff;text-decoration:none;font-weight:800}header .l{color:#ffcf85;font-weight:700}
.w{max-width:860px;margin:0 auto}.hero{background:radial-gradient(circle at 20% 0%,#2b3b72 0,#16213a 70%);color:#fff;padding:34px 16px 30px}.hero h1{font-size:34px;line-height:1.2;margin:0 0 14px}.hero p{color:#d5dcf1;font-size:17px;margin:0 0 12px}
.cta{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}.btn{display:inline-block;background:#ffb84d;color:#3a2500;font-weight:800;border-radius:14px;padding:13px 20px;text-decoration:none}.btn2{display:inline-block;background:rgba(255,255,255,.14);color:#fff;font-weight:700;border-radius:14px;padding:13px 20px;text-decoration:none}
main{background:#f6f4ee;padding:26px 16px 40px}section{background:#fff;border-radius:18px;padding:18px 20px;margin-bottom:16px}h2{margin:0 0 10px;font-size:23px}ul,ol{padding-left:22px;margin:0}li{margin:6px 0}
details{border-top:1px solid #eceef3;padding:10px 0}details:first-of-type{border-top:0}summary{cursor:pointer;font-weight:700}
.more{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:8px}.more a{display:block;background:#f1f3f8;border-radius:12px;padding:10px 12px;color:#1e5fa8;text-decoration:none;font-weight:700}
.note{color:#5d6478}footer{color:#a9b3cf;text-align:center;padding:20px 16px;font-size:14px}footer a{color:#ffcf85}
@media(max-width:600px){.hero h1{font-size:27px}}';
  $page = function ($lang, $title, $desc, $url, $alt, $body, $ld = null) use ($d, $SITE, $e, $CSS) {
    $u = $d['ui'][$lang];
    return "<!DOCTYPE html>\n<html lang=\"$lang\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">\n<title>{$e($title)}</title><meta name=\"description\" content=\"{$e($desc)}\">\n" .
      "<link rel=\"canonical\" href=\"$url\"><link rel=\"alternate\" hreflang=\"$lang\" href=\"$url\"><link rel=\"alternate\" hreflang=\"{$u['other']}\" href=\"$alt\">\n" .
      "<meta property=\"og:type\" content=\"article\"><meta property=\"og:title\" content=\"{$e($title)}\"><meta property=\"og:description\" content=\"{$e($desc)}\"><meta property=\"og:url\" content=\"$url\"><meta property=\"og:image\" content=\"{$SITE}og.png\"><meta name=\"twitter:card\" content=\"summary_large_image\">\n" .
      "<link rel=\"icon\" href=\"/icon-192.png\"><style>$CSS</style>" . ($ld ? '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' : '') . "</head>\n" .
      "<body><header><div class=\"w\"><a href=\"/?src=seo\">🎓 Tolqyn</a><a class=\"l\" href=\"$alt\">{$e($u['otherName'])}</a></div></header>$body\n" .
      "<footer><a href=\"/?src=seo\">{$e($u['brand'])}</a> · <a href=\"{$SITE}learn/$lang/\">{$e($u['more'])}</a></footer></body></html>";
  };
  $out = [];
  foreach (['ru', 'kk'] as $lang) {
    $u = $d['ui'][$lang]; $other = $u['other'];
    foreach ($d['pages'] as $p) {
      $c = $p[$lang]; $url = "{$SITE}learn/$lang/{$c['slug']}.html"; $alt = "{$SITE}learn/$other/{$p[$other]['slug']}.html";
      $go = "/?go={$p['go']}&src=seo"; $chk = $p['go'] === 'check'; $ctaT = $chk ? $u['cta2'] : $u['cta'];
      $more = ''; foreach ($d['pages'] as $x) if ($x['id'] !== $p['id']) $more .= '<a href="' . $x[$lang]['slug'] . '.html">' . $e($x[$lang]['h1']) . '</a>';
      $body = '<div class="hero"><div class="w"><h1>' . $e($c['h1']) . '</h1>' . implode('', array_map(fn($x) => '<p>' . $e($x) . '</p>', $c['intro'])) . "\n" .
        '<div class="cta"><a class="btn" href="' . $e($go) . '">' . $e($ctaT) . '</a>' . ($chk ? '' : '<a class="btn2" href="/?go=check&amp;src=seo">' . $e($u['cta2']) . '</a>') . "</div></div></div>\n" .
        '<main><div class="w"><section><h2>' . $e($u['feat']) . '</h2><ul>' . implode('', array_map(fn($x) => '<li>' . $e($x) . '</li>', $c['feat'])) . "</ul></section>\n" .
        '<section><h2>' . $e($u['how']) . '</h2><ol>' . implode('', array_map(fn($x) => '<li>' . $e($x) . '</li>', $c['how'])) . '</ol><p class="note" style="margin:12px 0 0">' . $e($u['common']) . "</p></section>\n" .
        '<section><h2>' . $e($u['faq']) . '</h2>' . implode('', array_map(fn($qa) => '<details><summary>' . $e($qa[0]) . '</summary><p>' . $e($qa[1]) . '</p></details>', $c['faq'])) . "</section>\n" .
        '<section><h2>' . $e($u['more']) . '</h2><div class="more">' . $more . "</div></section>\n" .
        '<div class="cta" style="justify-content:center"><a class="btn" href="' . $e($go) . '">' . $e($ctaT) . '</a></div></div></main>';
      $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($qa) => ['@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]]], $c['faq'])];
      $out["learn/$lang/{$c['slug']}.html"] = $page($lang, $c['title'], $c['desc'], $url, $alt, $body, $c['faq'] ? $ld : null);
    }
    $url = "{$SITE}learn/$lang/"; $alt = "{$SITE}learn/$other/";
    $links = ''; foreach ($d['pages'] as $x) $links .= '<a href="' . $x[$lang]['slug'] . '.html">' . $e($x[$lang]['h1']) . '</a>';
    $body = '<div class="hero"><div class="w"><h1>' . $e($u['idxH1']) . '</h1><p>' . $e($u['idxDesc']) . '</p><p>' . $e($u['common']) . "</p>\n" .
      '<div class="cta"><a class="btn" href="/?src=seo">' . $e($u['home']) . '</a><a class="btn2" href="/?go=check&amp;src=seo">' . $e($u['cta2']) . "</a></div></div></div>\n" .
      '<main><div class="w"><section><div class="more">' . $links . '</div></section></div></main>';
    $out["learn/$lang/index.html"] = $page($lang, $u['idxTitle'], $u['idxDesc'], $url, $alt, $body);
  }
  return $out;
}
function seoWrite(array $d): array {
  $n = 0; $err = '';
  foreach (seoBuild($d) as $rel => $html) {
    $f = __DIR__ . '/' . $rel; $dir = dirname($f);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { $err = 'не удалось создать папку ' . $dir; break; }
    if (@file_put_contents($f, $html) === false) { $err = 'нет прав на запись в ' . $f; break; }
    $n++;
  }
  return ['n' => $n, 'err' => $err];
}

/* ---- подписки (варианты доступа): «Полная» есть всегда, свои — до 8; у каждой свои тарифы и свой столбец в «Кому что показывать» ---- */
function subsCfg(bool $reset = false): array {
  static $c = null; if ($reset) $c = null; if ($c !== null) return $c;
  $m = json_decode(setting('subs', ''), true); $out = []; $ids = [];
  foreach (is_array($m) ? $m : [] as $x) {
    $id = (string)($x['id'] ?? ''); if (!preg_match('/^(full|s[0-9]{1,8})$/', $id) || in_array($id, $ids, true) || count($out) >= 8) continue;
    $ids[] = $id; $out[] = ['id' => $id, 'ru' => navStr($x['ru'] ?? '', 30), 'kk' => navStr($x['kk'] ?? '', 30), 'e' => navEmo($x['e'] ?? '')];
  }
  $full = array_values(array_filter($out, fn($x) => $x['id'] === 'full'));
  $f = $full ? $full[0] : ['id' => 'full', 'ru' => '', 'kk' => '', 'e' => ''];
  if ($f['ru'] === '') $f['ru'] = 'Полная'; if ($f['kk'] === '') $f['kk'] = 'Толық'; if ($f['e'] === '') $f['e'] = '⭐';
  $rest = array_values(array_filter($out, fn($x) => $x['id'] !== 'full'));
  foreach ($rest as &$r) { if ($r['ru'] === '') $r['ru'] = 'Подписка'; if ($r['kk'] === '') $r['kk'] = $r['ru']; if ($r['e'] === '') $r['e'] = '🎟'; } unset($r);
  return $c = array_merge([$f], $rest);
}
function subOk($id): string { $id = (string)$id; foreach (subsCfg() as $x) if ($x['id'] === $id) return $id; return 'full'; }
function subName($id, string $lang = 'ru'): string { foreach (subsCfg() as $x) if ($x['id'] === subOk($id)) return $x['e'] . ' ' . ($lang === 'kk' ? $x['kk'] : $x['ru']); return ''; }
function audOf(?array $u): string { if (!$u) return 'g'; if ($u['role'] === 'admin') return 'a'; $a = access($u); if (!$a['active']) return 'f'; return $a['sub'] === 'full' ? 'p' : 'p_' . $a['sub']; }
function accLevel(string $k, ?array $u): string { $a = audOf($u); if ($a === 'a') return 'open'; $c = accCfg()[$k] ?? []; return $c[$a] ?? $c['p'] ?? 'open'; }
function menuAllowed(string $k, ?array $u): bool { return in_array(accLevel($k, $u), ['open', 'demo'], true); }

/* ---- доступ к играм-наградам на сервере (то же правило, что в index.html → isLocked) ---- */
function gameAllowed(?array $u, string $game): bool {
  global $P;
  if (!$u) return setting('guest_games', '0') === '1';
  if ($u['role'] === 'admin') return true;
  if (!empty($u['games_open'])) return true;
  if (setting('unlock_on', '1') !== '1') return true;
  $need = max(1, min(10, (int)setting('unlock_' . $game, ['logic' => '3', 'chess' => '4', 'togyz' => '5'][$game])));
  $studs = q("SELECT s.id, s.games_open, o.games_open o_open, x.games_open x_open FROM {$P}students s LEFT JOIN {$P}users o ON o.id = s.owner_id LEFT JOIN {$P}users x ON x.id = s.user_id WHERE s.owner_id = ? OR s.user_id = ?", [$u['id'], $u['id']])->fetchAll();
  foreach ($studs as $s) {
    if ((int)$s['games_open'] || (int)$s['o_open'] || (int)$s['x_open']) return true;
    if (levelOf(gameAgg((int)$s['id'])['xp']) >= $need) return true;
  }
  return false;
}

/* ================= разбор ошибок и советы ================= */
function AT(string $lang, string $k, ...$a) {
  static $T = [
    'ru' => [
      'h_find' => 'Разбор ошибок', 'h_tips' => 'Что сделать',
      'e_time' => 'не успевает ответить', 'e_carry' => 'переход через десяток', 'e_table' => 'путает ответы таблицы умножения', 'e_sign' => 'перепутал действие',
      'e_inverse' => 'примеры с пропуском (□ + 5 = 12)', 'e_slip' => 'ошибка на 1–2', 'e_swap' => 'переставил цифры', 'e_other' => 'другие',
      'errs' => '± Ошибки в устном счёте (%d): %s', 'ex' => '%s: ответ %s вместо %s', 'ex_t' => '%s: время вышло',
      'tables' => '± Таблица умножения: чаще ошибается на %s', 'pace' => '± Темп: %s с на пример (было %s)', 'acc_lo' => '± Точность %d%% — задания пока слишком сложные',
      't_time' => 'Не успевает за таймером. Увеличьте время на пример или отключите таймер: сначала точность, скорость придёт сама.',
      't_carry' => 'Ошибки при переходе через десяток (38 + 5). Объясните «сначала до круглого»: 38 + 2 = 40, потом + 3. Потренируйте 2–3 дня только сложение и вычитание с переходом.',
      't_table' => 'Путает соседние ответы таблицы (7×8 и 7×7). Включайте режим «Мои ошибки» и учите по 1–2 столбика, проговаривая пример вслух целиком.',
      't_sign' => 'Иногда делает не то действие (плюс вместо минуса). Это невнимательность: пусть перед ответом называет знак вслух.',
      't_inverse' => 'Трудно даются примеры с пропуском. Покажите связь: «какое число плюс 5 даёт 12?» → 12 − 5 = 7. Решите несколько таких вместе на бумаге.',
      't_slip' => 'Много ошибок «на единицу» — считает в спешке. Лучше 10 примеров спокойно, чем 30 наспех.',
      't_swap' => 'Переставляет цифры (54 вместо 45). Попросите произносить ответ словами («сорок пять») перед вводом.',
      't_acc_lo' => 'Сейчас слишком сложно. Уменьшите диапазон чисел или количество примеров — верных ответов должно быть 80% и больше.',
      't_acc_hi' => 'Уровень освоен (точность %d%%). Можно усложнить: больший диапазон, новое действие или режим с пропусками.',
      'f_direct' => 'просто', 'f_brother' => 'через 5', 'f_friend' => 'через 10', 'f_family' => 'через 5 и 10',
      'ab_f' => '🧮 Абакус: ошибки в примерах «%s» — %d из %d', 'ab_hint' => '🧮 Подсказки взяты в %d%% заданий', 'ab_fail' => '🧮 Не сдано уроков: %d из %d',
      't_ab_direct' => 'На абакусе ошибается даже в простых примерах. Пусть двигает косточки медленно и проговаривает: «ставлю 3, прибавляю 1».',
      't_ab_brother' => 'Абакус: трудно даются формулы «через 5». Повторите урок с этими формулами, нажимая «Показать» — тренажёр покажет каждое движение.',
      't_ab_friend' => 'Абакус: трудно даются формулы «через 10» (+9 = +10 − 1). Повторите этот урок с подсказками, затем без них.',
      't_ab_family' => 'Абакус: трудно даются формулы «через 5 и 10». Это самая сложная тема — вернитесь к урокам «через 5» и «через 10» и закрепите их отдельно.',
      't_ab_hint' => 'Часто берёт подсказки. Договоритесь: сначала попытка самому, подсказка — только после ошибки.',
      't_ab_fail' => 'Абакус: несколько уроков не сданы. Вернитесь на предыдущий урок — лучше закрепить, чем идти дальше с пробелами.',
      'rd' => '📖 Понимание прочитанного: %d%% при %d сл/мин', 'sch' => '🔢 Шульте: в среднем %s ошибки за таблицу', 'blz' => '⚡ «Минута счёта»: %d%% ответов с ошибкой', 'fl' => '⚡ Флеш-счёт и цепочки: верно %d%%',
      't_rd' => 'Читает быстро, но плохо понимает. Снизьте скорость, после текста просите пересказать в 2–3 предложениях — понимание важнее слов в минуту.',
      't_sch' => 'В таблицах Шульте много ошибок. Пусть смотрит в центр и ищет числа взглядом, не торопясь. Начните с таблицы поменьше.',
      't_blz' => 'В «Минуте счёта» много ошибок — спешит ради количества. Скажите, что ошибка отнимает больше, чем один медленный ответ.',
      't_fl' => 'Флеш-счёт пока сложен. Уменьшите скорость показа или количество чисел.',
      't_reg' => 'Занятия были всего %d %s. 10 минут каждый день дают больше, чем час раз в неделю.',
      'ok' => 'Серьёзных проблем не видно — так держать!', 'days' => ['день', 'дня', 'дней'],
    ],
    'kk' => [
      'h_find' => 'Қателерді талдау', 'h_tips' => 'Не істеу керек',
      'e_time' => 'жауап беруге үлгермейді', 'e_carry' => 'ондықтан өту', 'e_table' => 'көбейту кестесінің жауаптарын шатастырады', 'e_sign' => 'амалды шатастырды',
      'e_inverse' => 'бос орны бар мысалдар (□ + 5 = 12)', 'e_slip' => '1–2-ге қателік', 'e_swap' => 'цифрлардың орнын ауыстырды', 'e_other' => 'басқалары',
      'errs' => '± Ауызша есептегі қателер (%d): %s', 'ex' => '%s: %s жауабы (дұрысы %s)', 'ex_t' => '%s: уақыт бітті',
      'tables' => '± Көбейту кестесі: көбіне %s қатесі', 'pace' => '± Қарқын: бір мысалға %s с (бұрын %s)', 'acc_lo' => '± Дәлдік %d%% — тапсырмалар әзірге тым қиын',
      't_time' => 'Таймерге үлгермейді. Бір мысалға уақытты көбейтіңіз немесе таймерді өшіріңіз: алдымен дәлдік, жылдамдық кейін келеді.',
      't_carry' => 'Ондықтан өткенде қателеседі (38 + 5). «Алдымен толық ондыққа дейін» тәсілін түсіндіріңіз: 38 + 2 = 40, сосын + 3. 2–3 күн тек ондықтан өтетін мысалдарды жаттықтырыңыз.',
      't_table' => 'Кестедегі көрші жауаптарды шатастырады (7×8 және 7×7). «Менің қателерім» режимін қосып, 1–2 бағаннан мысалды дауыстап толық айтып жаттаңыз.',
      't_sign' => 'Кейде басқа амалды орындайды (азайтудың орнына қосу). Бұл зейінсіздік: жауап алдында амал белгісін дауыстап айтсын.',
      't_inverse' => 'Бос орны бар мысалдар қиын. Байланысын көрсетіңіз: «қай сан мен 5-тің қосындысы 12?» → 12 − 5 = 7. Бірнешеуін қағазда бірге шығарыңыз.',
      't_slip' => '«Бір санға» қателер көп — асығып санайды. 30 мысалды асығыс шығарғаннан 10 мысалды сабырмен шығарған жақсы.',
      't_swap' => 'Цифрлардың орнын ауыстырады (45 орнына 54). Енгізер алдында жауапты сөзбен айтсын («қырық бес»).',
      't_acc_lo' => 'Қазір тым қиын. Сандар ауқымын немесе мысал санын азайтыңыз — дұрыс жауаптар 80% және одан көп болуы керек.',
      't_acc_hi' => 'Деңгей меңгерілді (дәлдік %d%%). Күрделендіруге болады: үлкенірек ауқым, жаңа амал немесе бос орны бар режим.',
      'f_direct' => 'тікелей', 'f_brother' => '5 арқылы', 'f_friend' => '10 арқылы', 'f_family' => '5 және 10 арқылы',
      'ab_f' => '🧮 Абакус: «%s» мысалдарындағы қателер — %d / %d', 'ab_hint' => '🧮 Тапсырмалардың %d%%-ында кеңес алынды', 'ab_fail' => '🧮 Тапсырылмаған сабақтар: %d / %d',
      't_ab_direct' => 'Абакуста қарапайым мысалдарда да қателеседі. Тастарды баяу жылжытып, дауыстап айтсын: «3 қоямын, 1 қосамын».',
      't_ab_brother' => 'Абакус: «5 арқылы» формулалары қиын. Осы формулалары бар сабақты «Көрсету» батырмасымен қайталаңыз — тренажёр әр қимылды көрсетеді.',
      't_ab_friend' => 'Абакус: «10 арқылы» формулалары қиын (+9 = +10 − 1). Осы сабақты алдымен кеңеспен, сосын кеңессіз қайталаңыз.',
      't_ab_family' => 'Абакус: «5 және 10 арқылы» формулалары қиын. Бұл ең күрделі тақырып — «5 арқылы» және «10 арқылы» сабақтарына оралып, оларды бөлек бекітіңіз.',
      't_ab_hint' => 'Кеңесті жиі алады. Келісіп алыңыз: алдымен өзі тырыссын, кеңес — тек қателескеннен кейін.',
      't_ab_fail' => 'Абакус: бірнеше сабақ тапсырылмады. Алдыңғы сабаққа оралыңыз — олқылықпен әрі қарай жүргеннен бекіткен жақсы.',
      'rd' => '📖 Оқығанды түсіну: %d%% (%d сөз/мин)', 'sch' => '🔢 Шульте: бір кестеге орта есеппен %s қате', 'blz' => '⚡ «Есеп минуты»: жауаптардың %d%%-ы қате', 'fl' => '⚡ Флеш-есеп және тізбектер: дұрысы %d%%',
      't_rd' => 'Жылдам оқиды, бірақ нашар түсінеді. Жылдамдықты азайтып, мәтіннен кейін 2–3 сөйлеммен мазмұндауын сұраңыз — түсіну минутына сөз санынан маңызды.',
      't_sch' => 'Шульте кестелерінде қате көп. Ортасына қарап, сандарды асықпай көзбен іздесін. Кішірек кестеден бастаңыз.',
      't_blz' => '«Есеп минутында» қате көп — сан үшін асығады. Бір қате бір баяу жауаптан көп ұпай алатынын айтыңыз.',
      't_fl' => 'Флеш-есеп әзірге қиын. Көрсету жылдамдығын немесе сандар санын азайтыңыз.',
      't_reg' => 'Сабақ небәрі %d %s болды. Аптасына бір сағаттан гөрі күн сайын 10 минут көбірек нәтиже береді.',
      'ok' => 'Елеулі қиындық байқалмайды — осылай жалғастырыңыз!', 'days' => ['күн', 'күн', 'күн'],
    ],
  ];
  $s = $T[$lang][$k] ?? $T['ru'][$k];
  return $a ? vsprintf($s, $a) : $s;
}
function isTableProduct(int $g): bool { for ($i = 2; $i <= 10; $i++) if ($g % $i === 0 && $g / $i >= 2 && $g / $i <= 10) return true; return false; }
// тип ошибки в примере устного счёта: {op, a, b, c, h — что спрятано, g — ответ ребёнка или null, если вышло время}
function mathErrType(array $e): string {
  $op = (string)($e['op'] ?? ''); $a = (int)($e['a'] ?? 0); $b = (int)($e['b'] ?? 0); $c = (int)($e['c'] ?? 0); $h = (string)($e['h'] ?? 'c');
  $ans = ['a' => $a, 'b' => $b, 'c' => $c][$h] ?? $c;
  if (!array_key_exists('g', $e) || $e['g'] === null) return 'time';
  $g = (int)$e['g']; $d = abs($g - $ans);
  if ($d === 0) return 'other';
  if ($h !== 'c') {   // сделал прямое действие вместо обратного
    $direct = [
      'add' => $h === 'a' ? $c + $b : $c + $a,
      'sub' => $h === 'a' ? $c - $b : $a + $c,
      'mul' => $h === 'a' ? $c * $b : $c * $a,
      'div' => $h === 'a' ? ($b ? intdiv($c, $b) : null) : $a * $c,
    ][$op] ?? null;
    if ($direct !== null && $g === $direct) return 'inverse';
  }
  $sa = (string)abs($ans);
  if (strlen($sa) >= 2 && $g >= 0 && strrev($sa) === (string)$g) return 'swap';
  if (($op === 'add' || $op === 'sub') && in_array($d, [10, 100, 1000], true)) return 'carry';
  if ($h === 'c' && $d > 1) {
    $alt = ['add' => [$a - $b], 'sub' => [$a + $b], 'mul' => [$a + $b], 'div' => [$a - $b, $a * $b]][$op] ?? [];
    if (in_array($g, $alt, true)) return 'sign';
  }
  if ($op === 'mul' && $h === 'c' && $d > 1 && ($d === $a || $d === $b || ($a <= 10 && $b <= 10 && $g > 0 && isTableProduct($g)))) return 'table';
  if ($op === 'div' && $d === 1) return 'table';
  if ($d <= 2) return 'slip';
  return $h !== 'c' ? 'inverse' : 'other';
}
function mathExText(array $e, string $lang): string {
  $sg = ['add' => '+', 'sub' => '−', 'mul' => '×', 'div' => '÷'][(string)($e['op'] ?? '')] ?? '?';
  $h = (string)($e['h'] ?? 'c'); $v = ['a' => (int)($e['a'] ?? 0), 'b' => (int)($e['b'] ?? 0), 'c' => (int)($e['c'] ?? 0)];
  $x = fn($k) => $k === $h ? '□' : (string)$v[$k];
  $ex = $h === 'c' ? $x('a') . " $sg " . $x('b') : $x('a') . " $sg " . $x('b') . ' = ' . $x('c');
  if (!array_key_exists('g', $e) || $e['g'] === null) return AT($lang, 'ex_t', $ex);
  return AT($lang, 'ex', $ex, (string)(int)$e['g'], (string)$v[$h] ?? '');
}
// общий разбор за период: ['find' => [...], 'tips' => [...], 'n' => занятий, 'days' => дней]
function analyze(int $sid, string $lang, int $from, int $to): array {
  global $P;
  $find = []; $tips = []; $days = []; $n = 0;
  $m = ['ex' => 0, 'ok' => 0, 'ms' => 0, 'pex' => 0, 'pms' => 0, 'errs' => [], 'withErr' => 0];
  $ab = ['n' => 0, 'tasks' => 0, 'hint' => 0, 'fail' => 0, 'f' => []];
  $fs = ['cmp' => [], 'wpm' => [], 'sch' => [], 'blz' => [0, 0], 'fl' => [0, 0]];
  $pfrom = $from - ($to - $from);
  foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 1500", [$sid])->fetchAll() as $r) {
    $d = json_decode($r['data'], true); if (!is_array($d)) continue; $t = (int)($d['date'] ?? 0);
    if ($r['app'] === 'math' && $t >= $pfrom && $t < $from) { $m['pex'] += (int)($d['total'] ?? 0); $m['pms'] += (int)($d['time'] ?? 0); continue; }
    if ($t < $from || $t >= $to) continue;
    $n++; $days[date('Y-m-d', intdiv($t, 1000))] = 1;
    if ($r['app'] === 'math') {
      $m['ex'] += (int)($d['total'] ?? 0); $m['ok'] += (int)($d['correct'] ?? 0); $m['ms'] += (int)($d['time'] ?? 0);
      if (isset($d['err']) && is_array($d['err'])) { $m['withErr']++; foreach ($d['err'] as $e) if (is_array($e)) $m['errs'][] = $e; }
    } elseif ($r['app'] === 'abacus') {
      $ab['n']++; if ((int)($d['stars'] ?? 0) === 0) $ab['fail']++;
      if (isset($d['n'])) { $ab['tasks'] += (int)$d['n']; $ab['hint'] += (int)($d['hint'] ?? 0); }
      foreach ((array)($d['f'] ?? []) as $k => $v) if (is_array($v) && count($v) === 2) { $ab['f'][$k][0] = ($ab['f'][$k][0] ?? 0) + (int)$v[0]; $ab['f'][$k][1] = ($ab['f'][$k][1] ?? 0) + (int)$v[1]; }
    } else {
      $ex = (string)($d['ex'] ?? '');
      if (($ex === 'speed' || $ex === 'rsvp') && isset($d['cmp']) && $d['cmp'] !== null) { $fs['cmp'][] = (int)$d['cmp']; $fs['wpm'][] = (int)($d['value'] ?? 0); }
      elseif ($ex === 'schulte' && isset($d['bad'])) $fs['sch'][] = (int)$d['bad'];
      elseif ($ex === 'blitz' && isset($d['bad'])) { $fs['blz'][0] += (int)($d['ok'] ?? 0); $fs['blz'][1] += (int)$d['bad']; }
      elseif (($ex === 'flash' || $ex === 'chain') && isset($d['n'])) { $fs['fl'][0] += (int)($d['ok'] ?? 0); $fs['fl'][1] += (int)$d['n']; }
    }
  }
  $prio = [];   // советы с весом — показываем самые важные
  // --- устный счёт
  if ($m['ex']) {
    $acc = (int)round($m['ok'] / $m['ex'] * 100);
    if ($m['errs']) {
      $by = [];
      foreach ($m['errs'] as $e) { $ty = mathErrType($e); $by[$ty][] = $e; }
      uksort($by, fn($x, $y) => (($x === 'other') <=> ($y === 'other')) ?: (count($by[$y]) <=> count($by[$x])));
      $parts = [];
      foreach (array_slice($by, 0, 3, true) as $ty => $list) $parts[] = AT($lang, 'e_' . $ty) . ' — ' . count($list) . ' (' . mathExText($list[0], $lang) . ')';
      $find[] = [AT($lang, 'errs', count($m['errs']), implode('; ', $parts)), 50];
      foreach ($by as $ty => $list) if ($ty !== 'other' && (count($list) >= 2 || count($list) / count($m['errs']) >= .4)) $prio['t_' . $ty] = count($list) * 10;
    }
    // слабые столбики таблицы (накопленная статистика)
    $r = q("SELECT data FROM {$P}states WHERE student_id = ? AND app = 'math'", [$sid])->fetch();
    $facts = $r ? (json_decode($r['data'], true)['facts'] ?? []) : [];
    $tb = [];
    if (is_array($facts)) foreach ($facts as $fx => $f) { $p = explode(':', (string)$fx); if (count($p) === 3 && ($p[0] === 'mul' || $p[0] === 'div') && (int)($f['lvl'] ?? 0) >= 2) { $k = (int)$p[1]; $tb[$k] = ($tb[$k] ?? 0) + 1; } }
    arsort($tb); $tb = array_keys(array_filter($tb, fn($c) => $c >= 2));
    if ($tb) { $find[] = [AT($lang, 'tables', implode(', ', array_map(fn($k) => "×$k", array_slice($tb, 0, 3)))), 16]; $prio['t_table'] = max($prio['t_table'] ?? 0, 15); }
    if ($m['pex'] >= 10 && $m['ex'] >= 10) {
      $sp = $m['ms'] / $m['ex'] / 1000; $pp = $m['pms'] / $m['pex'] / 1000;
      if (abs($sp - $pp) >= .3) $find[] = [AT($lang, 'pace', str_replace('.', ',', (string)round($sp, 1)), str_replace('.', ',', (string)round($pp, 1))), 3];
    }
    if ($m['ex'] >= 10 && $acc < 70) { $find[] = [AT($lang, 'acc_lo', $acc), 100]; $prio['t_acc_lo'] = 100; }
    elseif ($m['ex'] >= 30 && $acc >= 95) $prio['t_acc_hi|' . $acc] = 5;
  }
  // --- ментальная арифметика
  if ($ab['n']) {
    foreach (['family', 'friend', 'brother', 'direct'] as $k) {
      [$tot, $bad] = $ab['f'][$k] ?? [0, 0];
      if ($tot >= 3 && $bad / $tot >= .3) { $find[] = [AT($lang, 'ab_f', AT($lang, 'f_' . $k), $bad, $tot), 30 + $bad]; $prio['t_ab_' . $k] = 30 + $bad; }
    }
    if ($ab['tasks'] >= 6 && $ab['hint'] / $ab['tasks'] >= .35) { $find[] = [AT($lang, 'ab_hint', (int)round($ab['hint'] / $ab['tasks'] * 100)), 20]; $prio['t_ab_hint'] = 20; }
    if ($ab['fail'] >= 2) { $find[] = [AT($lang, 'ab_fail', $ab['fail'], $ab['n']), 25]; $prio['t_ab_fail'] = 25; }
  }
  // --- быстрый счёт и скорочтение
  if ($fs['cmp']) { $c = (int)round(array_sum($fs['cmp']) / count($fs['cmp'])); if ($c < 67) { $find[] = [AT($lang, 'rd', $c, (int)round(array_sum($fs['wpm']) / count($fs['wpm']))), 40]; $prio['t_rd'] = 40; } }
  if (count($fs['sch']) >= 2) { $c = array_sum($fs['sch']) / count($fs['sch']); if ($c >= 2) { $find[] = [AT($lang, 'sch', str_replace('.', ',', (string)round($c, 1))), 15]; $prio['t_sch'] = 15; } }
  if (array_sum($fs['blz']) >= 10) { $c = (int)round($fs['blz'][1] / array_sum($fs['blz']) * 100); if ($c >= 20) { $find[] = [AT($lang, 'blz', $c), 18]; $prio['t_blz'] = 18; } }
  if ($fs['fl'][1] >= 5) { $c = (int)round($fs['fl'][0] / $fs['fl'][1] * 100); if ($c < 60) { $find[] = [AT($lang, 'fl', $c), 12]; $prio['t_fl'] = 12; } }
  // --- регулярность
  $nd = count($days);
  if ($n && $nd <= 2 && ($to - $from) >= 7 * DAY) $prio['t_reg'] = 8;
  arsort($prio);
  foreach ($prio as $k => $w) {
    if ($k === 't_reg') $tips[] = AT($lang, 't_reg', $nd, (function ($f, $n) { $a = $n % 10; $b = $n % 100; return $f[($a === 1 && $b !== 11) ? 0 : (($a >= 2 && $a <= 4 && ($b < 10 || $b >= 20)) ? 1 : 2)]; })(AT($lang, 'days'), $nd));
    elseif (strpos($k, 't_acc_hi|') === 0) $tips[] = AT($lang, 't_acc_hi', (int)substr($k, 9));
    else $tips[] = AT($lang, $k);
  }
  usort($find, fn($x, $y) => $y[1] <=> $x[1]);
  $find = array_column($find, 0);
  if (!$find && $n >= 3) $find[] = AT($lang, 'ok');
  return ['find' => $find, 'tips' => $tips, 'n' => $n, 'days' => $nd];
}
// отчёт для одного аккаунта: по каждому ребёнку/ученику; возвращает список сообщений (Telegram — до 4096 знаков)
function buildReport(array $u): array {
  global $P;
  $lang = $u['tg_lang'] === 'kk' ? 'kk' : 'ru';
  $to = now(); $from = $to - 7 * DAY; $pfrom = $from - 7 * DAY;
  $mo = L($lang, 'months');
  $fd = (int)date('j', intdiv($from + DAY, 1000)); $fm = (int)date('n', intdiv($from + DAY, 1000)); $td = (int)date('j', intdiv($to, 1000)); $tm = (int)date('n', intdiv($to, 1000));
  $range = $fm === $tm ? "{$fd}–{$td} " . $mo[$tm - 1] : "$fd " . $mo[$fm - 1] . " – $td " . $mo[$tm - 1];
  $head = L($lang, 'title', $range);
  $blocks = [];
  $studs = q("SELECT id, name, grp, owner_id FROM {$P}students WHERE owner_id = ? OR user_id = ? ORDER BY grp, name", [$u['id'], $u['id']])->fetchAll();
  foreach ($studs as $s) {
    $w = weekStats((int)$s['id'], $from, $to); $p = weekStats((int)$s['id'], $pfrom, $from);
    $b = '👤 <b>' . htmlspecialchars($s['name']) . '</b>' . ($s['grp'] !== '' ? ' · ' . htmlspecialchars($s['grp']) : '');
    if (!$w['n']) { $blocks[] = $b . "\n" . L($lang, 'none'); continue; }
    $b .= "\n" . L($lang, 'days', $w['days'], $w['n']);
    if ($w['math']) {
      $acc = $w['ex'] ? (int)round($w['ok'] / $w['ex'] * 100) : 0;
      $line = L($lang, 'math', $w['math'], plural($lang, 'tests', $w['math']), $w['ex'], plural($lang, 'ex', $w['ex']), $acc);
      if ($p['ex']) { $pacc = (int)round($p['ok'] / $p['ex'] * 100); if ($acc !== $pacc) $line .= L($lang, $acc > $pacc ? 'up' : 'down', abs($acc - $pacc)); }
      $b .= "\n" . $line;
    }
    if ($w['fast']) $b .= "\n" . L($lang, 'fast', $w['fast'], plural($lang, 'sess', $w['fast']));
    if ($w['wpm']) $b .= "\n" . L($lang, 'wpm', $w['wpm']) . ($w['wpm'] > $p['wpm'] && $p['wpm'] ? L($lang, 'wpm_best') : '');
    if ($w['schulte']) $b .= "\n" . L($lang, 'schulte', $w['schulte']);
    if ($w['ab']) $b .= "\n" . L($lang, 'abacus', $w['ab'], plural($lang, 'les', $w['ab'])) . ($w['ab_level'] >= 0 ? L($lang, 'ab_lvl', $w['ab_level']) : '');
    if ($w['tn']) $b .= "\n" . L($lang, 'tiny', $w['tn'], $w['tn_st']);
    if ($w['wr']) $b .= "\n" . L($lang, 'write', $w['wr'], $w['wr_st']);
    if ($w['tq']) $b .= "\n" . L($lang, 'togyz', $w['tq']) . ($w['tq_g'] ? L($lang, 'tq_g', $w['tq_g'], $w['tq_w']) : '');
    if ($w['lg']) $b .= "\n" . L($lang, 'logic', $w['lg']) . ($w['lg_sd'] || $w['lg_kk'] ? L($lang, 'lg_s', $w['lg_sd'], $w['lg_kk']) : '');
    if ($w['ch']) $b .= "\n" . L($lang, 'chess', $w['ch']) . ($w['ch_lv'] ? L($lang, 'ch_lv', $w['ch_lv']) : '') . ($w['ch_pz'] ? L($lang, 'ch_pz', $w['ch_pz']) : '') . ($w['ch_g'] ? L($lang, 'ch_g', $w['ch_g'], $w['ch_w']) : '');
    $g = gameAgg((int)$s['id']); [$cur, $best] = streakOf($g['days']); $lv = levelOf($g['xp']);
    $b .= "\n" . L($lang, 'lvl', $lv, L($lang, 'lvln')[$lv - 1], $g['xp'], xpBetween((int)$s['id'], $from, $to));
    if ($cur >= 2) $b .= "\n" . L($lang, 'streak', $cur, plural($lang, 'dn', $cur)) . ($best > $cur ? L($lang, 'streak_best', $best) : '');
    foreach (tasksOfStudent($s, now() - 7 * DAY) as $tk) {
      $dn = taskDone($tk, (int)$s['id']);
      $b .= "\n" . L($lang, 'task', htmlspecialchars($tk['note'] !== '' ? $tk['note'] : L($lang, 'app_' . $tk['app'])), min($dn, (int)$tk['cnt']), (int)$tk['cnt'])
          . ($dn >= (int)$tk['cnt'] ? L($lang, 'task_ok') : L($lang, 'task_late', date('d.m', intdiv((int)$tk['due'], 1000))));
    }
    $weak = weakOf((int)$s['id']);
    if ($weak) $b .= "\n" . L($lang, 'weak', implode(', ', $weak));
    $an = analyze((int)$s['id'], $lang, $from, $to);
    if ($an['find']) $b .= "\n🔍 <b>" . AT($lang, 'h_find') . "</b>\n" . implode("\n", array_map(fn($x) => '• ' . htmlspecialchars($x), array_slice($an['find'], 0, 5)));
    if ($an['tips']) $b .= "\n💡 <b>" . AT($lang, 'h_tips') . "</b>\n" . implode("\n", array_map(fn($x) => '— ' . htmlspecialchars($x), array_slice($an['tips'], 0, 3)));
    if ($w['days'] >= 5) $b .= "\n" . L($lang, 'great');
    $blocks[] = $b;
  }
  $acc = access($u); $tail = '';
  if ($u['role'] !== 'admin') {
    if (!$acc['active']) $tail = L($lang, 'expired');
    elseif ($acc['until'] && $acc['until'] - now() < 7 * DAY) $tail = L($lang, 'until', date('d.m.Y', intdiv((int)$acc['until'], 1000)));
  }
  $tail .= ($tail ? "\n" : '') . '🔗 ' . baseUrl();
  // разбить на сообщения
  $msgs = []; $cur = $head;
  foreach ($blocks as $b) { if (mb_strlen($cur) + mb_strlen($b) > 3600) { $msgs[] = $cur; $cur = ''; } $cur .= ($cur === '' ? '' : "\n\n") . $b; }
  if (!$blocks) $cur .= "\n\n" . L($lang, 'none');
  $msgs[] = $cur . "\n\n" . $tail;
  return $msgs;
}
function sendReport(array $u): void { foreach (buildReport($u) as $m) tgTo((string)$u['tg_chat'], $m); }
// когда должна была быть последняя плановая рассылка (по часовому поясу сайта)
function lastScheduled(): int {
  $day = (int)setting('report_day', '0'); $hour = (int)setting('report_hour', '19');
  $t = strtotime('today ' . sprintf('%02d:00', $hour));
  $diff = ((int)date('w') - $day + 7) % 7; $t -= $diff * 86400;
  if ($t > time()) $t -= 7 * 86400;
  return $t * 1000;
}
function reportsDue(): bool {
  return setting('tg_token') !== '' && setting('reports_on', '1') === '1' && (int)setting('report_last_run', '0') < lastScheduled();
}
function runReports(bool $force = false): array {
  global $P;
  $lock = (int)setting('report_lock', '0');
  if (!$force && $lock > now() - 10 * 60 * 1000) return ['sent' => 0, 'errors' => []];
  setSetting('report_lock', (string)now());
  $sched = lastScheduled(); $sent = 0; $errors = [];
  foreach (q("SELECT * FROM {$P}users WHERE tg_chat IS NOT NULL AND tg_chat <> '' AND status <> 'blocked'")->fetchAll() as $u) {
    $u['id'] = (int)$u['id'];
    if (!$force && (int)$u['report_last'] >= $sched) continue;
    if ($u['role'] === 'student' && !access($u)['own']) continue;
    try { sendReport($u); $sent++; q("UPDATE {$P}users SET report_last = ? WHERE id = ?", [now(), $u['id']]); }
    catch (Throwable $e) { $errors[] = $u['login'] . ': ' . $e->getMessage(); if (stripos($e->getMessage(), 'blocked') !== false) q("UPDATE {$P}users SET tg_chat = NULL WHERE id = ?", [$u['id']]); }
  }
  setSetting('report_last_run', (string)$sched);
  setSetting('report_lock', '0');
  setSetting('report_last_info', date('d.m.Y H:i') . ' — отправлено: ' . $sent . ($errors ? '; ошибки: ' . implode('; ', array_slice($errors, 0, 5)) : ''));
  return ['sent' => $sent, 'errors' => $errors];
}

/* ================= документы: публичная оферта и политика конфиденциальности ================= */
// Реквизиты берутся из админ-панели (Настройки → Реквизиты). Незаполненные поля подсвечиваются.
function docVars(): array {
  $f = function (string $k, string $hint) { $v = trim((string)setting($k)); return $v !== '' ? htmlspecialchars($v) : '<mark>[' . $hint . ']</mark>'; };
  $site = preg_replace('~^https?://~', '', rtrim(baseUrl(), '/'));
  return [
    '{BRAND}' => $f('brand', 'название сервиса'),
    '{NAME}' => $f('co_name', 'ИП или ТОО, ФИО / наименование'),
    '{ID}' => $f('co_id', 'ИИН / БИН'),
    '{ADDR}' => $f('co_addr', 'юридический адрес'),
    '{CITY}' => $f('co_city', 'город'),
    '{PHONE}' => $f('co_phone', 'телефон'),
    '{EMAIL}' => $f('co_email', 'e-mail'),
    '{BANK}' => $f('co_bank', 'банк, ИИК, БИК'),
    '{REFUND}' => (string)max(0, (int)setting('refund_days', '14')),
    '{SITE}' => htmlspecialchars($site),
    '{URL}' => htmlspecialchars(baseUrl()),
    '{DATE}' => htmlspecialchars(setting('docs_date', date('d.m.Y'))),
  ];
}
function docOffer(): string { return <<<'HTML'
<h1>Публичная оферта</h1>
<p class="ed">о предоставлении доступа к онлайн-тренажёрам «{BRAND}». Редакция от {DATE}.</p>

<h2>1. Общие положения</h2>
<p>1.1. Настоящий документ является публичной офертой в соответствии с пунктом 5 статьи 395 Гражданского кодекса Республики Казахстан: предложением {NAME} (далее — «Исполнитель») заключить договор на изложенных ниже условиях с любым лицом, которое примет эту оферту.</p>
<p>1.2. Акцептом оферты (её полным и безоговорочным принятием) в соответствии с пунктом 3 статьи 396 Гражданского кодекса Республики Казахстан является совершение Заказчиком любого из действий: регистрация на Сайте с отметкой о согласии с условиями оферты, оплата Тарифа или начало использования Сервиса по выбранному Тарифу.</p>
<p>1.3. С момента акцепта договор считается заключённым в письменной форме и не требует подписания на бумаге.</p>

<h2>2. Термины</h2>
<p><b>Сайт</b> — {SITE} и его страницы.<br>
<b>Сервис</b> — онлайн-тренажёры на Сайте: устный счёт, быстрый счёт и скорочтение, ментальная арифметика, личный кабинет, история занятий и отчёты.<br>
<b>Заказчик</b> — дееспособное физическое лицо, достигшее 18 лет (родитель или иной законный представитель ребёнка, учитель, самостоятельный пользователь), либо юридическое лицо, принявшее оферту.<br>
<b>Ученик</b> — лицо, которое занимается на тренажёрах по учётной записи Заказчика или по логину, выданному Заказчиком.<br>
<b>Тариф</b> — опубликованный на Сайте вариант доступа к Сервису с указанием срока и стоимости.<br>
<b>Учётная запись</b> — логин и пароль Заказчика или Ученика на Сайте.</p>

<h2>3. Предмет договора</h2>
<p>3.1. Исполнитель предоставляет Заказчику и его Ученикам доступ к Сервису на срок выбранного Тарифа, а Заказчик оплачивает этот доступ, если Тариф платный.</p>
<p>3.2. Состав тренажёров, упражнений и функций Сервиса описан на Сайте и может развиваться и изменяться Исполнителем без ухудшения основных возможностей в течение оплаченного срока.</p>
<p>3.3. Если Учеником является несовершеннолетний, оферту принимает и за действия Ученика отвечает его законный представитель (родитель) либо учитель, действующий с согласия законных представителей.</p>

<h2>4. Регистрация и активация доступа</h2>
<p>4.1. Для получения доступа Заказчик регистрируется на Сайте, указывает имя, логин, пароль и контакт для связи (телефон или e-mail) и выбирает Тариф.</p>
<p>4.2. Тарифы с пометкой «без проверки» (пробный период) активируются сразу после регистрации. Пробный период предоставляется одной учётной записи один раз.</p>
<p>4.3. Платные Тарифы активируются Исполнителем после получения оплаты, как правило в течение 1 рабочего дня. Срок доступа отсчитывается с момента активации.</p>
<p>4.4. При продлении доступа до окончания текущего срока новый срок прибавляется к оставшемуся.</p>
<p>4.5. Заказчик отвечает за сохранность своих логинов и паролей и логинов, выданных Ученикам, и за все действия, совершённые с их использованием.</p>

<h2>5. Стоимость и оплата</h2>
<p>5.1. Стоимость доступа определяется Тарифами, опубликованными на Сайте на момент оплаты, и указывается в тенге.</p>
<p>5.2. Способы оплаты сообщаются Заказчику Исполнителем после выбора Тарифа (по указанному при регистрации контакту) и/или указываются на Сайте.</p>
<p>5.3. Исполнитель вправе изменять Тарифы. Изменение не затрагивает уже оплаченный срок доступа.</p>

<h2>6. Права и обязанности сторон</h2>
<p>6.1. Исполнитель обязуется: предоставить доступ к Сервису на оплаченный срок; сохранять историю занятий Учеников; обеспечивать работу Сервиса, кроме времени плановых работ и обстоятельств, не зависящих от Исполнителя; отвечать на обращения Заказчика по контактам, указанным в разделе 12.</p>
<p>6.2. Исполнитель вправе: проводить технические работы с временным ограничением доступа; заблокировать учётную запись при нарушении условий оферты, попытках взлома или использовании Сервиса во вред другим пользователям.</p>
<p>6.3. Заказчик обязуется: указывать достоверные сведения; не передавать доступ третьим лицам вне своей семьи или своего класса; не копировать, не распространять и не перепродавать материалы Сервиса; не вмешиваться в работу Сайта.</p>
<p>6.4. Заказчик вправе: пользоваться Сервисом в течение срока доступа; добавлять Учеников и выдавать им логины; получать отчёты о занятиях; отказаться от договора в порядке раздела 7.</p>

<h2>7. Отказ от услуги и возврат денег</h2>
<p>7.1. Заказчик вправе в любой момент отказаться от договора, направив Исполнителю заявление по контактам из раздела 12.</p>
<p>7.2. Если заявление направлено в течение {REFUND} календарных дней с момента активации платного Тарифа, Исполнитель возвращает стоимость неиспользованного срока доступа пропорционально оставшимся дням. Возврат производится тем же способом, которым была произведена оплата, в течение 10 рабочих дней с даты заявления.</p>
<p>7.3. Пробный (бесплатный) период возврату не подлежит.</p>

<h2>8. Ответственность</h2>
<p>8.1. Сервис является учебным тренажёром. Исполнитель не гарантирует конкретных учебных результатов: они зависят от регулярности занятий и индивидуальных особенностей Ученика.</p>
<p>8.2. Исполнитель не отвечает за перерывы в работе, вызванные действиями третьих лиц, сбоями интернета или оборудования Заказчика, а также обстоятельствами непреодолимой силы.</p>
<p>8.3. Ответственность Исполнителя по договору ограничена суммой, уплаченной Заказчиком за текущий срок доступа.</p>

<h2>9. Персональные данные</h2>
<p>9.1. Исполнитель обрабатывает персональные данные Заказчика и Учеников в соответствии с Законом Республики Казахстан «О персональных данных и их защите» и <a href="privacy.php">Политикой конфиденциальности</a>, которая является неотъемлемой частью оферты.</p>

<h2>10. Срок действия и изменение оферты</h2>
<p>10.1. Договор действует до окончания оплаченного срока доступа, а в части хранения данных — до удаления учётной записи.</p>
<p>10.2. Исполнитель вправе изменять оферту, публикуя новую редакцию на Сайте. Новая редакция применяется к отношениям, возникшим после её публикации, и не ухудшает условий уже оплаченного доступа.</p>

<h2>11. Споры</h2>
<p>11.1. Споры решаются путём переговоров. Претензия рассматривается в течение 10 рабочих дней с момента получения.</p>
<p>11.2. Если спор не решён переговорами, он рассматривается в суде по месту нахождения Исполнителя в соответствии с законодательством Республики Казахстан.</p>

<h2>12. Реквизиты и контакты Исполнителя</h2>
<p>{NAME}<br>ИИН/БИН: {ID}<br>Адрес: {ADDR}<br>Банковские реквизиты: {BANK}<br>Телефон: {PHONE}<br>E-mail: {EMAIL}<br>Сайт: <a href="{URL}">{SITE}</a></p>
HTML; }

function docPrivacy(): string { return <<<'HTML'
<h1>Политика конфиденциальности</h1>
<p class="ed">и обработки персональных данных пользователей Сайта {SITE}. Редакция от {DATE}.</p>

<h2>1. Общие положения</h2>
<p>1.1. Политика определяет, какие персональные данные собирает {NAME} (далее — «Оператор») при работе онлайн-тренажёров «{BRAND}», для чего и как они обрабатываются и защищаются.</p>
<p>1.2. Обработка ведётся в соответствии с Законом Республики Казахстан от 21 мая 2013 года № 94-V «О персональных данных и их защите». Сбор и обработка персональных данных осуществляются с согласия субъекта или его законного представителя.</p>
<p>1.3. Регистрируясь на Сайте и отмечая согласие с Политикой, пользователь даёт согласие на сбор и обработку своих персональных данных на условиях Политики. Родитель (законный представитель) даёт такое согласие и за своего ребёнка. Учитель, добавляющий учеников, подтверждает, что получил на это согласие их законных представителей.</p>

<h2>2. Какие данные мы собираем</h2>
<p><b>Взрослые (родитель, учитель, администратор):</b> имя, логин, пароль (хранится только в зашифрованном виде — хэш, восстановить его нельзя), контакт для связи (телефон, WhatsApp, Telegram или e-mail), роль, выбранный тариф и срок доступа, дата согласия с офертой и Политикой; при подключении отчётов — идентификатор чата Telegram.</p>
<p><b>Ученики:</b> имя (как его укажет родитель или учитель), класс (если указан), логин (если выдан), результаты занятий: дата, упражнение, количество верных ответов, время, скорость чтения, пройденные уроки, а также примеры, в которых ученик ошибается, — для повторения.</p>
<p><b>Технические данные:</b> IP-адрес при неудачных попытках входа (для защиты от подбора пароля, хранится до 15 минут); данные в памяти браузера на устройстве пользователя (настройки, незавершённые занятия, история до отправки на сервер).</p>
<p>Мы <b>не собираем</b> ИИН, адрес проживания, фотографии, документы и платёжные данные карт. Сайт не использует рекламные трекеры.</p>

<h2>3. Цели обработки</h2>
<p>— регистрация и вход, предоставление доступа к тренажёрам по тарифу;<br>
— сохранение истории и прогресса учеников, показ их родителю или учителю;<br>
— подбор упражнений (повтор трудных примеров);<br>
— еженедельные отчёты и уведомления, если пользователь их подключил;<br>
— связь с пользователем по вопросам оплаты, активации и поддержки;<br>
— защита Сервиса от взлома и злоупотреблений.</p>

<h2>4. Хранение</h2>
<p>4.1. Персональные данные хранятся в базе данных, находящейся на территории Республики Казахстан.</p>
<p>4.2. Данные хранятся, пока действует учётная запись. После удаления учётной записи данные удаляются из базы, кроме случаев, когда их хранение требуется законодательством.</p>
<p>4.3. Пароли хранятся только в виде хэша. Соединение с Сайтом защищено шифрованием (HTTPS). Доступ к базе имеет только Оператор.</p>

<h2>5. Передача третьим лицам</h2>
<p>5.1. Мы не продаём персональные данные и не передаём их третьим лицам, кроме случаев, предусмотренных законодательством Республики Казахстан, и случаев ниже.</p>
<p>5.2. <b>Telegram.</b> Если пользователь сам подключает отчёты в Telegram, имена учеников и результаты их занятий отправляются ему через сервис Telegram, серверы которого находятся за пределами Республики Казахстан. Подключая отчёты, пользователь даёт согласие на такую трансграничную передачу. Отключить отчёты можно в любой момент в кабинете или командой /stop в боте.</p>
<p>5.3. <b>Электронная почта.</b> Письма об активации доступа отправляются через почтовый сервис Оператора на адрес, указанный пользователем.</p>
<p>5.4. Родитель или учитель видит результаты только своих учеников. Администратор Сервиса видит данные всех пользователей для поддержки и управления доступом.</p>

<h2>6. Права пользователей</h2>
<p>Пользователь (или законный представитель ученика) вправе: знать, какие его данные обрабатываются; требовать их изменения и дополнения; отозвать согласие на обработку; потребовать удаления учётной записи и данных; отключить отчёты в Telegram. Для этого напишите Оператору по контактам из раздела 8. Запрос рассматривается в сроки, установленные законодательством Республики Казахстан. Отзыв согласия означает прекращение доступа к Сервису.</p>

<h2>7. Память браузера</h2>
<p>Сайт сохраняет в памяти браузера (localStorage) язык, настройки упражнений, данные для входа и результаты, ещё не отправленные на сервер, — чтобы тренажёры работали без интернета. Эти данные остаются на устройстве пользователя; их можно удалить, выйдя из кабинета или очистив данные сайта в браузере.</p>

<h2>8. Контакты Оператора</h2>
<p>{NAME}<br>ИИН/БИН: {ID}<br>Адрес: {ADDR}<br>Телефон: {PHONE}<br>E-mail: {EMAIL}</p>
<p>Связанный документ: <a href="oferta.php">Публичная оферта</a>.</p>
HTML; }

if ($action === 'doc') {
  header('Content-Type: text/html; charset=utf-8');
  $d = (string)($_GET['d'] ?? 'offer'); $l = ($_GET['l'] ?? '') === 'kk' ? 'kk' : 'ru';
  $own = pgSys($d === 'privacy' ? 'doc-privacy' : 'doc-offer');
  $hasKk = $own && strpos(json_encode($own['blocks'] ?? [], JSON_UNESCAPED_UNICODE), '"kk":"') !== false && preg_match('/"kk":"[^"]/u', json_encode($own['blocks'] ?? [], JSON_UNESCAPED_UNICODE));
  $body = strtr($own ? pgDocHtml($own, $l) : ($d === 'privacy' ? docPrivacy() : docOffer()), docVars());
  if ($hasKk) $body = '<p class="ed" style="text-align:right"><a href="?l=ru"' . ($l === 'ru' ? ' style="font-weight:800"' : '') . '>Русский</a> · <a href="?l=kk"' . ($l === 'kk' ? ' style="font-weight:800"' : '') . '>Қазақша</a></p>' . $body;
  $title = $d === 'privacy' ? 'Политика конфиденциальности' : 'Публичная оферта';
  echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title>',
       '<style>body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#16213a;color:#1c2233}',
       '.top{max-width:860px;margin:0 auto;padding:16px;display:flex;gap:10px;flex-wrap:wrap}.top a{color:#fff;background:rgba(255,255,255,.12);padding:8px 14px;border-radius:10px;text-decoration:none;font-weight:600}',
       '.doc{max-width:860px;margin:0 auto 40px;background:#fbfaf6;border-radius:18px;padding:28px 30px;line-height:1.6;font-size:15.5px}',
       'h1{margin:0 0 4px;font-size:28px}h2{font-size:18px;margin:24px 0 8px}.ed{color:#6a7186;margin:0 0 10px}mark{background:#ffe08a;padding:0 4px;border-radius:4px}a{color:#33407a}',
       '@media(max-width:600px){.doc{padding:20px 16px;border-radius:0}}@media print{body{background:#fff}.top{display:none}.doc{box-shadow:none;margin:0}}</style></head><body>',
       '<div class="top"><a href="./">← На сайт</a><a href="oferta.php">Публичная оферта</a><a href="privacy.php">Политика конфиденциальности</a></div>',
       '<div class="doc">' . $body . '</div></body></html>';
  exit;
}

/* ================= страница из конструктора: превью для WhatsApp/Telegram и поисковиков, затем — сайт ================= */
if ($action === 'page_view') {
  header('Content-Type: text/html; charset=utf-8');
  $slug = strtolower((string)($_GET['s'] ?? '')); $l = ($_GET['l'] ?? '') === 'kk' ? 'kk' : 'ru';
  $r = pgSlugOk($slug) && !in_array($slug, PG_SYS, true) ? q("SELECT * FROM {$P}pages WHERE slug = ? AND published = 1", [$slug])->fetch() : null;
  $d = $r && $r['data'] ? (json_decode($r['data'], true) ?: []) : null;
  $to = './' . ($d ? '?p=' . rawurlencode($slug) . ($l === 'kk' ? '&l=kk' : '') : '');
  $h = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES);
  if (!$d) { http_response_code(404); echo '<!DOCTYPE html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=./"><a href="./">На сайт</a>'; exit; }
  $brand = setting('brand', '') ?: 'Tolqyn';
  $title = pgTitle($d, $l) ?: $brand;
  $desc = is_array($d['desc'] ?? null) ? (string)(($d['desc'][$l] ?? '') !== '' ? $d['desc'][$l] : ($d['desc']['ru'] ?? '')) : '';
  $txt = []; pgPlain($d['blocks'] ?? [], $txt, 0, $l);
  if ($desc === '') $desc = mb_substr(implode(' · ', array_slice($txt, 0, 4)), 0, 200);
  $img = baseUrl() . (preg_match('/^[a-f0-9]{20}\.(jpg|png)$/', (string)($d['img'] ?? '')) ? 'media/img/' . $d['img'] : 'og.png');
  $url = baseUrl() . 'p.php?s=' . rawurlencode($slug) . ($l === 'kk' ? '&l=kk' : '');
  echo '<!DOCTYPE html><html lang="' . $l . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">',
       '<title>' . $h($title) . '</title><meta name="description" content="' . $h($desc) . '">',
       '<meta property="og:type" content="website"><meta property="og:site_name" content="' . $h($brand) . '"><meta property="og:title" content="' . $h($title) . '">',
       '<meta property="og:description" content="' . $h($desc) . '"><meta property="og:image" content="' . $h($img) . '"><meta property="og:url" content="' . $h($url) . '">',
       '<meta name="twitter:card" content="summary_large_image"><link rel="canonical" href="' . $h($url) . '">',
       '<script>location.replace(' . json_encode($to) . ');</script>',
       '<style>body{font-family:system-ui,sans-serif;background:#16213a;color:#dfe5f5;max-width:760px;margin:0 auto;padding:30px 18px;line-height:1.55}a{color:#ffcf85}</style></head><body>',
       '<h1>' . $h($title) . '</h1>' . implode('', array_map(fn($x) => '<p>' . $h($x) . '</p>', array_slice($txt, 0, 60))),
       '<p><a href="' . $h($to) . '">' . ($l === 'kk' ? 'Сайтқа өту' : 'Открыть на сайте') . ' →</a></p></body></html>';
  exit;
}

/* ================= страница активации по ссылке ================= */
if ($isPage) {
  header('Content-Type: text/html; charset=utf-8');
  header('X-Robots-Tag: noindex');
  $uid = (int)($_GET['u'] ?? 0); $exp = (int)($_GET['e'] ?? 0); $sig = (string)($_GET['s'] ?? '');
  $ok = hash_equals(hash_hmac('sha256', "$uid|$exp", secret()), $sig) && $exp > now();
  $u = $ok ? userRow($uid) : null;
  $err = '';
  $self = 'api.php?a=approve&u=' . $uid . '&e=' . $exp . '&s=' . rawurlencode($sig);
  $multi = count(subsCfg()) > 1;
  if ($u && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = (string)($_POST['do'] ?? '');
    if ($do === 'activate') {
      $plan = !empty($_POST['plan']) ? planById($_POST['plan']) : null;
      $forever = !empty($_POST['forever']);
      $days = $forever ? 0 : max(0, min(3650, (int)($_POST['days'] ?? 0)));
      if (!$forever && $days === 0 && $plan) $days = (int)$plan['days'];
      if (!$forever && $days === 0 && !$plan) $err = 'Укажите число дней, выберите тариф или отметьте «Бессрочно».';
      else {
        $sub = $multi && isset($_POST['sub']) ? subOk((string)$_POST['sub']) : null;
        $until = activate($uid, $days, $plan ? (int)$plan['id'] : null, $sub);
        userActivatedMail($uid, $until);
        header('Location: ' . baseUrl() . $self . '&done=1'); exit;   // обновление страницы не активирует второй раз
      }
    } elseif ($do === 'block') {
      q("UPDATE {$P}users SET status = 'blocked', req_plan_id = NULL WHERE id = ?", [$uid]);
      header('Location: ' . baseUrl() . $self . '&done=2'); exit;
    }
  }
  $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
  echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Активация доступа</title>',
       '<style>body{font-family:system-ui,Arial,sans-serif;background:#16213a;margin:0;padding:14px;color:#1c2233}.c{max-width:500px;margin:8px auto;background:#fbfaf6;border-radius:18px;padding:20px}',
       'h2{margin:0 0 10px}h3{font-size:15px;margin:18px 0 8px}table{border-collapse:collapse}td{padding:4px 10px 4px 0;vertical-align:top}td:first-child{color:#6a7186;white-space:nowrap}',
       'select,input[type=number]{font:inherit;font-size:17px;padding:11px;border:2px solid #dfe2ea;border-radius:12px;width:100%;box-sizing:border-box;background:#fff}',
       'button{font:inherit;font-weight:800;border:0;border-radius:14px;padding:15px 18px;cursor:pointer;width:100%;margin-top:14px;font-size:17px}.a{background:#ffb84d;color:#3a2500}.b{background:#fde3e1;color:#a3271d;margin-top:10px;font-size:15px;padding:12px}',
       '.m{font-weight:800;padding:12px;background:#e6f6ee;border-radius:12px;margin-bottom:12px}.m.er{background:#fde3e1;color:#a3271d}.mu{color:#6a7186;font-size:14px;margin:6px 0 0}',
       '.subs{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px}.subs label{display:flex;align-items:center;gap:8px;border:2px solid #dfe2ea;border-radius:12px;padding:11px;cursor:pointer;background:#fff;font-weight:700}',
       '.subs input{width:20px;height:20px;margin:0;accent-color:#e8920c}.subs label:has(input:checked){border-color:#ffb84d;background:#fff6e6}',
       '.chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}.chips span{border:2px solid #dfe2ea;background:#fff;border-radius:99px;padding:8px 13px;font-weight:700;cursor:pointer;user-select:none}.chips span.on{border-color:#ffb84d;background:#fff6e6}',
       '.pv{margin-top:12px;padding:11px 12px;border-radius:12px;background:#eef1f8;font-weight:700}.dis{opacity:.4}</style></head><body><div class="c">';
  if (!$u) {
    echo '<h2>Ссылка недействительна</h2><p>Ссылка устарела (действует 14 дней) или повреждена. Активируйте пользователя в админ-панели на сайте.</p>';
  } else {
    $acc = access($u); $req = $u['req_plan_id'] ? planById($u['req_plan_id']) : null;
    $live = $u['status'] === 'active' && ($u['until'] === null || (int)$u['until'] > now());
    $curSub = subOk($u['sub_id'] ?? 'full');
    $st = ['pending' => '⏳ ожидает активации', 'active' => '✅ активен', 'expired' => '⌛ срок истёк', 'blocked' => '⛔ заблокирован'][$acc['status']] ?? $acc['status'];
    $done = $err ? 0 : (int)($_GET['done'] ?? 0);
    if ($done === 1) echo '<div class="m">✅ Готово: ' . $h(($multi ? subName($curSub) . ' — ' : '') . ($u['until'] !== null ? 'до ' . fmtDate((int)$u['until']) : 'бессрочно')) . '</div>';
    if ($done === 2) echo '<div class="m er">⛔ Доступ отклонён</div>';
    if ($err) echo '<div class="m er">' . $h($err) . '</div>';
    echo '<h2>' . $h($u['name']) . '</h2><table>',
         '<tr><td>Роль</td><td>' . $h(roleRu($u['role'])) . '</td></tr><tr><td>Логин</td><td>' . $h($u['login']) . '</td></tr>',
         '<tr><td>Контакт</td><td>' . $h($u['contact'] ?: '—') . '</td></tr>',
         '<tr><td>Сейчас</td><td>' . $h($st . ($live && $multi ? ' · ' . subName($curSub) : '') . ($acc['until'] ? ' до ' . fmtDate($acc['until']) : ($live ? ' бессрочно' : ''))) . '</td></tr>',
         '<tr><td>Заявка</td><td>' . ($req ? $h($req['name'] . ($req['price'] !== '' ? ' (' . $req['price'] . ')' : '') . ($multi ? ' · ' . subName($req['sub_id'] ?? 'full') : '')) : '—') . '</td></tr></table>';
    // тарифы: включённые + тот, что в заявке
    $plans = array_values(array_filter(plansFor(null, null, true), fn($p) => $p['active'] || ($req && (int)$req['id'] === $p['id'])));
    $selPlan = $req ? (int)$req['id'] : 0;
    $selSub = $req ? subOk($req['sub_id'] ?? 'full') : $curSub;
    $selDays = $req ? (int)$req['days'] : 30;
    echo '<form method="post" id="af" action="' . $h($self) . '"><input type="hidden" name="do" value="activate"><input type="hidden" name="forever" id="ff" value="' . ($req && !(int)$req['days'] ? 1 : 0) . '">';
    if ($multi) {
      echo '<h3>1. Подписка — что откроется</h3><div class="subs">';
      foreach (subsCfg() as $x) echo '<label><input type="radio" name="sub" value="' . $h($x['id']) . '"' . ($x['id'] === $selSub ? ' checked' : '') . '>' . $h($x['e'] . ' ' . $x['ru']) . '</label>';
      echo '</div>';
    }
    echo '<h3>' . ($multi ? '2. ' : '') . 'Тариф</h3><select name="plan" id="pl">';
    foreach ($plans as $p) echo '<option value="' . $p['id'] . '" data-d="' . $p['days'] . '" data-s="' . $h($p['sub']) . '"' . ($p['id'] === $selPlan ? ' selected' : '') . '>' .
      $h($p['name'] . ' — ' . ($p['days'] ? $p['days'] . ' дн.' : 'бессрочно') . ($p['price'] !== '' ? ' · ' . $p['price'] : '') . ($multi ? ' · ' . subName($p['sub']) : '') . ($p['active'] ? '' : ' (скрыт)')) . '</option>';
    echo '<option value="0"' . ($selPlan ? '' : ' selected') . '>🎁 Без тарифа — подарок / вручную</option></select>',
         '<p class="mu">Тариф попадает в статистику оплат. Для подарка или бесплатного доступа выберите «Без тарифа».</p>',
         '<h3>' . ($multi ? '3. ' : '') . 'Срок доступа, дней</h3><input type="number" name="days" id="dy" min="1" max="3650" value="' . ($selDays ?: '') . '">',
         '<div class="chips" id="ch"><span data-d="7">7</span><span data-d="14">14</span><span data-d="30">30</span><span data-d="90">90</span><span data-d="180">180</span><span data-d="365">365</span><span data-d="0">♾ Бессрочно</span></div>',
         '<div class="pv" id="pv"></div>',
         '<button class="a">✅ Активировать / продлить</button></form>',
         '<form method="post" action="' . $h($self) . '" onsubmit="return confirm(\'Отклонить доступ?\')"><input type="hidden" name="do" value="block"><button class="b">Отклонить / заблокировать</button></form>';
    $SN = []; foreach (subsCfg() as $x) $SN[$x['id']] = $x['e'] . ' ' . $x['ru'];
    $J = json_encode(['live' => $live, 'until' => $u['until'] !== null ? (int)$u['until'] : null, 'cur' => $curSub, 'now' => now(), 'names' => $SN, 'multi' => $multi], JSON_UNESCAPED_UNICODE);
    echo '<script>(function(){var C=' . $J . ',f=document.getElementById("af"),pl=document.getElementById("pl"),dy=document.getElementById("dy"),ff=document.getElementById("ff"),pv=document.getElementById("pv"),ch=document.getElementById("ch");',
         'function sub(){var r=f.querySelector("input[name=sub]:checked");return r?r.value:(pl.value!=="0"?pl.options[pl.selectedIndex].dataset.s:C.cur);}',
         'function dt(ms){var d=new Date(ms);return ("0"+d.getDate()).slice(-2)+"."+("0"+(d.getMonth()+1)).slice(-2)+"."+d.getFullYear();}',
         'function upd(){var fe=ff.value==="1",d=+dy.value||0,s=sub();dy.classList.toggle("dis",fe);',
         '[].forEach.call(ch.children,function(c){c.classList.toggle("on",fe?c.dataset.d==="0":(+c.dataset.d===d));});',
         'var t=(C.multi?C.names[s]+" — ":"");',
         'if(fe)t+="бессрочно";else if(!d)t="Укажите число дней";else{var add=C.live&&C.until&&s===C.cur;t+="до "+dt((add?C.until:C.now)+d*864e5)+(add?" (дни прибавятся к остатку)":(C.live&&s!==C.cur?" (другая подписка — срок с сегодняшнего дня)":""));}',
         'pv.textContent="Будет: "+t;}',
         'pl.onchange=function(){if(pl.value!=="0"){var o=pl.options[pl.selectedIndex],d=+o.dataset.d;ff.value=d?"0":"1";if(d)dy.value=d;var r=f.querySelector("input[name=sub][value=\'"+o.dataset.s+"\']");if(r)r.checked=true;}upd();};',
         'ch.onclick=function(e){var c=e.target.closest("span");if(!c)return;if(c.dataset.d==="0"){ff.value="1";}else{ff.value="0";dy.value=c.dataset.d;}upd();};',
         'dy.oninput=function(){ff.value="0";upd();};f.addEventListener("change",upd);upd();})();</script>';
  }
  echo '</div></body></html>';
  exit;
}

/* ---------- шаблоны доступа ---------- */
function tplDefaults(): array {
  return [
    ['id' => 'd_day',   'name' => 'Пробный день — только сегодня', 'mode' => 'until_day', 'offset' => 0, 'plan_id' => 0, 'days' => 0, 'date' => '', 'sub' => '', 'teacher_id' => '', 'grp' => ''],
    ['id' => 'd_week',  'name' => 'Неделя (7 дней, до конца дня)',  'mode' => 'until_day', 'offset' => 6, 'plan_id' => 0, 'days' => 0, 'date' => '', 'sub' => '', 'teacher_id' => '', 'grp' => ''],
    ['id' => 'd_month', 'name' => 'Месяц — продлить на 30 дней',    'mode' => 'extend',    'offset' => 0, 'plan_id' => 0, 'days' => 30, 'date' => '', 'sub' => '', 'teacher_id' => '', 'grp' => ''],
  ];
}
function tplList(): array {
  $raw = setting('access_tpls', '');
  if ($raw === '') return tplDefaults();
  $l = json_decode($raw, true);
  return is_array($l) ? $l : [];
}
function tplById(string $id): ?array { foreach (tplList() as $t) if ((string)$t['id'] === $id) return $t; return null; }
// проверка и приведение шаблона к безопасному виду
function tplClean($t): array {
  if (!is_array($t)) fail('bad_tpl');
  $name = str($t['name'] ?? '', 60); if ($name === '') fail('no_name');
  $mode = in_array(($t['mode'] ?? ''), ['extend', 'until_day', 'until_date'], true) ? $t['mode'] : 'extend';
  $plan = (int)($t['plan_id'] ?? 0); if ($plan && !planById($plan)) $plan = 0;
  $date = (string)($t['date'] ?? ''); if ($mode === 'until_date') { endOfDay($date); if ($date === '') fail('bad_date'); } else $date = '';
  $tid = (string)($t['teacher_id'] ?? '');
  if ($tid !== '' && $tid !== 'me') { $tu = userRow((int)$tid); if (!$tu || !in_array($tu['role'], ['teacher', 'parent'], true)) fail('bad_teacher'); $tid = (string)(int)$tid; }
  $id = preg_match('/^[a-z0-9_]{1,24}$/', (string)($t['id'] ?? '')) ? (string)$t['id'] : 't' . bin2hex(random_bytes(4));
  $sub = (string)($t['sub'] ?? '');
  return ['id' => $id, 'name' => $name, 'mode' => $mode, 'offset' => max(0, min(365, (int)($t['offset'] ?? 0))), 'plan_id' => $plan, 'days' => max(0, min(3650, (int)($t['days'] ?? 0))),
          'date' => $date, 'sub' => $sub === '' ? '' : subOk($sub), 'teacher_id' => $tid, 'grp' => str($t['grp'] ?? '', 40)];
}
function tplUntil(array $t): ?int {
  if ($t['mode'] === 'until_day') return strtotime('today +' . (int)$t['offset'] . ' days 23:59:59') * 1000;
  if ($t['mode'] === 'until_date') return endOfDay((string)$t['date']);
  return null;
}
// перенести пользователя в класс учителя (с личным сроком доступа, по желанию)
function attachUser(array $admin, array $t, string $teacherId, string $grp, ?int $until): void {
  global $P;
  $tid = (int)$t['id'];
  $oid = $teacherId === 'me' ? (int)$admin['id'] : (int)$teacherId;
  $teacher = userRow($oid);
  if (!$teacher || !in_array($teacher['role'], ['teacher', 'parent', 'admin'], true) || $oid === $tid) fail('bad_teacher');
  if ((int)q("SELECT COUNT(*) c FROM {$P}students WHERE owner_id = ? AND (user_id IS NULL OR user_id <> ?)", [$tid, $tid])->fetch()['c'] > 0) fail('has_students');
  $row = q("SELECT id FROM {$P}students WHERE user_id = ? ORDER BY id LIMIT 1", [$tid])->fetch();
  q("UPDATE {$P}users SET role = 'student', req_plan_id = NULL, req_at = NULL WHERE id = ?", [$tid]);
  if ($row) q("UPDATE {$P}students SET owner_id = ?, grp = ?, until = ? WHERE id = ?", [$oid, $grp, $until, $row['id']]);
  else q("INSERT INTO {$P}students (owner_id, grp, name, user_id, until, created) VALUES (?,?,?,?,?,?)", [$oid, $grp, $t['name'], $tid, $until, now()]);
}
function applyTpl(array $admin, array $t, array $tpl): void {
  global $P;
  $tid = (int)$t['id'];
  if ($tpl['teacher_id'] !== '') {   // в класс: личный срок ученика — по шаблону, остальное даёт учитель
    attachUser($admin, $t, (string)$tpl['teacher_id'], (string)$tpl['grp'], tplUntil($tpl));
    return;
  }
  if ($tpl['mode'] === 'extend') {
    $plan = $tpl['plan_id'] ? planById((int)$tpl['plan_id']) : null;
    $days = (int)$tpl['days']; if ($plan && $days <= 0) $days = (int)$plan['days'];
    if ($days <= 0 && !$plan) fail('bad_tpl');
    $until = activate($tid, $days, $plan ? (int)$plan['id'] : null, $tpl['sub'] !== '' ? (string)$tpl['sub'] : null);
  } else {
    $until = tplUntil($tpl);
    q("UPDATE {$P}users SET status = 'active', until = ?, req_plan_id = NULL, paid_at = NULL, pay_note = '' WHERE id = ?", [$until, $tid]);
    if ($tpl['sub'] !== '') q("UPDATE {$P}users SET sub_id = ? WHERE id = ?", [(string)$tpl['sub'], $tid]);
  }
  userActivatedMail($tid, (int)$until);
}

/* ---------- дни занятий класса и постоянные ссылки учеников ---------- */
// правила: day — открыть дату; off — закрыть дату; wd — дни недели (1=пн … 7=вс) до даты until
function classOpenOn(int $owner, string $grp, string $date): bool {
  global $P;
  $rules = q("SELECT kind, val, until FROM {$P}class_rules WHERE owner_id = ? AND grp = ?", [$owner, $grp])->fetchAll();
  foreach ($rules as $r) if ($r['kind'] === 'off' && $r['val'] === $date) return false;
  $wd = (int)date('N', strtotime($date . ' 12:00:00'));
  foreach ($rules as $r) {
    if ($r['kind'] === 'day' && $r['val'] === $date) return true;
    if ($r['kind'] === 'wd' && in_array((string)$wd, explode(',', $r['val']), true) && ($r['until'] === '' || $date <= $r['until'])) return true;
  }
  return false;
}
function classNextOpen(int $owner, string $grp): ?string {
  for ($i = 1; $i <= 60; $i++) { $d = date('Y-m-d', strtotime("+$i days")); if (classOpenOn($owner, $grp, $d)) return $d; }
  return null;
}
function classInfo(array $u, string $grp): array {
  global $P;
  q("DELETE FROM {$P}class_rules WHERE kind IN ('day','off') AND val < ?", [date('Y-m-d', strtotime('-60 days'))]);
  $rules = q("SELECT kind, val, until FROM {$P}class_rules WHERE owner_id = ? AND grp = ? ORDER BY val", [$u['id'], $grp])->fetchAll();
  $days = []; $off = []; $wd = []; $until = '';
  foreach ($rules as $r) {
    if ($r['kind'] === 'day' && $r['val'] >= date('Y-m-d')) $days[] = $r['val'];
    if ($r['kind'] === 'off' && $r['val'] >= date('Y-m-d')) $off[] = $r['val'];
    if ($r['kind'] === 'wd') { $wd = array_map('intval', array_filter(explode(',', $r['val']))); $until = $r['until']; }
  }
  $links = [];
  foreach (q("SELECT * FROM {$P}students WHERE owner_id = ? AND grp = ? ORDER BY name", [$u['id'], $grp])->fetchAll() as $s) {
    if (!$s['user_id']) { ensureStudentUser($s); $s = q("SELECT * FROM {$P}students WHERE id = ?", [$s['id']])->fetch(); }
    if (empty($s['plink'])) { $s['plink'] = bin2hex(random_bytes(24)); q("UPDATE {$P}students SET plink = ? WHERE id = ?", [$s['plink'], $s['id']]); }
    $links[] = ['id' => (int)$s['id'], 'name' => $s['name'], 'link' => $s['plink']];
  }
  $today = date('Y-m-d');
  return ['grp' => $grp, 'today' => $today, 'open_today' => classOpenOn((int)$u['id'], $grp, $today), 'days' => $days, 'off' => $off, 'wd' => $wd, 'until' => $until,
          'next' => classNextOpen((int)$u['id'], $grp), 'links' => $links];
}
function validDay(string $d): string { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || strtotime($d) === false) fail('bad_date'); return $d; }

/* ================= действия API ================= */
switch ($action) {

case 'ping': {
  scheduleJobs();
  $dev = (string)($in['dev'] ?? '');
  if (preg_match('/^[a-z0-9]{8,32}$/', $dev)) q(insIgnore() . " {$P}visits (day, dev) VALUES (?,?)", [today(), $dev]);
  $srcp = (string)($in['src'] ?? ''); if (preg_match('/^[a-z0-9]{1,12}$/', $srcp)) evAdd('src_' . $srcp);
  $role = (string)($in['role'] ?? '');
  $AC = accCfg();
  out(['allow_register' => setting('allow_register', '1') === '1', 'guest_mode' => (bool)array_filter(['math', 'fast', 'abacus'], fn($k) => in_array($AC[$k]['g'], ['open', 'demo'], true)),
       'plans' => plansFor($role ?: null), 'app_ver' => appVersion(),
       'unlock' => ['on' => setting('unlock_on', '1') === '1', 'guest' => in_array($AC['chess']['g'], ['open', 'demo'], true), 'logic' => (int)setting('unlock_logic', '3'), 'chess' => (int)setting('unlock_chess', '4'), 'togyz' => (int)setting('unlock_togyz', '5')],
       'ref' => setting('ref_on', '1') === '1' ? refDays() : 0, 'menu' => menuCfg(), 'access' => accCfg(), 'subs' => subsCfg(), 'nav' => navCfg(), 'home' => pgHome(), 'sys' => ['login' => pgSys('login'), 'lock' => pgSys('lock')], 'theme' => themeCfg(), 'bar_days' => (int)setting('bar_days', '30'), 'voice' => voiceManifest(),
       'kaspi' => setting('kaspi_on', '0') === '1' ? ['link' => setting('kaspi_link'), 'phone' => setting('kaspi_phone'), 'name' => setting('kaspi_name'), 'qr' => setting('kaspi_qr'), 'text' => setting('kaspi_text')] : null,
       'tg_on' => setting('tg_hook_on') === '1', 'remind_on' => setting('remind_on', '1') === '1', 'report_day' => (int)setting('report_day', '0'), 'report_hour' => (int)setting('report_hour', '19'),
       'company' => ['brand' => setting('brand'), 'name' => setting('co_name'), 'phone' => setting('co_phone'), 'email' => setting('co_email'), 'refund_days' => (int)setting('refund_days', '14')]]);
}

case 'register': {
  if (setting('allow_register', '1') !== '1') fail('register_closed', 403);
  throttle();
  $login = strtolower(str($in['login'] ?? '', 32));
  $pass = (string)($in['password'] ?? '');
  $name = str($in['name'] ?? '', 60);
  $role = (string)($in['role'] ?? '');
  $contact = str($in['contact'] ?? '', 120);
  if (!validLogin($login)) fail('bad_login_format');
  if (mb_strlen($pass) < 6) fail('short_password');
  if ($name === '') fail('no_name');
  if (!in_array($role, ['parent', 'teacher', 'student'], true)) fail('bad_role');
  if (q("SELECT id FROM {$P}users WHERE login = ?", [$login])->fetch()) fail('login_taken', 409);
  $isAdmin = $login === strtolower((string)($CFG['admin_login'] ?? '')) && !q("SELECT id FROM {$P}users WHERE role = 'admin'")->fetch();
  if (!$isAdmin && $contact === '') fail('no_contact');
  if (empty($in['consent'])) fail('no_consent');   // согласие с офертой и политикой (за себя и за ребёнка)
  $plan = null; $promo = null;
  $pc = trim((string)($in['promo'] ?? ''));
  if ($pc !== '' && !$isAdmin) {
    $promo = promoFind($pc);
    if (!$promo) { q("INSERT INTO {$P}fails (ip, ts) VALUES (?,?)", [ip(), now()]); fail('promo_bad'); }
    promoCheck($promo, $role);
  }
  if (!$isAdmin && !$promo) {
    $plan = planById($in['plan_id'] ?? 0);
    if (!$plan || !(int)$plan['active'] || !in_array($role, explode(',', $plan['roles']), true)) fail('no_plan');
  }
  if ($promo) promoTake($promo);
  q("INSERT INTO {$P}users (login, pass, role, name, created, status, contact, req_plan_id, req_at, consent_at) VALUES (?,?,?,?,?,?,?,?,?,?)",
    [$login, password_hash($pass, PASSWORD_DEFAULT), $isAdmin ? 'admin' : $role, $name, now(), $isAdmin ? 'active' : 'pending', $contact, $plan ? (int)$plan['id'] : null, now(), now()]);
  $uid = (int)$db->lastInsertId();
  $refc = strtolower(str($in['ref'] ?? '', 16));
  if ($refc !== '' && !$isAdmin) { $rb = q("SELECT id FROM {$P}users WHERE ref_code = ?", [$refc])->fetch(); if ($rb && (int)$rb['id'] !== $uid) { q("UPDATE {$P}users SET ref_by = ? WHERE id = ?", [(int)$rb['id'], $uid]); evAdd('ref_reg'); } }
  if ($role === 'student' && !$isAdmin) q("INSERT INTO {$P}students (owner_id, grp, name, user_id, created) VALUES (?,?,?,?,?)", [$uid, '', $name, $uid, now()]);
  $promoUntil = $promo ? promoGive($promo, $uid) : null;
  if ($plan && (int)$plan['auto']) {           // пробный тариф — сразу, без проверки
    activate($uid, (int)$plan['days'], (int)$plan['id']);
    q("UPDATE {$P}users SET trial_used = 1 WHERE id = ?", [$uid]);
  }
  $u = userRow($uid);
  if (!$isAdmin) notifyAdmin(($promo ? '🆕 Регистрация по промокоду ' . $promo['code'] . ' (доступ ' . ($promoUntil ? 'до ' . fmtDate($promoUntil) : 'бессрочно') . ')' : ((int)($plan['auto'] ?? 0) ? '🆕 Регистрация (пробный доступ выдан)' : '🆕 Новая регистрация — нужна активация')) . (!empty($u['ref_by']) ? ' · 🎁 по приглашению' : ''), $u, $plan);
  out(session($u, newToken($uid)));
}

case 'login': {
  throttle();
  $u = q("SELECT * FROM {$P}users WHERE login = ?", [strtolower(str($in['login'] ?? '', 32))])->fetch();
  if (!$u || !password_verify((string)($in['password'] ?? ''), $u['pass'])) {
    q("INSERT INTO {$P}fails (ip, ts) VALUES (?,?)", [ip(), now()]);
    usleep(400000);
    fail('bad_credentials', 401);
  }
  if ($u['status'] === 'blocked' && $u['role'] !== 'admin') fail('blocked', 403);
  $u['id'] = (int)$u['id'];
  out(session($u, newToken($u['id'])));
}

case 'logout':
  q("DELETE FROM {$P}tokens WHERE token = ?", [(string)($in['token'] ?? '')]);
  out([]);

case 'me': {
  $u = me();
  scheduleJobs();
  out(session($u) + ['plans' => access($u)['own'] ? plansFor($u['role'] === 'admin' ? null : $u['role'], $u) : []]);
}

case 'promo_apply': {
  // промокод из кабинета: открывает полный доступ на срок промокода (или продлевает)
  throttle();
  $u = me();
  if ($u['role'] === 'admin' || !access($u)['own']) fail('forbidden', 403);
  $p = promoFind((string)($in['code'] ?? ''));
  if (!$p) { q("INSERT INTO {$P}fails (ip, ts) VALUES (?,?)", [ip(), now()]); fail('promo_bad'); }
  $u = userRow($u['id']); $u['id'] = (int)$u['id'];
  promoCheck($p, $u['role'], $u);
  promoTake($p);
  $until = promoGive($p, $u['id']);
  notifyAdmin('🎟 Промокод ' . $p['code'] . ' применён: доступ ' . ($until ? 'до ' . fmtDate($until) : 'бессрочно'), userRow($u['id']), null);
  $u = userRow($u['id']); $u['id'] = (int)$u['id'];
  out(session($u) + ['plans' => plansFor($u['role'], $u), 'promo' => ['code' => $p['code'], 'days' => (int)$p['days'], 'until' => $until]]);
}

case 'request_plan': {
  // продление или смена тарифа — заявка администратору
  $u = me();
  if (!access($u)['own'] || $u['role'] === 'admin') fail('forbidden', 403);
  $plan = planById($in['plan_id'] ?? 0);
  if (!$plan || !(int)$plan['active'] || !in_array($u['role'], explode(',', $plan['roles']), true)) fail('no_plan');
  if ((int)$plan['auto']) {
    if ((int)$u['trial_used']) fail('trial_used');
    activate($u['id'], (int)$plan['days'], (int)$plan['id']);
    q("UPDATE {$P}users SET trial_used = 1 WHERE id = ?", [$u['id']]);
  } else {
    q("UPDATE {$P}users SET req_plan_id = ?, req_at = ? WHERE id = ?", [(int)$plan['id'], now(), $u['id']]);
    notifyAdmin('🔁 Заявка на продление', userRow($u['id']), $plan);
  }
  $u = userRow($u['id']); $u['id'] = (int)$u['id'];
  out(session($u) + ['plans' => plansFor($u['role'], $u)]);
}

case 'app': {
  // код тренажёров выдаётся только при активном доступе (или если разрешены занятия без входа)
  $name = (string)($in['name'] ?? '');
  if (!preg_match('/^(math|fast|abacus|chess|logic|togyz|tiny|write)_(ru|kk)$/', $name)) fail('bad_app');
  // кому что открыто — по таблице доступа (Админка → Настройки → «Кому что показывать»)
  $game = explode('_', $name)[0];
  $who = me(false);
  $lv = accLevel($game, $who);
  if (!in_array($lv, ['open', 'demo'], true)) fail($who ? ($lv === 'hide' ? 'app_off' : 'no_access') : 'need_login', 403);
  // игры-награды у вошедших открываются ещё и по уровню
  if ($who && in_array($game, ['logic', 'chess', 'togyz'], true) && !gameAllowed($who, $game)) fail('game_locked', 403);
  $file = __DIR__ . "/data/apps/$name.php";
  if (!is_file($file)) fail('not_found', 404);
  $src = file_get_contents($file);
  $src = substr($src, strpos($src, "\n") + 1);   // первая строка — защита от прямого открытия
  out(['src' => $src, 'ver' => appVersion()]);
}

case 'password': {
  $u = me();
  if (!password_verify((string)($in['old'] ?? ''), $u['pass'])) fail('bad_credentials', 401);
  if (mb_strlen((string)($in['new'] ?? '')) < 6) fail('short_password');
  q("UPDATE {$P}users SET pass = ? WHERE id = ?", [password_hash((string)$in['new'], PASSWORD_DEFAULT), $u['id']]);
  out([]);
}

case 'student_save': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $name = str($in['name'] ?? '', 60); $grp = str($in['grp'] ?? '', 40);
  if ($name === '') fail('no_name');
  if (!empty($in['id'])) {
    $s = student($u, $in['id']); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403);
    q("UPDATE {$P}students SET name = ?, grp = ? WHERE id = ?", [$name, $grp, $s['id']]);
    if ($s['user_id']) q("UPDATE {$P}users SET name = ? WHERE id = ? AND role = 'student'", [$name, $s['user_id']]);
  } else {
    if ((int)q("SELECT COUNT(*) c FROM {$P}students WHERE owner_id = ?", [$u['id']])->fetch()['c'] >= 300) fail('too_many_students');
    q("INSERT INTO {$P}students (owner_id, grp, name, user_id, created) VALUES (?,?,?,NULL,?)", [$u['id'], $grp, $name, now()]);
  }
  out(['students' => myStudents($u)]);
}

case 'student_delete': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $s = student($u, $in['id'] ?? 0); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403);
  q("DELETE FROM {$P}results WHERE student_id = ?", [$s['id']]);
  q("DELETE FROM {$P}states WHERE student_id = ?", [$s['id']]);
  q("DELETE FROM {$P}tasks WHERE student_id = ?", [$s['id']]);
  if ($s['user_id'] && (int)$s['user_id'] !== $u['id']) {
    q("DELETE FROM {$P}tokens WHERE user_id = ?", [$s['user_id']]);
    q("DELETE FROM {$P}users WHERE id = ? AND role = 'student'", [$s['user_id']]);
  }
  q("DELETE FROM {$P}students WHERE id = ?", [$s['id']]);
  out(['students' => myStudents($u)]);
}

case 'student_login': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $res = [];
  $ids = isset($in['ids']) && is_array($in['ids']) ? $in['ids'] : [$in['id'] ?? 0];
  foreach (array_slice($ids, 0, 300) as $sid) {
    $s = student($u, $sid); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403);
    $pass = kidPassword();
    if ($s['user_id']) {
      q("UPDATE {$P}users SET pass = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $s['user_id']]);
      q("DELETE FROM {$P}tokens WHERE user_id = ?", [$s['user_id']]);
      $login = q("SELECT login FROM {$P}users WHERE id = ?", [$s['user_id']])->fetch()['login'];
    } else {
      do { $login = 'u' . random_int(10000, 99999); } while (q("SELECT id FROM {$P}users WHERE login = ?", [$login])->fetch());
      q("INSERT INTO {$P}users (login, pass, role, name, created, status) VALUES (?,?,?,?,?,?)", [$login, password_hash($pass, PASSWORD_DEFAULT), 'student', $s['name'], now(), 'active']);
      q("UPDATE {$P}students SET user_id = ? WHERE id = ?", [(int)$db->lastInsertId(), $s['id']]);
    }
    $res[] = ['id' => (int)$s['id'], 'name' => $s['name'], 'grp' => $s['grp'], 'login' => $login, 'password' => $pass];
  }
  out(['logins' => $res, 'students' => myStudents($u)]);
}

case 'sync': {
  $u = me();
  requireAccess($u);
  $s = student($u, $in['student_id'] ?? 0);
  $app = (string)($in['app'] ?? '');
  if (!in_array($app, ['math', 'fast', 'abacus', 'chess', 'logic', 'togyz', 'tiny', 'write'], true)) fail('bad_app');
  $ins = $isMy ? "INSERT IGNORE INTO {$P}results" : "INSERT OR IGNORE INTO {$P}results";
  $results = is_array($in['results'] ?? null) ? array_slice($in['results'], 0, 500) : [];
  $db->beginTransaction();
  foreach ($results as $r) {
    $uid = str($r['uid'] ?? '', 40); $data = json_encode($r['data'] ?? null, JSON_UNESCAPED_UNICODE);
    if ($uid === '' || strlen($data) > 20000) continue;
    q("$ins (student_id, app, uid, data, created) VALUES (?,?,?,?,?)", [$s['id'], $app, $uid, $data, now()]);
  }
  $srv = q("SELECT data, updated FROM {$P}states WHERE student_id = ? AND app = ?", [$s['id'], $app])->fetch();
  $cliUpd = (int)($in['state_updated'] ?? 0);
  $resp = ['state' => null, 'state_updated' => $srv ? (int)$srv['updated'] : 0];
  $state = $in['state'] ?? null;   // строка JSON, хранится как есть
  if (is_string($state) && $state !== '' && (!$srv || $cliUpd > (int)$srv['updated'])) {
    if (strlen($state) < 2000000 && is_array(json_decode($state, true))) {
      if ($srv) q("UPDATE {$P}states SET data = ?, updated = ? WHERE student_id = ? AND app = ?", [$state, $cliUpd, $s['id'], $app]);
      else q("INSERT INTO {$P}states (student_id, app, data, updated) VALUES (?,?,?,?)", [$s['id'], $app, $state, $cliUpd]);
      $resp['state_updated'] = $cliUpd;
    }
  } elseif ($srv && (int)$srv['updated'] > $cliUpd) {
    $resp['state'] = $srv['data'];
  }
  $db->commit();
  $resp['results'] = array_map(fn($r) => json_decode($r['data'], true),
    q("SELECT data FROM {$P}results WHERE student_id = ? AND app = ? ORDER BY id DESC LIMIT 300", [$s['id'], $app])->fetchAll());
  out($resp);
}

case 'results': {
  $u = me();
  if ($u['role'] === 'admin') { $s = q("SELECT * FROM {$P}students WHERE id = ?", [(int)($in['student_id'] ?? 0)])->fetch(); if (!$s) fail('not_found', 404); }
  else $s = student($u, $in['student_id'] ?? 0);
  $rows = q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 2000", [$s['id']])->fetchAll();
  out(['results' => array_map(fn($r) => ['app' => $r['app'], 'data' => json_decode($r['data'], true)], $rows)]);
}

case 'analysis': {
  $u = me();
  if ($u['role'] === 'admin') { $s = q("SELECT * FROM {$P}students WHERE id = ?", [(int)($in['student_id'] ?? 0)])->fetch(); if (!$s) fail('not_found', 404); }
  else $s = student($u, $in['student_id'] ?? 0);
  $days = max(1, min(90, (int)($in['days'] ?? 14)));
  $an = analyze((int)$s['id'], ($in['lang'] ?? '') === 'kk' ? 'kk' : 'ru', now() - $days * DAY, now() + 60000);
  out($an + ['period' => $days]);
}

case 'overview': {
  $u = me();
  $since = now() - 7 * DAY; $res = [];
  foreach (myStudents($u) as $st) {
    $last = 0; $week = 0;
    foreach (q("SELECT data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 500", [$st['id']])->fetchAll() as $r) {
      $d = json_decode($r['data'], true); $t = (int)($d['date'] ?? 0);
      if ($t > $last) $last = $t; if ($t >= $since) $week++;
    }
    $res[$st['id']] = ['last' => $last, 'week' => $week];
  }
  out(['overview' => $res]);
}

/* ---------- игра: опыт и значки, рейтинг, задания, напоминания ---------- */
case 'game': {
  // накопленные счётчики (значки считаются в браузере) и задания — по всем ученикам аккаунта
  $u = me();
  $studs = q("SELECT * FROM {$P}students WHERE owner_id = ? OR user_id = ?", [$u['id'], $u['id']])->fetchAll();
  $game = []; $tasks = [];
  foreach ($studs as $s) { $g = gameAgg((int)$s['id']); $g['days'] = (object)$g['days']; $game[(string)$s['id']] = $g; }
  if (isAdult($u)) {
    foreach (q("SELECT * FROM {$P}tasks WHERE owner_id = ? AND due >= ? ORDER BY due, id", [$u['id'], now() - 14 * DAY])->fetchAll() as $t) {
      $pt = pubTask($t); $pt['prog'] = [];
      foreach ($studs as $s) {
        if ((int)$s['owner_id'] !== $u['id']) continue;
        if ($t['student_id'] !== null ? (int)$t['student_id'] !== (int)$s['id'] : ($t['grp'] !== '' && $t['grp'] !== $s['grp'])) continue;
        $pt['prog'][] = ['sid' => (int)$s['id'], 'done' => taskDone($t, (int)$s['id'])];
      }
      $tasks[] = $pt;
    }
  }
  // ученик с логином от учителя/родителя — его задания
  foreach ($studs as $s) if ((int)$s['owner_id'] !== $u['id'])
    foreach (tasksOfStudent($s, now() - 3 * DAY) as $t) { $pt = pubTask($t); $pt['prog'] = [['sid' => (int)$s['id'], 'done' => taskDone($t, (int)$s['id'])]]; $tasks[] = $pt; }
  // турниры: свои (родитель/учитель) или учителя этого ученика
  $tours = [];
  if (isAdult($u)) foreach (q("SELECT * FROM {$P}tours WHERE owner_id = ? AND t_to >= ? ORDER BY t_from DESC, id DESC LIMIT 10", [$u['id'], now() - 21 * DAY])->fetchAll() as $t) $tours[] = pubTour($t, null);
  foreach ($studs as $s) if ((int)$s['owner_id'] !== $u['id'])
    foreach (q("SELECT * FROM {$P}tours WHERE owner_id = ? AND (grp = '' OR grp = ?) AND t_to >= ? ORDER BY t_from DESC LIMIT 5", [(int)$s['owner_id'], (string)$s['grp'], now() - 7 * DAY])->fetchAll() as $t) $tours[] = pubTour($t, (int)$s['id']);
  out(['game' => (object)$game, 'tasks' => $tasks, 'tours' => $tours, 'week' => weekStart()]);
}

case 'board': {
  // рейтинг недели по опыту: учитель — по классу, ученик — среди одноклассников (только имена)
  $u = me();
  if (array_key_exists('grp', $in) && isAdult($u)) out(['board' => boardOf($u['id'], str($in['grp'], 40), null), 'off' => !empty($u['board_off'])]);
  $s = student($u, $in['student_id'] ?? 0);
  $owner = userRow((int)$s['owner_id']);
  if ((int)$s['owner_id'] !== $u['id'] && $owner && !empty($owner['board_off'])) out(['board' => [], 'off' => true]);
  out(['board' => boardOf((int)$s['owner_id'], (string)$s['grp'], (int)$s['id']), 'off' => false]);
}

case 'board_toggle': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  q("UPDATE {$P}users SET board_off = ? WHERE id = ?", [empty($in['off']) ? 0 : 1, $u['id']]);
  $r = userRow($u['id']); $r['id'] = (int)$r['id'];
  out(session($r));
}

case 'student_games': {
  // родитель/учитель открывает игры-награды досрочно: одному ученику или всем своим
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $open = empty($in['open']) ? 0 : 1;
  if (!empty($in['all'])) q("UPDATE {$P}students SET games_open = ? WHERE owner_id = ?", [$open, $u['id']]);
  else { $s = student($u, $in['student_id'] ?? 0); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403); q("UPDATE {$P}students SET games_open = ? WHERE id = ?", [$open, (int)$s['id']]); }
  out(['students' => myStudents($u)]);
}

case 'pay_done': {
  // клиент оплатил через Kaspi и нажал «Я оплатил» — сообщаем администратору
  $u = me();
  if (!access($u)['own'] || $u['role'] === 'admin') fail('forbidden', 403);
  if (!$u['req_plan_id']) fail('no_request');
  $note = str($in['note'] ?? '', 180);
  $again = $u['paid_at'] && (int)$u['paid_at'] > now() - 10 * 60 * 1000;
  q("UPDATE {$P}users SET paid_at = ?, pay_note = ? WHERE id = ?", [now(), $note, $u['id']]);
  if (!$again) { $r = userRow($u['id']); notifyAdmin('💳 Оплачено через Kaspi' . ($note !== '' ? ' · ' . $note : ''), $r, planById($r['req_plan_id'])); }
  $r = userRow($u['id']); $r['id'] = (int)$r['id'];
  out(session($r) + ['plans' => plansFor($r['role'], $r)]);
}

case 'ev': {
  // счётчики для статистики: проверка уровня, «поделиться», дуэли, переходы по ссылкам
  $k = (string)($in['kind'] ?? '');
  if (in_array($k, ['check_start', 'check_done', 'share', 'duel_start', 'duel_link', 'duel_open', 'ref_open', 'plan_done', 'tiny_open', 'install', 'dview_parent', 'dview_teacher'], true) || preg_match('/^src_[a-z0-9]{1,12}$/', $k)
      || preg_match('/^(lock|demo)_(math|fast|abacus|tiny|write|chess|logic|togyz|plan|check|duel)$/', $k)) evAdd($k);
  out([]);
}

case 'log_error': {
  // ошибка JavaScript у посетителя — в журнал (одинаковые склеиваются)
  $msg = str($in['msg'] ?? '', 300); if ($msg === '') out([]);
  if ((int)q("SELECT COUNT(*) c FROM {$P}errlog WHERE ip = ? AND at > ?", [ip(), now() - 3600 * 1000])->fetch()['c'] >= 30) out([]);
  $src = str($in['src'] ?? '', 190); $line = (int)($in['line'] ?? 0); $app = str($in['app'] ?? '', 20);
  $ua = str($_SERVER['HTTP_USER_AGENT'] ?? '', 190); $url = str($in['url'] ?? '', 190);
  $who = me(false); $uid = $who ? $who['id'] : null;
  $ex = q("SELECT id FROM {$P}errlog WHERE msg = ? AND src = ? AND line = ?", [$msg, $src, $line])->fetch();
  if ($ex) { q("UPDATE {$P}errlog SET n = n + 1, at = ?, ua = ?, uid = ?, ip = ?, app = ? WHERE id = ?", [now(), $ua, $uid, ip(), $app, (int)$ex['id']]); out([]); }
  q("INSERT INTO {$P}errlog (at, first_at, msg, src, line, app, url, ua, uid, ip, n) VALUES (?,?,?,?,?,?,?,?,?,?,1)", [now(), now(), $msg, $src, $line, $app, $url, $ua, $uid, ip()]);
  // о новой ошибке — администратору в Telegram (не больше 5 в день)
  if (setting('err_tg', '1') === '1' && setting('tg_token') !== '' && setting('tg_chats') !== '') {
    $cnt = setting('err_tg_day') === today() ? (int)setting('err_tg_n', '0') : 0;
    if ($cnt < 5) {
      setSetting('err_tg_day', today()); setSetting('err_tg_n', (string)($cnt + 1));
      try { tgSend("⚠️ <b>Новая ошибка на сайте</b>\n" . htmlspecialchars($msg) . "\n" . htmlspecialchars(($app !== '' ? "[$app] " : '') . $src . ($line ? ":$line" : '')) . "\n" . htmlspecialchars($ua)); } catch (Throwable $e) {}
    }
  }
  out([]);
}

case 'tour_save': {
  $u = me(); requireAccess($u);
  if (!isAdult($u)) fail('forbidden', 403);
  $name = str($in['name'] ?? '', 60); if ($name === '') fail('no_name');
  $grp = str($in['grp'] ?? '', 40);
  $from = strtotime((string)($in['from'] ?? '') . ' 00:00:00'); $to = strtotime((string)($in['to'] ?? '') . ' 23:59:59');
  if (!$from || !$to || $to < $from || $to - $from > 62 * 86400) fail('bad_dates');
  $vals = [$name, $grp, $from * 1000, $to * 1000 + 999];
  if (!empty($in['id'])) {
    $t = q("SELECT * FROM {$P}tours WHERE id = ? AND owner_id = ?", [(int)$in['id'], $u['id']])->fetch(); if (!$t) fail('not_found', 404);
    q("UPDATE {$P}tours SET name = ?, grp = ?, t_from = ?, t_to = ? WHERE id = ?", array_merge($vals, [(int)$t['id']]));
  } else {
    if ((int)q("SELECT COUNT(*) c FROM {$P}tours WHERE owner_id = ? AND t_to > ?", [$u['id'], now()])->fetch()['c'] >= 20) fail('too_many');
    q("INSERT INTO {$P}tours (owner_id, grp, name, t_from, t_to, created) VALUES (?,?,?,?,?,?)", array_merge([$u['id']], [$grp, $name, $vals[2], $vals[3]], [now()]));
  }
  out(['ok' => true]);
}
case 'tour_delete': {
  $u = me();
  q("DELETE FROM {$P}tours WHERE id = ? AND owner_id = ?", [(int)($in['id'] ?? 0), $u['id']]);
  out(['ok' => true]);
}

case 'admin_voice': {
  // записать / удалить фразу озвучки (файл WAV готовит браузер администратора)
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $lang = (string)($in['lang'] ?? ''); $key = (string)($in['key'] ?? '');
  if ($key !== '' && (!in_array($lang, ['kk', 'ru'], true) || !preg_match('/^[a-z0-9_]{1,40}$/', $key))) fail('bad_request');
  if ($key !== '') {
    $dir = voiceDir() . '/' . $lang; $file = "$dir/$key.wav";
    if (!empty($in['delete'])) { if (is_file($file)) @unlink($file); }
    else {
      $bin = base64_decode((string)($in['data'] ?? ''), true);
      if ($bin === false || strlen($bin) < 100 || strlen($bin) > 2 * 1024 * 1024 || substr($bin, 0, 4) !== 'RIFF' || substr($bin, 8, 4) !== 'WAVE') fail('bad_audio');
      if (!is_dir($dir) && !@mkdir($dir, 0755, true)) fail('voice_write', 500, ['detail' => 'не удалось создать папку ' . $dir]);
      if (@file_put_contents($file, $bin) === false) fail('voice_write', 500, ['detail' => 'нет прав на запись в ' . $dir]);
    }
  }
  out(['voice' => voiceManifest()]);
}

case 'tl_feed': {
  out(['lessons' => tlFeed(me(false))]);
}
case 'tl_list': {
  $u = me(); if (!in_array($u['role'], ['admin', 'teacher'], true)) fail('forbidden', 403);
  $rows = $u['role'] === 'admin' ? q("SELECT l.*, x.name owner_name, x.role owner_role FROM {$P}tlessons l LEFT JOIN {$P}users x ON x.id = l.owner_id ORDER BY (l.owner_id = ?) DESC, l.ord, l.id", [$u['id']])->fetchAll()
                                 : q("SELECT * FROM {$P}tlessons WHERE owner_id = ? ORDER BY ord, id", [$u['id']])->fetchAll();
  out(['lessons' => array_map(fn($r) => tlPub($r) + ['owner_name' => $r['owner_name'] ?? '', 'mine' => (int)$r['owner_id'] === $u['id']], $rows)]);
}
case 'tl_save': {
  $u = me(); if (!in_array($u['role'], ['admin', 'teacher'], true)) fail('forbidden', 403);
  if ($u['role'] === 'teacher') requireAccess($u);
  $title = str($in['title'] ?? '', 60); if ($title === '') fail('no_name');
  $lang = in_array($in['lang'] ?? '', ['kk', 'ru', 'both'], true) ? $in['lang'] : 'both';
  $icon = mb_substr(trim((string)($in['icon'] ?? '')), 0, 4); if ($icon === '') $icon = '⭐';
  $qs = tlClean($in); $pub = !empty($in['published']) && $qs ? 1 : 0;
  $data = json_encode($qs, JSON_UNESCAPED_UNICODE);
  if (!empty($in['id'])) {
    $r = q("SELECT * FROM {$P}tlessons WHERE id = ?", [(int)$in['id']])->fetch();
    if (!$r || ($u['role'] !== 'admin' && (int)$r['owner_id'] !== $u['id'])) fail('not_found', 404);
    q("UPDATE {$P}tlessons SET title = ?, icon = ?, lang = ?, data = ?, published = ?, updated = ? WHERE id = ?", [$title, $icon, $lang, $data, $pub, now(), (int)$r['id']]);
    $id = (int)$r['id'];
  } else {
    if ($u['role'] !== 'admin' && (int)q("SELECT COUNT(*) c FROM {$P}tlessons WHERE owner_id = ?", [$u['id']])->fetch()['c'] >= 60) fail('too_many');
    $ord = (int)(q("SELECT MAX(ord) m FROM {$P}tlessons WHERE owner_id = ?", [$u['id']])->fetch()['m'] ?? 0) + 1;
    q("INSERT INTO {$P}tlessons (owner_id, lang, title, icon, data, published, ord, created, updated) VALUES (?,?,?,?,?,?,?,?,?)", [$u['id'], $lang, $title, $icon, $data, $pub, $ord, now(), now()]);
    $id = (int)$db->lastInsertId();
  }
  out(['lesson' => tlPub(q("SELECT * FROM {$P}tlessons WHERE id = ?", [$id])->fetch()), 'dropped' => count(is_array($in['qs'] ?? null) ? $in['qs'] : []) - count($qs)]);
}
case 'tl_delete': {
  $u = me(); if (!in_array($u['role'], ['admin', 'teacher'], true)) fail('forbidden', 403);
  $r = q("SELECT * FROM {$P}tlessons WHERE id = ?", [(int)($in['id'] ?? 0)])->fetch();
  if ($r && ($u['role'] === 'admin' || (int)$r['owner_id'] === $u['id'])) q("DELETE FROM {$P}tlessons WHERE id = ?", [(int)$r['id']]);
  out(['ok' => true]);
}
case 'tl_order': {
  $u = me(); if (!in_array($u['role'], ['admin', 'teacher'], true)) fail('forbidden', 403);
  foreach (array_values(is_array($in['ids'] ?? null) ? $in['ids'] : []) as $i => $id) q("UPDATE {$P}tlessons SET ord = ? WHERE id = ? AND owner_id = ?", [$i + 1, (int)$id, $u['id']]);
  out(['ok' => true]);
}
case 'tl_media': {
  // картинка (JPEG, уменьшенная в браузере) или озвучка вопроса (WAV)
  $u = me(); if (!in_array($u['role'], ['admin', 'teacher'], true)) fail('forbidden', 403);
  $ico = ($in['kind'] ?? '') === 'ico'; $pgi = ($in['kind'] ?? '') === 'pg';   // pg — картинка для страницы конструктора
  $kind = ($in['kind'] ?? '') === 'snd' ? 'snd' : 'img';
  $bin = base64_decode((string)($in['data'] ?? ''), true);
  $png = $bin !== false && substr($bin, 0, 8) === "\x89PNG\r\n\x1a\n";
  $max = $ico ? 300 * 1024 : ($pgi ? 1600 * 1024 : ($kind === 'img' ? 600 * 1024 : 2 * 1024 * 1024));
  $okType = $bin !== false && ($kind === 'img' ? (substr($bin, 0, 3) === "\xFF\xD8\xFF" || (($ico || $pgi) && $png)) : (substr($bin, 0, 4) === 'RIFF' && substr($bin, 8, 4) === 'WAVE'));
  if (($ico || $pgi) && $u['role'] !== 'admin') fail('forbidden', 403);
  if (!$okType || strlen($bin) < 60 || strlen($bin) > $max) fail('bad_media');
  if ($u['role'] !== 'admin') {
    $used = q("SELECT COUNT(*) c, COALESCE(SUM(size), 0) s FROM {$P}tmedia WHERE owner_id = ?", [$u['id']])->fetch();
    if ((int)$used['c'] >= 400 || (int)$used['s'] + strlen($bin) > 80 * 1024 * 1024) fail('media_quota');
  }
  $name = substr(sha1($bin), 0, 20) . ($kind === 'img' ? ($png ? '.png' : '.jpg') : '.wav');
  $dir = mediaDir() . '/' . $kind;
  if (!is_dir($dir) && !@mkdir($dir, 0755, true)) fail('voice_write', 500, ['detail' => 'не удалось создать папку ' . $dir]);
  if (!is_file("$dir/$name") && @file_put_contents("$dir/$name", $bin) === false) fail('voice_write', 500, ['detail' => 'нет прав на запись в ' . $dir]);
  try { q(insIgnore() . " {$P}tmedia (name, owner_id, kind, size, created) VALUES (?,?,?,?,?)", [$name, $u['id'], $kind, strlen($bin), now()]); } catch (Throwable $e) {}
  out(['name' => $name]);
}

case 'admin_stats': {
  // воронка: посещения → проверка уровня → регистрации → занимались → оплатили
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $days = in_array((int)($in['days'] ?? 30), [7, 30, 90], true) ? (int)$in['days'] : 30;
  $d0 = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')); $ms0 = strtotime($d0 . ' 00:00:00') * 1000;
  $rows = [];
  for ($i = 0; $i < $days; $i++) { $d = date('Y-m-d', strtotime($d0 . " +$i days")); $rows[$d] = ['day' => $d, 'visits' => 0, 'check' => 0, 'regs' => 0, 'active' => 0, 'paid' => 0, 'share' => 0, 'duel' => 0]; }
  foreach (q("SELECT day, COUNT(*) c FROM {$P}visits WHERE day >= ? GROUP BY day", [$d0])->fetchAll() as $r) if (isset($rows[$r['day']])) $rows[$r['day']]['visits'] = (int)$r['c'];
  $src = []; $ev = [];
  foreach (q("SELECT day, kind, n FROM {$P}events WHERE day >= ?", [$d0])->fetchAll() as $r) {
    $k = $r['kind']; $n = (int)$r['n']; $ev[$k] = ($ev[$k] ?? 0) + $n;
    if (!isset($rows[$r['day']])) continue;
    if ($k === 'check_done') $rows[$r['day']]['check'] += $n;
    if ($k === 'share') $rows[$r['day']]['share'] += $n;
    if ($k === 'duel_start' || $k === 'duel_open') $rows[$r['day']]['duel'] += $n;
    if (strpos($k, 'src_') === 0) $src[substr($k, 4)] = ($src[substr($k, 4)] ?? 0) + $n;
  }
  $refRegs = 0;
  foreach (q("SELECT id, created, ref_by FROM {$P}users WHERE role <> 'admin' AND created >= ?", [$ms0])->fetchAll() as $r) {
    $d = date('Y-m-d', intdiv((int)$r['created'], 1000)); if (!isset($rows[$d])) continue;
    $rows[$d]['regs']++; if (!empty($r['ref_by'])) $refRegs++;
    $act = q("SELECT 1 FROM {$P}results x JOIN {$P}students s ON s.id = x.student_id WHERE (s.owner_id = ? OR s.user_id = ?) AND x.created <= ? LIMIT 1", [$r['id'], $r['id'], (int)$r['created'] + 7 * DAY])->fetch();
    if ($act) $rows[$d]['active']++;
  }
  foreach (q("SELECT at FROM {$P}pays WHERE at >= ?", [$ms0])->fetchAll() as $r) { $d = date('Y-m-d', intdiv((int)$r['at'], 1000)); if (isset($rows[$d])) $rows[$d]['paid']++; }
  $tot = ['visits' => 0, 'check' => 0, 'regs' => 0, 'active' => 0, 'paid' => 0, 'share' => 0, 'duel' => 0];
  foreach ($rows as $r) foreach ($tot as $k => $v) $tot[$k] += $r[$k];
  arsort($src);
  out(['days' => $days, 'rows' => array_values(array_reverse($rows)), 'tot' => $tot, 'src' => $src, 'ev' => $ev, 'ref_regs' => $refRegs,
       'ref_paid' => (int)q("SELECT COUNT(*) c FROM {$P}users WHERE ref_paid = 1 AND created >= ?", [$ms0])->fetch()['c']]);
}

case 'admin_errors': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  if (!empty($in['clear'])) q("DELETE FROM {$P}errlog");
  if (isset($in['err_tg'])) setSetting('err_tg', $in['err_tg'] ? '1' : '0');
  out(['errors' => array_map(fn($r) => ['id' => (int)$r['id'], 'at' => (int)$r['at'], 'first' => (int)$r['first_at'], 'msg' => $r['msg'], 'src' => $r['src'], 'line' => (int)$r['line'],
        'app' => $r['app'], 'url' => $r['url'], 'ua' => $r['ua'], 'n' => (int)$r['n'], 'uid' => $r['uid'] !== null ? (int)$r['uid'] : null],
        q("SELECT * FROM {$P}errlog ORDER BY at DESC LIMIT 100")->fetchAll()), 'err_tg' => setting('err_tg', '1') === '1']);
}

case 'admin_jobs_now': {
  // кнопки «проверить сейчас»: задача дня и резервная копия в Telegram
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $what = (string)($in['what'] ?? '');
  try {
    if ($what === 'daily') {
      $chat = setting('daily_chat') !== '' ? setting('daily_chat') : trim(explode(',', setting('tg_chats'))[0] ?? '');
      if ($chat === '') throw new Exception('Укажите канал или чат администратора');
      sendDaily($chat);
      out(['ok' => true, 'to' => $chat]);
    }
    if ($what === 'backup') { $r = runBackupTg(true); out(['ok' => true, 'sent' => $r['sent']]); }
    if ($what === 'preview') out(['text' => dailyText(today()), 'tomorrow' => dailyText(date('Y-m-d', strtotime('+1 day')))]);
  } catch (Throwable $e) { fail('notify_failed', 400, ['detail' => $e->getMessage()]); }
  fail('bad_request');
}

case 'remind_toggle': {
  $u = me();
  q("UPDATE {$P}users SET remind_off = ? WHERE id = ?", [empty($in['off']) ? 0 : 1, $u['id']]);
  $r = userRow($u['id']); $r['id'] = (int)$r['id'];
  out(session($r));
}

case 'task_save': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $app = (string)($in['app'] ?? '');
  if (!in_array($app, ['math', 'fast', 'abacus', 'chess', 'logic', 'togyz', 'tiny', 'write', 'any'], true)) fail('bad_app');
  $cnt = max(1, min(100, (int)($in['cnt'] ?? 0)));
  $dueS = (string)($in['due'] ?? '');
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueS) || !($due = strtotime($dueS . ' 23:59:59')) || $due < time()) fail('bad_due');
  $sid = null; $grp = '';
  if (!empty($in['student_id'])) { $s = student($u, $in['student_id']); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403); $sid = (int)$s['id']; }
  else $grp = str($in['grp'] ?? '', 40);
  if ((int)q("SELECT COUNT(*) c FROM {$P}tasks WHERE owner_id = ? AND due >= ?", [$u['id'], now()])->fetch()['c'] >= 100) fail('too_many_tasks');
  q("INSERT INTO {$P}tasks (owner_id, grp, student_id, app, cnt, due, note, created) VALUES (?,?,?,?,?,?,?,?)",
    [$u['id'], $grp, $sid, $app, $cnt, $due * 1000, str($in['note'] ?? '', 80), now()]);
  out(['id' => (int)$db->lastInsertId()]);
}

case 'task_delete': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  q("DELETE FROM {$P}tasks WHERE id = ? AND owner_id = ?", [(int)($in['id'] ?? 0), $u['id']]);
  out([]);
}

// личный срок доступа учеников (пусто — по сроку учителя)
case 'student_until': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $until = endOfDay((string)($in['date'] ?? ''));
  foreach (array_slice((array)($in['ids'] ?? []), 0, 300) as $sid) {
    $s = student($u, $sid); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403);
    q("UPDATE {$P}students SET until = ? WHERE id = ?", [$until, $s['id']]);
  }
  out(['students' => myStudents($u)]);
}

// ссылки для входа без пароля: действуют до конца выбранного дня (по умолчанию — сегодня)
case 'link_create': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $date = (string)($in['date'] ?? '');
  $exp = endOfDay($date !== '' ? $date : date('Y-m-d'));
  if ($exp <= now() || $exp > now() + 31 * DAY) fail('bad_date');
  $res = [];
  foreach (array_slice((array)($in['ids'] ?? []), 0, 300) as $sid) {
    $s = student($u, $sid); if ((int)$s['owner_id'] !== $u['id']) fail('forbidden', 403);
    ensureStudentUser($s);
    q("DELETE FROM {$P}links WHERE student_id = ?", [$s['id']]);   // новая ссылка заменяет прежнюю
    $t = bin2hex(random_bytes(24));
    q("INSERT INTO {$P}links (token, owner_id, student_id, expires, created) VALUES (?,?,?,?,?)", [$t, $u['id'], $s['id'], $exp, now()]);
    $res[] = ['id' => (int)$s['id'], 'name' => $s['name'], 'grp' => $s['grp'], 'link' => $t, 'expires' => $exp];
  }
  q("DELETE FROM {$P}links WHERE expires < ?", [now() - 7 * DAY]);
  out(['links' => $res, 'students' => myStudents($u)]);
}

case 'link_login': {
  throttle();
  $t = (string)($in['link'] ?? '');
  $l = preg_match('/^[a-f0-9]{48}$/', $t) ? q("SELECT * FROM {$P}links WHERE token = ?", [$t])->fetch() : false;
  $exp = 0;
  if ($l) {                                   // разовая ссылка на день
    if ((int)$l['expires'] <= now()) fail('link_expired', 410);
    $s = q("SELECT * FROM {$P}students WHERE id = ?", [(int)$l['student_id']])->fetch();
    $exp = (int)$l['expires'];
  } else {                                    // постоянная личная ссылка: работает только в дни занятий класса
    $s = preg_match('/^[a-f0-9]{48}$/', $t) ? q("SELECT * FROM {$P}students WHERE plink = ?", [$t])->fetch() : false;
    if (!$s) { q("INSERT INTO {$P}fails (ip, ts) VALUES (?,?)", [ip(), now()]); fail('link_invalid', 404); }
    if (!classOpenOn((int)$s['owner_id'], (string)$s['grp'], date('Y-m-d'))) {
      $nx = classNextOpen((int)$s['owner_id'], (string)$s['grp']);
      fail('link_closed', 403, ['detail' => $nx ? 'Следующее занятие: ' . date('d.m.Y', strtotime($nx)) . '.' : 'Попросите учителя открыть доступ.']);
    }
    $exp = strtotime('today 23:59:59') * 1000;
  }
  $user = $s && $s['user_id'] ? userRow((int)$s['user_id']) : null;
  if (!$user || $user['role'] !== 'student' || $user['status'] === 'blocked') fail('link_invalid', 404);
  $user['id'] = (int)$user['id'];
  $tok = bin2hex(random_bytes(32));   // вход живёт до конца дня занятия (или срока разовой ссылки)
  q("INSERT INTO {$P}tokens (token, user_id, created, used, expires) VALUES (?,?,?,?,?)", [$tok, $user['id'], now(), now(), $exp]);
  out(session($user, $tok) + ['expires' => $exp]);
}

// управление классом: дни занятий и постоянные ссылки
case 'class_info': case 'class_open': case 'class_sched': case 'class_links_reset': {
  $u = me(); if (!isAdult($u)) fail('forbidden', 403);
  $grp = str($in['grp'] ?? '', 40);
  if ($action === 'class_open') {
    $d = validDay((string)($in['date'] ?? date('Y-m-d')));
    q("DELETE FROM {$P}class_rules WHERE owner_id = ? AND grp = ? AND kind IN ('day','off') AND val = ?", [$u['id'], $grp, $d]);
    if (empty($in['remove'])) q("INSERT INTO {$P}class_rules (owner_id, grp, kind, val, until) VALUES (?,?,?,?,'')", [$u['id'], $grp, !empty($in['open']) ? 'day' : 'off', $d]);
  } elseif ($action === 'class_sched') {
    q("DELETE FROM {$P}class_rules WHERE owner_id = ? AND grp = ? AND kind = 'wd'", [$u['id'], $grp]);
    $wd = array_values(array_unique(array_filter(array_map('intval', (array)($in['wd'] ?? [])), fn($x) => $x >= 1 && $x <= 7)));
    $until = (string)($in['until'] ?? ''); if ($until !== '') validDay($until);
    if ($wd) q("INSERT INTO {$P}class_rules (owner_id, grp, kind, val, until) VALUES (?,?,?,?,?)", [$u['id'], $grp, 'wd', implode(',', $wd), $until]);
  } elseif ($action === 'class_links_reset') {
    q("UPDATE {$P}students SET plink = NULL WHERE owner_id = ? AND grp = ?", [$u['id'], $grp]);
  }
  out(['class' => classInfo($u, $grp)]);
}

case 'admin_tpls': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  if (isset($in['tpls'])) {
    if (!is_array($in['tpls']) || count($in['tpls']) > 40) fail('bad_tpl');
    $seen = []; $out = [];
    foreach ($in['tpls'] as $t) { $c = tplClean($t); if (isset($seen[$c['id']])) $c['id'] = 't' . bin2hex(random_bytes(4)); $seen[$c['id']] = 1; $out[] = $c; }
    setSetting('access_tpls', json_encode($out, JSON_UNESCAPED_UNICODE));
  }
  out(['tpls' => tplList()]);
}

/* ---------- админ-панель ---------- */
case 'admin_progress': {
  // прогресс всех учеников: активность, точность, уровень абакуса, скорость чтения
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $now = now(); $w7 = $now - 7 * DAY; $d30 = $now - 30 * DAY;
  $owners = [];
  foreach (q("SELECT * FROM {$P}users")->fetchAll() as $o) $owners[(int)$o['id']] = $o;
  $list = []; $tot = ['students' => 0, 'active7' => 0, 'sessions7' => 0, 'sessions' => 0];
  foreach (q("SELECT * FROM {$P}students ORDER BY id")->fetchAll() as $st) {
    $o = $owners[(int)$st['owner_id']] ?? null;
    if (!$o || $o['role'] === 'admin') continue;          // свои демо-ученики админа не нужны
    $r = ['id' => (int)$st['id'], 'name' => $st['name'], 'grp' => $st['grp'], 'owner' => $o['name'], 'owner_login' => $o['login'],
          'owner_role' => $o['role'], 'self' => (int)$st['user_id'] === (int)$st['owner_id'], 'access' => access($o)['status'],
          'last' => 0, 'n' => 0, 'n7' => 0, 'days7' => 0, 'math_n' => 0, 'acc' => null, 'ab_level' => null, 'ab_lessons' => 0, 'wpm' => 0, 'fast_n' => 0, 'ch_n' => 0, 'ch_lv' => 0, 'lg_n' => 0, 'tq_n' => 0, 'tq_w' => 0, 'tn_n' => 0, 'wr_n' => 0];
    $days = []; $accs = [];
    foreach (q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 3000", [$st['id']])->fetchAll() as $row) {
      $d = json_decode($row['data'], true); $t = (int)($d['date'] ?? 0);
      $r['n']++; $r['last'] = max($r['last'], $t);
      if ($t >= $w7) { $r['n7']++; $days[date('Y-m-d', intdiv($t, 1000))] = 1; }
      if ($row['app'] === 'math') { $r['math_n']++; if (count($accs) < 10 && !empty($d['total'])) $accs[] = $d['correct'] / $d['total']; }
      elseif ($row['app'] === 'abacus') { if ((int)($d['stars'] ?? 0) >= 1) { $r['ab_lessons']++; $r['ab_level'] = max((int)$r['ab_level'], (int)($d['level'] ?? 0)); } }
      elseif ($row['app'] === 'tiny') { $r['tn_n']++; }
      elseif ($row['app'] === 'write') { $r['wr_n']++; }
      elseif ($row['app'] === 'togyz') { $r['tq_n']++; if (($d['ex'] ?? '') === 'game' && ($d['res'] ?? '') === 'w') $r['tq_w']++; }
      elseif ($row['app'] === 'logic') { if (in_array($d['ex'] ?? '', ['sudoku', 'kenken'], true)) $r['lg_n']++; }
      elseif ($row['app'] === 'chess') { $r['ch_n']++; $r['ch_lv'] = max($r['ch_lv'], (int)($d['lvdone'] ?? 0)); }
      else {
        $r['fast_n']++;
        if (($d['ex'] ?? '') === 'speed' && $t >= $d30) {
          $w = isset($d['value']) ? (int)$d['value'] : (preg_match('/(\d+)\s*(сл\/мин|сөз\/мин)/u', (string)($d['label'] ?? ''), $m) ? (int)$m[1] : 0);
          $r['wpm'] = max($r['wpm'], $w);
        }
      }
    }
    $r['days7'] = count($days);
    if ($accs) $r['acc'] = (int)round(array_sum($accs) / count($accs) * 100);
    $tot['students']++; $tot['sessions'] += $r['n']; $tot['sessions7'] += $r['n7']; if ($r['n7']) $tot['active7']++;
    $list[] = $r;
  }
  usort($list, fn($a, $b) => $b['last'] <=> $a['last']);
  out(['students' => $list, 'totals' => $tot]);
}

case 'admin_users': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  // ученики с логином от родителя/учителя не показываются — у них доступ владельца
  $rows = q("SELECT u.*, (SELECT COUNT(*) FROM {$P}students s WHERE s.owner_id = u.id) kids,
             (SELECT s2.owner_id FROM {$P}students s2 WHERE s2.user_id = u.id LIMIT 1) own_of
             FROM {$P}users u WHERE u.role <> 'admin' ORDER BY u.id DESC LIMIT 2000")->fetchAll();
  $plans = []; foreach (plansFor(null, null, true) as $p) $plans[$p['id']] = $p;
  $list = [];
  foreach ($rows as $r) {
    if ($r['role'] === 'student' && $r['own_of'] !== null && (int)$r['own_of'] !== (int)$r['id']) continue;
    $a = access($r);
    $list[] = pubUser($r) + ['status' => $a['status'], 'until' => $a['until'], 'created' => (int)$r['created'], 'kids' => (int)$r['kids'],
      'plan' => $a['plan'], 'request' => $a['request'], 'paid_at' => $r['paid_at'] ? (int)$r['paid_at'] : null, 'pay_note' => $r['pay_note'] ?? '', 'ref_by' => !empty($r['ref_by']) ? (($rb = userRow((int)$r['ref_by'])) ? $rb['name'] . ' (' . $rb['login'] . ')' : '#' . $r['ref_by']) : null, 'ref_paid' => (int)($r['ref_paid'] ?? 0) === 1, 'req_at' => $r['req_at'] ? (int)$r['req_at'] : null, 'promo' => $r['promo_code'] ?? null, 'sub' => subOk($r['sub_id'] ?? 'full')];
  }
  out(['users' => $list, 'notify_error' => setting('notify_error')]);
}

case 'admin_user': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $t = userRow((int)($in['id'] ?? 0)); if (!$t || $t['role'] === 'admin') fail('not_found', 404);
  $tid = (int)$t['id'];
  switch ((string)($in['do'] ?? '')) {
    case 'activate': {
      $plan = !empty($in['plan_id']) ? planById($in['plan_id']) : null;
      $days = (int)($in['days'] ?? 0); if ($plan && $days <= 0) $days = (int)$plan['days'];
      $until = activate($tid, $days, $plan ? (int)$plan['id'] : null, isset($in['sub']) ? (string)$in['sub'] : null);
      userActivatedMail($tid, $until);
      break;
    }
    case 'set_until': {
      $d = (string)($in['date'] ?? '');
      $until = $d === '' ? null : (strtotime($d . ' 23:59:59') * 1000);
      q("UPDATE {$P}users SET status = 'active', until = ?, req_plan_id = NULL, paid_at = NULL, pay_note = '' WHERE id = ?", [$until, $tid]);
      break;
    }
    case 'set_sub': q("UPDATE {$P}users SET sub_id = ? WHERE id = ?", [subOk($in['sub'] ?? 'full'), $tid]); break;
    case 'forever': q("UPDATE {$P}users SET status = 'active', until = NULL, req_plan_id = NULL, paid_at = NULL, pay_note = '' WHERE id = ?", [$tid]); break;
    case 'attach':
      attachUser($u, $t, (string)($in['teacher_id'] ?? ''), str($in['grp'] ?? '', 40), endOfDay((string)($in['date'] ?? '')));
      break;
    case 'apply_tpl': {
      $tpl = tplById((string)($in['tpl_id'] ?? '')); if (!$tpl) fail('bad_tpl');
      applyTpl($u, $t, $tpl);
      break;
    }
    case 'block': q("UPDATE {$P}users SET status = 'blocked', req_plan_id = NULL WHERE id = ?", [$tid]); q("DELETE FROM {$P}tokens WHERE user_id = ?", [$tid]); break;
    case 'unblock': q("UPDATE {$P}users SET status = 'pending' WHERE id = ?", [$tid]); break;
    case 'games_open': q("UPDATE {$P}users SET games_open = 1 WHERE id = ?", [$tid]); break;
    case 'games_close': q("UPDATE {$P}users SET games_open = 0 WHERE id = ?", [$tid]); break;
    case 'reset_password': {
      $pass = kidPassword() . random_int(0, 9);
      q("UPDATE {$P}users SET pass = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $tid]);
      q("DELETE FROM {$P}tokens WHERE user_id = ?", [$tid]);
      out(['password' => $pass]);
    }
    case 'delete': {
      foreach (q("SELECT id, user_id FROM {$P}students WHERE owner_id = ?", [$tid])->fetchAll() as $s) {
        q("DELETE FROM {$P}results WHERE student_id = ?", [$s['id']]); q("DELETE FROM {$P}states WHERE student_id = ?", [$s['id']]);
        if ($s['user_id'] && (int)$s['user_id'] !== $tid) { q("DELETE FROM {$P}tokens WHERE user_id = ?", [$s['user_id']]); q("DELETE FROM {$P}users WHERE id = ?", [$s['user_id']]); }
      }
      q("DELETE FROM {$P}students WHERE owner_id = ?", [$tid]);
      q("DELETE FROM {$P}tasks WHERE owner_id = ?", [$tid]);
      q("DELETE FROM {$P}tokens WHERE user_id = ?", [$tid]);
      q("DELETE FROM {$P}users WHERE id = ?", [$tid]);
      break;
    }
    default: fail('bad_action');
  }
  out([]);
}

case 'admin_backup': {
  // резервная копия базы в JSON (без паролей и токенов входа)
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $dump = backupData();
  header('Content-Type: application/json; charset=utf-8');
  header('Content-Disposition: attachment; filename="backup-' . date('Y-m-d') . '.json"');
  echo json_encode($dump, JSON_UNESCAPED_UNICODE);
  exit;
}

case 'admin_promos': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  if (isset($in['bar_days'])) setSetting('bar_days', (string)max(0, min(365, (int)$in['bar_days'])));
  out(['promos' => promoList(), 'bar_days' => (int)setting('bar_days', '30')]);
}
case 'admin_promo_save': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $id = (int)($in['id'] ?? 0);
  $code = promoNorm((string)($in['code'] ?? ''));
  if (mb_strlen($code) < 3 || mb_strlen($code) > 30) fail('promo_code_bad');
  if (q("SELECT id FROM {$P}promos WHERE code = ? AND id <> ?", [$code, $id])->fetch()) fail('promo_code_taken', 409);
  $days = !empty($in['forever']) ? 0 : max(1, min(3650, (int)($in['days'] ?? 0)));
  $max = max(0, min(1000000, (int)($in['max'] ?? 0)));
  $roles = implode(',', array_values(array_intersect(['parent', 'teacher', 'student'], array_map('strval', (array)($in['roles'] ?? [])))));
  if ($roles === '') fail('promo_roles');
  $vt = (string)($in['valid_to'] ?? '');
  $validTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $vt) ? strtotime($vt . ' 23:59:59') * 1000 : null;
  $note = str($in['note'] ?? '', 120);
  $active = !empty($in['active']) ? 1 : 0; $sub = subOk($in['sub'] ?? 'full');
  if ($id) {
    if (!q("SELECT id FROM {$P}promos WHERE id = ?", [$id])->fetch()) fail('not_found', 404);
    q("UPDATE {$P}promos SET code = ?, days = ?, max_uses = ?, roles = ?, valid_to = ?, note = ?, active = ?, sub_id = ? WHERE id = ?", [$code, $days, $max, $roles, $validTo, $note, $active, $sub, $id]);
  } else {
    q("INSERT INTO {$P}promos (code, days, max_uses, used, roles, valid_to, note, active, created, sub_id) VALUES (?,?,?,?,?,?,?,?,?,?)", [$code, $days, $max, 0, $roles, $validTo, $note, $active, now(), $sub]);
  }
  out(['promos' => promoList(), 'bar_days' => (int)setting('bar_days', '30')]);
}
case 'admin_promo_delete': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $id = (int)($in['id'] ?? 0);
  q("DELETE FROM {$P}promo_uses WHERE promo_id = ?", [$id]);
  q("DELETE FROM {$P}promos WHERE id = ?", [$id]);
  out(['promos' => promoList(), 'bar_days' => (int)setting('bar_days', '30')]);
}

case 'page_get': {
  $slug = strtolower(str($in['slug'] ?? '', 60));
  $r = q("SELECT * FROM {$P}pages WHERE slug = ?", [$slug])->fetch();
  $u = me(false);
  if (!$r) fail('page_not_found', 404);
  if ($u && $u['role'] === 'admin' && !empty($in['draft'])) out(['page' => pgOut($r, true)]);
  if (!(int)$r['published'] || !$r['data']) fail('page_not_found', 404);
  out(['page' => pgOut($r, false)]);
}
case 'admin_pages': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  out(['pages' => pgList()]);
}
case 'admin_page_save': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $id = (int)($in['id'] ?? 0); $slug = strtolower(trim((string)($in['slug'] ?? '')));
  if (!is_array($in['data'] ?? null)) fail('bad_page');
  $js = json_encode(pgClean($in['data']), JSON_UNESCAPED_UNICODE);
  if (strlen($js) > 800000) fail('page_big');
  $old = $id ? q("SELECT * FROM {$P}pages WHERE id = ?", [$id])->fetch() : null;
  if ($id && !$old) fail('page_not_found', 404);
  if ($old && in_array($old['slug'], PG_SYS, true)) $slug = $old['slug'];
  if (!in_array($slug, PG_SYS, true) && (!pgSlugOk($slug) || in_array($slug, PG_RESERVED, true))) fail('page_slug');
  if (q("SELECT id FROM {$P}pages WHERE slug = ? AND id <> ?", [$slug, $id])->fetch()) fail('page_slug_taken');
  $pub = !empty($in['publish']);
  if ($old) {
    if ($pub) q("UPDATE {$P}pages SET slug = ?, data = ?, draft = NULL, published = 1, updated = ? WHERE id = ?", [$slug, $js, now(), $id]);
    else q("UPDATE {$P}pages SET slug = ?, draft = ?, updated = ? WHERE id = ?", [$slug, $js, now(), $id]);
  } else {
    q("INSERT INTO {$P}pages (slug, data, draft, published, created, updated) VALUES (?,?,?,?,?,?)", [$slug, $pub ? $js : null, $pub ? null : $js, $pub ? 1 : 0, now(), now()]);
    $id = (int)$db->lastInsertId();
  }
  if ($pub && strpos($slug, 'doc-') === 0) setSetting('docs_date', date('d.m.Y'));   // новая редакция документа
  $r = q("SELECT * FROM {$P}pages WHERE id = ?", [$id])->fetch();
  out(['page' => pgOut($r, true), 'pages' => pgList(), 'home' => pgHome(), 'sys' => ['login' => pgSys('login'), 'lock' => pgSys('lock')]]);
}
case 'admin_page_do': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $r = q("SELECT * FROM {$P}pages WHERE id = ?", [(int)($in['id'] ?? 0)])->fetch(); if (!$r) fail('page_not_found', 404);
  $id = (int)$r['id'];
  switch ((string)($in['do'] ?? '')) {
    case 'publish': if (!$r['draft'] && !$r['data']) fail('bad_page'); q("UPDATE {$P}pages SET data = COALESCE(draft, data), draft = NULL, published = 1, updated = ? WHERE id = ?", [now(), $id]); if (strpos($r['slug'], 'doc-') === 0) setSetting('docs_date', date('d.m.Y')); break;
    case 'unpublish': q("UPDATE {$P}pages SET published = 0, updated = ? WHERE id = ?", [now(), $id]); break;
    case 'discard': if ($r['data']) q("UPDATE {$P}pages SET draft = NULL, updated = ? WHERE id = ?", [now(), $id]); break;
    case 'delete': q("DELETE FROM {$P}pages WHERE id = ?", [$id]); break;
    case 'duplicate': {
      if (in_array($r['slug'], PG_SYS, true)) fail('bad_page');
      $base = substr($r['slug'], 0, 52) . '-copy'; $slug = $base; $n = 2;
      while (q("SELECT id FROM {$P}pages WHERE slug = ?", [$slug])->fetch()) $slug = $base . $n++;
      $d = json_decode($r['draft'] ?: $r['data'], true) ?: [];
      if (isset($d['title']['ru'])) $d['title']['ru'] .= ' (копия)';
      if (!empty($d['title']['kk'])) $d['title']['kk'] .= ' (көшірме)';
      q("INSERT INTO {$P}pages (slug, data, draft, published, created, updated) VALUES (?,?,?,?,?,?)", [$slug, null, json_encode($d, JSON_UNESCAPED_UNICODE), 0, now(), now()]);
      break;
    }
    default: fail('bad_request');
  }
  out(['pages' => pgList(), 'home' => pgHome(), 'sys' => ['login' => pgSys('login'), 'lock' => pgSys('lock')]]);
}
case 'admin_doc_default': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $d = ($in['d'] ?? '') === 'privacy' ? 'privacy' : 'offer';
  out(['html' => $d === 'privacy' ? docPrivacy() : docOffer(), 'vars' => array_keys(docVars())]);
}
case 'admin_seo': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  out(['seo' => seoData(), 'def' => seoDef(), 'saved' => (int)setting('seo_at', '0'), 'site' => seoSite()]);
}
case 'admin_seo_preview': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $d = seoData(); seoMerge($d, $in);
  $files = seoBuild($d); $l = ($in['lang'] ?? '') === 'kk' ? 'kk' : 'ru'; $id = (string)($in['id'] ?? '');
  $slug = 'index'; foreach ($d['pages'] as $p) if ($p['id'] === $id) $slug = $p[$l]['slug'];
  out(['html' => $files["learn/$l/$slug.html"] ?? '']);
}
case 'admin_seo_save': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $ov = json_decode(setting('seo', ''), true); if (!is_array($ov)) $ov = ['pages' => [], 'ui' => []];
  $id = (string)($in['id'] ?? '');
  if (!empty($in['reset'])) { if ($id === '_ui') $ov['ui'] = []; else unset($ov['pages'][$id]); }
  else { $d = seoData(); seoMerge($d, $in); if ($id === '_ui') $ov['ui'] = $d['ui']; else foreach ($d['pages'] as $p) if ($p['id'] === $id) $ov['pages'][$id] = ['ru' => $p['ru'], 'kk' => $p['kk']]; }
  setSetting('seo', json_encode($ov, JSON_UNESCAPED_UNICODE));
  $res = seoWrite(seoData());
  if ($res['err']) fail('seo_write', 500, ['detail' => $res['err'], 'written' => $res['n']]);
  setSetting('seo_at', (string)now());
  out(['seo' => seoData(), 'written' => $res['n'], 'saved' => now()]);
}

case 'admin_plans': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  if (isset($in['plans']) && is_array($in['plans'])) {
    $keep = [];
    foreach (array_slice($in['plans'], 0, 30) as $i => $p) {
      $name = str($p['name'] ?? '', 60); if ($name === '') continue;
      $roles = implode(',', array_intersect(['parent', 'teacher', 'student'], (array)($p['roles'] ?? [])));
      $vals = [$name, max(0, (int)($p['days'] ?? 0)), str($p['price'] ?? '', 40), $roles, !empty($p['auto']) ? 1 : 0, !empty($p['active']) ? 1 : 0, $i, subOk($p['sub'] ?? 'full')];
      if (!empty($p['id']) && planById($p['id'])) { q("UPDATE {$P}plans SET name=?, days=?, price=?, roles=?, auto=?, active=?, sort=?, sub_id=? WHERE id=?", array_merge($vals, [(int)$p['id']])); $keep[] = (int)$p['id']; }
      else { q("INSERT INTO {$P}plans (name, days, price, roles, auto, active, sort, sub_id) VALUES (?,?,?,?,?,?,?,?)", $vals); $keep[] = (int)$db->lastInsertId(); }
    }
    // удалённые тарифы не стираются (на них ссылаются пользователи), а выключаются
    if ($keep) q("UPDATE {$P}plans SET active = 0, sort = 999 WHERE id NOT IN (" . implode(',', $keep) . ")");
  }
  $su = []; foreach (q("SELECT sub_id, COUNT(*) n FROM {$P}users WHERE role <> 'admin' AND status = 'active' AND (until IS NULL OR until > ?) GROUP BY sub_id", [now()])->fetchAll() as $r) { $k = subOk($r['sub_id'] ?? 'full'); $su[$k] = ($su[$k] ?? 0) + (int)$r['n']; }
  out(['plans' => array_values(array_filter(plansFor(null, null, true), fn($p) => $p['sort'] < 999 || $p['active'])), 'subs' => subsCfg(), 'sub_users' => (object)$su]);
}

case 'admin_settings': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $keys = ['allow_register', 'guest_mode', 'tg_token', 'tg_chats', 'admin_email', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_name', 'reports_on', 'report_day', 'report_hour', 'remind_on', 'remind_hour', 'ref_on', 'ref_days', 'daily_on', 'daily_chat', 'daily_hour', 'daily_lang', 'backup_tg', 'backup_hour', 'kaspi_on', 'kaspi_link', 'kaspi_phone', 'kaspi_name', 'kaspi_qr', 'kaspi_text', 'unlock_on', 'guest_games', 'unlock_logic', 'unlock_chess', 'unlock_togyz', 'brand', 'co_name', 'co_id', 'co_addr', 'co_city', 'co_phone', 'co_email', 'co_bank', 'refund_days'];
  if (isset($in['set']) && is_array($in['set'])) {
    if (isset($in['set']['tg_token']) && $in['set']['tg_token'] !== setting('tg_token')) { setSetting('tg_bot', ''); setSetting('tg_hook_on', '0'); }
    foreach ($in['set'] as $k => $v) if (in_array($k, $keys, true)) setSetting($k, str($v, 300));
    if (isset($in['set']['menu']) && is_array($in['set']['menu'])) {
      $m = []; foreach (MENU_KEYS as $k) { $v = (string)($in['set']['menu'][$k] ?? 'all'); $m[$k] = in_array($v, ['all', 'auth', 'paid', 'admin'], true) ? $v : 'all'; }
      setSetting('menu', json_encode($m));
    }
    if (isset($in['set']['subs']) && is_array($in['set']['subs'])) {
      $L = []; $ids = ['full'];
      foreach (array_slice($in['set']['subs'], 0, 8) as $x) { $id = (string)($x['id'] ?? ''); if ($id !== 'full' && !preg_match('/^s[0-9]{1,8}$/', $id)) continue; if ($id !== 'full') $ids[] = $id; $L[] = ['id' => $id, 'ru' => navStr($x['ru'] ?? '', 30), 'kk' => navStr($x['kk'] ?? '', 30), 'e' => navEmo($x['e'] ?? '')]; }
      setSetting('subs', json_encode($L, JSON_UNESCAPED_UNICODE)); subsCfg(true);
      if (setting('access', '') !== '') setSetting('access', json_encode(accClean(json_decode(setting('access', ''), true))));   // столбцы удалённых подписок — убрать
      // удалённые подписки: их тарифы, промокоды и люди переходят на «Полную»
      $in_ = implode(',', array_map(fn($x) => $db->quote($x), $ids));
      q("UPDATE {$P}plans SET sub_id = 'full' WHERE sub_id NOT IN ($in_)"); q("UPDATE {$P}promos SET sub_id = 'full' WHERE sub_id NOT IN ($in_)"); q("UPDATE {$P}users SET sub_id = NULL WHERE sub_id IS NOT NULL AND sub_id NOT IN ($in_)");
    }
    if (isset($in['set']['access']) && is_array($in['set']['access'])) setSetting('access', json_encode(accClean($in['set']['access'])));
    if (array_key_exists('theme', $in['set'])) setSetting('theme', is_array($in['set']['theme']) && themeClean($in['set']['theme']) ? json_encode(themeClean($in['set']['theme'])) : '');
    if (isset($in['set']['nav'])) setSetting('nav', is_array($in['set']['nav']) ? json_encode(navClean($in['set']['nav']), JSON_UNESCAPED_UNICODE) : '');
    if (array_intersect(array_keys($in['set']), ['co_name', 'co_id', 'co_addr', 'co_bank', 'refund_days', 'brand'])) setSetting('docs_date', date('d.m.Y'));
    if (!empty($in['clear_error'])) setSetting('notify_error', '');
  }
  $defs = ['allow_register' => '1', 'guest_mode' => '1', 'reports_on' => '1', 'report_day' => '0', 'report_hour' => '19', 'refund_days' => '14', 'remind_on' => '1', 'remind_hour' => '18', 'ref_on' => '1', 'ref_days' => '7', 'daily_on' => '0', 'daily_hour' => '8', 'daily_lang' => 'both', 'backup_tg' => '0', 'backup_hour' => '3', 'kaspi_on' => '0', 'unlock_on' => '1', 'guest_games' => '0', 'unlock_logic' => '3', 'unlock_chess' => '4', 'unlock_togyz' => '5'];
  $res = []; foreach ($keys as $k) $res[$k] = setting($k, $defs[$k] ?? '');
  $res['smtp_pass'] = $res['smtp_pass'] !== '' ? '••••••' : '';
  $res['menu'] = menuCfg();
  $res['subs'] = subsCfg(); $res['theme'] = themeCfg();
  $res['access'] = accClean(json_decode(setting('access', ''), true) ?: null);
  $res['access_saved'] = setting('access', '') !== '';
  $res['nav'] = navCfg();
  out(['settings' => $res, 'site' => baseUrl(), 'notify_error' => setting('notify_error'), 'bot' => setting('tg_bot'), 'hook_on' => setting('tg_hook_on') === '1',
       'cron_url' => baseUrl() . 'api.php?a=cron&key=' . cronKey(), 'report_info' => setting('report_last_info'), 'daily_info' => setting('daily_info'), 'backup_info' => setting('backup_info'),
       'linked' => (int)q("SELECT COUNT(*) c FROM {$P}users WHERE tg_chat IS NOT NULL AND tg_chat <> ''")->fetch()['c'],
       'fcgi' => function_exists('fastcgi_finish_request')]);
}

case 'admin_test': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $what = (string)($in['what'] ?? '');
  try {
    if ($what === 'tg') tgSend("✅ Проверка: уведомления о регистрациях будут приходить сюда.\n" . baseUrl());
    elseif ($what === 'mail') sendMail(setting('admin_email'), 'Проверка уведомлений тренажёров', "Почта настроена правильно.\n" . baseUrl());
    elseif ($what === 'tg_chats' && setting('tg_hook_on') === '1') {
      out(['chats' => json_decode(setting('tg_recent', '{}'), true) ?: (object)[]]);
    }
    elseif ($what === 'tg_chats') {
      $r = tgCall('getUpdates', ['limit' => 50]);
      $chats = [];
      foreach ($r['result'] as $up) {
        $m = $up['message'] ?? $up['channel_post'] ?? $up['my_chat_member'] ?? null; if (!$m || !isset($m['chat'])) continue;
        $c = $m['chat']; $chats[(string)$c['id']] = trim(($c['title'] ?? '') . ' ' . ($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '') . (isset($c['username']) ? ' @' . $c['username'] : ''));
      }
      out(['chats' => $chats]);
    }
    else fail('bad_action');
  } catch (Throwable $e) { fail('notify_failed', 400, ['detail' => $e->getMessage()]); }
  out([]);
}

/* ---------- Telegram: привязка и бот ---------- */
case 'tg_link': {
  // ссылка t.me/бот?start=код — родитель жмёт Start, и бот запоминает его чат
  $u = me();
  if (!access($u)['own']) fail('forbidden', 403);
  if (setting('tg_token') === '' || setting('tg_hook_on') !== '1') fail('tg_not_set');
  $bot = botName(); if ($bot === '') fail('tg_not_set');
  $code = bin2hex(random_bytes(10));
  q("UPDATE {$P}users SET tg_code = ?, tg_lang = ? WHERE id = ?", [$code, ($in['lang'] ?? '') === 'kk' ? 'kk' : 'ru', $u['id']]);
  out(['link' => "https://t.me/$bot?start=$code", 'bot' => $bot]);
}
case 'tg_unlink': {
  $u = me();
  q("UPDATE {$P}users SET tg_chat = NULL WHERE id = ?", [$u['id']]);
  $r = userRow($u['id']); $r['id'] = (int)$r['id'];
  out(session($r));
}
case 'tg_lang': {
  $u = me();
  q("UPDATE {$P}users SET tg_lang = ? WHERE id = ?", [($in['lang'] ?? '') === 'kk' ? 'kk' : 'ru', $u['id']]);
  out([]);
}
case 'report_now': {
  $u = me();
  if (empty($u['tg_chat'])) fail('tg_not_linked');
  try { sendReport($u); } catch (Throwable $e) { fail('notify_failed', 400, ['detail' => $e->getMessage()]); }
  out([]);
}
case 'tg_hook': {
  // сообщения боту от Telegram (вебхук)
  if (!hash_equals(setting('tg_hook_secret'), (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) fail('forbidden', 403);
  $msg = $in['message'] ?? null;
  if (!$msg || !isset($msg['chat']['id'])) out([]);
  $chat = (string)$msg['chat']['id']; $text = trim((string)($msg['text'] ?? ''));
  // последние чаты — чтобы админ мог выбрать свой chat id
  $recent = json_decode(setting('tg_recent', '{}'), true) ?: [];
  $c = $msg['chat']; $recent[$chat] = trim(($c['title'] ?? '') . ' ' . ($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '') . (isset($c['username']) ? ' @' . $c['username'] : ''));
  setSetting('tg_recent', json_encode(array_slice($recent, -20, 20, true), JSON_UNESCAPED_UNICODE));
  $linked = q("SELECT * FROM {$P}users WHERE tg_chat = ? LIMIT 1", [$chat])->fetch();
  $lang = $linked ? ($linked['tg_lang'] === 'kk' ? 'kk' : 'ru') : ((($msg['from']['language_code'] ?? '') === 'kk') ? 'kk' : 'ru');
  try {
    if (preg_match('~^/start\s+([a-f0-9]{20})$~', $text, $m)) {
      $u = q("SELECT * FROM {$P}users WHERE tg_code = ?", [$m[1]])->fetch();
      if (!$u) { tgTo($chat, L($lang, 'badcode')); out([]); }
      q("UPDATE {$P}users SET tg_chat = ?, tg_code = NULL WHERE id = ?", [$chat, $u['id']]);
      $names = array_column(q("SELECT name FROM {$P}students WHERE owner_id = ? OR user_id = ? ORDER BY name", [$u['id'], $u['id']])->fetchAll(), 'name');
      $l = $u['tg_lang'] === 'kk' ? 'kk' : 'ru';
      tgTo($chat, L($l, 'linked', htmlspecialchars($names ? implode(', ', $names) : $u['name'])));
    } elseif (strpos($text, '/report') === 0) {
      if ($linked) { $linked['id'] = (int)$linked['id']; sendReport($linked); } else tgTo($chat, L($lang, 'notlinked'));
    } elseif (strpos($text, '/stop') === 0) {
      q("UPDATE {$P}users SET tg_chat = NULL WHERE tg_chat = ?", [$chat]);
      tgTo($chat, L($lang, 'stopped'));
    } elseif (strpos($text, '/start') === 0) {
      tgTo($chat, $linked ? L($lang, 'linked', htmlspecialchars($linked['name'])) : L($lang, 'hello'));
    }
  } catch (Throwable $e) { error_log('tg_hook: ' . $e->getMessage()); }
  out([]);
}
case 'cron': {
  // планировщик хостинга: раз в час открывать api.php?a=cron&key=...
  if (!hash_equals(cronKey(), (string)($_GET['key'] ?? ''))) fail('forbidden', 403);
  $res = reportsDue() ? runReports(false) : ['sent' => 0, 'due' => false];
  $res['remind'] = remindDue() ? runReminders() : ['sent' => 0, 'due' => false];
  $res['daily'] = dailyDue() ? runDaily() : ['sent' => 0, 'due' => false];
  try { $res['backup'] = backupDue() ? runBackupTg(false) : ['sent' => 0, 'due' => false]; } catch (Throwable $e) { $res['backup'] = ['error' => $e->getMessage()]; }
  if (setting('maint_day') !== today()) maintenance();
  out($res);
}
case 'admin_tg_setup': {
  // подключить бота к сайту: вебхук для команды /start от родителей
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  try {
    setSetting('tg_bot', '');
    $bot = botName(); if ($bot === '') throw new Exception('Проверьте токен бота');
    $secret = bin2hex(random_bytes(16)); setSetting('tg_hook_secret', $secret);
    tgCall('setWebhook', ['url' => baseUrl() . 'api.php?a=tg_hook', 'secret_token' => $secret, 'allowed_updates' => json_encode(['message']), 'drop_pending_updates' => 'true']);
    setSetting('tg_hook_on', '1');
  } catch (Throwable $e) { fail('notify_failed', 400, ['detail' => $e->getMessage()]); }
  out(['bot' => $bot]);
}
case 'admin_reports_now': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  out(runReports(true));
}

default:
  fail('unknown_action', 404);
}

function appVersion(): string {
  $v = '';
  foreach (['math_ru', 'math_kk', 'fast_ru', 'fast_kk', 'abacus_ru', 'abacus_kk', 'chess_ru', 'chess_kk', 'logic_ru', 'logic_kk', 'togyz_ru', 'togyz_kk', 'tiny_ru', 'tiny_kk', 'write_ru', 'write_kk'] as $n) { $f = __DIR__ . "/data/apps/$n.php"; if (is_file($f)) $v .= filemtime($f) . filesize($f); }
  return substr(md5($v), 0, 10);
}
