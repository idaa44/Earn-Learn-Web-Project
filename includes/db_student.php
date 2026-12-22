<?php
// Student module adapter for the shared Earn & Learn database (earn_and_learn).
// Uses the same tables and columns as the main project's tables.sql.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=earn_and_learn;charset=utf8mb4',
        'root',
        'root123',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    die('Database connection failed: ' . $ex->getMessage());
}

const STATUS = [
    'pending' => 'Pending review',
    'approved' => 'Approved',
    'rejected' => 'Rejected'
];

$ICONS = [
    'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
    'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
    'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21a2 2 0 0 0 4 0"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'pin' => '<path d="M12 21s7-6 7-12a7 7 0 0 0-14 0c0 6 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3.2-5.5 7-5.5s7 2 7 5.5M16 4.5a3.5 3.5 0 0 1 0 7"/>',
    'check' => '<path d="M5 12l5 5 9-10"/>',
    'chev' => '<path d="M9 6l6 6-6 6"/>',
    'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
    'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>'
];

function ic($n)
{
    global $ICONS;
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . ($ICONS[$n] ?? '') . '</svg>';
}
function e($t)
{
    return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
}
function rows($pdo, $sql, $p = [])
{
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
}
function need($role)
{
    if (($_SESSION['role'] ?? '') !== $role || empty($_SESSION['uid'])) {
        header('Location: ../index.php');
        exit;
    }
}
function flash($m)
{
    $_SESSION['toast'] = $m;
}
function take_flash()
{
    $m = $_SESSION['toast'] ?? '';
    unset($_SESSION['toast']);
    return $m;
}
function me($pdo)
{
    $found = rows(
        $pdo,
        'SELECT StudentMatric AS user_id, StudentName AS name, Email AS email,
                Faculty AS faculty, PhoneNumber AS phone, Programme AS programme
         FROM STUDENT WHERE StudentMatric = ? LIMIT 1',
        [$_SESSION['uid']]
    );
    if (!$found) {
        $_SESSION = [];
        session_destroy();
        header('Location: ../index.php');
        exit;
    }
    $u = $found[0];
    $parts = preg_split('/\s+/', trim($u['name']));
    $u['first'] = $parts[0] ?? '';
    $u['initials'] = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[count($parts) - 1] ?? '', 0, 1));
    $u['role'] = 'student';
    return $u;
}
function unread($pdo)
{
    return (int) rows(
        $pdo,
        'SELECT COUNT(*) AS c FROM NOTIFICATIONS WHERE StudentMatric = ? AND ReadStatus = 0',
        [$_SESSION['uid']]
    )[0]['c'];
}
function note_time($dt)
{
    $t = strtotime($dt);
    return date('Y-m-d', $t) === date('Y-m-d') ? 'Today, ' . date('g:i A', $t) : date('j M Y', $t);
}
function my_apps($pdo)
{
    return rows(
        $pdo,
        "SELECT a.ApplicationID AS id, a.JobID AS job_id,
                LOWER(a.ApplicationStatus) AS status, a.ApplicationDate AS applied_at,
                j.JobPosition AS title, p.PTJName AS dept,
                j.Location AS place, DATE_FORMAT(j.WorkingDate, '%e %b %Y') AS dates,
                COALESCE(j.Schedule, 'To be confirmed') AS work_time,
                j.JobVacancy AS vacancies,
                CONCAT('RM ', FORMAT(j.PaymentPerHour, 2), ' / hour') AS pay,
                CONCAT('Part-time opportunity with ', p.PTJName, '.') AS description
         FROM APPLICATION a
         INNER JOIN JOB_POSTING j ON j.JobID = a.JobID
         INNER JOIN PTJ p ON p.PTJID = j.PTJID
         WHERE a.StudentMatric = ?
         ORDER BY a.ApplicationDate DESC, a.ApplicationID DESC",
        [$_SESSION['uid']]
    );
}
function app_no($a)
{
    return '#' . str_pad($a['id'], 4, '0', STR_PAD_LEFT);
}
function job_meta($j)
{
    return '<span>' . ic('pin') . e($j['place']) . '</span><span>' . ic('calendar') . e($j['dates']) . '</span><span>' . ic('clock') . e($j['work_time']) .
        '</span><span>' . ic('users') . e($j['vacancies']) . ' vacanc' . ($j['vacancies'] > 1 ? 'ies' : 'y') . '</span>';
}
function student_jobs($pdo, $onlyOpen = true)
{
    $where = $onlyOpen ? "WHERE j.JobStatus = 'Open'" : '';
    return rows(
        $pdo,
        "SELECT j.JobID AS id, j.JobPosition AS title, p.PTJName AS dept,
                p.PTJName AS category, j.Location AS place,
                DATE_FORMAT(j.WorkingDate, '%e %b %Y') AS dates,
                COALESCE(j.Schedule, 'To be confirmed') AS work_time,
                j.JobVacancy AS vacancies,
                CONCAT('RM ', FORMAT(j.PaymentPerHour, 2), ' / hour') AS pay,
                CONCAT('Part-time opportunity with ', p.PTJName, '.') AS description,
                j.JobStatus AS status, j.PTJID AS ptj_id, p.HEPAID AS hepa_id
         FROM JOB_POSTING j
         INNER JOIN PTJ p ON p.PTJID = j.PTJID
         $where
         ORDER BY j.WorkingDate ASC, j.JobID DESC"
    );
}
function sidebar($page, $unread)
{
    $menu = [
        ['student_dashboard', 'dashboard', 'Dashboard', 'student_dashboard.php'],
        ['browse-jobs', 'search', 'Browse Jobs', 'browse-jobs.php'],
        ['my-applications', 'file', 'My Applications', 'my-applications.php'],
        ['application-history', 'clock', 'Application History', 'application-history.php'],
        ['student_notifications', 'bell', 'Notifications', 'student_notifications.php'],
        ['student_profile', 'user', 'My Profile', 'student_profile.php']
    ];
    ?>
    <aside class="sidebar" id="sidebar">
        <div class="logo"><span class="logo__icon">
                <?= ic('briefcase') ?>
            </span>
            <div><b>EARN &amp; LEARN</b><small>UTeM Student Jobs Portal</small></div>
        </div>
        <p class="side-label">STUDENT WORKSPACE</p>
        <nav class="nav" aria-label="Main">
            <?php foreach ($menu as $m): ?>
                <a href="<?= e($m[3]) ?>" class="<?= $m[0] === $page ? 'active' : '' ?>" <?= $m[0] === $page ? 'aria-current="page"' : '' ?>>
                    <?= ic($m[1]) ?><span>
                        <?= e($m[2]) ?>
                    </span>
                    <?php if ($m[0] === 'student_notifications'): ?><span class="count" <?= $unread ? '' : 'hidden' ?>>
                            <?= $unread ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-foot"><a href="../logout.php">
                <?= ic('logout') ?><span>Log out</span>
            </a><small>Earn &amp; Learn
                v1.0</small></div>
    </aside>
    <?php
}
function topbar($u, $unread)
{
    ?>
    <header class="topbar" id="topbar">
        <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false" aria-controls="sidebar">
            <?= ic('menu') ?>
        </button>
        <span class="uni">Universiti Teknikal Malaysia Melaka</span>
        <a class="bell" href="student_notifications.php" aria-label="Notifications">
            <?= ic('bell') ?><em <?= $unread ? '' : 'hidden' ?>>
                <?= $unread ?>
            </em>
        </a>
        <div class="user"><span class="avatar">
                <?= e($u['initials']) ?>
            </span>
            <div><b>
                    <?= e($u['name']) ?>
                </b><small>Student</small></div>
        </div>
    </header>
    <?php
}
function app_table($apps)
{
    if (!$apps) {
        echo '<p class="empty">You have not applied for any role yet. <a class="link" href="browse-jobs.php">Browse jobs</a></p>';
        return;
    }
    echo '<div class="trow thead"><span>JOB OPPORTUNITY</span><span>PTJ DEPARTMENT</span><span>APPLICATION DATE</span><span>STATUS</span><span></span></div>';
    foreach ($apps as $a) { ?>
        <div class="trow">
            <div class="tjob"><b>
                    <?= e($a['title']) ?>
                </b><small>Application
                    <?= app_no($a) ?>
                </small></div>
            <div class="tcell" data-l="PTJ department">
                <?= e($a['dept']) ?>
            </div>
            <div class="tcell" data-l="Date">
                <?= date('j M Y', strtotime($a['applied_at'])) ?>
            </div>
            <div class="tcell"><span class="pill pill--<?= e($a['status']) ?>">
                    <?= e(STATUS[$a['status']] ?? ucfirst($a['status'])) ?>
                </span></div>
            <div class="tact"><button class="btn btn--ghost" data-open="app-<?= (int) $a['id'] ?>">View details</button></div>
        </div>
        <template id="app-<?= (int) $a['id'] ?>">
            <h3>
                <?= e($a['title']) ?>
            </h3><span class="dept dlg-dept">
                <?= e($a['dept']) ?>
            </span>
            <p>
                <?= e($a['description']) ?>
            </p>
            <div class="meta">
                <?= job_meta($a) ?><span><b>
                        <?= e($a['pay']) ?>
                    </b></span>
            </div>
            <div class="meta"><span>Application
                    <?= app_no($a) ?>
                </span><span>Applied
                    <?= date('j M Y', strtotime($a['applied_at'])) ?>
                </span>
                <span class="pill pill--<?= e($a['status']) ?>">
                    <?= e(STATUS[$a['status']] ?? ucfirst($a['status'])) ?>
                </span>
            </div>
            <div class="actions"><button class="btn btn--ghost" data-close>Close</button></div>
        </template>
    <?php }
}
function job_rows($pdo, $where = '')
{
    return rows(
        $pdo,
        "SELECT j.JobID AS id, j.JobPosition AS title, p.PTJName AS dept,
                p.PTJName AS category, j.Location AS place,
                DATE_FORMAT(j.WorkingDate, '%e %b %Y') AS dates,
                COALESCE(j.Schedule, 'To be confirmed') AS work_time,
                j.JobVacancy AS vacancies,
                CONCAT('RM ', FORMAT(j.PaymentPerHour, 2), ' / hour') AS pay,
                CONCAT('Part-time opportunity with ', p.PTJName, '.') AS description,
                j.JobStatus AS status, j.PTJID AS ptj_id, p.HEPAID AS hepa_id
         FROM JOB_POSTING j
         INNER JOIN PTJ p ON p.PTJID = j.PTJID
         $where
         ORDER BY j.WorkingDate ASC, j.JobID DESC"
    );
}
function my_notifications($pdo)
{
    return rows(
        $pdo,
        "SELECT NotificationID AS id, NotificationTitle AS title,
                NotificationMessage AS message, NotificationDateTime AS created_at,
                IF(ReadStatus = 0, 1, 0) AS is_new
         FROM NOTIFICATIONS
         WHERE StudentMatric = ?
         ORDER BY NotificationDateTime DESC, NotificationID DESC",
        [$_SESSION['uid']]
    );
}
