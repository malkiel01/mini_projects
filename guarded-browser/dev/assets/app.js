/*
 * מגדלור — קונסולת המפתח (SPEC.md, סעיף 11).
 *
 * דף אחד, שתי לשוניות: חשבונות · מערכת. כל הטקסט מוצב כ-textContent ולא כ-HTML —
 * שמות חשבונות והורים מגיעים מבחוץ. כל בקשה משנה נושאת X-Migdalor ו-X-CSRF.
 */
'use strict';

const API = 'api.php';
const LEVELS = {
    browser: ['🌐', 'דפדפן בלבד', 'הדפדפן נעול; שאר המכשיר חופשי'],
    apps:    ['📱', 'דפדפן ואפליקציות', 'גם רשימת אפליקציות מותרות וזמן מסך לכל אחת'],
    device:  ['🔒', 'כל המכשיר', 'גם הגדרות, התקנות ו-VPN שמסנן הכול'],
};
const MODULES = {
    yt_filtered:  ['▶️ יוטיוב מסונן', 'האתר עצמו, בלי הצעות ובלי פרסומות'],
    yt_closed:    ['📺 יוטיוב סגור', 'מסך משלנו — רק הערוצים שאושרו'],
    search_index: ['🔎 חיפוש באתרים המאושרים', 'אינדקס משלנו, חינם'],
    search_web:   ['🌍 חיפוש ברשת', 'ספק חיצוני, כל תוצאה מסוננת'],
    reports_full: ['📊 דוח גלישה מלא', 'ההורה יכול לראות כל כתובת (90 יום)'],
};
const STATUS = { pending: ['ממתין', 'warn'], active: ['פעיל', 'ok'], suspended: ['מושעה', 'bad'] };

const $ = (s, root = document) => root.querySelector(s);
let state = { me: null, csrf: '', accounts: [], filter: 'all', q: '' };

/* ── עזרים ─────────────────────────────────────────────────────── */

function el(tag, props = {}, kids = []) {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(props)) {
        if (k === 'class') n.className = v;
        else if (k === 'text') n.textContent = v;
        else if (k === 'style') n.style.cssText = v;
        else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
        else if (k.startsWith('aria') || k.startsWith('data') || k === 'role' || k === 'for') n.setAttribute(k.replace(/[A-Z]/g, m => '-' + m.toLowerCase()), v);
        else n[k] = v;
    }
    for (const c of [].concat(kids)) if (c != null && c !== false) n.append(c);
    return n;
}

async function call(action, body = null) {
    const opts = body === null && action === 'me' ? {} : {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Migdalor': '1', 'X-CSRF': state.csrf },
        body: JSON.stringify(body || {}),
    };
    let res, data;
    try {
        res = await fetch(`${API}?action=${action}`, { credentials: 'same-origin', ...opts });
        data = await res.json();
    } catch (e) {
        throw new Error(res ? `תשובה לא תקינה מהשרת (HTTP ${res.status})` : 'אין חיבור לשרת');
    }
    if (data.code === 'unauthorized') { location.reload(); throw new Error('נדרשת כניסה'); }
    if (!data.ok) throw new Error(data.error || 'הבקשה נכשלה');
    return data;
}

function toast(msg, err = false) {
    const t = $('.toast');
    t.textContent = msg; t.classList.toggle('err', err); t.hidden = false;
    clearTimeout(toast.t); toast.t = setTimeout(() => { t.hidden = true; }, 2800);
}

const hue = s => [...String(s)].reduce((h, c) => (h * 31 + c.charCodeAt(0)) % 360, 7);
const initials = s => String(s).trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('') || '?';

function fmtDate(iso) {
    if (!iso) return '';
    const d = new Date(iso.length === 10 ? iso + 'T12:00:00Z' : iso);
    return d.toLocaleDateString('he-IL', { day: 'numeric', month: 'numeric', year: '2-digit' });
}
function ago(iso) {
    if (!iso) return 'אף פעם';
    const min = Math.round((Date.now() - new Date(iso)) / 60000);
    if (min < 2) return 'עכשיו';
    if (min < 60) return `לפני ${min} דק'`;
    if (min < 60 * 24) return `לפני ${Math.round(min / 60)} שע'`;
    return `לפני ${Math.round(min / 1440)} ימים`;
}
const quota = (n, max) => max > 0 ? `${n}/${max}` : `${n}`;

function chipStatus(s) {
    const [t, c] = STATUS[s] || [s, ''];
    return el('span', { class: `chip ${c}`, text: t });
}
function chipExpiry(a) {
    if (a.expiry === 'released') return el('span', { class: 'chip bad', text: 'משוחרר' });
    if (a.expiry === 'grace') return el('span', { class: 'chip bad', text: 'בחסד' });
    if (a.expiry === 'soon') return el('span', { class: 'chip warn', text: 'תוקף קרוב' });
    return null;
}

// --vvh: הגובה הנראה בלי המקלדת — הגיליון מתקצר והכול נגלל
(() => {
    const vv = window.visualViewport; if (!vv) return;
    const set = () => document.documentElement.style.setProperty('--vvh', Math.round(vv.height) + 'px');
    vv.addEventListener('resize', set); set();
})();
document.addEventListener('click', e => { const b = e.target.closest('[data-close]'); if (b) b.closest('dialog').close(); });

/* ── כניסה והתקנה ──────────────────────────────────────────────── */

