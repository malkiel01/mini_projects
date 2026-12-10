<?php
/**
 * בדיקת חוזה ל-api/index.php — דרך HTTP אמיתי (php -S), לא דרך קריאה לפונקציות.
 *
 *   php guarded-browser/tests/api_contract.php
 *
 * החוזה (סקירה, 2026-10-20 — שלב 7): תשובה עם ok=false נושאת allowed=false ו-reason, חוץ משגיאה
 * זמנית (retry=true). תשובה עם ok=true של פעולת הכרעה (check, heartbeat, policy.state) נושאת allowed
 * בוליאני תמיד. אסור שהיעדר allowed יתפרש כהיתר.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$tmp = sys_get_temp_dir() . '/gb-contract-' . getmypid();
@mkdir($tmp, 0775, true);
putenv("GB_DATA_DIR=$tmp");

require_once __DIR__ . '/../lib/children.php';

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
q("UPDATE accounts SET status = 'active' WHERE id = ?", [$acc]);
[$kid] = childCreate($acc, 'נועה');
q("UPDATE users SET status = 'active' WHERE id = ?", [$kid]);
$token = registerDevice($kid, 'Galaxy', 'g1', 3);
childRuleAdd($kid, 'https://example.org/', 'domain', 'דוגמה', 'allow');

// השרת המובנה של PHP, על פורט פנוי, עם אותה תיקיית נתונים.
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

/** [קוד HTTP, JSON]. */
function api(string $do, array $body = [], string $tok = ''): array {
    global $port;
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'ignore_errors' => true, 'timeout' => 10,
        'header' => "Content-Type: application/json\r\n" . ($tok !== '' ? "Authorization: Bearer $tok\r\n" : ''),
        'content' => json_encode($body),
    ]]);
    $text = file_get_contents("http://127.0.0.1:$port/api/index.php?do=$do", false, $ctx);
    $code = (int) (preg_match('#^HTTP/\S+ (\d+)#', $http_response_header[0] ?? '', $m) ? $m[1] : 0);
    return [$code, json_decode((string) $text, true)];
}

/** הצורה שהחוזה דורש מכל תשובה. */
function shape(array $j): string {
    if (($j['ok'] ?? null) === true) return 'ok';
    if (($j['retry'] ?? false) === true) return array_key_exists('allowed', $j) ? 'retry+allowed?!' : 'retry';
    return (($j['allowed'] ?? null) === false && is_string($j['reason'] ?? null) && $j['reason'] !== '') ? 'refused' : 'בלי allowed';
}

echo "\n— חשבון פעיל —\n";
[$c, $j] = api('ping');
check('השרת עלה', [$c, $j['app'] ?? null], [200, 'migdalor']);
[$c, $j] = api('check', ['url' => 'https://example.org/a'], $token);
check('check מותר — allowed=true', [$c, $j['ok'], $j['allowed']], [200, true, true]);
[$c, $j] = api('check', ['url' => 'https://evil.example.net/'], $token);
check('check חסום — ok=true, allowed=false, עם סיבה', [$j['ok'], $j['allowed'], $j['reason'] !== ''], [true, false, true]);
[$c, $j] = api('heartbeat', ['seconds' => 0], $token);
check('heartbeat — allowed בוליאני', is_bool($j['allowed'] ?? null), true);
[$c, $j] = api('policy', [], $token);
check('policy — state.allowed בוליאני', is_bool($j['state']['allowed'] ?? null), true);

[$c, $j] = api('update_state', ['state' => 'downloading', 'target' => 99], $token);
check('update_state — נשמר', [$c, $j['ok'] ?? null], [200, true]);
[$c, $j] = api('update_state', ['state' => 'pwned'], $token);
check('update_state עם מצב לא מוכר — refused', [$c, shape($j)], [400, 'refused']);

