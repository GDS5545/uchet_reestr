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
$isPage = $action === 'approve';
if (!$isPage) {
  header('Content-Type: application/json; charset=utf-8');
  header('Access-Control-Allow-Origin: ' . ($CFG['cors_origin'] ?? '*'));
  header('Access-Control-Allow-Methods: POST, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type');
  header('Cache-Control: no-store');
  if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
}

function out(array $a): void { echo json_encode(['ok' => true] + $a, JSON_UNESCAPED_UNICODE); exit; }
function fail(string $code, int $http = 400, array $extra = []): void { http_response_code($http); echo json_encode(['ok' => false, 'error' => $code] + $extra, JSON_UNESCAPED_UNICODE); exit; }
set_exception_handler(function ($e) use ($isPage) {
  error_log('trainer api: ' . $e->getMessage());
  if ($isPage) { http_response_code(500); echo 'Ошибка сервера'; exit; }
  fail('server_error', 500);
});

$in = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($in)) $in = [];
if ($action === '') $action = (string)($in['a'] ?? '');

/* ================= база ================= */
$isMy = ($CFG['db'] ?? 'sqlite') === 'mysql';
$P = $isMy ? ($CFG['mysql']['prefix'] ?? 'trn_') : '';
if ($isMy) {
  $m = $CFG['mysql'];
  $db = new PDO("mysql:host={$m['host']};dbname={$m['name']};charset=utf8mb4", $m['user'], $m['pass']);
} else {
  $path = $CFG['sqlite_path'];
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
  catch (Throwable $e) {   // параллельные запросы при первом запуске после обновления: колонку мог добавить соседний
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
$db->exec("CREATE TABLE IF NOT EXISTS {$P}links (token VARCHAR(64) PRIMARY KEY, owner_id INT NOT NULL, student_id INT NOT NULL, expires BIGINT NOT NULL, created BIGINT NOT NULL)$tail");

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
function pubUser(array $u): array { return ['id' => (int)$u['id'], 'login' => $u['login'], 'role' => $u['role'], 'name' => $u['name'], 'contact' => $u['contact'] ?? '']; }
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
  if ($acc['role'] === 'admin') return ['active' => true, 'status' => 'active', 'until' => null, 'own' => true];
  $until = $acc['until'] !== null ? (int)$acc['until'] : null;
  if (!$own && $u['role'] === 'student') {   // личный срок ученика ограничивает срок учителя
    $su = q("SELECT until FROM {$P}students WHERE user_id = ? LIMIT 1", [$u['id']])->fetch();
    if ($su && $su['until'] !== null && ($until === null || (int)$su['until'] < $until)) $until = (int)$su['until'];
  }
  $active = $acc['status'] === 'active' && ($until === null || $until > now());
  $status = $acc['status'] === 'active' && !$active ? 'expired' : $acc['status'];
  $plan = $acc['plan_id'] ? q("SELECT name FROM {$P}plans WHERE id = ?", [$acc['plan_id']])->fetch() : null;
  $req = $acc['req_plan_id'] ? q("SELECT id, name, price FROM {$P}plans WHERE id = ?", [$acc['req_plan_id']])->fetch() : null;
  return ['active' => $active, 'status' => $status, 'until' => $until, 'own' => $own, 'plan' => $plan ? $plan['name'] : null,
          'request' => $req ? ['id' => (int)$req['id'], 'name' => $req['name'], 'price' => $req['price']] : null,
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
  $rows = q("SELECT s.id, s.name, s.grp, s.owner_id, s.user_id, s.until, u.login FROM {$P}students s LEFT JOIN {$P}users u ON u.id = s.user_id
             WHERE s.owner_id = ? OR s.user_id = ? ORDER BY s.grp, s.name", [$u['id'], $u['id']])->fetchAll();
  return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'grp' => $r['grp'],
    'until' => $r['until'] !== null ? (int)$r['until'] : null, 'login' => ((int)$r['user_id'] === $u['id']) ? null : $r['login'], 'self' => (int)$r['user_id'] === $u['id']], $rows);
}
function session(array $u, ?string $token = null): array {
  $r = ['user' => pubUser($u), 'students' => myStudents($u), 'access' => access($u)];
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
    $out[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'days' => (int)$p['days'], 'price' => $p['price'],
              'roles' => array_values($roles), 'auto' => (bool)(int)$p['auto'], 'active' => (bool)(int)$p['active'], 'sort' => (int)$p['sort']];
  }
  return $out;
}
function planById($id): ?array { global $P; $p = q("SELECT * FROM {$P}plans WHERE id = ?", [(int)$id])->fetch(); return $p ?: null; }
// активировать или продлить: срок прибавляется к остатку, если доступ ещё действует
function activate(int $uid, int $days, ?int $planId): int {
  global $P;
  $u = userRow($uid);
  $base = ($u['status'] === 'active' && $u['until'] !== null && (int)$u['until'] > now()) ? (int)$u['until'] : now();
  $until = $days > 0 ? $base + $days * DAY : null;
  q("UPDATE {$P}users SET status = 'active', until = ?, plan_id = ?, req_plan_id = NULL, req_at = NULL WHERE id = ?", [$until, $planId, $uid]);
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
            'Контакт: ' . ($u['contact'] ?: '—'), 'Тариф: ' . ($plan ? $plan['name'] . ($plan['price'] !== '' ? ' (' . $plan['price'] . ')' : '') : '—')];
  $link = approveLink((int)$u['id']);
  $errors = [];
  if (setting('tg_token') !== '' && setting('tg_chats') !== '') {
    try { tgSend(implode("\n", array_map('htmlspecialchars', $lines)), '✅ Открыть и активировать', $link); }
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

/* ================= страница активации по ссылке ================= */
if ($isPage) {
  header('Content-Type: text/html; charset=utf-8');
  header('X-Robots-Tag: noindex');
  $uid = (int)($_GET['u'] ?? 0); $exp = (int)($_GET['e'] ?? 0); $sig = (string)($_GET['s'] ?? '');
  $ok = hash_equals(hash_hmac('sha256', "$uid|$exp", secret()), $sig) && $exp > now();
  $u = $ok ? userRow($uid) : null;
  $msg = '';
  if ($u && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $do = (string)($_POST['do'] ?? '');
    if ($do === 'activate') {
      $plan = planById($_POST['plan'] ?? 0);
      $days = (int)($_POST['days'] ?? 0);
      if ($plan && $days === 0) $days = (int)$plan['days'];
      $until = activate($uid, $days, $plan ? (int)$plan['id'] : null);
      userActivatedMail($uid, $until);
      $msg = '✅ Активировано ' . ($until ? 'до ' . fmtDate($until) : 'бессрочно');
    } elseif ($do === 'block') {
      q("UPDATE {$P}users SET status = 'blocked', req_plan_id = NULL WHERE id = ?", [$uid]);
      $msg = '⛔ Доступ отклонён';
    }
    $u = userRow($uid);
  }
  $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
  echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Активация доступа</title>',
       '<style>body{font-family:system-ui,Arial,sans-serif;background:#16213a;margin:0;padding:20px;color:#1c2233}.c{max-width:480px;margin:20px auto;background:#fbfaf6;border-radius:16px;padding:22px}',
       'h2{margin:0 0 12px}td{padding:5px 8px 5px 0;vertical-align:top}td:first-child{color:#6a7186}select,input{font:inherit;padding:10px;border:2px solid #dfe2ea;border-radius:10px;width:100%;box-sizing:border-box;margin:6px 0 12px}',
       'button{font:inherit;font-weight:800;border:0;border-radius:12px;padding:13px 18px;cursor:pointer;width:100%;margin-top:6px}.a{background:#ffb84d;color:#3a2500}.b{background:#fde3e1;color:#a3271d}.m{font-weight:800;padding:12px;background:#e6f6ee;border-radius:10px;margin-bottom:12px}</style></head><body><div class="c">';
  if (!$u) {
    echo '<h2>Ссылка недействительна</h2><p>Ссылка устарела (действует 14 дней) или повреждена. Активируйте пользователя в админ-панели на сайте.</p>';
  } else {
    $acc = access($u); $req = $u['req_plan_id'] ? planById($u['req_plan_id']) : null;
    $st = ['pending' => '⏳ ожидает активации', 'active' => '✅ активен', 'expired' => '⌛ срок истёк', 'blocked' => '⛔ заблокирован'][$acc['status']] ?? $acc['status'];
    if ($msg) echo '<div class="m">' . $h($msg) . '</div>';
    echo '<h2>' . $h($u['name']) . '</h2><table>',
         '<tr><td>Роль</td><td>' . $h(roleRu($u['role'])) . '</td></tr><tr><td>Логин</td><td>' . $h($u['login']) . '</td></tr>',
         '<tr><td>Контакт</td><td>' . $h($u['contact'] ?: '—') . '</td></tr><tr><td>Статус</td><td>' . $h($st) . ($acc['until'] ? ' до ' . fmtDate($acc['until']) : '') . '</td></tr>',
         '<tr><td>Заявка</td><td>' . ($req ? $h($req['name'] . ($req['price'] !== '' ? ' (' . $req['price'] . ')' : '')) : '—') . '</td></tr></table>';
    echo '<form method="post"><input type="hidden" name="do" value="activate"><label>Тариф</label><select name="plan">';
    foreach (plansFor(null, null, true) as $p) echo '<option value="' . $p['id'] . '"' . ($req && (int)$req['id'] === $p['id'] ? ' selected' : '') . '>' . $h($p['name'] . ' — ' . ($p['days'] ? $p['days'] . ' дн.' : 'бессрочно')) . '</option>';
    echo '</select><label>Или своё число дней (0 — по тарифу)</label><input name="days" type="number" min="0" value="0"><button class="a">Активировать / продлить</button></form>',
         '<form method="post"><input type="hidden" name="do" value="block"><button class="b">Отклонить / заблокировать</button></form>';
  }
  echo '</div></body></html>';
  exit;
}

/* ================= действия API ================= */
switch ($action) {

case 'ping': {
  $role = (string)($in['role'] ?? '');
  out(['allow_register' => setting('allow_register', '1') === '1', 'guest_mode' => setting('guest_mode', '1') === '1',
       'plans' => plansFor($role ?: null), 'app_ver' => appVersion()]);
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
  $plan = null;
  if (!$isAdmin) {
    $plan = planById($in['plan_id'] ?? 0);
    if (!$plan || !(int)$plan['active'] || !in_array($role, explode(',', $plan['roles']), true)) fail('no_plan');
  }
  q("INSERT INTO {$P}users (login, pass, role, name, created, status, contact, req_plan_id, req_at) VALUES (?,?,?,?,?,?,?,?,?)",
    [$login, password_hash($pass, PASSWORD_DEFAULT), $isAdmin ? 'admin' : $role, $name, now(), $isAdmin ? 'active' : 'pending', $contact, $plan ? (int)$plan['id'] : null, now()]);
  $uid = (int)$db->lastInsertId();
  if ($role === 'student' && !$isAdmin) q("INSERT INTO {$P}students (owner_id, grp, name, user_id, created) VALUES (?,?,?,?,?)", [$uid, '', $name, $uid, now()]);
  if ($plan && (int)$plan['auto']) {           // пробный тариф — сразу, без проверки
    activate($uid, (int)$plan['days'], (int)$plan['id']);
    q("UPDATE {$P}users SET trial_used = 1 WHERE id = ?", [$uid]);
  }
  $u = userRow($uid);
  if (!$isAdmin) notifyAdmin((int)($plan['auto'] ?? 0) ? '🆕 Регистрация (пробный доступ выдан)' : '🆕 Новая регистрация — нужна активация', $u, $plan);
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
  out(session($u) + ['plans' => access($u)['own'] ? plansFor($u['role'] === 'admin' ? null : $u['role'], $u) : []]);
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
  if (!preg_match('/^(math|fast)_(ru|kk)$/', $name)) fail('bad_app');
  if (setting('guest_mode', '1') !== '1') { $u = me(); requireAccess($u); }
  $file = __DIR__ . "/data/apps/$name.html";
  if (!is_file($file)) fail('not_found', 404);
  out(['src' => file_get_contents($file), 'ver' => appVersion()]);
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
  if (!in_array($app, ['math', 'fast'], true)) fail('bad_app');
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
  $s = student($u, $in['student_id'] ?? 0);
  $rows = q("SELECT app, data FROM {$P}results WHERE student_id = ? ORDER BY id DESC LIMIT 2000", [$s['id']])->fetchAll();
  out(['results' => array_map(fn($r) => ['app' => $r['app'], 'data' => json_decode($r['data'], true)], $rows)]);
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
  if (!$l) { q("INSERT INTO {$P}fails (ip, ts) VALUES (?,?)", [ip(), now()]); fail('link_invalid', 404); }
  if ((int)$l['expires'] <= now()) fail('link_expired', 410);
  $s = q("SELECT * FROM {$P}students WHERE id = ?", [(int)$l['student_id']])->fetch();
  $user = $s && $s['user_id'] ? userRow((int)$s['user_id']) : null;
  if (!$user || $user['role'] !== 'student' || $user['status'] === 'blocked') fail('link_invalid', 404);
  $user['id'] = (int)$user['id'];
  $tok = bin2hex(random_bytes(32));   // вход живёт ровно до конца срока ссылки
  q("INSERT INTO {$P}tokens (token, user_id, created, used, expires) VALUES (?,?,?,?,?)", [$tok, $user['id'], now(), now(), (int)$l['expires']]);
  out(session($user, $tok) + ['expires' => (int)$l['expires']]);
}

/* ---------- админ-панель ---------- */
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
      'plan' => $a['plan'], 'request' => $a['request'], 'req_at' => $r['req_at'] ? (int)$r['req_at'] : null];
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
      $until = activate($tid, $days, $plan ? (int)$plan['id'] : null);
      userActivatedMail($tid, $until);
      break;
    }
    case 'set_until': {
      $d = (string)($in['date'] ?? '');
      $until = $d === '' ? null : (strtotime($d . ' 23:59:59') * 1000);
      q("UPDATE {$P}users SET status = 'active', until = ?, req_plan_id = NULL WHERE id = ?", [$until, $tid]);
      break;
    }
    case 'attach': {
      // перенести зарегистрировавшегося пользователя в класс учителя (с личным сроком доступа, по желанию)
      $oid = (string)($in['teacher_id'] ?? '') === 'me' ? (int)$u['id'] : (int)($in['teacher_id'] ?? 0);
      $teacher = userRow($oid);
      if (!$teacher || !in_array($teacher['role'], ['teacher', 'parent', 'admin'], true) || $oid === $tid) fail('bad_teacher');
      $own = (int)q("SELECT COUNT(*) c FROM {$P}students WHERE owner_id = ? AND (user_id IS NULL OR user_id <> ?)", [$tid, $tid])->fetch()['c'];
      if ($own > 0) fail('has_students');
      $grp = str($in['grp'] ?? '', 40);
      $until = endOfDay((string)($in['date'] ?? ''));
      $row = q("SELECT id FROM {$P}students WHERE user_id = ? ORDER BY id LIMIT 1", [$tid])->fetch();
      q("UPDATE {$P}users SET role = 'student', req_plan_id = NULL, req_at = NULL WHERE id = ?", [$tid]);
      if ($row) q("UPDATE {$P}students SET owner_id = ?, grp = ?, until = ? WHERE id = ?", [$oid, $grp, $until, $row['id']]);
      else q("INSERT INTO {$P}students (owner_id, grp, name, user_id, until, created) VALUES (?,?,?,?,?,?)", [$oid, $grp, $t['name'], $tid, $until, now()]);
      break;
    }
    case 'block': q("UPDATE {$P}users SET status = 'blocked', req_plan_id = NULL WHERE id = ?", [$tid]); q("DELETE FROM {$P}tokens WHERE user_id = ?", [$tid]); break;
    case 'unblock': q("UPDATE {$P}users SET status = 'pending' WHERE id = ?", [$tid]); break;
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
      q("DELETE FROM {$P}tokens WHERE user_id = ?", [$tid]);
      q("DELETE FROM {$P}users WHERE id = ?", [$tid]);
      break;
    }
    default: fail('bad_action');
  }
  out([]);
}