async function boot() {
    let me;
    try { me = await call('me'); }
    catch (e) { document.body.append(el('p', { class: 'error', text: e.message, style: 'margin:16px' })); return; }
    state.csrf = me.csrf;
    state.platform = me.platform;
    state.can_create = !!me.can_create;
    if (me.link) return showAuth(false, true);
    if (!me.me) return showAuth(me.setup);
    state.me = me.me;
    // מחוברת לפלטפורמה: אין סיסמה ויציאה משלנו — רק חיבור חשבון ישן, למי שנזכר אחר כך.
    $('#m-pass').hidden = $('#m-out').hidden = me.platform;
    $('#m-link').hidden = !me.platform;
    $('#who').textContent = `מנהל מערכת · ${me.me.name || me.me.username}`;
    $('#auth').hidden = true; $('#app').hidden = false;
    route();
}

/** ‏link — המסך החד-פעמי: חיבור החשבון הישן לחשבון בפלטפורמה, או חשבון חדש. */
function showAuth(setup, link = false) {
    $('#auth').hidden = false; $('#app').hidden = true;
    $('#auth-sub').textContent = link ? 'יש לך כבר חשבון מנהל מערכת?'
        : setup ? 'התקנה ראשונה — יצירת מנהל המערכת' : 'כניסת מנהל מערכת';
    $('#f-name').hidden = !setup;
    $('#auth-link').hidden = !link;
    // מהתפריט (כבר מחובר) — "חזרה" במקום חשבון חדש.
    $('#auth-new').textContent = state.me ? 'חזרה' : 'אין לי חשבון — פתיחת חשבון חדש';
    // חשבון חדש רק בהקמה הראשונה; אחרת — הזמנה ממפתח קיים (השרת אוכף, כאן רק לא מציעים).
    $('#auth-new').hidden = !state.me && !state.can_create;
    if (link && !state.me && !state.can_create) {
        $('#auth-sub').textContent = 'אין לך גישה לקונסולה. אם היה לך חשבון ישן — חבר אותו כאן; אחרת בקש ממפתח קיים להזמין את המייל שלך.';
    }
    $('#auth-go').textContent = link ? 'חיבור החשבון הישן' : setup ? 'יצירה וכניסה' : 'כניסה';
    const form = $('#auth-form');
    form.password.autocomplete = setup ? 'new-password' : 'current-password';
    form.onsubmit = async e => {
        e.preventDefault();
        const err = $('.error', form); err.hidden = true;
        const btn = $('#auth-go'); btn.disabled = true;
        try {
            await call(link ? 'link' : setup ? 'setup' : 'login', {
                username: form.username.value.trim(), password: form.password.value, name: form.name.value,
            });
            location.reload();
        } catch (x) { err.textContent = x.message; err.hidden = false; btn.disabled = false; }
    };
    form.username.focus();
}

/* ── ניווט ─────────────────────────────────────────────────────── */

