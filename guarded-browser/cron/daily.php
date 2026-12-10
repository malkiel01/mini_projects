<?php
/**
 * הניקוי היומי — נקודת הכניסה של שורת התזמון (פרוסה ד', FT-D22).
 *
 * ‏cron של הפלטפורמה: ‏30 18 * * * בשעון השרת (MST7MDT) = 03:30 שעון ישראל.
 * הפלט (שורה אחת) נכתב ל-data/cron.log על ידי שורת התזמון.
 *
 * ‏בקשת רשת נדחית בלי לגעת בדבר. ב-cPanel ‏php של cron יכול להיות CGI, ולכן הזיהוי לפי
 * REQUEST_METHOD / REMOTE_ADDR ולא לפי PHP_SAPI בלבד. (cron/.htaccess גם חוסם, והתיקייה אינה ב-"public".)
 */

declare(strict_types=1);

if (isset($_SERVER['REQUEST_METHOD']) || isset($_SERVER['REMOTE_ADDR'])
    || getenv('REQUEST_METHOD') !== false || getenv('REMOTE_ADDR') !== false) {
    if (!headers_sent()) http_response_code(404);
    exit(0);
}

require_once __DIR__ . '/../lib/daily.php';

// נעילה: שתי ריצות באותו רגע — השנייה יוצאת בלי לגעת במסד.
$lock = @fopen(dataDir() . '/daily.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . "] daily: ריצה אחרת פעילה, דילוג\n";
    exit(0);
}
try {
    $rec = dailyRun();
    echo dailyLine($rec) . "\n";
    $code = $rec['result'] === 'failed' ? 1 : 0;
} catch (Throwable $e) {
    // כישלון מחוץ לצעד (למשל רישום הריצה): שורה ל-cron.log וליומן, קוד 1. הכרטיס יאדים אחרי 26 שעות.
    logProblem('daily: הריצה נכשלה: ' . get_class($e) . ': ' . $e->getMessage());
    echo '[' . date('Y-m-d H:i:s') . "] daily: failed, נמחקו 0, 0 שניות\n";
    $code = 1;
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
exit($code);