echo "\n— סירובים: ok=false תמיד עם allowed=false —\n";
[$c, $j] = api('heartbeat', [], 'not-a-token');
check('אסימון לא מוכר — 401, unauthorized, refused', [$c, $j['code'], shape($j)], [401, 'unauthorized', 'refused']);
[$c, $j] = api('nosuch', [], $token);
check('פעולה לא מוכרת — refused', [$c, shape($j)], [404, 'refused']);

q("UPDATE accounts SET status = 'suspended' WHERE id = ?", [$acc]);
foreach (['heartbeat', 'check', 'policy'] as $do) {
    [$c, $j] = api($do, ['url' => 'https://example.org/a'], $token);
    // הבאג: בלי allowed, ‏optBoolean("allowed", true) בפעימה המשיך לגלוש בחשבון מושעה.
    check("חשבון מושעה — $do: 403, account_suspended, refused", [$c, $j['code'] ?? null, shape($j)],
          [403, 'account_suspended', 'refused']);
}
q("UPDATE accounts SET status = 'active' WHERE id = ?", [$acc]);
[$c, $j] = api('check', ['url' => 'https://example.org/a'], $token);
check('אחרי חידוש — שוב מותר', $j['allowed'] ?? null, true);

echo "\n— ההרשמה הפתוחה נסגרה (פרוסה ג', FT-A01) —\n";
$before = [one('SELECT COUNT(*) n FROM users')['n'], one('SELECT COUNT(*) n FROM policies')['n']];
[$c, $j] = api('register', ['username' => 'stranger1', 'password' => 'Good-pass-123', 'name' => 'זר', 'email' => 'x@y.z']);
check('do=register — 404, unknown_action', [$c, $j['code'] ?? null], [404, 'unknown_action']);
check('do=register — לא נוצרו users ו-policies', [one('SELECT COUNT(*) n FROM users')['n'], one('SELECT COUNT(*) n FROM policies')['n']], $before);
check('do=register — אין אירוע register ביומן', one("SELECT COUNT(*) n FROM audit WHERE kind = 'register'")['n'], 0);

echo "\n— עקבות: N האחרונות לכל מכשיר (פרוסה ד', FT-B09) —\n";
require_once __DIR__ . '/../lib/daily.php';
$token2 = registerDevice($kid, 'Pixel', 'g2', 3);
api('trace', ['body' => 'של מכשיר ב', 'label' => 'b'], $token2);
for ($i = 0; $i < 40; $i++) api('trace', ['body' => "a$i", 'label' => 'a'], $token);
$devRow = fn(string $d) => (int) one('SELECT id FROM devices WHERE device_id = ?', [$d])['id'];
check('40 עקבות ממכשיר א\' — נשארות 5 שלו', [one('SELECT COUNT(*) n FROM traces WHERE device_id = ?', [$devRow('g1')])['n'], one('SELECT MAX(body) b FROM traces WHERE device_id = ?', [$devRow('g1')])['b']],
      [DAILY_TRACES_PER_DEVICE, 'a39']);
check('העקבה של מכשיר ב\' במקומה', one('SELECT body FROM traces WHERE device_id = ?', [$devRow('g2')])['body'] ?? null, 'של מכשיר ב');