function route() {
    const tab = (location.hash.match(/^#\/(\w+)/) || [])[1] === 'system' ? 'system' : 'accounts';
    document.querySelectorAll('.tabs a').forEach(a => a.dataset.tab === tab
        ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current'));
    $('#v-accounts').hidden = tab !== 'accounts';
    $('#v-system').hidden = tab !== 'system';
    tab === 'system' ? loadSystem() : loadAccounts();
    loadDaily();
}
window.addEventListener('hashchange', () => { if (state.me) route(); });

/* ── חשבונות ──────────────────────────────────────────────────── */

async function loadAccounts() {
    try { state.accounts = (await call('accounts', {})).accounts; }
    catch (e) { toast(e.message, true); return; }
    renderAccounts();
}

function renderAccounts() {
    const A = state.accounts;
    const count = f => A.filter(f).length;
    $('#acc-sum').replaceChildren(...[
        ['פעילים', count(a => a.status === 'active')],
        ['ממתינים', count(a => a.status === 'pending')],
        ['תוקף קרוב/עבר', count(a => a.expiry === 'soon' || a.expiry === 'grace' || a.expiry === 'released')],
        ['מכשירים', A.reduce((s, a) => s + a.devices, 0)],
    ].map(([t, n]) => el('div', {}, [el('dt', { text: t }), el('dd', { text: String(n) })])));

    const q = state.q.trim().toLowerCase();
    const rows = A.filter(a => {
        if (state.filter === 'soon' && !(a.expiry === 'soon' || a.expiry === 'grace' || a.expiry === 'released')) return false;
        if (['pending', 'active', 'suspended'].includes(state.filter) && a.status !== state.filter) return false;
        return !q || a.name.toLowerCase().includes(q);
    });

    const list = $('#acc-list');
    if (!rows.length) {
        list.replaceChildren(el('li', { class: 'empty', text: A.length
            ? 'אין חשבונות שמתאימים לסינון.' : 'עוד אין חשבונות. "+ חשבון" כדי לפתוח את הראשון.' }));
        return;
    }
    list.replaceChildren(...rows.map(a => el('li', {
        class: 'card', tabIndex: 0, role: 'button', ariaLabel: a.name,
        onclick: () => openAccount(a.id),
        onkeydown: e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openAccount(a.id); } },
    }, [
        el('span', { class: 'avatar', style: `--h:${hue(a.name)}`, ariaHidden: 'true', text: initials(a.name) }),
        el('div', { class: 'body' }, [
            el('div', { class: 'l1' }, [el('span', { text: a.name }),
                el('span', { class: 't', text: a.expires_at ? `עד ${fmtDate(a.expires_at)}` : 'ללא תוקף' })]),
            el('div', { class: 'l2', text: `👤 ${a.parents} · 🧒 ${quota(a.children, a.max_children)} · `
                + `📱 ${quota(a.devices, a.max_devices)} · ${LEVELS[a.level_max]?.[0] || ''}` }),
        ]),
        chipExpiry(a) || chipStatus(a.status),
    ])));
}

$('#acc-q').addEventListener('input', e => { state.q = e.target.value; renderAccounts(); });
$('#acc-filter').addEventListener('change', e => { state.filter = e.target.value; renderAccounts(); });
$('#acc-new').addEventListener('click', () => openNew());

/* ── גיליון חשבון ─────────────────────────────────────────────── */

let current = null;   // החשבון הפתוח
let tab = 'sum';

async function openAccount(id) {
    try { current = (await call('account', { id })).account; }
    catch (e) { toast(e.message, true); return; }
    tab = 'sum';
    renderSheet();
    const dlg = $('#acc-dlg');
    if (!dlg.open) dlg.showModal();
}

function segTabs() {
    const T = [['sum', '📋 סיכום'], ['ent', '🎛️ זכאויות'], ['par', `👤 הורים <${current.parent_list.length}>`],
               ['kid', `🧒 ילדים <${current.child_list.length}>`]];
    return el('div', { class: 'seg-tabs', role: 'tablist' }, T.map(([k, label]) => {
        const m = label.match(/^(.*) <(\d+)>$/);
        return el('button', {
            type: 'button', role: 'tab', ariaSelected: String(tab === k),
            onclick: () => { tab = k; renderSheet(); },
        }, m ? [m[1] + ' ', el('small', { text: m[2] })] : [label]);
    }));
}

function renderSheet() {
    const a = current;
    $('#acc-title').textContent = a.name;
    $('#acc-save').hidden = tab !== 'ent';
    const body = $('#acc-body');
    body.replaceChildren(segTabs(), ...({ sum: sumTab, ent: entTab, par: parTab, kid: kidTab }[tab])(a).filter(Boolean));
}

function sumTab(a) {
    const act = async (action, extra, ok) => {
        try { current = (await call(action, { id: a.id, ...extra })).account; toast(ok); renderSheet(); loadAccounts(); }
        catch (e) { toast(e.message, true); }
    };
    const statusTiles = a.status === 'active'
        ? [el('button', { type: 'button', class: 'tile', onclick: () => {
              if (confirm(`להשעות את "${a.name}"? כל המכשירים של הילדים יתנתקו מיד.`)) act('account_status', { status: 'suspended' }, 'החשבון הושעה');
          } }, [el('span', { class: 'tile-ic', text: '⏸️' }), 'השעיה'])]
        : [el('button', { type: 'button', class: 'tile', onclick: () => act('account_status', { status: 'active' },
              a.status === 'pending' ? 'החשבון אושר' : 'החשבון הופעל') },
              [el('span', { class: 'tile-ic', text: '✅' }), a.status === 'pending' ? 'אישור החשבון' : 'הפעלה מחדש'])];

    const dateIn = el('input', { type: 'date', value: a.expires_at || '', dir: 'ltr', ariaLabel: 'תוקף עד' });
    dateIn.addEventListener('change', () => act('account_update', { account: { expires_at: dateIn.value } }, 'התוקף עודכן'));

    return [
        el('div', { class: 'summary' }, [
            el('div', { class: 'line' }, [chipStatus(a.status), chipExpiry(a),
                el('span', { class: 'muted', text: LEVELS[a.level_max]?.[1] || '' })]),
            el('dl', { class: 'cells' }, [
                el('div', {}, [el('dt', { text: 'תוקף' }), el('dd', { text: a.expires_at ? fmtDate(a.expires_at) : 'ללא' })]),
                el('div', {}, [el('dt', { text: 'ילדים' }), el('dd', {}, [String(a.children),
                    el('small', { text: a.max_children ? ` מתוך ${a.max_children}` : ' · בלי הגבלה' })])]),
                el('div', {}, [el('dt', { text: 'מכשירים' }), el('dd', {}, [String(a.devices),
                    el('small', { text: a.max_devices ? ` מתוך ${a.max_devices}` : ' · בלי הגבלה' })])]),
                el('div', {}, [el('dt', { text: 'נראה לאחרונה' }), el('dd', { text: ago(a.last_seen_at) })]),
            ]),
        ]),
        el('section', { class: 'group' }, [
            el('h3', { text: 'מצב החשבון' }),
            el('div', { class: 'tiles' }, statusTiles),
        ]),
        el('section', { class: 'group' }, [
            el('h3', {}, ['תוקף', el('small', { text: 'הארכה מתחילה מהתוקף הנוכחי אם הוא עוד בעתיד' })]),
            el('div', { class: 'tiles' }, [
                el('button', { type: 'button', class: 'tile', onclick: () => act('account_extend', { months: 1 }, 'הוארך בחודש') },
                    [el('span', { class: 'tile-ic', text: '➕' }), 'חודש']),
                el('button', { type: 'button', class: 'tile', onclick: () => act('account_extend', { months: 12 }, 'הוארך בשנה') },
                    [el('span', { class: 'tile-ic', text: '📅' }), 'שנה']),
            ]),
            el('label', { class: 'f' }, [el('span', { text: 'או תאריך מדויק (ריק = ללא תוקף)' }), dateIn]),
        ]),
        a.note ? el('section', { class: 'group' }, [el('h3', { text: 'הערה' }), el('p', { text: a.note })]) : null,
    ];
}

function entTab(a) {
    const levels = el('fieldset', { class: 'seg grid', style: '--cols:3', ariaLabel: 'רמת אכיפה' },
        Object.entries(LEVELS).map(([k, [ic, t]]) => el('label', {}, [
            el('input', { type: 'radio', name: 'level_max', value: k, checked: a.level_max === k }),
            el('span', { text: `${ic} ${t}` })])));
    const levelHint = el('p', { class: 'hint', text: LEVELS[a.level_max]?.[2] || '' });
    levels.addEventListener('change', e => { levelHint.textContent = LEVELS[e.target.value][2]; });

    return [
        el('label', { class: 'f' }, [el('span', { text: 'שם החשבון' }), el('input', { name: 'name', value: a.name, maxLength: 80 })]),
        el('section', { class: 'group' }, [
            el('h3', {}, ['רמת אכיפה מרבית', el('small', { text: 'ההורה יכול לאכוף עד הרמה הזו' })]),
            levels, levelHint,
            el('p', { class: 'hint', text: '"אפליקציות" ו"כל המכשיר" ייאכפו במכשיר כשייבנו (שלב 11 ואילך).' }),
        ]),
        el('section', { class: 'group' }, [
            el('h3', { text: 'מודולים' }),
            el('div', { class: 'mods' }, Object.entries(MODULES).map(([k, [t, sub]]) => el('label', { class: 'switch' }, [
                el('input', { type: 'checkbox', name: 'modules', value: k, checked: a.modules.includes(k) }),
                el('span', {}, [t, el('small', { text: sub })]),
            ]))),
        ]),
        el('section', { class: 'group' }, [
            el('h3', {}, ['מכסות', el('small', { text: '0 = בלי הגבלה' })]),
            el('div', { class: 'fields two' }, [
                el('label', { class: 'f' }, [el('span', { text: 'ילדים' }),
                    el('input', { name: 'max_children', type: 'number', min: 0, max: 999, inputMode: 'numeric', dir: 'ltr', value: a.max_children })]),
                el('label', { class: 'f' }, [el('span', { text: 'מכשירים' }),
                    el('input', { name: 'max_devices', type: 'number', min: 0, max: 999, inputMode: 'numeric', dir: 'ltr', value: a.max_devices })]),
            ]),
        ]),
        el('label', { class: 'f' }, [el('span', { text: 'הערה (רק אתה רואה)' }),
            el('textarea', { name: 'note', rows: 2, maxLength: 500, value: a.note })]),
    ];
}

$('#acc-form').addEventListener('submit', async e => {
    e.preventDefault();
    if (tab !== 'ent' || !current) return;
    const f = e.target;
    const account = {
        name: f.name.value.trim(),
        level_max: f.querySelector('[name=level_max]:checked')?.value,
        modules: [...f.querySelectorAll('[name=modules]:checked')].map(i => i.value),
        max_children: Number(f.max_children.value || 0),
        max_devices: Number(f.max_devices.value || 0),
        note: f.note.value,
    };
    try {
        current = (await call('account_update', { id: current.id, account })).account;
        toast('נשמר'); renderSheet(); loadAccounts();
    } catch (x) { toast(x.message, true); }
});

function parTab(a) {
    const rows = a.parent_list.map(p => el('li', { class: 'card static' }, [
        el('span', { class: 'avatar', style: `--h:${hue(p.login)}`, ariaHidden: 'true', text: initials(p.name || p.login) }),
        el('div', { class: 'body' }, [
            el('div', { class: 'l1' }, [el('span', { text: p.name || p.login }),
                // כל ההורים נכנסים דרך הפלטפורמה — מי שעוד לא מקושר אליה מסומן.
                el('span', { class: 't', text: p.platform ? '🔗 בפלטפורמה' : '⚠️ לא בפלטפורמה' })]),
            el('div', { class: 'l2', text: p.login, dir: 'ltr', style: 'text-align:end' }),
        ]),
        el('span', { class: 'row-act' }, [
            el('button', { type: 'button', class: 'icon-btn', ariaLabel: `הזמנה לפלטפורמה ל-${p.login}`, text: '📧',
                onclick: async () => {
                    try { toast((await call('parent_invite', { id: p.id })).message); openAccount(a.id); }
                    catch (x) { toast(x.message, true); }
                } }),
            el('button', { type: 'button', class: 'icon-btn', ariaLabel: `איפוס סיסמה ל-${p.login}`, text: '🔑',
                onclick: async () => {
                    if (!confirm(`לאפס את הסיסמה של ${p.login}? הוא יתנתק מכל המכשירים.`)) return;
                    try { showPw((await call('parent_reset', { id: p.id })).temp_password, p.login); openAccount(a.id); }
                    catch (x) { toast(x.message, true); }
                } }),
            el('button', { type: 'button', class: 'icon-btn', ariaLabel: `הסרת ${p.login}`, text: '🗑️',
                onclick: async () => {
                    if (!confirm(`להסיר את ${p.login} מהחשבון?`)) return;
                    try { current = (await call('parent_remove', { id: p.id })).account; renderSheet(); loadAccounts(); }
                    catch (x) { toast(x.message, true); }
                } }),
        ]),
    ]));

    const login = el('input', { dir: 'ltr', placeholder: 'dana@gmail.com', autocapitalize: 'off', ariaLabel: 'שם כניסה' });
    const name = el('input', { placeholder: 'שם', maxLength: 80, ariaLabel: 'שם' });
    return [
        el('ul', { class: 'list' }, rows),
        el('section', { class: 'group' }, [
            el('h3', {}, ['הורה נוסף', el('small', { text: 'מקבל סיסמה זמנית' })]),
            el('div', { class: 'fields two' }, [
                el('label', { class: 'f' }, [el('span', { text: 'דוא"ל / שם כניסה' }), login]),
                el('label', { class: 'f' }, [el('span', { text: 'שם' }), name]),
            ]),
            el('button', { type: 'button', class: 'btn primary', onclick: async () => {
                try {
                    const r = await call('parent_add', { account_id: a.id, login: login.value, name: name.value });
                    current = r.account; renderSheet(); loadAccounts(); showPw(r.temp_password, login.value.trim().toLowerCase(), r.invite);
                } catch (x) { toast(x.message, true); }
            } }, ['+ הורה']),
        ]),
    ];
}

function kidTab(a) {
    if (!a.child_list.length) return [el('p', { class: 'empty', text: 'עוד אין ילדים בחשבון. ההורה מוסיף אותם מהאפליקציה שלו.' })];
    return [
        el('p', { class: 'hint', text: 'שמות ומכשירים בלבד. ההרשאות וההיסטוריה — אצל ההורה.' }),
        el('ul', { class: 'list' }, a.child_list.map(k => el('li', { class: 'card static' }, [
            el('span', { class: 'avatar', style: `--h:${hue(k.name)}`, ariaHidden: 'true', text: initials(k.name) }),
            el('div', { class: 'body' }, [
                el('div', { class: 'l1' }, [el('span', { text: k.name }), el('span', { class: 't', text: ago(k.last_seen_at) })]),
                el('div', { class: 'l2', text: `${k.devices} מכשירים` }),
            ]),
            k.status !== 'active' ? chipStatus(k.status) : null,
        ]))),
    ];
}

/* ── חשבון חדש ─────────────────────────────────────────────────── */

function openNew() {
    current = null;
    const dlg = $('#acc-dlg');
    $('#acc-title').textContent = 'חשבון חדש';
    $('#acc-save').hidden = true;
    const f = {
        name: el('input', { required: true, maxLength: 80, placeholder: 'משפחת כהן' }),
        login: el('input', { required: true, dir: 'ltr', autocapitalize: 'off', placeholder: 'dana@gmail.com' }),
        pname: el('input', { maxLength: 80, placeholder: 'דנה' }),
        kids: el('input', { type: 'number', min: 0, max: 999, value: 3, inputMode: 'numeric', dir: 'ltr' }),
        devs: el('input', { type: 'number', min: 0, max: 999, value: 3, inputMode: 'numeric', dir: 'ltr' }),
    };
    const months = el('fieldset', { class: 'seg grid', style: '--cols:4', ariaLabel: 'תוקף' },
        [['0', 'ללא'], ['1', 'חודש'], ['3', '3 חודשים'], ['12', 'שנה']].map(([v, t]) => el('label', {}, [
            el('input', { type: 'radio', name: 'new-months', value: v, checked: v === '1' }), el('span', { text: t })])));
    const err = el('p', { class: 'error', role: 'alert', hidden: true });
    const go = el('button', { type: 'button', class: 'btn primary', text: 'פתיחת החשבון' });
    go.addEventListener('click', async () => {
        err.hidden = true; go.disabled = true;
        try {
            const r = await call('account_create', {
                account: { name: f.name.value, max_children: Number(f.kids.value || 0), max_devices: Number(f.devs.value || 0),
                           level_max: 'browser', modules: ['yt_filtered'] },
                parent_login: f.login.value, parent_name: f.pname.value,
            });
            const m = Number(months.querySelector('input:checked').value);
            if (m) await call('account_extend', { id: r.id, months: m });
            dlg.close(); loadAccounts();
            showPw(r.temp_password, f.login.value.trim().toLowerCase(), r.invite);
        } catch (x) { err.textContent = x.message; err.hidden = false; }
        go.disabled = false;
    });
    $('#acc-body').replaceChildren(
        el('p', { class: 'hint', text: 'חשבון שאתה פותח פעיל מיד. ההורה מקבל במייל הזמנה לכלים הדיגיטליים, בוחר סיסמה ונכנס — לכן שם הכניסה הוא המייל שלו.' }),
        el('label', { class: 'f' }, [el('span', { text: 'שם החשבון *' }), f.name]),
        el('section', { class: 'group' }, [el('h3', { text: 'ההורה הראשון' }), el('div', { class: 'fields two' }, [
            el('label', { class: 'f' }, [el('span', { text: 'דוא"ל / שם כניסה *' }), f.login]),
            el('label', { class: 'f' }, [el('span', { text: 'שם' }), f.pname]),
        ])]),
        el('section', { class: 'group' }, [el('h3', {}, ['מכסות', el('small', { text: '0 = בלי הגבלה' })]),
            el('div', { class: 'fields two' }, [
                el('label', { class: 'f' }, [el('span', { text: 'ילדים' }), f.kids]),
                el('label', { class: 'f' }, [el('span', { text: 'מכשירים' }), f.devs]),
            ])]),
        el('section', { class: 'group' }, [el('h3', { text: 'תוקף' }), months]),
        err, go,
    );
    if (!dlg.open) dlg.showModal();
    f.name.focus();
}

/* ── סיסמה זמנית ───────────────────────────────────────────────── */

/** ‏invite — מה קרה בהזמנה לפלטפורמה. הסיסמה הזמנית — רק לכניסה כשמגדלור מנותק מהפלטפורמה. */
function showPw(pw, who, invite = '') {
    $('#pw-for').textContent = (invite ? `${who}: ${invite}.\n\n` : '') + `הסיסמה הזמנית של ${who} (רק כשמגדלור מנותק מהפלטפורמה):`;
    $('#pw-code').textContent = pw;
    $('#pw-dlg').showModal();
}
$('#pw-copy').addEventListener('click', async () => {
    try { await navigator.clipboard.writeText($('#pw-code').textContent); toast('הועתק'); }
    catch { toast('לא הצלחתי להעתיק — סמנו את הסיסמה והעתיקו ידנית', true); }
});

/* ── מערכת ─────────────────────────────────────────────────────── */

async function loadSystem() {
    let s;
    try { s = (await call('system', {})).system; } catch (e) { toast(e.message, true); return; }
    $('#sys-sum').replaceChildren(...[
        ['חשבונות', s.accounts], ['ילדים', s.children], ['מכשירים', s.devices], ['פעילים היום', s.online],
    ].map(([t, n]) => el('div', {}, [el('dt', { text: t }), el('dd', { text: String(n) })])));
    $('#sys-silent').replaceChildren(...(s.silent.length ? s.silent.map(d => el('li', { class: 'card static' }, [
        el('span', { class: 'avatar', style: `--h:${hue(d.account || '')}`, ariaHidden: 'true', text: '📱' }),
        el('div', { class: 'body' }, [
            el('div', { class: 'l1' }, [el('span', { text: d.display_name || d.username }), el('span', { class: 't', text: ago(d.last_seen_at) })]),
            el('div', { class: 'l2', text: `${d.account || '—'} · ${d.device_name || 'מכשיר'}` }),
        ]),
    ])) : [el('li', { class: 'empty', text: 'כל המכשירים התחברו ביממה האחרונה.' })]));
    renderSearch(s.search);
    renderProvision(s.provision);
    renderSignKey(s.sign_pubkey);
    renderInviteAll();
    renderDevInvite();
    loadLeftovers();
}

/* ── ניקוי יומי (פרוסה ד', FT-D22): מספרים ושמות צעדים בלבד. אין כפתור שמריץ ── */

const DAILY_CHIP = { gray: '', green: 'ok', orange: 'warn', red: 'bad' };
const DAILY_STATE = { done: 'הושלם', partial: 'נשאר מה למחוק', not_run: 'לא רץ', failed: 'נכשל' };

/** הכרטיס, והנקודה האדומה על הלשונית "מערכת" — נטען בכל מעבר לשונית, כדי שרואים בלי לפתוח. */
async function loadDaily() {
    let d;
    try { d = (await call('daily_status', {})).daily; } catch { return; }
    const tab = document.querySelector('.tabs a[data-tab="system"]');
    tab?.querySelector('.daily-dot')?.remove();
    if (tab && d.state === 'red') tab.append(el('span', { class: 'daily-dot', ariaHidden: 'true',
        style: 'display:inline-block;inline-size:8px;block-size:8px;border-radius:50%;background:var(--danger);margin-inline-start:6px' }));
    const box = $('#sys-daily');
    if (!box) return;
    const kids = [
        el('p', {}, [el('span', { class: `chip ${DAILY_CHIP[d.state] || ''}`, text: d.text })]),
        el('p', { class: 'hint', text: `רץ פעם ביום ב-${d.run_at} שעון ישראל (02:30 בשבועות שסביב החלפות השעון).` }),
    ];
    const steps = (d.last && d.last.steps) || [];
    const shown = d.state === 'orange' ? steps.filter(s => s.state !== 'done') : steps;
    if (shown.length && d.state !== 'gray') {
        kids.push(el('ul', { class: 'list' }, shown.map(s => el('li', { class: 'card static' }, [el('div', { class: 'body' }, [
            el('div', { class: 'l1' }, [el('span', { text: s.label }), el('span', { class: 't', text: `נמחקו ${s.deleted}` })]),
            el('div', { class: 'l2', text: DAILY_STATE[s.state] || s.state }),
        ])]))));
    }
    const btn = el('button', { type: 'button', class: 'btn', text: '🔍 מה יימחק בריצה הבאה' });
    const preview = el('div');
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        try {
            const r = await call('daily_preview', {});
            preview.replaceChildren(el('dl', { class: 'cells' }, r.steps.map(s =>
                el('div', {}, [el('dt', { text: s.label }), el('dd', { text: String(s.count) })]))));
        } catch (x) { toast(x.message, true); }
        btn.disabled = false;
    });
    kids.push(btn, preview);
    box.replaceChildren(...kids);
}

