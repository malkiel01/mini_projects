<?php
/**
 * שאריות ההרשמה הפתוחה (פרוסה ג', FT-A01, שלב 1) — הרשימה וההרשאה. קריאה בלבד.
 *
 *   php guarded-browser/tests/registerleftovers.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$tmp = sys_get_temp_dir() . '/gb-leftovers-' . getmypid();
@mkdir($tmp, 0775, true);
putenv("GB_DATA_DIR=$tmp");

require_once __DIR__ . '/../lib/children.php';
require_once __DIR__ . '/../lib/registerleftovers.php';

$pass = 0; $fail = 0;
function check(string $name, $got, $want) {
    global $pass, $fail;
    if ($got === $want) { $pass++; echo "  ok   $name\n"; return; }
    $fail++;
    echo "  FAIL $name\n       got:  " . json_encode($got, JSON_UNESCAPED_UNICODE)
       . "\n       want: " . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}

db();
[$acc] = accountCreate(['name' => 'כהן'], 'dana@x.com', 'דנה');
function user(string $name, string $status, int $admin = 0): int {
    global $acc;
    q('INSERT INTO users (username, display_name, email, password_hash, status, is_admin, created_at, account_id)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$name, $name, "$name@x.z", 'x', $status, $admin, nowIso(), $acc]);
    return (int) db()->lastInsertId();
}
$p1    = user('pending_nodev', 'pending');
$p2    = user('pending_dev', 'pending');   registerDevice($p2, 'Galaxy', 'g2', 3);
$a1    = user('active_plain', 'active');
$a2    = user('active_reg', 'active');     audit($a2, 'register', true, '', 'pending', 'active_reg');
$admin = user('admin1', 'pending', 1);

$counts = fn() => [one('SELECT COUNT(*) n FROM users')['n'], one('SELECT COUNT(*) n FROM audit')['n']];
$before = $counts();
$r = registerLeftovers();
check('מועמד: רק pending בלי מכשיר', array_column($r['candidates'], 'id'), [$p1]);
check('לידיעה: pending עם מכשיר, ו-active עם אירוע register', array_column($r['info'], 'id'), [$p2, $a2]);
check('שדות בשורה', array_keys($r['candidates'][0]), ['id', 'username', 'name', 'email', 'created_at', 'account', 'devices', 'status']);
check('שם החשבון ומספר מכשירים', [$r['candidates'][0]['account'], $r['info'][0]['devices']], ['כהן', 1]);
check('לא נכתב דבר', $counts(), $before);

echo "\n— הרשאה: register_leftovers במסוף המפתח —\n";
$sock = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
fclose($sock);
$root = realpath(__DIR__ . '/..');
$srv = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $root], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
                 $pipes, $root, ['GB_DATA_DIR' => $tmp] + getenv());
register_shutdown_function(function () use ($srv, $tmp) {
    proc_terminate($srv); proc_close($srv);
    foreach (glob("$tmp/*") ?: [] as $f) @unlink($f);
    @rmdir($tmp);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100_000);

function sess(string $kind, int $uid): array {
    $tok = bin2hex(random_bytes(32)); $csrf = bin2hex(random_bytes(16));
    q('INSERT INTO admin_sessions (token_hash, kind, user_id, csrf, created_at, last_seen_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [hash('sha256', $tok), $kind, $uid, $csrf, nowIso(), nowIso(), gmdate('Y-m-d\TH:i:s\Z', time() + 3600)]);
    return [$tok, $csrf];
}
function devCall(string $cookie = '', string $csrf = ''): array {
    global $port;
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'ignore_errors' => true, 'timeout' => 10,
        'header' => "Content-Type: application/json\r\nX-Migdalor: 1\r\n" . ($cookie !== '' ? "Cookie: $cookie\r\n" : '')
                  . ($csrf !== '' ? "X-CSRF: $csrf\r\n" : ''), 'content' => '{}']]);
    $text = file_get_contents("http://127.0.0.1:$port/dev/api.php?action=register_leftovers", false, $ctx);
    $code = (int) (preg_match('#^HTTP/\S+ (\d+)#', $http_response_header[0] ?? '', $m) ? $m[1] : 0);
    return [$code, json_decode((string) $text, true) ?? []];
}

[$c, $j] = devCall();
check('בלי כניסה — 401, בלי נתונים', [$c, isset($j['candidates'])], [401, false]);
$pid = (int) one('SELECT id FROM parents LIMIT 1')['id'];
[$pt, $pc] = sess('parent', $pid);
[$c, $j] = devCall("mg_parent=$pt", $pc);
check('עוגיית הורה בלבד — 401, בלי נתונים', [$c, isset($j['candidates'])], [401, false]);
q("INSERT INTO developers (username, name, password_hash, created_at) VALUES ('dev1', 'מפתח', 'x', ?)", [nowIso()]);
[$dt, $dc] = sess('dev', (int) db()->lastInsertId());
[$c, $j] = devCall("mg_dev=$dt", $dc);
check('מפתח מחובר — מקבל את שתי הקבוצות', [$c, array_column($j['candidates'] ?? [], 'id'), array_column($j['info'] ?? [], 'id')],
      [200, [$p1], [$p2, $a2]]);
check('אחרי הקריאות — לא נכתב דבר ב-users', one('SELECT COUNT(*) n FROM users')['n'], $before[0]);

echo "\n$pass עברו, $fail נכשלו\n";
exit($fail ? 1 : 0);
