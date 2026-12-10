<?php
/**
 * שאריות ההרשמה הפתוחה (do=register, נסגרה בפרוסה ג', FT-A01) — קריאה בלבד.
 *
 * מועמדים למחיקה: ילד (is_admin = 0) במצב pending בלי אף מכשיר. שום מקור אחר לא כותב pending
 * (childCreate ו-admin/setup.php כותבים active), ולכן כל pending נוצר בהרשמה הפתוחה. הזיהוי לפי
 * המצב ולא לפי אירוע register ביומן, כי היומן נמחק לפי גיל.
 *
 * לידיעה בלבד: pending עם מכשיר, וילד שאינו pending ויש לו אירוע register ביומן (עלול להיות חלקי).
 * המחיקה עצמה — שלב 2, רק לפי רשימה שהבעלים אישר. כאן לא נכתב דבר.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** @return array{candidates: list<array>, info: list<array>} */
function registerLeftovers(): array {
    $rows = q("SELECT u.id, u.username, u.display_name, u.email, u.created_at, u.status,
                      COALESCE(a.name, '') AS account,
                      (SELECT COUNT(*) FROM devices d WHERE d.user_id = u.id) AS devices,
                      EXISTS (SELECT 1 FROM audit x WHERE x.user_id = u.id AND x.kind = 'register') AS registered
               FROM users u LEFT JOIN accounts a ON a.id = u.account_id
               WHERE u.is_admin = 0
                 AND (u.status = 'pending'
                      OR EXISTS (SELECT 1 FROM audit x WHERE x.user_id = u.id AND x.kind = 'register'))
               ORDER BY u.id")->fetchAll();
    $out = ['candidates' => [], 'info' => []];
    foreach ($rows as $r) {
        $row = ['id' => (int) $r['id'], 'username' => $r['username'], 'name' => $r['display_name'],
                'email' => $r['email'], 'created_at' => $r['created_at'], 'account' => $r['account'],
                'devices' => (int) $r['devices'], 'status' => $r['status']];
        $out[$r['status'] === 'pending' && $row['devices'] === 0 ? 'candidates' : 'info'][] = $row;
    }
    return $out;
}