/** שאריות ההרשמה הפתוחה (FT-A01): רשימה לבעלים, קריאה בלבד. המחיקה — שלב 2, רק לפי אישורו. */
async function loadLeftovers() {
    const box = $('#sys-leftovers');
    if (!box) return;
    let r;
    try { r = await call('register_leftovers', {}); } catch (e) { box.replaceChildren(el('p', { class: 'hint', text: e.message })); return; }
    const line = x => `${x.id}\t${x.username}\t${x.name || '—'}\t${x.email || '—'}\t${(x.created_at || '').slice(0, 10)}`;
    const row = x => el('li', { class: 'card static' }, [el('div', { class: 'body' }, [
        el('div', { class: 'l1' }, [el('span', { text: `#${x.id} · ${x.name || x.username}` }), el('span', { class: 't', text: fmtDate(x.created_at) })]),
        el('div', { class: 'l2', text: `${x.username} · ${x.email || 'בלי דוא"ל'} · ${x.account || '—'} · ${x.devices} מכשירים · ${x.status}` }),
    ])]);
    const kids = [el('p', { class: 'hint', text: 'ילדים במצב "ממתין" בלי מכשיר — נוצרו בהרשמה הפתוחה, שנסגרה. כאן רק רואים; מוחקים רק אחרי אישור, בעדכון נפרד.' }),
        el('p', { text: `מועמדים: ${r.candidates.length}` })];
    if (!r.candidates.length && !r.info.length) {
        kids.push(el('p', { class: 'empty', text: 'אין שורות כאלה' }));
    } else {
        kids.push(el('ul', { class: 'list' }, r.candidates.length ? r.candidates.map(row) : [el('li', { class: 'empty', text: 'אין שורות כאלה' })]));
        if (r.candidates.length) {
            const copy = el('button', { type: 'button', class: 'btn', text: '📋 העתקת הרשימה' });
            copy.addEventListener('click', async () => {
                try { await navigator.clipboard.writeText(r.candidates.map(line).join('\n')); toast('הועתק'); } catch { toast('ההעתקה נכשלה', true); }
            });
            kids.push(copy);
        }
        if (r.info.length) kids.push(el('h3', { class: 'sec-title', text: 'לידיעה בלבד' }),
            el('p', { class: 'hint', text: 'ממתין עם מכשיר, או נרשם בהרשמה הפתוחה והופעל מאז (לפי היומן, שעלול להיות חלקי). לא יימחקו בשלב הזה.' }),
            el('ul', { class: 'list' }, r.info.map(row)));
    }
    box.replaceChildren(...kids);
}