echo "\n— הניקוי היומי בקונסולת המפתח: מפתח מחובר בלבד (פרוסה ד') —\n";
/** [קוד HTTP, JSON] — dev/api.php, עם עוגייה ו-CSRF אופציונליים. */
function devApi(string $action, string $cookie = '', string $csrf = ''): array {
    global $port;
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'ignore_errors' => true, 'timeout' => 10,
        'header' => "Content-Type: application/json\r\nX-Migdalor: 1\r\n" . ($cookie !== '' ? "Cookie: $cookie\r\n" : '')
                  . ($csrf !== '' ? "X-CSRF: $csrf\r\n" : ''),
        'content' => '{}',
    ]]);
    $text = file_get_contents("http://127.0.0.1:$port/dev/api.php?action=$action", false, $ctx);
    $code = (int) (preg_match('#^HTTP/\S+ (\d+)#', $http_response_header[0] ?? '', $m) ? $m[1] : 0);
    return [$code, json_decode((string) $text, true)];
}
$parentId = (int) one('SELECT id FROM parents LIMIT 1')['id'];
$pTok = startSession('parent', $parentId);
$pCsrf = (string) one('SELECT csrf FROM admin_sessions WHERE token_hash = ?', [hash('sha256', $pTok)])['csrf'];
$counts = fn() => [one('SELECT COUNT(*) n FROM audit')['n'], one('SELECT COUNT(*) n FROM traces')['n'], one('SELECT COUNT(*) n FROM app_meta')['n']];
$c0 = $counts();
foreach (['daily_status', 'daily_preview'] as $a) {
    [$c, $j] = devApi($a);
    check("$a בלי כניסה — 401, בלי נתונים", [$c, $j['ok'] ?? null, isset($j['daily']) || isset($j['steps'])], [401, false, false]);
    [$c, $j] = devApi($a, "mg_parent=$pTok", $pCsrf);
    check("$a עם כניסת הורה בלבד — 401, בלי נתונים", [$c, $j['ok'] ?? null, isset($j['daily']) || isset($j['steps'])], [401, false, false]);
}
[$devId] = developerSetup('dev1', 'מפתח', 'Good-pass-123');
$dId = (int) one("SELECT id FROM developers WHERE username = 'dev1'")['id'];
$dTok = startSession('dev', $dId);
$dCsrf = (string) one('SELECT csrf FROM admin_sessions WHERE token_hash = ?', [hash('sha256', $dTok)])['csrf'];
$c0 = $counts();
[$c, $j] = devApi('daily_status', "mg_dev=$dTok", $dCsrf);
check('daily_status למפתח — אפור, "עוד לא רץ"', [$c, $j['daily']['state'] ?? null, $j['daily']['text'] ?? null], [200, 'gray', 'עוד לא רץ']);
[$c, $j] = devApi('daily_preview', "mg_dev=$dTok", $dCsrf);
check('daily_preview למפתח — מספר לכל אחד מ-11 הצעדים', [$c, count($j['steps'] ?? []), count(array_filter($j['steps'] ?? [], fn($s) => is_int($s['count'])))], [200, 11, 11]);
check('ההצצה לא שינתה את הטבלאות', $counts(), $c0);
[$c, $j] = devApi('daily_run', "mg_dev=$dTok", $dCsrf);
check('אין פעולה שמריצה את הניקוי מהדפדפן', $c, 404);
$ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 10]]);
@file_get_contents("http://127.0.0.1:$port/cron/daily.php", false, $ctx);
check('בקשת רשת ל-cron/daily.php — רישום הריצה לא נוצר, שום שורה לא נמחקה', [one("SELECT COUNT(*) n FROM app_meta WHERE key LIKE 'daily%'")['n'], $counts()], [0, $c0]);

echo "\n— שגיאה זמנית: retry, בלי allowed —\n";
// הגבלת ניסיונות (429) — עשרות כניסות שגויות מאותה כתובת.
$last = [];
for ($i = 0; $i < 25; $i++) { $last = api('login', ['username' => 'nobody', 'password' => 'wrong-pass-1']); if ($last[0] === 429) break; }
check('429 — retry, בלי allowed', [$last[0], shape($last[1])], [429, 'retry']);

echo "\n— כל ה-bad() בקוד עוברים דרך אותו חוזה —\n";
$src = file_get_contents(__DIR__ . '/../api/index.php');
check('אין out() עם ok=false שעוקף את bad()', preg_match("/out\\(\\s*\\[\\s*'ok'\\s*=>\\s*false/", $src), 0);

echo "\n$pass עברו, $fail נכשלו\n";
exit($fail ? 1 : 0);
