<?php
/* مركز كونكتد PPF — نسخة Vercel (Docker + FrankenPHP + Postgres)
   متغيرات البيئة: DATABASE_URL (أو POSTGRES_URL)، ADMIN_PASSWORD (أرقام فقط، 10 أو أكثر)، SENTRY_DSN (اختياري) */

ini_set('display_errors', '0');
function report($x) {
    $dsn = getenv('SENTRY_DSN');
    if (!$dsn || !function_exists('curl_init')) return;
    $u = parse_url(trim($dsn));
    if (empty($u['user']) || empty($u['host'])) return;
    $body = json_encode(new stdClass) . "\n" . '{"type":"event"}' . "\n" . json_encode(['event_id' => bin2hex(random_bytes(16)), 'platform' => 'php', 'level' => 'error', 'message' => get_class($x) . ': ' . $x->getMessage() . ' @ line ' . $x->getLine()]);
    for ($i = 0; $i < 2; $i++) {
        $c = curl_init("https://{$u['host']}/api/" . trim($u['path'], '/') . "/envelope/?sentry_version=7&sentry_key={$u['user']}");
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 2]);
        curl_exec($c);
        if (curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200) return;
    }
}
function opendb() {
    $u = parse_url((string)(getenv('DATABASE_URL') ?: getenv('POSTGRES_URL')));
    if (empty($u['host'])) throw new RuntimeException('DATABASE_URL missing');
    parse_str($u['query'] ?? '', $opt);
    $dsn = 'pgsql:host=' . $u['host'] . ';port=' . ($u['port'] ?? 5432) . ';dbname=' . ltrim($u['path'] ?? '', '/') . ';sslmode=' . ($opt['sslmode'] ?? 'require');
    return new PDO($dsn, rawurldecode($u['user'] ?? ''), rawurldecode($u['pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

if (($_GET['p'] ?? '') === 'logo') {
    header('Content-Type: image/webp');
    header('Cache-Control: public, max-age=604800');
    exit(base64_decode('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'));
}
if (($_GET['p'] ?? '') === 'health') {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    try { opendb()->query('SELECT 1 FROM users LIMIT 1'); exit('{"status":"ok"}'); }
    catch (Throwable $x) { http_response_code(503); exit('{"status":"down"}'); }
}

set_exception_handler(function ($x) { error_log($x); report($x); http_response_code(500); exit('صار خطأ، حاول بعد شوية'); });

// Vercel ينهي HTTPS قبل الحاوية ويمرر عنوان الزائر بالهيدرز
$_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$local = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true);
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'http' && !$local) { header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301); exit; }
$https = !$local;
if ($https) header('Strict-Transport-Security: max-age=31536000');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

date_default_timezone_set('Asia/Baghdad');
$db = opendb();
if (!$db->query("SELECT to_regclass('public.sessions')")->fetchColumn()) {
    $db->beginTransaction();
    $db->query('SELECT pg_advisory_xact_lock(7760506)');
    $db->exec('CREATE TABLE IF NOT EXISTS cars(id SERIAL PRIMARY KEY, name TEXT, phone TEXT, plate TEXT, car TEXT, color TEXT, vin TEXT, film TEXT, done TEXT, years INTEGER, price TEXT, notes TEXT, status TEXT, created TEXT, owner INTEGER)');
    $db->exec('CREATE TABLE IF NOT EXISTS users(id SERIAL PRIMARY KEY, username TEXT UNIQUE, hash TEXT, role TEXT, name TEXT)');
    $db->exec('CREATE TABLE IF NOT EXISTS log(id SERIAL PRIMARY KEY, t BIGINT, ip TEXT, who TEXT, event TEXT)');
    foreach (['cars(owner,id)', 'cars(phone)', 'cars(plate)', 'log(event,ip,t)', 'log(event,t)', 'log(t)'] as $i => $on) $db->exec("CREATE INDEX IF NOT EXISTS ix$i ON $on");
    $db->exec('CREATE TABLE IF NOT EXISTS sessions(id TEXT PRIMARY KEY, data TEXT, t BIGINT)');
    $db->commit();
}

// الجلسات بقاعدة البيانات، لأن Vercel ما يحتفظ بالملفات
class DbSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    public function __construct(private PDO $db) {}
    private function run($sql, $args) { $s = $this->db->prepare($sql); $s->execute($args); return $s; }
    public function open($path, $name): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string|false { return (string)$this->run('SELECT data FROM sessions WHERE id=? AND t>?', [$id, time() - 1800])->fetchColumn(); }
    public function write($id, $data): bool { $this->run('INSERT INTO sessions(id,data,t) VALUES(?,?,?) ON CONFLICT(id) DO UPDATE SET data=excluded.data, t=excluded.t', [$id, $data, time()]); return true; }
    public function destroy($id): bool { $this->run('DELETE FROM sessions WHERE id=?', [$id]); return true; }
    public function gc($max): int|false { return $this->run('DELETE FROM sessions WHERE t<?', [time() - 1800])->rowCount(); }
    public function validateId($id): bool { return (bool)$this->run('SELECT 1 FROM sessions WHERE id=? AND t>?', [$id, time() - 1800])->fetch(); }
    public function updateTimestamp($id, $data): bool { return $this->write($id, $data); }
}
session_set_save_handler(new DbSessions($db), true);
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => $https, 'use_strict_mode' => true]);
if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 1800) { $_SESSION = []; session_regenerate_id(true); }
$_SESSION['seen'] = time();
// تنظيف دوري بدل Cron
if (random_int(1, 100) === 1) {
    $db->exec('DELETE FROM log WHERE t < ' . (time() - 90 * 86400));
    $db->exec('DELETE FROM sessions WHERE t < ' . (time() - 1800));
}