/** הזמנת מפתח נוסף: המייל נשמר, והחשבון מתקשר בכניסה הראשונה דרך הפלטפורמה (מייל מאומת בלבד). */
function renderDevInvite() {
    const box = $('#sys-invite');
    if (!box) return;
    const email = el('input', { type: 'email', dir: 'ltr', placeholder: 'email@example.com', autocomplete: 'off' });
    const btn = el('button', { type: 'button', class: 'btn', text: '➕ הזמנת מפתח נוסף' });
    btn.addEventListener('click', async () => {
        try { await call('dev_invite', { email: email.value }); toast('הוזמן — יתחבר בכניסה הראשונה דרך הכלים הדיגיטליים'); email.value = ''; }
        catch (x) { toast(x.message, true); }
    });
    box.append(el('label', { class: 'f', style: 'margin-top:12px' }, [el('span', { text: 'מפתח נוסף — לפי מייל מאומת בפלטפורמה' }), email]), btn);
}

/** כל ההורים נכנסים דרך הפלטפורמה: הזמנה לכל מי שעוד לא מקושר. */
function renderInviteAll() {
    const box = $('#sys-invite');
    if (!box) return;
    const btn = el('button', { type: 'button', class: 'btn primary', text: '📧 הזמנת כל ההורים שעוד לא בפלטפורמה' });
    const out = el('p', { class: 'hint' });
    btn.addEventListener('click', async () => {
        if (!confirm('לשלוח הזמנה במייל לכל הורה שעוד לא מחובר לכלים הדיגיטליים?')) return;
        btn.disabled = true; out.textContent = 'שולח…';
        try {
            const r = await call('invite_all', {});
            out.textContent = `נשלחו ${r.invited} הזמנות · ${r.granted} כבר היו בפלטפורמה ונוספה להם הרשאה`
                + (r.skipped.length ? ` · בלי מייל (לחבר במסך החד-פעמי): ${r.skipped.join(', ')}` : '')
                + (r.failed.length ? ` · נכשלו: ${r.failed.join(' | ')}` : '');
        } catch (x) { out.textContent = x.message; }
        btn.disabled = false;
    });
    box.replaceChildren(el('p', { class: 'hint', text: 'כל ההורים נכנסים לאפליקציית ההורים בחשבון של הכלים הדיגיטליים. הורה שעוד לא מחובר — מקבל במייל הזמנה לבחור סיסמה, עם הרשאה למגדלור בלבד.' }), btn, out);
}

