<?php
/**
 * DevLoop במגדלור (docs/slices.md, פרוסה א', קריטריונים 4, 6, 7, 8) — בקשות HTTP אמיתיות ל-dev/api.php.
 *
 *   php guarded-browser/tests/devloop.php
 *
 * מרים php -S מקומי מול מסד זמני (GB_DATA_DIR). דורש את העותק lib/devloop.php (נוצר ב-sync.php).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$tmp = sys_get_temp_dir() . '/gb-devloop-' . getmypid();
@mkdir($tmp, 0775, true);
putenv("GB_DATA_DIR=$tmp");

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/accounts.php';

$pass = 0; $fail = 0;
function check(string $name, $got, $want): void {
    global $pass, $fail;
    if ($got === $want) { $pass++; echo "  ok   $name\n"; return; }
    $fail++;
    echo "  FAIL $name\n       got:  " . json_encode($got, JSON_UNESCAPED_UNICODE)
       . "\n       want: " . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}

/* ── שרת מקומי ── */
$sock = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
fclose($sock);
$root = dirname(__DIR__);
$srv = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $root], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
                 $pipes, $root, ['GB_DATA_DIR' => $tmp] + getenv());
register_shutdown_function(function () use ($srv, $tmp) {
    proc_terminate($srv);
    exec('rm -rf ' . escapeshellarg($tmp));
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

/** ‏[status, json, body, content-type] */
function http(string $method, string $qs, array $headers = [], ?string $body = null): array {
    global $port;
    $ctx = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true,
        'header' => implode("\r\n", $headers), 'content' => $body ?? '']]);
    $res = @file_get_contents("http://127.0.0.1:$port/dev/api.php?$qs", false, $ctx);
    $status = (int) (preg_match('#^HTTP/\S+ (\d+)#', $http_response_header[0] ?? '', $m) ? $m[1] : 0);
    $type = '';
    foreach ($http_response_header ?? [] as $h) if (stripos($h, 'Content-Type:') === 0) $type = trim(substr($h, 13));
    return [$status, json_decode((string) $res, true), (string) $res, $type];
}

/* ── מפתח עם session, והורה עם session משלו בלבד ── */
db();
[, $err] = developerSetup('devtest', 'מפתחת בדיקה', 'sod-12345678');
check('נוצר מפתח', $err, '');
$devId = (int) one('SELECT id FROM developers WHERE username = ?', ['devtest'])['id'];
$devTok = startSession('dev', $devId);
$csrf = (string) one('SELECT csrf FROM admin_sessions WHERE token_hash = ?', [hash('sha256', $devTok)])['csrf'];
$parentTok = startSession('parent', 1);
$DEV = ["Cookie: mg_dev=$devTok", 'X-Migdalor: 1', "X-CSRF: $csrf"];
$JSON = array_merge($DEV, ['Content-Type: application/json']);

echo "\n— 4. מטלה עם צילום —\n";
[$s, $j] = http('POST', 'action=dev-task-create', $JSON, json_encode(['title' => 'בדיקה', 'kind' => 'bug']));
check('יצירה: 200', $s, 200);
check('הקוד MG-001', $j['code'] ?? null, 'MG-001');
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGD4DwABBAEAfbLI3wAAAABJRU5ErkJggg==');
[$s] = http('POST', 'action=dev-attach&code=MG-001&name=shot.png', array_merge($DEV, ['Content-Type: image/png']), $png);
check('צילום: 200', $s, 200);
[$s, $j] = http('GET', 'action=dev-items', $DEV);
$item = array_values(array_filter($j['items'] ?? [], fn($x) => $x['code'] === 'MG-001'))[0] ?? null;
check('המטלה ברשימה', $item['title'] ?? null, 'בדיקה');
check('צילום אחד במטלה', count($item['files'] ?? []), 1);
[$s, , $bytes, $type] = http('GET', 'action=dev-file&id=' . (int) ($item['files'][0]['id'] ?? 0), $DEV);
check('הצילום נפתח', [$s, $type, $bytes === $png], [200, 'image/png', true]);
check('הצילום נשמר תחת data/files/_dev', count(glob("$tmp/files/_dev/*") ?: []) >= 1, true);

echo "\n— 6. בלי עוגיית mg_dev —\n";
foreach (['GET dev-items', 'GET dev-tokens', 'POST dev-task-create', 'POST dev-token-create'] as $a) {
    [$m, $act] = explode(' ', $a);
    [$s, $j] = http($m, "action=$act", ['X-Migdalor: 1', 'Content-Type: application/json'], '{"title":"x"}');
    check("$act נדחה (401)", [$s, isset($j['items']) || isset($j['tokens']) || isset($j['code']) && $j['code'] !== 'unauthorized'], [401, false]);
}
[$s] = http('POST', 'action=dev-task-create', array_merge(["Cookie: mg_dev=$devTok", 'X-Migdalor: 1', 'Content-Type: application/json']), '{"title":"x"}');
check('מפתח בלי X-CSRF נדחה', $s, 400);

echo "\n— 8. הורה מחובר (mg_parent בלבד) —\n";
foreach (['GET dev-items', 'POST dev-task-create', 'GET dev-tokens'] as $a) {
    [$m, $act] = explode(' ', $a);
    [$s] = http($m, "action=$act", ["Cookie: mg_parent=$parentTok", 'X-Migdalor: 1', 'Content-Type: application/json'], '{"title":"x"}');
    check("הורה: $act נדחה", $s, 401);
}

echo "\n— 7. אסימון —\n";
[$s, $j] = http('POST', 'action=dev-token-create', $JSON, '{"label":"Claude"}');
$token = (string) ($j['token'] ?? '');
check('אסימון נוצר בקידומת mgd_', str_starts_with($token, 'mgd_'), true);
[$s, $j] = http('GET', 'action=devapi-feed&all=1', ["X-Dev-Token: $token"]);
check('devapi-feed עם אסימון תקף מחזיר את המטלה', [$s, array_column($j['items'] ?? [], 'code')], [200, ['MG-001']]);
[$s, $j] = http('GET', 'action=devapi-feed&all=1', ['X-Dev-Token: mgd_' . str_repeat('0', 48)]);
check('אסימון שגוי נדחה', [$s, isset($j['items'])], [401, false]);
[$s] = http('GET', 'action=devapi-feed&all=1');
check('בלי אסימון נדחה', $s, 401);
[, $j] = http('GET', 'action=dev-tokens', $DEV);
http('POST', 'action=dev-token-revoke', $JSON, json_encode(['id' => $j['tokens'][0]['id'] ?? 0]));
[$s, $j] = http('GET', 'action=devapi-feed&all=1', ["X-Dev-Token: $token"]);
check('אסימון מבוטל נדחה', [$s, isset($j['items'])], [401, false]);

echo "\n— הקונסולה הקיימת לא נפגעה —\n";
[$s, $j] = http('GET', 'action=me', ["Cookie: mg_dev=$devTok"]);
check('me עדיין עובד', [$s, $j['me']['username'] ?? null], [200, 'devtest']);

echo "\n$pass עברו, $fail נכשלו\n";
exit($fail ? 1 : 0);