function pageNo($k) { return max(1, min(100000, (int)($_GET[$k] ?? 1))); }
function pager($k, $total, $extra = []) {
    $n = pageNo($k); $last = max(1, (int)ceil($total / 20));
    echo '<p>';
    if ($n > 1) echo '<a style="color:inherit" href="?' . e(http_build_query($extra + [$k => $n - 1])) . '">السابق</a> ';
    echo "صفحة $n من $last ";
    if ($n < $last) echo '<a style="color:inherit" href="?' . e(http_build_query($extra + [$k => $n + 1])) . '">التالي</a>';
    echo '</p>';
}
function q($sql, $args = []) { global $db; $s = $db->prepare($sql); $s->execute($args); return $s; }
function note($event, $who = '') { q('INSERT INTO log(t,ip,who,event) VALUES(?,?,?,?)', [time(), $_SERVER['REMOTE_ADDR'], $who ?: ($_SESSION['user'] ?? ''), $event]); }
function tooMany($event, $max, $secs, $who = null) {
    $sql = 'SELECT COUNT(*) FROM log WHERE event=? AND ip=? AND t>?'; $a = [$event, $_SERVER['REMOTE_ADDR'], time() - $secs];
    if ($who !== null) { $sql .= ' AND who=?'; $a[] = $who; }
    return q($sql, $a)->fetchColumn() >= $max;
}
function limit() { http_response_code(429); exit('محاولات هواية، انتظر وحاول بعدين'); }

$adminPw = trim((string)getenv('ADMIN_PASSWORD'));
if ($adminPw !== '' && !$db->query("SELECT 1 FROM users WHERE username='admin'")->fetch()) {
    if (preg_match('/^[0-9]{10,72}$/D', $adminPw))
        q("INSERT INTO users(username,hash,role) VALUES('admin',?,'admin') ON CONFLICT(username) DO NOTHING", [password_hash($adminPw, PASSWORD_DEFAULT)]);
}

