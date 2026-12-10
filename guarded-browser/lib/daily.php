<?php
/**
 * הניקוי היומי (פרוסה ד', FT-D22, שלב 1).
 *
 * רשימה אחת של צעדים (docs/slices.md, "מה כל ריצה מוחקת"), פונקציה שמריצה אותם עם הגבולות ורושמת
 * את הריצה ב-app_meta, ופונקציית הצצה שסופרת בלי למחוק. נקודת הכניסה היא cron/daily.php.
 * צעד חדש (FT-D23, FT-D24, FT-B10) הוא שורה אחת ב-dailySteps().
 *
 * המחיקות אינן הפיכות. כל צעד מאושר בהכרעה שבטבלה של הפרוסה.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/* ── הקבועים, במקום אחד ─────────────────────────────────────────── */
const DAILY_PAIR_FAIL_HOURS   = 1;      // צעד 1 — ה-56
const DAILY_KEEP_DAYS         = 90;     // צעדים 2, 3, 4, 11 — ה-25, ה-52, ה-74 (ב)
const DAILY_SUMMARY_DAYS      = 365;    // צעד 5 — ה-25
const DAILY_BATCH_DAYS        = 7;      // צעד 6
const DAILY_RULE_GRACE_DAYS   = 1;      // צעד 7
const DAILY_TRACES_PER_DEVICE = 5;      // צעד 10 — ה-77
const DAILY_NO_DEVICE_DAYS    = 30;     // צעד 14 — ה-83: ימים רצופים בלי מכשיר מצומד
const DAILY_CACHE_DAYS        = 365;    // צעד 15 — ה-81: "שנה בלי שימוש"
const DAILY_CHUNK             = 1000;   // שורות במנה, כל מנה בטרנזקציה משלה
const DAILY_STEP_CAP          = 20000;  // שורות לכל צעד בריצה
const DAILY_BUDGET_SEC        = 60;     // זמן לריצה
const DAILY_LOG_READ_BYTES    = 20 * 1024 * 1024;
const DAILY_STALE_HOURS       = 26;     // הכרטיס מאדים
// שעת הריצה כפי שמוצגת: 03:30 שעון ישראל (שורת ה-cron של הפלטפורמה: 30 18 * * * בשעון השרת, MST7MDT).
// לא נגזר משעון השרת.
const DAILY_RUN_AT_IL         = '03:30';
const DAILY_TZ_IL             = 'Asia/Jerusalem';

function dailyIso(int $t): string { return gmdate('Y-m-d\TH:i:s\Z', $t); }

/**
 * הצעדים, בסדר הריצה. לכל צעד: מפתח, שם לתצוגה, ו-targets (טבלה + תנאי WHERE + ארגומנטים לפי "עכשיו")
 * או file (פונקציה מיוחדת ליומנים).
 */
