<?php
/**
 * DevLoop במגדלור — קובץ החיבור (devloop/README.md, "חיבור לאפליקציה"; docs/slices.md, פרוסה א').
 *
 * המודול עצמו (lib/devloop.php) נוצר רק על ידי php devloop/tools/sync.php. לא עורכים אותו כאן.
 * מטלות רק למפתח בקונסולה (עוגיית mg_dev). הורה וילד לא רואים דבר.
 * פעולות האסימון (devapi-…) נפתחות בלי עוגייה, עם X-Dev-Token. הן ב-"public" של app.json.
 */

declare(strict_types=1);

require_once __DIR__ . '/accounts.php';
require_once __DIR__ . '/devloop.php';

/** שגיאה של DevLoop עם קוד HTTP. dev/api.php הופך אותה ל-fail(). */
final class DevLoopError extends RuntimeException {
    public function __construct(string $message, public readonly int $status = 400) { parent::__construct($message); }
}

/** פעולות שנכנסים אליהן באסימון, בלי עוגייה. חייבות להופיע גם ב-"public" של app.json. */
const DEV_TOKEN_ACTIONS = ['devapi-feed', 'devapi-comment', 'devapi-file', 'devapi-attach'];
/** פעולות שהגוף שלהן קובץ, לא JSON. */
const DEV_RAW_BODY = ['dev-attach', 'devapi-attach'];

function devtasksSetup(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    devloop_setup([
        'db'           => fn() => db(),
        'items_file'   => dirname(__DIR__) . '/dev/open-items.json',
        'data_dir'     => dataDir() . '/files/_dev',          // צילומים. מוחרג בפריסה רק עם data/* (פלטפורמה)
        'prefix'       => 'MG-',
        'token_prefix' => 'mgd_',
        'error'        => fn(string $msg, int $status, array $vars) => new DevLoopError(
            strtr($msg, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_map('strval', $vars)) ?: []),
            $status ?: 400),
        'user_names'   => fn() => array_column(all('SELECT id, name FROM developers'), 'name', 'id'),
        // מפתח פעיל = יש לו שורה בטבלת המפתחים. אסימון חי רק כל עוד יוצרו עדיין מפתח.
        'is_developer' => fn(int $id) => one('SELECT 1 FROM developers WHERE id = ?', [$id]) !== null,
    ]);
}

function devtasksIsAction(string $action): bool {
    return str_starts_with($action, 'dev-') || str_starts_with($action, 'devapi-') || $action === 'devloop-client-error';
}

/**
 * הנתב של DevLoop. ‏$in — גוף ה-JSON (ריק לפעולות קובץ). פעולות המפתח דורשות מפתח מחובר (mg_dev),
 * ופעולות משנות — גם X-Migdalor ו-X-CSRF, כמו שאר הקונסולה.
 */
function devtasksRoute(string $action, string $method, array $in, array $q): array {
    devtasksSetup();

    if (in_array($action, DEV_TOKEN_ACTIONS, true)) {
        return match ("$method $action") {
            'GET devapi-feed'    => devloop_api_feed(devloop_api_auth(), $q),
            'POST devapi-comment' => devloop_api_comment(devloop_api_auth(), $in),
            'GET devapi-file'    => (devloop_api_auth() ? devloop_file_out((int) ($q['id'] ?? 0)) : []),
            'POST devapi-attach' => (devloop_api_auth() ? devloop_attach('claude', $q) : []),
            default              => throw new DevLoopError('שיטה לא נתמכת', 405),
        };
    }

    $d = currentDeveloper();
    if (!$d) throw new DevLoopError('נדרשת כניסה', 401);
    if ($method === 'POST') {
        if (($_SERVER['HTTP_X_MIGDALOR'] ?? '') !== '1') throw new DevLoopError('בקשה לא תקינה', 400);
        $csrf = (string) (sessionRow('dev')['csrf'] ?? '');
        if ($csrf === '' || !hash_equals($csrf, (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
            throw new DevLoopError('פג תוקף הדף — רעננו ונסו שוב', 400);
        }
    }
    $dev = ['id' => (int) $d['id'], 'username' => $d['username'], 'name' => $d['name']];

    return match ("$method $action") {
        'GET dev-items'          => devloop_task_list(),
        'POST dev-report'        => devloop_report($dev, $in),
        'POST dev-attach'        => devloop_attach('user:' . $dev['id'], $q),
        'POST dev-task-create'   => devloop_task_create($dev, $in),
        'POST dev-task-set'      => devloop_task_set($dev, $in),
        'POST dev-comment'       => devloop_comment_add((string) ($in['code'] ?? ''), 'user', $dev['id'], (string) ($in['body'] ?? '')),
        'POST dev-comment-delete' => devloop_comment_delete($dev, $in),
        'POST dev-verify'        => devloop_verify($dev, $in),
        'GET dev-file'           => devloop_file_out((int) ($q['id'] ?? 0)),
        'GET dev-tokens'         => devloop_token_list(),
        'POST dev-token-create'  => devloop_token_create($dev, $in),
        'POST dev-token-revoke'  => devloop_token_revoke($dev, $in),
        'GET dev-item-log'       => devloop_item_log((string) ($q['code'] ?? '')),
        'POST dev-log-links'     => devloop_log_links((array) ($in['ids'] ?? []), (array) ($in['reqs'] ?? [])),
        'POST dev-task-from-log' => devloop_task_from_log($dev, $in),
        'GET dev-log'            => devloop_log_view($q),
        'POST devloop-client-error' => devloop_log_client($in),
        default                  => throw new DevLoopError('פעולה לא מוכרת', 404),
    };
}