case 'admin_plans': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  if (isset($in['plans']) && is_array($in['plans'])) {
    $keep = [];
    foreach (array_slice($in['plans'], 0, 30) as $i => $p) {
      $name = str($p['name'] ?? '', 60); if ($name === '') continue;
      $roles = implode(',', array_intersect(['parent', 'teacher', 'student'], (array)($p['roles'] ?? [])));
      $vals = [$name, max(0, (int)($p['days'] ?? 0)), str($p['price'] ?? '', 40), $roles, !empty($p['auto']) ? 1 : 0, !empty($p['active']) ? 1 : 0, $i];
      if (!empty($p['id']) && planById($p['id'])) { q("UPDATE {$P}plans SET name=?, days=?, price=?, roles=?, auto=?, active=?, sort=? WHERE id=?", array_merge($vals, [(int)$p['id']])); $keep[] = (int)$p['id']; }
      else { q("INSERT INTO {$P}plans (name, days, price, roles, auto, active, sort) VALUES (?,?,?,?,?,?,?)", $vals); $keep[] = (int)$db->lastInsertId(); }
    }
    // удалённые тарифы не стираются (на них ссылаются пользователи), а выключаются
    if ($keep) q("UPDATE {$P}plans SET active = 0, sort = 999 WHERE id NOT IN (" . implode(',', $keep) . ")");
  }
  out(['plans' => array_values(array_filter(plansFor(null, null, true), fn($p) => $p['sort'] < 999 || $p['active']))]);
}