function dailySteps(): array {
    $n = DAILY_TRACES_PER_DEVICE;
    // עקבות בלי מזהה מכשיר (לפני הפרוסה) נספרות לפי הילד.
    $orphan = '(device_id > 0 AND device_id NOT IN (SELECT id FROM devices))
               OR (device_id = 0 AND user_id NOT IN (SELECT user_id FROM devices))';
    return [
        ['key' => 'pair_ip', 'label' => 'כתובות של צימוד שנכשל', 'targets' => [
            ['audit', "kind = 'login_fail' AND detail LIKE 'pair:%' AND at < ?",
             fn(int $now) => [dailyIso($now - DAILY_PAIR_FAIL_HOURS * 3600)]]]],
        ['key' => 'audit', 'label' => 'יומן הפעילות', 'targets' => [
            ['audit', 'at < ?', fn(int $now) => [dailyIso($now - DAILY_KEEP_DAYS * 86400)]]]],
        ['key' => 'requests', 'label' => 'בקשות גישה', 'targets' => [
            ['access_requests', 'created_at < ?', fn(int $now) => [dailyIso($now - DAILY_KEEP_DAYS * 86400)]]]],
        ['key' => 'versions', 'label' => 'גרסאות הרשאות (האחרונה של כל ילד נשארת)', 'targets' => [
            ['policy_versions', 'created_at < ? AND id NOT IN (SELECT MAX(id) FROM policy_versions GROUP BY child_id)',
             fn(int $now) => [dailyIso($now - DAILY_KEEP_DAYS * 86400)]]]],
        ['key' => 'summaries', 'label' => 'סיכומי זמן יומיים', 'targets' => [
            ['usage', 'day < ?', fn(int $now) => [gmdate('Y-m-d', $now - DAILY_SUMMARY_DAYS * 86400)]],
            ['site_usage', 'day < ?', fn(int $now) => [gmdate('Y-m-d', $now - DAILY_SUMMARY_DAYS * 86400)]],
            ['app_usage', 'day < ?', fn(int $now) => [gmdate('Y-m-d', $now - DAILY_SUMMARY_DAYS * 86400)]]]],
        ['key' => 'batches', 'label' => 'מזהי מנות שימוש', 'targets' => [
            ['usage_batches', 'at < ?', fn(int $now) => [dailyIso($now - DAILY_BATCH_DAYS * 86400)]]]],
        ['key' => 'temp_rules', 'label' => 'כללים זמניים שפג תוקפם', 'targets' => [
            ['rules', "expires_at != '' AND expires_at < ?", fn(int $now) => [dailyIso($now - DAILY_RULE_GRACE_DAYS * 86400)]]]],
        ['key' => 'expired', 'label' => 'קודי צימוד וכניסות שפגו', 'targets' => [
            ['pair_codes', 'expires_at < ?', fn(int $now) => [dailyIso($now)]],
            ['admin_sessions', 'expires_at < ?', fn(int $now) => [dailyIso($now)]]]],
        ['key' => 'traces_orphan', 'label' => 'עקבות של מכשירים שנותקו', 'targets' => [
            ['traces', $orphan, fn(int $now) => []]]],
        ['key' => 'traces_extra', 'label' => "עקבות מעבר ל-$n לכל מכשיר", 'targets' => [
            // בלי פונקציות חלון ובלי ON CONFLICT: ה-SQLite בשרת ישן מ-3.24 (tests/integration.php).
            ['traces', "NOT ($orphan) AND (SELECT COUNT(*) FROM traces t2 WHERE t2.id > traces.id AND t2.device_id = traces.device_id
                                           AND (traces.device_id > 0 OR t2.user_id = traces.user_id)) >= $n", fn(int $now) => []]]],
        ['key' => 'logs', 'label' => 'יומן השגיאות ויומן התזמון', 'file' => true],
        ['key' => 'alerts', 'label' => 'התראות להורה', 'targets' => [
            ['alerts', 'at < ?', fn(int $now) => [dailyIso($now - DAILY_KEEP_DAYS * 86400)]]]],
        ['key' => 'tasks', 'label' => 'משימות שהסתיימו', 'targets' => [
            ['tasks', "(CASE WHEN ended_at != '' THEN ended_at ELSE ends_at END) < ?",
             fn(int $now) => [dailyIso($now - DAILY_KEEP_DAYS * 86400)]]]],
        ['key' => 'no_device', 'label' => 'אפליקציות של ילד בלי מכשיר ' . DAILY_NO_DEVICE_DAYS . ' יום', 'prepare' => 'dailyNoDeviceMark',
         'targets' => array_map(fn($t) => [$t, "child_id IN (SELECT id FROM users WHERE no_device_since != '' AND no_device_since < ?
                                                              AND id NOT IN (SELECT user_id FROM devices))",
                                           fn(int $now) => [dailyIso($now - DAILY_NO_DEVICE_DAYS * 86400)]],
                                ['device_apps', 'app_rules', 'app_limits'])],
        ['key' => 'caches', 'label' => 'מאגרים משותפים בלי שימוש שנה', 'targets' => [
            // סרטון שמאושר כרגע לילד כלשהו נשאר: השם שלו מוצג להורה.
            ['video_owner', "used_at != '' AND used_at < ? AND NOT (platform = 'youtube' AND video_id IN
                               (SELECT item_id FROM platform_items WHERE platform = 'youtube' AND kind = 'video'))",
             fn(int $now) => [dailyIso($now - DAILY_CACHE_DAYS * 86400)]],
            ['search_pages', "used_at != '' AND used_at < ?", fn(int $now) => [dailyIso($now - DAILY_CACHE_DAYS * 86400)],
             'dailyDropFts']]],
    ];
}

/**
 * צעד 14, לפני המחיקה: יש מכשיר ← העמודה מתרוקנת; אין מכשיר והעמודה ריקה ← רגע הריצה.
 * רץ רק בריצה, לא בהצצה.
 */
function dailyNoDeviceMark(int $now): void {
    q("UPDATE users SET no_device_since = '' WHERE no_device_since != '' AND id IN (SELECT user_id FROM devices)");
    q("UPDATE users SET no_device_since = ? WHERE no_device_since = '' AND id NOT IN (SELECT user_id FROM devices)", [dailyIso($now)]);
}

/** צעד 15: שורות search_pages יוצאות גם מהאינדקס, בלי שורה יתומה. */
function dailyDropFts(array $ids): void {
    require_once __DIR__ . '/search.php';
    searchFtsDrop($ids);
}

/* ── יומנים (צעד 11) ─────────────────────────────────────────────── */