/** המפתח הציבורי של השרת לחתימת הודעות (שחרור, server_url). נצרב באפליקציה. */
function renderSignKey(pub) {
    const box = $('#sys-signkey');
    if (!box) return;
    if (!pub) { box.replaceChildren(el('p', { class: 'hint', text: 'מפתח החתימה ייווצר בבקשה הראשונה.' })); return; }
    const code = el('code', { text: pub, style: 'word-break:break-all;font-size:.85em' });
    const copy = el('button', { type: 'button', class: 'btn', text: 'העתקה' });
    copy.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(pub); toast('הועתק'); } catch { toast('ההעתקה נכשלה', true); }
    });
    box.replaceChildren(
        el('p', { class: 'hint', text: 'המפתח הציבורי (Ed25519) לאימות הודעות חתומות. המכשיר מצמיד אותו בצימוד, ואפשר לצרוב אותו בבנייה:' }),
        code, copy);
}

/** QR להקצאת "בעל מכשיר" בלי מחשב: סורקים אותו במסך הפתיחה של מכשיר מאופס. */
function renderProvision(cfg) {
    const box = $('#sys-provision');
    if (!cfg) { box.replaceChildren(el('p', { class: 'hint', text: 'QR להקצאה יהיה זמין אחרי הבנייה הבאה של האפליקציה.' })); return; }
    const steps = el('ol', { class: 'steps' }, [
        'או בלי מחשב: מאפסים את המכשיר להגדרות יצרן.',
        'במסך הפתיחה (ברוכים הבאים) מקישים 6 פעמים על אותו מקום עד שנפתח סורק QR.',
        'סורקים את הקוד הזה. המכשיר יוריד את מגדלור ויגדיר אותו כבעל מכשיר לבד.',
    ].map(t => el('li', { text: t })));
    const holder = el('div', { style: 'display:grid;justify-items:center;gap:8px;margin-top:8px' });
    const btn = el('button', { type: 'button', class: 'btn', text: '📱 הצגת QR להקצאה' });
    btn.addEventListener('click', () => {
        if (holder.firstChild) { holder.replaceChildren(); btn.textContent = '📱 הצגת QR להקצאה'; return; }
        try {
            const qr = qrcode(0, 'M'); qr.addData(JSON.stringify(cfg)); qr.make();
            const svg = new DOMParser().parseFromString(qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true }), 'image/svg+xml').documentElement;
            svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'קוד QR להקצאת בעל מכשיר');
            svg.style.cssText = 'inline-size:min(80vw,320px);block-size:auto;background:#fff;border-radius:10px;padding:6px';
            holder.replaceChildren(svg, el('p', { class: 'hint', text: 'מיועד למכשיר מאופס בלבד.' }));
            btn.textContent = 'הסתרה';
        } catch (e) { toast('יצירת ה-QR נכשלה', true); }
    });
    box.replaceChildren(el('p', { class: 'hint', style: 'margin-top:12px', text: '— או בלי מחשב, ב-QR —' }), steps, btn, holder);
}