case 'admin_settings': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $keys = ['allow_register', 'guest_mode', 'tg_token', 'tg_chats', 'admin_email', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_name'];
  if (isset($in['set']) && is_array($in['set'])) {
    foreach ($in['set'] as $k => $v) if (in_array($k, $keys, true)) setSetting($k, str($v, 300));
    if (!empty($in['clear_error'])) setSetting('notify_error', '');
  }
  $res = []; foreach ($keys as $k) $res[$k] = setting($k, in_array($k, ['allow_register', 'guest_mode'], true) ? '1' : '');
  $res['smtp_pass'] = $res['smtp_pass'] !== '' ? '••••••' : '';
  out(['settings' => $res, 'site' => baseUrl(), 'notify_error' => setting('notify_error')]);
}

case 'admin_test': {
  $u = me(); if ($u['role'] !== 'admin') fail('forbidden', 403);
  $what = (string)($in['what'] ?? '');
  try {
    if ($what === 'tg') tgSend("✅ Проверка: уведомления о регистрациях будут приходить сюда.\n" . baseUrl());
    elseif ($what === 'mail') sendMail(setting('admin_email'), 'Проверка уведомлений тренажёров', "Почта настроена правильно.\n" . baseUrl());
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

default:
  fail('unknown_action', 404);
}

function appVersion(): string {
  $v = '';
  foreach (['math_ru', 'math_kk', 'fast_ru', 'fast_kk'] as $n) { $f = __DIR__ . "/data/apps/$n.html"; if (is_file($f)) $v .= filemtime($f) . filesize($f); }
  return substr(md5($v), 0, 10);
}