function dailyLogFiles(): array { return [dataDir() . '/error.log', dataDir() . '/cron.log']; }

/**
 * מפרק טקסט לרשומות: רשומה מתחילה בשורה "[תאריך שעה]". שורות בלי תאריך בתחילת הטקסט שייכות לרשומה
 * ישנה (זמן 0). מחזיר [[זמן, טקסט], ...].
 */
function dailyLogRecords(string $text): array {
    $recs = [];
    foreach (preg_split('/(?=^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\])/m', $text) as $chunk) {
        if ($chunk === '') continue;
        $t = preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $chunk, $m) ? (int) strtotime($m[1]) : 0;
        $recs[] = [$t, $chunk];
    }
    return $recs;
}

/**
 * מקצר קובץ יומן. הכתיבה היא במקום, תחת נעילה על הקובץ עצמו (אותה נעילה ש-logProblem() לוקח
 * ב-LOCK_EX): כותב שממתין לנעילה מוסיף בסוף אחרי ששחררנו, ולא לקובץ שכבר הוחלף.
 * $dry — רק סופר. מחזיר כמה רשומות נמחקו (או יימחקו).
 */
function dailyTrimLog(string $path, int $cut, bool $dry): int {
    if (!is_file($path)) return 0;
    $h = @fopen($path, 'c+');
    if (!$h) throw new RuntimeException('לא ניתן לפתוח יומן: ' . basename($path));
    try {
        if (!flock($h, $dry ? LOCK_SH : LOCK_EX)) throw new RuntimeException('אין נעילה: ' . basename($path));
        $size = (int) fstat($h)['size'];
        $from = max(0, $size - DAILY_LOG_READ_BYTES);
        fseek($h, $from);
        $text = (string) stream_get_contents($h);
        $recs = dailyLogRecords($text);
        $keep = array_filter($recs, fn($r) => $r[0] >= $cut);
        $gone = count($recs) - count($keep);
        if (!$dry && ($gone > 0 || $from > 0)) {
            $out = implode('', array_column($keep, 1));
            ftruncate($h, 0);
            rewind($h);
            fwrite($h, $out);
            fflush($h);
        }
        return $gone;
    } finally {
        flock($h, LOCK_UN);
        fclose($h);
    }
}

/* ── ריצה ────────────────────────────────────────────────────────── */

/**
 * מריץ צעד אחד. מחזיר [נמחקו, מצב]: done · partial (הגיע לגבול שורות או זמן, נשאר מה למחוק).
 */
