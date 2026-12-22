<?php
// includes/db_ptj.php - shared helpers used by every PTJ page
require __DIR__ . '/../auth_check.php';   // starts the session and checks the login
require __DIR__ . '/../config.php';       // gives us $pdo (database connection)
requireRole(array('PTJ_EMPLOYEE'));

$ptjid = $_SESSION['ptj_id'];             // this staff's department
$myid  = $_SESSION['ptj_employee_id'];    // this staff's own id
define('UPLOAD_DIR', '../uploads');       // folder for profile photos

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function d($date) { return date('j M Y', strtotime($date)); }

// ---- database helpers ----
function run($sql, $params = array()) {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows($sql, $params = array())     { return run($sql, $params)->fetchAll(); }
function one($sql, $params = array())      { return run($sql, $params)->fetch(); }
function count_of($sql, $params = array()) { return (int) run($sql, $params)->fetchColumn(); }

// ---- messages and page change ----
function flash($msg) { $_SESSION['flash'] = $msg; }
function take_flash() {
    $msg = isset($_SESSION['flash']) ? $_SESSION['flash'] : '';
    unset($_SESSION['flash']);
    return $msg;
}
function go($page) { header('Location: ' . $page); exit; }

// ---- current user ----
function me() {
    global $myid;
    return one('SELECT e.*, p.PTJName FROM PTJ_EMPLOYEE e JOIN PTJ p ON p.PTJID = e.PTJID WHERE e.PTJEmployeeID = ?', array($myid));
}
function unread() {
    global $ptjid;
    return count_of('SELECT COUNT(*) FROM NOTIFICATIONS WHERE PTJID = ? AND ReadStatus = 0', array($ptjid));
}
function initials($name) {
    $name = str_replace(array('Dr. ', 'En. ', 'Pn. '), '', $name);
    $w = explode(' ', trim($name));
    return strtoupper(substr($w[0], 0, 1) . (isset($w[1]) ? substr($w[1], 0, 1) : ''));
}
function ptj_code($name) {                 // "Fakulti Teknologi Maklumat dan Komunikasi" -> FTMK
    $code = '';
    foreach (explode(' ', $name) as $w) { if ($w != 'dan') { $code .= strtoupper(substr($w, 0, 1)); } }
    return $code;
}

// ---- small pieces of HTML ----
function icon($name) {                     // icons are image files in the icons/ folder
    $url = 'url(../ptj_icons/' . $name . '.svg)';
    return '<span class="ic" style="-webkit-mask-image:' . $url . ';mask-image:' . $url . '"></span>';
}
function badge($status) { return '<span class="badge ' . strtolower($status) . '">' . e($status) . '</span>'; }
function avatar($u, $class = '') {
    if ($u['ProfileImage'] != '') {
        return '<img class="avatar ' . $class . '" src="' . UPLOAD_DIR . '/' . e($u['ProfileImage']) . '" alt="">';
    }
    return '<span class="avatar ' . $class . '">' . e(initials($u['PTJEmployeeName'])) . '</span>';
}

// applications that belong to this PTJ ($extra = more SQL such as AND ... ORDER BY ...)
function applications($extra = '', $params = array()) {
    global $ptjid;
    $sql = 'SELECT a.*, s.StudentName, s.Faculty, s.Programme, s.Email, s.PhoneNumber, j.JobPosition
            FROM APPLICATION a
            JOIN STUDENT s ON s.StudentMatric = a.StudentMatric
            JOIN JOB_POSTING j ON j.JobID = a.JobID
            WHERE j.PTJID = ? ' . $extra;
    return rows($sql, array_merge(array($ptjid), $params));
}
function app_table($apps) {
    echo '<div class="card scroll"><table><tr><th>Applicant</th><th>Faculty &amp; Programme</th><th>Applied job</th><th>Date</th><th>Status</th><th></th></tr>';
    foreach ($apps as $a) {
        echo '<tr><td><b>' . e($a['StudentName']) . '</b><br><small>' . e($a['StudentMatric']) . '</small></td>';
        echo '<td>' . e($a['Faculty']) . '<br><small>' . e($a['Programme']) . '</small></td>';
        echo '<td>' . e($a['JobPosition']) . '</td><td>' . d($a['ApplicationDate']) . '</td><td>' . badge($a['ApplicationStatus']) . '</td>';
        echo '<td><a class="btn ghost" href="ptj_review.php?id=' . $a['ApplicationID'] . '">Review</a></td></tr>';
    }
    if (!$apps) { echo '<tr><td colspan="6">No applications found.</td></tr>'; }
    echo '</table></div>';
}

// ---- layout: left menu and top bar ----
function sidebar($active, $unread) {
    $menu = array('dashboard' => 'Dashboard', 'jobs' => 'Manage Advertisements', 'job_form' => 'Create New Job',
                  'applications' => 'Manage Applications', 'notifications' => 'Notifications', 'profile' => 'PTJ Profile');
    echo '<aside><div class="brand"><span class="logo">' . icon('jobs') . '</span><div><b>EARN &amp; LEARN</b><small>UTeM Student Job Portal</small></div></div>';
    echo '<small class="ws">PTJ WORKSPACE</small><nav>';
    foreach ($menu as $page => $label) {
        $class = ($page == $active) ? ' class="on"' : '';
        echo '<a href="ptj_' . $page . '.php"' . $class . '>' . icon($page) . $label;
        if ($page == 'notifications' && $unread > 0) { echo '<i>' . $unread . '</i>'; }
        echo '</a>';
    }
    echo '</nav><div class="out"><a href="../logout.php">' . icon('out') . 'Log out</a><small>Earn &amp; Learn v1.0</small></div></aside>';
}
function topbar($u, $unread) {
    $pill = ($unread > 0) ? '<i>' . $unread . '</i>' : '';
    echo '<header><span>' . e($u['PTJName']) . '</span><div class="row">';
    echo '<a class="bell" href="ptj_notifications.php">' . icon('notifications') . $pill . '</a>';
    echo '<a class="user" href="ptj_profile.php">' . avatar($u) . '<span><b>' . e($u['PTJEmployeeName']) . '</b><small>' . e(ptj_code($u['PTJName'])) . ' Representative</small></span><span>&rsaquo;</span></a>';
    echo '</div></header>';
}