/** חיפוש: מצב האינדקס, סריקה עכשיו, ומפתח Brave (לילדים במצב "הכול פתוח"). */
function renderSearch(x) {
    const key = el('input', { type: 'password', dir: 'ltr', placeholder: x.brave ? '•••• (שמור — הדביקו כדי להחליף)' : 'BSA…', autocomplete: 'off', ariaLabel: 'מפתח Brave Search' });
    $('#sys-search').replaceChildren(
        el('dl', { class: 'cells k4' }, [['מקורות', x.sources], ['דפים', x.pages], ['ממתינים לכותרת', x.pending],
            ['מנוע', x.fts ? 'FTS5' : 'LIKE']].map(([t, n]) => el('div', {}, [el('dt', { text: t }), el('dd', { text: String(n) })]))),
        el('p', { class: 'hint', text: x.last_run ? `סריקה אחרונה: ${ago(x.last_run)}. נסרק לבד אחרי שימוש — כל מקור פעם ביום.` : 'עוד לא נסרק.' }),
        x.errors.length ? el('ul', { class: 'list' }, x.errors.map(e => el('li', { class: 'card static' }, [
            el('div', { class: 'body' }, [el('div', { class: 'l1', text: e.ref }), el('div', { class: 'l2', text: e.error })])]))) : '',
        el('button', { type: 'button', class: 'btn', text: '🔄 סריקה עכשיו', onclick: async ev => {
            ev.target.disabled = true; ev.target.textContent = 'סורק… (עד 20 שניות)';
            try { const r = await call('search_tick', {}); toast(`נסרקו ${r.scanned} מקורות`); renderSearch(r.search); }
            catch (e) { toast(e.message, true); ev.target.disabled = false; }
        } }),
        el('label', { class: 'f', style: 'margin-top:12px' }, [el('span', { text: `מפתח Brave Search ${x.brave ? '✓ מוגדר' : '— לא מוגדר'}` }), key]),
        el('p', { class: 'hint' }, ['לחיפוש ברשת לילדים במצב "הכול פתוח". מפתח חינמי: ',
            el('bdi', { dir: 'ltr', text: 'api-dashboard.search.brave.com' }), '. בלי מפתח — הם מחפשים באתרים שאושרו.']),
        el('button', { type: 'button', class: 'btn primary', text: 'שמירת המפתח', onclick: async () => {
            try { const r = await call('brave_key', { key: key.value }); toast(key.value ? 'נשמר' : 'נמחק'); renderSearch(r.search); }
            catch (e) { toast(e.message, true); }
        } }),
    );
}