function dailyRunStep(array $step, int $now, float $until, int $chunk, int $cap): array {
    if (!empty($step['file'])) {
        $n = 0;
        foreach (dailyLogFiles() as $f) $n += dailyTrimLog($f, $now - DAILY_KEEP_DAYS * 86400, false);
        return [$n, 'done'];
    }
    $pdo = db();
    $deleted = 0;
    if (!empty($step['prepare'])) ($step['prepare'])($now);
    foreach ($step['targets'] as $target) {
        [$table, $where, $args] = $target;
        $drop = $target[3] ?? null;
        $a = $args($now);
        while (true) {
            if ($deleted >= $cap || microtime(true) >= $until) {
                $left = (int) one("SELECT EXISTS (SELECT 1 FROM $table WHERE $where) AS x", $a)['x'];
                return [$deleted, $left ? 'partial' : 'done'];
            }
            $take = min($chunk, $cap - $deleted);
            $pdo->beginTransaction();
            try {
                $ids = array_map('intval', array_column(all("SELECT rowid AS r FROM $table WHERE $where LIMIT $take", $a), 'r'));
                if ($ids && $drop) $drop($ids);
                $n = $ids ? q("DELETE FROM $table WHERE rowid IN (" . implode(',', $ids) . ')')->rowCount() : 0;
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            $deleted += $n;
            if ($n < $take) break;
        }
    }
    return [$deleted, 'done'];
}

/**
 * הריצה המלאה. $opt (לבדיקות): now, budget (שניות), chunk, cap, steps.
 * מחזיר את רישום הריצה, שגם נשמר ב-app_meta.daily_last.
 */
function dailyRun(array $opt = []): array {
    $now   = (int) ($opt['now'] ?? time());
    $start = microtime(true);
    $until = $start + (float) ($opt['budget'] ?? DAILY_BUDGET_SEC);
    $chunk = (int) ($opt['chunk'] ?? DAILY_CHUNK);
    $cap   = (int) ($opt['cap'] ?? DAILY_STEP_CAP);
    $steps = $opt['steps'] ?? dailySteps();

    $rows = []; $total = 0; $failed = false; $partial = false;
    foreach ($steps as $s) {
        $row = ['key' => $s['key'], 'label' => $s['label'], 'deleted' => 0, 'state' => 'not_run'];
        if (microtime(true) >= $until) { $partial = true; $rows[] = $row; continue; }
        try {
            [$n, $state] = dailyRunStep($s, $now, $until, $chunk, $cap);
            $row['deleted'] = $n; $row['state'] = $state;
            if ($state === 'partial') $partial = true;
        } catch (Throwable $e) {
            $failed = true;
            $row['state'] = 'failed';
            logProblem('daily: הצעד ' . $s['key'] . ' נכשל: ' . get_class($e) . ': ' . $e->getMessage());
        }
        $total += $row['deleted'];
        $rows[] = $row;
    }

    $rec = [
        'started'  => dailyIso((int) $start),
        'finished' => dailyIso(time()),
        'result'   => $failed ? 'failed' : ($partial ? 'partial' : 'ok'),
        'deleted'  => $total,
        'seconds'  => round(microtime(true) - $start, 2),
        'steps'    => $rows,
    ];
    dailyMetaSet('daily_last', json_encode($rec, JSON_UNESCAPED_UNICODE));
    if (!$failed) dailyMetaSet('daily_last_ok', $rec['finished']);
    return $rec;
}

function dailyMetaSet(string $key, string $value): void {
    upsert('app_meta', ['key' => $key], ['value' => $value, 'updated_at' => nowIso()]);
}

function dailyMetaGet(string $key): string {
    return (string) (one('SELECT value FROM app_meta WHERE key = ?', [$key])['value'] ?? '');
}

/** השורה ל-cron.log. */
function dailyLine(array $rec): string {
    return '[' . date('Y-m-d H:i:s') . '] daily: ' . $rec['result'] . ', נמחקו ' . $rec['deleted'] . ', ' . $rec['seconds'] . ' שניות';
}

/* ── הצצה: מה יימחק בריצה הבאה. קריאה בלבד ───────────────────────── */

function dailyPreview(?int $now = null): array {
    $now ??= time();
    $out = [];
    foreach (dailySteps() as $s) {
        $n = 0;
        if (!empty($s['file'])) {
            foreach (dailyLogFiles() as $f) $n += dailyTrimLog($f, $now - DAILY_KEEP_DAYS * 86400, true);
        } else {
            foreach ($s['targets'] as [$table, $where, $args]) {
                // צעד 14: ילד שהעמודה שלו עוד ריקה לא נספר — הריצה רק תתחיל לספור לו.
                $n += (int) one("SELECT COUNT(*) AS n FROM $table WHERE $where", $args($now))['n'];
            }
        }
        $out[] = ['key' => $s['key'], 'label' => $s['label'], 'count' => $n];
    }
    return $out;
}

/* ── מצב הכרטיס ─────────────────────────────────────────────────── */

function dailyFmtIl(string $iso): string {
    if ($iso === '') return '';
    return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone(DAILY_TZ_IL))->format('d.m.Y H:i');
}

/**
 * מצב הכרטיס: gray (עוד לא רץ) · green · orange (חלקית) · red (נכשלה, או לא רץ יותר מ-26 שעות).
 * מספרים ושמות צעדים בלבד.
 */
function dailyStatus(?int $now = null): array {
    $now ??= time();
    $last = json_decode(dailyMetaGet('daily_last'), true);
    $ok   = dailyMetaGet('daily_last_ok');
    $base = ['run_at' => DAILY_RUN_AT_IL, 'run_tz' => DAILY_TZ_IL];
    if (!is_array($last)) return $base + ['state' => 'gray', 'text' => 'עוד לא רץ', 'last' => null];

    $okAt  = $ok !== '' ? (int) strtotime($ok) : 0;
    $stale = $now - $okAt > DAILY_STALE_HOURS * 3600;
    $last['finished_il'] = dailyFmtIl((string) ($last['finished'] ?? ''));
    if (($last['result'] ?? '') === 'failed') {
        $bad = array_values(array_filter($last['steps'] ?? [], fn($s) => ($s['state'] ?? '') === 'failed'));
        return $base + ['state' => 'red', 'text' => 'הריצה האחרונה נכשלה: ' . implode(', ', array_column($bad, 'label')), 'last' => $last];
    }
    if ($stale) {
        return $base + ['state' => 'red', 'text' => 'הניקוי לא רץ מאז ' . ($okAt ? dailyFmtIl($ok) : 'מעולם'), 'last' => $last];
    }
    if (($last['result'] ?? '') === 'partial') {
        return $base + ['state' => 'orange', 'text' => 'הריצה האחרונה חלקית', 'last' => $last];
    }
    return $base + ['state' => 'green', 'text' => 'רץ לאחרונה: ' . $last['finished_il'], 'last' => $last];
}
