<?php
/**
 * הניקוי היומי (פרוסה ד', FT-D22, שלב 1) — הצעדים, הגבולות, רישום הריצה, ההצצה, מצב הכרטיס,
 * ונקודת הכניסה cron/daily.php.
 *
 *   php guarded-browser/tests/daily.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$tmp = sys_get_temp_dir() . '/gb-daily-' . getmypid();
@mkdir($tmp, 0775, true);
putenv("GB_DATA_DIR=$tmp");
register_shutdown_function(function () use ($tmp) {
    foreach (glob("$tmp/*") ?: [] as $f) @unlink($f);
    @rmdir($tmp);
});

require_once __DIR__ . '/../lib/children.php';
require_once __DIR__ . '/../lib/history.php';
require_once __DIR__ . '/../lib/apptime.php';
require_once __DIR__ . '/../lib/daily.php';

$pass = 0; $fail = 0;
function check(string $name, $got, $want) {
    global $pass, $fail;
    if ($got === $want) { $pass++; echo "  ok   $name\n"; return; }
    $fail++;
    echo "  FAIL $name\n       got:  " . json_encode($got, JSON_UNESCAPED_UNICODE)
       . "\n       want: " . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
}
function cnt(string $sql, array $a = []): int { return (int) one("SELECT COUNT(*) AS n FROM $sql", $a)['n']; }
function ago(float $days): string { global $NOW; return dailyIso((int) ($NOW - $days * 86400)); }
function agoDay(float $days): string { global $NOW; return gmdate('Y-m-d', (int) ($NOW - $days * 86400)); }
function stepOf(array $rec, string $key): array {
    foreach ($rec['steps'] as $s) if ($s['key'] === $key) return $s;
    return [];
}

$NOW = time();
db();
[$acc] = accountCreate(['name' => 'כהן'], 'dana@x.com', 'דנה');
[$kid] = childCreate($acc, 'נועה');
[$kid2] = childCreate($acc, 'יואב');
$tokA = registerDevice($kid, 'A', 'ga', 5);
$tokB = registerDevice($kid, 'B', 'gb', 5);
$devA = (int) one("SELECT id FROM devices WHERE device_id = 'ga'")['id'];
$devB = (int) one("SELECT id FROM devices WHERE device_id = 'gb'")['id'];

echo "\n— מצב הכרטיס לפני ריצה —\n";
check('בלי רישום — אפור, "עוד לא רץ"', [dailyStatus()['state'], dailyStatus()['text']], ['gray', 'עוד לא רץ']);
check('שעת הריצה המוצגת — 03:30 שעון ישראל', [dailyStatus()['run_at'], dailyStatus()['run_tz']], ['03:30', 'Asia/Jerusalem']);

echo "\n— נתונים: לכל צעד, יום לפני הגבול ויום אחריו —\n";
$aud = fn(string $at, string $kind, string $detail = '', string $code = '') =>
    q('INSERT INTO audit (user_id, at, kind, url, allowed, code, detail) VALUES (0,?,?,\'\',0,?,?)', [$at, $kind, $code, $detail]);
// צעד 1
$aud(dailyIso($NOW - 2 * 3600), 'login_fail', 'pair:1.2.3.4', 'pair');
$aud(dailyIso($NOW - 10 * 60), 'login_fail', 'pair:5.6.7.8', 'pair');
$aud(ago(30), 'login_fail', 'dana', 'bad_credentials');
// צעד 2
$aud(ago(89), 'blocked'); $aud(ago(91), 'blocked');
// צעד 3
foreach ([89, 91] as $d) q("INSERT INTO access_requests (account_id, child_id, url, host, status, created_at) VALUES (?,?,?,?,?,?)",
                          [$acc, $kid, 'https://x.org/', 'x.org', $d > 90 ? 'expired' : 'pending', ago($d)]);
// צעד 4 — ילד 1: שלוש גרסאות בנות 100 יום; ילד 2: בת 100 יום ובת יום
$pv = fn(int $c, float $d) => q("INSERT INTO policy_versions (child_id, snapshot, created_at) VALUES (?, ?, ?)", [$c, json_encode(policySnapshot($c)), ago($d)]);
q('DELETE FROM policy_versions');
$pv($kid, 100); $pv($kid, 100); $pv($kid, 100); $pv($kid2, 100); $pv($kid2, 1);
$lastKid = (int) one('SELECT MAX(id) AS m FROM policy_versions WHERE child_id = ?', [$kid])['m'];
// צעד 5
foreach ([40, 364, 366] as $d) {
    q('INSERT INTO usage (user_id, day, seconds) VALUES (?,?,1)', [$kid, agoDay($d)]);
    q('INSERT INTO site_usage (user_id, day, host, seconds) VALUES (?,?,?,1)', [$kid, agoDay($d), 'x.org']);
    q('INSERT INTO app_usage (child_id, day, package, seconds) VALUES (?,?,?,1)', [$kid, agoDay($d), 'com.x']);
}
// צעד 6
foreach ([6, 8] as $d) q('INSERT INTO usage_batches (user_id, batch, seconds, day, at) VALUES (?,?,1,?,?)', [$kid, "b$d", agoDay($d), ago($d)]);
// צעד 7
foreach ([0.5, 2] as $d) q("INSERT INTO rules (user_id, pattern, created_at, expires_at) VALUES (?,?,?,?)", [$kid, "r$d.org", ago(3), ago($d)]);
q("INSERT INTO rules (user_id, pattern, created_at) VALUES (?, 'keep.org', ?)", [$kid, ago(500)]);
// צעד 8
q("INSERT INTO pair_codes (code_hash, child_id, created_at, expires_at) VALUES ('old', ?, ?, ?)", [$kid, ago(1), ago(0.9)]);
q("INSERT INTO pair_codes (code_hash, child_id, created_at, expires_at) VALUES ('new', ?, ?, ?)", [$kid, ago(0), dailyIso($NOW + 600)]);
q("INSERT INTO admin_sessions (token_hash, kind, user_id, csrf, created_at, last_seen_at, expires_at) VALUES ('s1','parent',1,'c',?,?,?)", [ago(40), ago(40), ago(10)]);
q("INSERT INTO admin_sessions (token_hash, kind, user_id, csrf, created_at, last_seen_at, expires_at) VALUES ('s2','parent',1,'c',?,?,?)", [ago(1), ago(1), dailyIso($NOW + 86400)]);
// צעדים 9, 10 — 8 עקבות למכשיר א', 2 לב'; 7 ישנות בלי מזהה מכשיר לילד 1; 3 ישנות לילד 2 (בלי מכשיר)
$tr = fn(int $u, int $dev) => q("INSERT INTO traces (user_id, at, body, device_id) VALUES (?,?,'x',?)", [$u, nowIso(), $dev]);
for ($i = 0; $i < 8; $i++) $tr($kid, $devA);
for ($i = 0; $i < 2; $i++) $tr($kid, $devB);
for ($i = 0; $i < 7; $i++) $tr($kid, 0);
for ($i = 0; $i < 3; $i++) $tr($kid2, 0);
// צעד 11 — רשומה בת 100 יום בשלוש שורות, ורשומה בת יום
$old = date('Y-m-d H:i:s', $NOW - 100 * 86400); $new = date('Y-m-d H:i:s', $NOW - 86400);
file_put_contents("$tmp/error.log", "שורה יתומה מתחילת הקובץ\n[$old] ישנה\n  שורה 2\n  שורה 3\n\n[$new] חדשה\n  המשך\n\n");
// טבלאות שלא בפרוסה
q("INSERT INTO market_releases (child_id, package, created_at) VALUES (?, 'com.m', ?)", [$kid2, ago(900)]);
$untouched = fn() => [cnt('market_releases'), cnt('push_subs')];
$before = $untouched();

echo "\n— ההצצה —\n";
$tables = fn() => [cnt('audit'), cnt('access_requests'), cnt('policy_versions'), cnt('usage'), cnt('site_usage'), cnt('app_usage'),
                   cnt('usage_batches'), cnt('rules'), cnt('pair_codes'), cnt('admin_sessions'), cnt('traces'), filesize("$tmp/error.log")];
$t0 = $tables();
$pre = dailyPreview($NOW);
check('ההצצה — 15 צעדים', count($pre), 15);
check('ההצצה לא מוחקת', $tables(), $t0);
$preMap = array_column($pre, 'count', 'key');

echo "\n— ריצה —\n";
$rec = dailyRun(['now' => $NOW]);
check('תוצאה ok', $rec['result'], 'ok');
$got = []; foreach ($rec['steps'] as $s) $got[$s['key']] = $s['deleted'];
check('ההצצה = מה שהריצה מחקה', $got, $preMap);
check('צעד 1: צימוד שנכשל בן שעתיים נמחק, בן 10 דקות נשאר',
      [cnt("audit WHERE detail = 'pair:1.2.3.4'"), cnt("audit WHERE detail = 'pair:5.6.7.8'")], [0, 1]);
check('צעד 1: ההגבלה עדיין סופרת את בן ה-10 דקות', (int) one("SELECT COUNT(*) n FROM audit WHERE kind='login_fail' AND detail = 'pair:5.6.7.8' AND at > ?", [dailyIso($NOW - 900)])['n'], 1);
check('צעד 1: login_fail של הורה (30 יום) נשאר', cnt("audit WHERE detail = 'dana'"), 1);
check('צעד 2: audit 89 נשאר, 91 נמחק', [cnt('audit WHERE at = ?', [ago(89)]), cnt('audit WHERE at = ?', [ago(91)])], [1, 0]);
check('צעד 3: בקשות 89 נשארה, 91 נמחקה', [cnt('access_requests WHERE created_at = ?', [ago(89)]), cnt('access_requests WHERE created_at = ?', [ago(91)])], [1, 0]);
check('צעד 4: ילד עם 3 גרסאות בנות 100 יום — נשארה האחרונה', array_column(all('SELECT id FROM policy_versions WHERE child_id = ?', [$kid]), 'id'), [$lastKid]);
check('צעד 4: ילד עם בת 100 ובת יום — נשארה בת היום', array_column(all('SELECT created_at FROM policy_versions WHERE child_id = ?', [$kid2]), 'created_at'), [ago(1)]);
foreach (['usage' => 'day', 'site_usage' => 'day', 'app_usage' => 'day'] as $t => $c) {
    check("צעד 5: $t — 40 ו-364 נשארו, 366 נמחק", array_column(all("SELECT $c FROM $t ORDER BY $c DESC"), $c), [agoDay(40), agoDay(364)]);
}
check('צעד 6: מנה בת 6 ימים נשארה, 8 נמחקה', array_column(all('SELECT batch FROM usage_batches'), 'batch'), ['b6']);
check('צעד 7: כלל שפג לפני חצי יום נשאר, לפני יומיים נמחק; קבוע נשאר',
      array_column(all('SELECT pattern FROM rules ORDER BY pattern'), 'pattern'), ['keep.org', 'r0.5.org']);
check('צעד 8: קוד צימוד ו-session שפגו נמחקו', [array_column(all('SELECT code_hash FROM pair_codes'), 'code_hash'), array_column(all('SELECT token_hash FROM admin_sessions'), 'token_hash')], [['new'], ['s2']]);
check('צעדים 9, 10: מכשיר א\' 5, ב\' 2, ישנות של ילד 1 — 5, של ילד 2 (בלי מכשיר) — 0',
      [cnt('traces WHERE device_id = ?', [$devA]), cnt('traces WHERE device_id = ?', [$devB]), cnt('traces WHERE device_id = 0 AND user_id = ?', [$kid]), cnt('traces WHERE user_id = ?', [$kid2])],
      [5, 2, 5, 0]);
$log = file_get_contents("$tmp/error.log");
check('צעד 11: נשארה הרשומה בת היום בשלמותה', $log, "[$new] חדשה\n  המשך\n\n");
check('טבלאות שלא בפרוסה — לא השתנו', $untouched(), $before);
check('רישום הריצה ב-app_meta', json_decode(dailyMetaGet('daily_last'), true)['result'] ?? null, 'ok');
check('daily_last_ok נרשם', dailyMetaGet('daily_last_ok') !== '', true);
check('כרטיס ירוק', dailyStatus()['state'], 'green');
check('השורה ל-cron.log', (bool) preg_match('/^\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] daily: ok, נמחקו \d+, [\d.]+ שניות$/u', dailyLine($rec)), true);

echo "\n— ריצה שנייה מיד —\n";
$rec2 = dailyRun(['now' => $NOW]);
check('ok, נמחקו 0', [$rec2['result'], $rec2['deleted']], ['ok', 0]);
check('ההצצה אחרי — 0 בכל צעד', array_sum(array_column(dailyPreview($NOW), 'count')), 0);

echo "\n— עקבות: ניתוק מכשיר —\n";
q('DELETE FROM devices WHERE id = ?', [$devB]);
dailyRun(['now' => $NOW]);
check('מכשיר ב\' נותק — 0 עקבות שלו; של א\' נשארו', [cnt('traces WHERE device_id = ?', [$devB]), cnt('traces WHERE device_id = ?', [$devA])], [0, 5]);

echo "\n— app_usage: דיווח חדש לא מוחק —\n";
q('INSERT INTO app_usage (child_id, day, package, seconds) VALUES (?,?,?,1)', [$kid, agoDay(40), 'com.old']);
$n = cnt('app_usage');
appUsageSave($kid, ['day' => appUsageDay($kid), 'apps' => ['com.new' => 60]]);
check('שורת app_usage בת 40 יום נשארה אחרי דיווח', cnt('app_usage WHERE package = ?', ['com.old']), 1);

echo "\n— היסטוריית שינויים (קריטריון 13) —\n";
$hist = policyHistory($kid);
check('ילד שהשינוי האחרון לפני 100 יום — גרסה אחת, האחרונה', [count($hist), $hist[0]['id'] ?? 0, $hist[0]['current'] ?? null], [1, $lastKid, true]);
check('השוואה עובדת', is_array(policyCompare($kid, $lastKid)), true);
[$rid, $err] = policyRestore($kid, $lastKid, 0);
check('שחזור עובד', $err, '');

echo "\n— גבולות —\n";
for ($i = 0; $i < 2500; $i++) $aud(ago(200), 'blocked');
$r1 = dailyRun(['now' => $NOW, 'chunk' => 300, 'cap' => 1000]);
check('2,500 ישנות, גבול 1,000 — נמחקו 1,000, partial', [stepOf($r1, 'audit')['deleted'], stepOf($r1, 'audit')['state'], $r1['result']], [1000, 'partial', 'partial']);
check('כרטיס כתום', dailyStatus()['state'], 'orange');
$r2 = dailyRun(['now' => $NOW, 'cap' => 1000]);
$r3 = dailyRun(['now' => $NOW, 'cap' => 1000]);
check('ריצה שנייה ושלישית משלימות; השלישית ok', [stepOf($r2, 'audit')['deleted'], stepOf($r3, 'audit')['deleted'], $r3['result']], [1000, 500, 'ok']);
for ($i = 0; $i < 10; $i++) $aud(ago(200), 'blocked');
$a = cnt('audit');
$r0 = dailyRun(['now' => $NOW, 'budget' => 0]);
check('תקציב זמן 0 — שום צעד לא רץ, partial, לא נמחק', [array_unique(array_column($r0['steps'], 'state')), $r0['result'], cnt('audit')], [['not_run'], 'partial', $a]);

echo "\n— צעד שנכשל —\n";
$okBefore = dailyMetaGet('daily_last_ok');
sleep(1);
$steps = dailySteps();
array_splice($steps, 1, 0, [['key' => 'boom', 'label' => 'צעד שבור', 'targets' => [['no_such_table', '1', fn($n) => []]]]]);
@unlink("$tmp/error.log");
$rf = dailyRun(['now' => $NOW, 'steps' => $steps]);
check('התוצאה failed', $rf['result'], 'failed');
check('הצעדים שאחריו רצו', stepOf($rf, 'audit')['state'], 'done');
check('שורה ב-error.log עם שם הצעד', str_contains((string) @file_get_contents("$tmp/error.log"), 'daily: הצעד boom נכשל'), true);
check('daily_last_ok לא התקדם', dailyMetaGet('daily_last_ok'), $okBefore);
check('כרטיס אדום עם שם הצעד', [dailyStatus()['state'], dailyStatus()['text']], ['red', 'הריצה האחרונה נכשלה: צעד שבור']);

echo "\n— מצב הכרטיס לפי הזמן —\n";
dailyRun(['now' => $NOW]);
dailyMetaSet('daily_last_ok', dailyIso($NOW - 27 * 3600));
check('daily_last_ok לפני 27 שעות — אדום', [dailyStatus($NOW)['state'], str_starts_with(dailyStatus($NOW)['text'], 'הניקוי לא רץ מאז ')], ['red', true]);
dailyMetaSet('daily_last_ok', dailyIso($NOW - 25 * 3600));
check('לפני 25 שעות — ירוק', dailyStatus($NOW)['state'], 'green');
check('התאריך בכרטיס בשעון ישראל', dailyFmtIl('2026-12-10T01:30:00Z'), '10.12.2026 03:30');

echo "\n— צעדים 12, 13: התראות ומשימות —\n";
$only = fn(string $key) => array_values(array_filter(dailySteps(), fn($x) => $x['key'] === $key));
foreach ([89, 91] as $d) foreach (['', ago(1)] as $ack)
    q("INSERT INTO alerts (user_id, at, kind, title, acked_at) VALUES (?,?,?,?,?)", [$kid, ago($d), 'x', "a$d", $ack]);
dailyRun(['now' => $NOW, 'steps' => $only('alerts')]);
check('צעד 12: בת 91 נמחקה (נקראה ולא נקראה), בת 89 נשארה', [cnt("alerts WHERE title = 'a91'"), cnt("alerts WHERE title = 'a89'")], [0, 2]);
$task = fn(string $t, string $ends, string $ended) => q("INSERT INTO tasks (child_id, title, minutes, starts_at, ends_at, ended_at, created_at) VALUES (?,?,30,?,?,?,?)", [$kid, $t, ago(200), $ends, $ended, ago(200)]);
$task('ended91', ago(95), ago(91)); $task('ended89', ago(95), ago(89)); $task('active', dailyIso($NOW + 3600), '');
$task('expired91', ago(91), '');
dailyRun(['now' => $NOW, 'steps' => $only('tasks')]);
check('צעד 13: הסתיימה לפני 91 נמחקה (גם לפי ends_at); 89 ופעילה נשארו',
      array_column(all('SELECT title FROM tasks ORDER BY title'), 'title'), ['active', 'ended89']);

echo "\n— צעד 14: ילד בלי מכשיר —\n";
[$k3] = childCreate($acc, 'רוני');
q("UPDATE users SET status = 'active' WHERE id = ?", [$k3]);
q("UPDATE accounts SET status = 'active' WHERE id = ?", [$acc]);
$t3 = registerDevice($k3, 'C', 'gc', 5);
$seedApps = function () use ($k3) {
    foreach (['device_apps' => "INSERT OR IGNORE INTO device_apps (child_id, package, label) VALUES (?, 'com.g', 'g')",
              'app_rules' => "INSERT OR IGNORE INTO app_rules (child_id, package, action) VALUES (?, 'com.g', 'block')",
              'app_limits' => "INSERT OR IGNORE INTO app_limits (child_id, package, daily_min) VALUES (?, 'com.g', 30)"] as $sql) q($sql, [$k3]);
};
$seedApps();
childRuleAdd($k3, 'https://k3.org/', 'domain', 'k3', 'allow');
$v3 = policyVersionRecord($k3, 0, 'test');
q("INSERT INTO app_usage (child_id, day, package, seconds) VALUES (?, ?, 'com.g', 5)", [$k3, agoDay(1)]);
q("INSERT INTO market_releases (child_id, package, created_at) VALUES (?, 'com.g', ?)", [$k3, ago(1)]);
$apps = fn() => [cnt('device_apps WHERE child_id = ?', [$k3]), cnt('app_rules WHERE child_id = ?', [$k3]), cnt('app_limits WHERE child_id = ?', [$k3])];
$since = fn() => (string) one('SELECT no_device_since s FROM users WHERE id = ?', [$k3])['s'];
$at = fn(int $day) => dailyRun(['now' => $NOW + $day * 86400, 'steps' => $only('no_device')]);
$dev3 = fn() => (int) (one("SELECT id FROM devices WHERE user_id = ?", [$k3])['id'] ?? 0);
$at(0);
check('יש מכשיר — העמודה ריקה, לא נמחק', [$since(), $apps()], ['', [1, 1, 1]]);
q('DELETE FROM devices WHERE user_id = ?', [$k3]);
$at(1);
check('ריצה ראשונה בלי מכשיר — נכתב תאריך, לא נמחק', [$since(), $apps()], [dailyIso($NOW + 86400), [1, 1, 1]]);
$at(29);
check('אחרי 28 יום מהסימון — הכול במקומו', $apps(), [1, 1, 1]);
check('ההצצה (לפני 30) — 0 לצעד 14', array_column(dailyPreview($NOW + 30 * 86400), 'count', 'key')['no_device'], 0);
check('ההצצה (אחרי 31) — 3 לצעד 14, והעמודה לא השתנתה', [array_column(dailyPreview($NOW + 32 * 86400), 'count', 'key')['no_device'], $since()], [3, dailyIso($NOW + 86400)]);
$r = $at(32);
check('אחרי 31 יום — שלוש הטבלאות ריקות', [$apps(), stepOf($r, 'no_device')['deleted']], [[0, 0, 0], 3]);
check('הגרסאות, app_usage ו-market_releases במקומם', [cnt('policy_versions WHERE child_id = ?', [$k3]) > 0, cnt('app_usage WHERE child_id = ?', [$k3]), cnt('market_releases WHERE child_id = ?', [$k3])], [true, 1, 1]);
[, $err] = policyRestore($k3, $v3, 0);
check('שחזור גרסה אחרי המחיקה — ההחלטות והמגבלות חוזרות', [$err, cnt('app_rules WHERE child_id = ?', [$k3]), cnt('app_limits WHERE child_id = ?', [$k3])], ['', 1, 1]);
// מחזור שני: צימוד ביום 20, ניתוק ביום 21
$seedApps();
q("UPDATE users SET no_device_since = '' WHERE id = ?", [$k3]);
$B = 40;
$at($B);                                            // סימון
[$code] = pairCreate($k3);
[$u] = pairRedeem($code, 'D', 'gd');
check('צימוד מרוקן את העמודה מיד', [$u !== null, $since()], [true, '']);
$at($B + 20);
q('DELETE FROM devices WHERE user_id = ?', [$k3]);
$at($B + 21);
check('ניתוק אחרי צימוד — תאריך חדש', $since(), dailyIso($NOW + ($B + 21) * 86400));
$at($B + 35);
check('יום 35 מהסימון הראשון — הכול במקומו', $apps(), [1, 1, 1]);
$at($B + 53);
check('יום 53 (32 מהניתוק) — נמחק', $apps(), [0, 0, 0]);
// צימוד וניתוק בין שתי ריצות
$seedApps();
q("UPDATE users SET no_device_since = ? WHERE id = ?", [dailyIso($NOW), $k3]);
[$code] = pairCreate($k3);
pairRedeem($code, 'E', 'ge');
q('DELETE FROM devices WHERE user_id = ?', [$k3]);
$at(100);
check('צימוד וניתוק בין ריצות — הספירה מתחילה מחדש, לא נמחק', [$since(), $apps()], [dailyIso($NOW + 100 * 86400), [1, 1, 1]]);
// שני מכשירים, אחד נותק
registerDevice($k3, 'F', 'gf', 5); registerDevice($k3, 'G', 'gg', 5);
q("DELETE FROM devices WHERE device_id = 'gf'");
$at(200);
check('שני מכשירים, אחד נותק — העמודה ריקה, לא נמחק', [$since(), $apps()], ['', [1, 1, 1]]);

echo "\n— צעד 15: המאגרים המשותפים —\n";
require_once __DIR__ . '/../lib/search.php';
$vo = fn(string $id, string $used, string $fetched) => q("INSERT INTO video_owner (platform, video_id, channel_id, title, fetched_at, used_at) VALUES ('youtube', ?, 'UC1', 't', ?, ?)", [$id, $fetched, $used]);
$vo('v366', ago(366), ago(800)); $vo('v364', ago(364), ago(800)); $vo('vYest', ago(1), ago(730)); $vo('vAllowed', ago(800), ago(800));
q("INSERT INTO platform_items (user_id, platform, kind, item_id, created_at) VALUES (?, 'youtube', 'video', 'vAllowed', ?)", [$kid, ago(800)]);
$pid = searchPut(0, 'https://old.example.org/', 'page', 'ישן', 'גוף');
q('UPDATE search_pages SET used_at = ? WHERE id = ?', [ago(366), $pid]);
$pid2 = searchPut(0, 'https://new.example.org/', 'page', 'חדש', 'גוף');
q('UPDATE search_pages SET used_at = ? WHERE id = ?', [ago(364), $pid2]);
$fts = fn(int $id) => searchHasFts() ? cnt('search_fts WHERE rowid = ?', [$id]) : -1;
$ftsBefore = $fts($pid);
check('ההצצה לצעד 15 — 2', array_column(dailyPreview($NOW), 'count', 'key')['caches'], 2);
dailyRun(['now' => $NOW, 'steps' => $only('caches')]);
check('video_owner: 366 נמחקה; 364, נקראה אתמול, ומאושרת לילד — נשארו',
      array_column(all("SELECT video_id FROM video_owner WHERE video_id LIKE 'v%' ORDER BY video_id"), 'video_id'), ['v364', 'vAllowed', 'vYest']);
check('search_pages: 366 נמחקה ואיתה השורה באינדקס; 364 נשארה', [cnt('search_pages WHERE id = ?', [$pid]), $fts($pid) === ($ftsBefore === -1 ? -1 : 0), cnt('search_pages WHERE id = ?', [$pid2])], [0, true, 1]);
q("UPDATE video_owner SET used_at = ? WHERE video_id = 'v364'", [ago(3)]);
$c = db()->query('SELECT total_changes() AS c')->fetch()['c'];
touchUsed('video_owner', 'platform = ? AND video_id = ?', ['youtube', 'v364']);
touchUsed('video_owner', 'platform = ? AND video_id = ?', ['youtube', 'v364']);
check('שתי קריאות באותו יום — כתיבה אחת', db()->query('SELECT total_changes() AS c')->fetch()['c'] - $c, 1);
// העברה: שורות קיימות בלי used_at מקבלות את רגע ההעברה
$tmp2 = "$tmp-mig"; @mkdir($tmp2);
$mig = new PDO("sqlite:$tmp2/app.sqlite");
$mig->exec("CREATE TABLE video_owner (platform TEXT NOT NULL, video_id TEXT NOT NULL, channel_id TEXT NOT NULL DEFAULT '', title TEXT NOT NULL DEFAULT '', fetched_at TEXT NOT NULL, PRIMARY KEY (platform, video_id))");
$mig->exec("INSERT INTO video_owner (platform, video_id, fetched_at) VALUES ('youtube', 'old', '2020-01-01T00:00:00Z')");
$mig = null;
$p = proc_open([PHP_BINARY, '-r', 'require "' . __DIR__ . '/../lib/daily.php"; echo one("SELECT used_at u FROM video_owner")["u"], "|", array_column(dailyPreview(), "count", "key")["caches"];'],
               [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['GB_DATA_DIR' => $tmp2] + getenv());
$o = stream_get_contents($pipes[1]); proc_close($p);
foreach (glob("$tmp2/*") ?: [] as $f) @unlink($f); @rmdir($tmp2);
[$u, $n] = explode('|', $o . '|');
check('אחרי ההעברה — used_at של היום, והצעד מוחק 0', [substr($u, 0, 10), $n], [gmdate('Y-m-d'), '0']);

echo "\n— יומן: קובץ שלא קיים —\n";
@unlink("$tmp/error.log"); @unlink("$tmp/cron.log");
check('בלי שגיאה', dailyRun(['now' => $NOW])['result'], 'ok');

echo "\n— cron/daily.php —\n";
$script = realpath(__DIR__ . '/../cron/daily.php');
$run = function (array $env) use ($script, $tmp): array {
    $p = proc_open([PHP_BINARY, $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, sys_get_temp_dir(), $env + ['GB_DATA_DIR' => $tmp] + getenv());
    $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]);
    return [proc_close($p), trim((string) $out)];
};
for ($i = 0; $i < 3; $i++) $aud(ago(200), 'blocked');
$last = dailyMetaGet('daily_last'); $a = cnt('audit');
[$code, $out] = $run(['REQUEST_METHOD' => 'GET']);
check('REQUEST_METHOD מוגדר — יוצא בלי לגעת במסד', [$out, dailyMetaGet('daily_last') === $last, cnt('audit')], ['', true, $a]);
[$code, $out] = $run(['REMOTE_ADDR' => '1.2.3.4']);
check('REMOTE_ADDR מוגדר — יוצא בלי לגעת במסד', [$out, cnt('audit')], ['', $a]);
$lk = fopen("$tmp/daily.lock", 'c'); flock($lk, LOCK_EX);
[$code, $out] = $run([]);
check('נעילה תפוסה — קוד 0, רישום הריצה לא השתנה', [$code, dailyMetaGet('daily_last') === $last, cnt('audit'), substr_count($out, "\n")], [0, true, $a, 0]);
flock($lk, LOCK_UN); fclose($lk);
[$code, $out] = $run([]);
check('ריצה מהשורה (מתיקייה אחרת) — שורה אחת, ok, נמחקו 3, קוד 0', [$code, (bool) preg_match('/^\[[^\]]+\] daily: ok, נמחקו 3, /u', $out), substr_count($out, "\n")], [0, true, 0]);
[$code, $out] = $run([]);
check('מיד שוב — ok, נמחקו 0', (bool) preg_match('/daily: ok, נמחקו 0, /u', $out), true);

echo "\n$pass עברו, $fail נכשלו\n";
exit($fail ? 1 : 0);