/* ── תפריט ─────────────────────────────────────────────────────── */

$('#menu-btn').addEventListener('click', () => { $('#pass-box').hidden = true; $('#menu-dlg').showModal(); });
$('#m-pass').addEventListener('click', () => { $('#pass-box').hidden = false; $('#p-cur').focus(); });
$('#m-admin').addEventListener('click', () => { location.href = '../admin/'; });

/* ── השתקפות האפליקציה: ה-APK האמיתי בטלפון וירטואלי (Appetize.io) ── */
async function openPhone() {
    $('#menu-dlg').close();
    const dlg = $('#phone-dlg'), frame = $('#phone-frame'), note = $('#phone-note');
    frame.replaceChildren();
    let key = '';
    try { key = String((await (await fetch('appetize.json', { cache: 'no-store' })).json()).publicKey || ''); } catch (e) { /* אין קובץ */ }
    if (!/^[A-Za-z0-9_]{6,64}$/.test(key)) {
        note.textContent = 'הטלפון הווירטואלי עוד לא מחובר. צריך מפתח API של Appetize.io בסודות של GitHub (APPETIZE_API_TOKEN); ' +
            'הבנייה הבאה של האפליקציה מעלה אותה לשם, ואת המפתח שמתקבל שומרים ב-dev/appetize.json.';
    } else {
        note.textContent = 'זו האפליקציה האמיתית — אותה גרסה שהילדים מקבלים, בטלפון וירטואלי. בכניסה הראשונה מצמידים אותה לילד לבדיקה, כמו בטלפון.';
        frame.append(el('iframe', {
            src: `https://appetize.io/embed/${key}?device=pixel7&scale=auto&autoplay=true&locale=he`,
            title: 'מגדלור בטלפון וירטואלי', allow: 'autoplay; clipboard-read; clipboard-write', loading: 'eager',
        }));
    }
    if (!dlg.open) dlg.showModal();
}
$('#phone-btn').addEventListener('click', openPhone);
$('#m-phone').addEventListener('click', openPhone);
// סגירה — ה-iframe מתרוקן, כדי שהטלפון הווירטואלי ייעצר (דקות השימוש נספרות רק כשהוא פתוח).
$('#phone-dlg').addEventListener('close', () => $('#phone-frame').replaceChildren());
$('#m-link').addEventListener('click', () => { $('#menu-dlg').close(); showAuth(false, true); });
$('#auth-new').addEventListener('click', async () => {
    if (state.me) return location.reload();
    try { await call('link_new', {}); location.reload(); } catch (x) { toast(x.message, true); }
});
$('#m-out').addEventListener('click', async () => { try { await call('logout', {}); } finally { location.reload(); } });
$('#p-go').addEventListener('click', async () => {
    try {
        await call('password', { current: $('#p-cur').value, next: $('#p-new').value });
        $('#p-cur').value = $('#p-new').value = ''; $('#menu-dlg').close(); toast('הסיסמה הוחלפה');
    } catch (x) { toast(x.message, true); }
});

boot();