function digits($s) { return strtr($s, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function go($u, $m = '') { $_SESSION['msg'] = $m; header("Location: $u"); exit; }

$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
$uid = $_SESSION['uid'] ?? 0;
$admin = ($_SESSION['role'] ?? '') === 'admin';
$page = $_GET['p'] ?? 'home';
$self = 'index.php';
$fields = ['name'=>'اسم صاحب السيارة', 'phone'=>'رقم الهاتف', 'plate'=>'رقم السيارة', 'car'=>'نوع السيارة والموديل', 'color'=>'اللون', 'vin'=>'رقم الشاصي', 'film'=>'نوع التغليف', 'done'=>'تاريخ التركيب', 'years'=>'مدة الضمان (بالسنين)', 'price'=>'السعر', 'notes'=>'ملاحظات', 'status'=>'الحالة'];
$films = ['PPF كامل', 'PPF واجهة أمامية', 'PPF أجزاء', 'PPF مطفي'];
$adminOnly = ['years', 'price', 'notes', 'status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { note('csrf'); http_response_code(403); exit('انتهت الجلسة، ارجع وحدّث الصفحة'); }
    $act = $_POST['act'] ?? '';
    if ($act === 'login' || $act === 'register') {
        $u = digits(mb_strtolower(trim((string)($_POST['user'] ?? ''))));
        $name = mb_substr(trim((string)($_POST['fullname'] ?? '')), 0, 60);
        $pw = digits((string)($_POST['pass'] ?? ''));
        if ($act === 'register') {
            if (tooMany('register', 10, 3600)) limit();
            if ($name === '' || !preg_match('/^\+?[0-9]{7,15}$/D', $u) || !preg_match('/^[0-9]{8,72}$/D', $pw)) go("$self?p=login", 'اكتب اسمك ورقم هاتف صحيح، وكلمة السر 8 أرقام أو أكثر');
            if (q('SELECT 1 FROM users WHERE username=?', [$u])->fetch()) go("$self?p=login", 'هذا الرقم مسجل من قبل');
            q("INSERT INTO users(username,hash,role,name) VALUES(?,?,'customer',?)", [$u, password_hash($pw, PASSWORD_DEFAULT), $name]);
            note('register', $u);
            go("$self?p=login", 'انفتح حسابك، هسه سجل دخول');
        }
        if (tooMany('fail', 5, 900, $u) || tooMany('fail', 20, 900)) limit();
        $row = q('SELECT id,hash,role FROM users WHERE username=?', [$u])->fetch();
        if ($row && password_verify($pw, $row['hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $row['id']; $_SESSION['role'] = $row['role']; $_SESSION['user'] = $u;
            note('login');
            go($row['role'] === 'admin' ? "$self?p=admin" : $self);
        }
        note('fail', mb_substr($u, 0, 30));
        go("$self?p=login", 'رقم الهاتف أو كلمة السر غلط');
    }
    if ($act === 'logout') { session_destroy(); header("Location: $self"); exit; }
    if ($act === 'delete' && $admin) {
        $db->prepare('DELETE FROM cars WHERE id=?')->execute([(int)$_POST['id']]);
        note('delete #' . (int)$_POST['id']);
        go("$self?p=admin", 'انحذف السجل');
    }
    if ($act === 'save') {
        if (!$uid) go("$self?p=login", 'سجل دخول أولاً');
        if (!$admin && tooMany('save', 10, 3600, $_SESSION['user'])) limit();
        $id = $admin ? (int)($_POST['id'] ?? 0) : 0;
        $v = [];
        foreach ($fields as $k => $label) $v[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 300);
        if (!$admin) { foreach ($adminOnly as $k) $v[$k] = ''; $v['status'] = 'بانتظار التأكيد'; }
        $v['years'] = (int)$v['years'];
        if ($v['name'] === '' || $v['phone'] === '' || $v['plate'] === '')
            go($admin ? "$self?p=admin" : $self, 'الاسم والهاتف ورقم السيارة مطلوبة');
        $d = DateTime::createFromFormat('!Y-m-d', $v['done']);
        if (!preg_match('/^\+?[0-9 ]{7,15}$/', $v['phone']) || !$d || $d->format('Y-m-d') !== $v['done']
            || !in_array($v['film'], $films, true) || ($admin && !in_array($v['status'], ['مؤكد', 'بانتظار التأكيد'], true))
            || !preg_match('/^[0-9,]{0,15}$/D', $v['price'] = digits($v['price']))
            || $v['years'] < 0 || $v['years'] > 15)
            go($admin ? "$self?p=admin" : $self, 'تأكد من الهاتف والتاريخ والضمان والسعر');
        $keys = array_keys($v);
        if ($id) {
            $set = implode(',', array_map(fn($k) => "$k=?", $keys));
            $db->prepare("UPDATE cars SET $set WHERE id=?")->execute([...array_values($v), $id]);
        } else {
            $marks = implode(',', array_fill(0, count($keys) + 1, '?'));
            $db->prepare('INSERT INTO cars(' . implode(',', $keys) . ",created,owner) VALUES($marks,?)")->execute([...array_values($v), date('Y-m-d H:i'), $admin ? null : $uid]);
        }
        note($id ? "edit #$id" : 'save');
        go($admin ? "$self?p=admin" : $self, $admin ? 'انحفظ السجل' : 'وصل تسجيلك، ننتظرك بالمركز للتأكيد');
    }
    go($self);
}

function token() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }

function carForm($row) {
    global $fields, $films, $adminOnly, $admin;
    echo '<form method="post" class="grid">' . token() . '<input type="hidden" name="act" value="save"><input type="hidden" name="id" value="' . e($row['id'] ?? '') . '">';
    foreach ($fields as $k => $label) {
        if (!$admin && in_array($k, $adminOnly)) continue;
        $val = $row[$k] ?? ($k === 'done' ? date('Y-m-d') : ($k === 'years' ? 5 : ''));
        echo "<label>$label";
        if ($k === 'film' || $k === 'status') {
            echo "<select name=\"$k\">";
            foreach ($k === 'film' ? $films : ['مؤكد', 'بانتظار التأكيد'] as $o)
                echo '<option' . ($o === $val ? ' selected' : '') . ">$o</option>";
            echo '</select>';
        } else {
            $type = $k === 'done' ? 'date' : ($k === 'years' ? 'number' : ($k === 'phone' ? 'tel' : 'text'));
            $req = in_array($k, ['name', 'phone', 'plate']) ? ' required' : '';
            echo "<input type=\"$type\" name=\"$k\" value=\"" . e($val) . "\"$req>";
        }
        echo '</label>';
    }
    echo '<button>' . ($admin ? 'حفظ السجل' : 'سجّل سيارتي') . '</button></form>';
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مركز كونكتد | PPF</title>
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#10222e;--paper:#eef3f5;--card:#fff;--film:#0b7f8c;--line:#c9d8de}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font:15px/1.7 Alexandria,Tahoma,sans-serif}
header{background:linear-gradient(115deg,#10222e 55%,#1d4252 55% 70%,#10222e 70%);color:#fff;padding:28px 5%}
header h1{margin:0;font-size:2rem;font-weight:800}
header p{margin:4px 0 12px}
header a{color:#8fe3ea;margin-inline-end:18px}
main{max-width:1150px;margin:auto;padding:24px 4%}
section{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:20px;margin-bottom:20px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
label{display:block}
input,select{display:block;width:100%;padding:10px;border:1px solid var(--line);border-radius:6px;font:inherit}
button{background:var(--film);color:#fff;border:0;border-radius:6px;padding:10px 20px;font:inherit;cursor:pointer;align-self:end}
.msg{border-inline-start:5px solid var(--film)}
.wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;white-space:nowrap}
th,td{padding:10px;border-bottom:1px solid var(--line);text-align:start}
td form{display:inline}
.del{background:#b3362d;padding:4px 12px}

:root:root:root{--ink:#eef0f3;--paper:#07080a;--card:#121418;--line:#3b4048;--film:#c9ced6;color-scheme:dark}
header{background:linear-gradient(160deg,#000 45%,#24272d 60%,#000 75%);border-bottom:2px solid #c9ced6;text-align:center}
.logo{width:150px;height:150px;border-radius:50%;display:block;margin:0 auto 8px}
header h1{color:#e9ebef}
.contact a{color:#e9ebef;margin:0 8px;white-space:nowrap}
button{background:linear-gradient(#f4f5f7,#aeb4bd);color:#0a0b0d;font-weight:700}
.del{background:#8f2a24;color:#fff}
section{box-shadow:inset 0 1px 0 #ffffff14}
</style>
</head>
<body>
<header>
<img class="logo" src="index.php?p=logo" alt="لوگو مركز كونكتد">
<h1>مركز كونكتد</h1>
<p class="contact">البصرة، الوفود<br><a href="https://wa.me/9647760506057" target="_blank" rel="noopener">واتساب 07760506057</a></p>
<p>حماية طلاء السيارات بأفلام PPF</p>
<a href="index.php"><?= $admin ? 'إضافة' : 'سياراتي' ?></a>
<?php if ($admin): ?><a href="index.php?p=admin">لوحة الأدمن</a><?php endif; ?>
<?php if ($uid): ?><form method="post" style="display:inline"><?= token() ?><input type="hidden" name="act" value="logout"><button>تسجيل خروج</button></form><?php endif; ?></header>
<main>
<?php if (!empty($_SESSION['msg'])) { echo '<section class="msg">' . e($_SESSION['msg']) . '</section>'; unset($_SESSION['msg']); } ?>

<?php if ($page === 'admin' && $admin):
    $q = trim((string)($_GET['q'] ?? ''));
    $where = "WHERE ?='' OR name||' '||phone||' '||plate||' '||vin||' '||car ILIKE ?";
    $total = q("SELECT COUNT(*) FROM cars $where", [$q, "%$q%"])->fetchColumn();
    $cols = 'id,created,' . implode(',', array_keys($fields));
    $rows = q("SELECT $cols FROM cars $where ORDER BY id DESC LIMIT 20 OFFSET " . (pageNo('page') - 1) * 20, [$q, "%$q%"])->fetchAll(PDO::FETCH_ASSOC);
    $edit = null;
    if (isset($_GET['edit'])) {
        $s = $db->prepare('SELECT id,' . implode(',', array_keys($fields)) . ' FROM cars WHERE id=?');
        $s->execute([(int)$_GET['edit']]);
        $edit = $s->fetch(PDO::FETCH_ASSOC) ?: null;
    }
?>
<?php $bad = q("SELECT COUNT(*) FROM log WHERE event IN ('fail','csrf') AND t>?", [time() - 86400])->fetchColumn();
if ($bad >= 5) echo '<section class="msg">تنبيه: ' . (int)$bad . ' محاولة مشبوهة بآخر 24 ساعة. راجع سجل النشاط.</section>'; ?>
<section><h2><?= $edit ? 'تعديل سجل' : 'إضافة سيارة' ?></h2><?php carForm($edit) ?></section>
<section>
<h2>سجل السيارات (<?= (int)$total ?>)</h2>
<form class="grid"><input type="hidden" name="p" value="admin"><input name="q" value="<?= e($q) ?>" placeholder="ابحث بالاسم، الهاتف، رقم السيارة أو الشاصي"><button>بحث</button></form>
<div class="wrap"><table>
<tr><?php foreach ($fields as $l) echo "<th>$l</th>"; ?><th>انتهاء الضمان</th><th>وقت التسجيل</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<?php foreach ($fields as $k => $l) echo '<td>' . e($r[$k]) . '</td>'; ?>
<td><?= $r['done'] && $r['years'] > 0 ? e(date('Y-m-d', strtotime($r['done'] . " +{$r['years']} years"))) : '—' ?></td>
<td><?= e($r['created']) ?></td>
<td><a href="index.php?p=admin&edit=<?= (int)$r['id'] ?>">تعديل</a>
<form method="post"><?= token() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><label style="display:inline"><input type="checkbox" required style="display:inline;width:auto"> أكيد</label> <button class="del">حذف</button></form></td>
</tr>
<?php endforeach; ?>
</table></div>
<?php pager('page', $total, ['p' => 'admin', 'q' => $q]); ?>
<?php if (!$rows) echo '<p>ماكو سجلات. أضف أول سيارة من الفورم فوگ.</p>'; ?>
</section>
<section><h2>سجل النشاط</h2><div class="wrap"><table>
<?php foreach (q('SELECT t,who,event,ip FROM log ORDER BY id DESC LIMIT 20 OFFSET ' . (pageNo('lp') - 1) * 20) as $l) echo '<tr><td>' . date('Y-m-d H:i', $l['t']) . '</td><td>' . e($l['who']) . '</td><td>' . e($l['event']) . '</td><td>' . e($l['ip']) . '</td></tr>'; ?>
</table></div><?php pager('lp', q('SELECT COUNT(*) FROM log')->fetchColumn(), ['p' => 'admin']); ?></section>
<?php elseif (!$uid): ?>
<section style="max-width:380px;margin:auto">
<h2>تسجيل الدخول</h2>
<form method="post"><?= token() ?><input type="hidden" name="act" value="login">
<label>الاسم (للحساب الجديد)<input name="fullname" maxlength="60"></label>
<label>رقم الهاتف<input name="user" required></label>
<label>كلمة السر<input type="password" name="pass" inputmode="numeric" placeholder="أرقام فقط" required></label>
<p><button>دخول</button> <button name="act" value="register">إنشاء حساب زبون</button></p>
</form>
</section>

<?php else: ?>
<section><h2>سجّل سيارة</h2><?php carForm(null) ?></section>
<?php if (!$admin): ?><section><h2>سياراتي</h2><div class="wrap"><table><tr><th>رقم السيارة</th><th>النوع</th><th>التغليف</th><th>التركيب</th><th>الضمان (سنين)</th><th>الحالة</th></tr>
<?php foreach (q('SELECT plate,car,film,done,years,status FROM cars WHERE owner=? ORDER BY id DESC LIMIT 20 OFFSET ' . (pageNo('page') - 1) * 20, [$uid]) as $r) { echo '<tr>'; foreach (['plate','car','film','done','years','status'] as $k) echo '<td>' . e($r[$k] ?: '—') . '</td>'; echo '</tr>'; } ?>
</table></div><?php pager('page', q('SELECT COUNT(*) FROM cars WHERE owner=?', [$uid])->fetchColumn()); ?></section><?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
