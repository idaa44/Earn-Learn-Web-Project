<?php
mysqli_report(MYSQLI_REPORT_OFF);


$conn = mysqli_connect("localhost", "root", "abc123", "earn&learndb");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$adminId = 1; // Diyana Wahidin

// Makes text safe to print in HTML
function e($text) {
    return htmlspecialchars((string) $text);
}

// Makes text safe to use in an SQL query
function clean($conn, $text) {
    return mysqli_real_escape_string($conn, trim($text));
}

// Gets one number from a COUNT query
function getNumber($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_row($result);
    return (int) $row[0];
}

// Today, Yesterday or a date like 22 May 2025
function friendlyDate($dateTime) {
    $day = date("Y-m-d", strtotime($dateTime));
    if ($day == date("Y-m-d")) {
        return "Today";
    }
    if ($day == date("Y-m-d", strtotime("-1 day"))) {
        return "Yesterday";
    }
    return date("j M Y", strtotime($dateTime));
}

// Admin name, initials and unread notifications (top bar and menu)
$result = mysqli_query($conn, "SELECT * FROM HEPA WHERE HEPAID = $adminId");
$admin = mysqli_fetch_assoc($result);
$words = explode(" ", $admin["AdminName"]);
$initials = strtoupper(substr($words[0], 0, 1));
if (count($words) > 1) {
    $initials = $initials . strtoupper(substr($words[1], 0, 1));
}
$unread = getNumber($conn, "SELECT COUNT(*) FROM NOTIFICATIONS WHERE HEPAID = $adminId AND ReadStatus = 0");

$students = getNumber($conn, "SELECT COUNT(*) FROM STUDENT");
$newStudents = getNumber($conn, "SELECT COUNT(*) FROM STUDENT WHERE MONTH(CreatedAt) = MONTH(CURDATE()) AND YEAR(CreatedAt) = YEAR(CURDATE())");
$ptjReps = getNumber($conn, "SELECT COUNT(*) FROM PTJ_EMPLOYEE");
$jobs = getNumber($conn, "SELECT COUNT(*) FROM JOB_POSTING");
$openJobs = getNumber($conn, "SELECT COUNT(*) FROM JOB_POSTING WHERE JobStatus = 'Open'");
$totalApplications = getNumber($conn, "SELECT COUNT(*) FROM APPLICATION");

// Applications by status
$status = array("Pending" => 0, "Approved" => 0, "Rejected" => 0);
$result = mysqli_query($conn, "SELECT ApplicationStatus, COUNT(*) AS total FROM APPLICATION GROUP BY ApplicationStatus");
while ($row = mysqli_fetch_assoc($result)) {
    $status[$row["ApplicationStatus"]] = (int) $row["total"];
}
$maxStatus = max($status);
if ($maxStatus == 0) {
    $maxStatus = 1;
}

// Latest 2 events
$activity = mysqli_query($conn, "SELECT NotificationTitle, NotificationMessage, NotificationDateTime FROM NOTIFICATIONS WHERE HEPAID = $adminId ORDER BY NotificationDateTime DESC LIMIT 2");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Earn &amp; Learn</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>

<body>
    <div id="wrapper">

        <!-- Sidebar menu -->
        <aside id="sidebar">
            <div class="brand">
                <div class="logo"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/></svg></div>
                <div>
                    <h2>EARN &amp; LEARN</h2>
                    <p>UTeM Student Job Portal</p>
                </div>
            </div>

            <p class="menu-title">ADMINISTRATION</p>
            <nav>
                <ul>
                    <li><a href="admin_dashboard.php" class="active"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>Dashboard</a></li>
                    <li><a href="admin_user_management.php"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2.2.6 3.5 2.4 3.5 5.5"/></svg>User Management</a></li>
                    <li><a href="admin_ptj_management.php"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/></svg>PTJ Management</a></li>
                    <li><a href="admin_job_monitoring.php"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/></svg>Job Monitoring</a></li>
                    <li><a href="admin_applications.php"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>Application Monitoring</a></li>
                    <li><a href="admin_report_and_statistics.php"><svg viewBox="0 0 24 24"><path d="M4 20V4M4 20h16M9 20v-8M14 20V8M19 20v-5"/></svg>Reports &amp; Statistics</a></li>
                    <li><a href="admin_notifications.php"><svg viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg>Notifications<?php if ($unread > 0) { ?><span class="badge"><?php echo $unread; ?></span><?php } ?></a></li>
                    <li><a href="admin_profile.php"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>Admin Profile</a></li>
                </ul>
            </nav>

            <div class="side-bottom">
                <a href="logout.php" class="logout"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Log out</a>
                <p class="version">Earn &amp; Learn v1.0</p>
            </div>
        </aside>

        <div id="content">
            <!-- Top bar -->
            <header>
                <span class="where">HEPA Central Administration</span>
                <div class="header-right">
                    <a href="admin_notifications.php" class="bell"><svg viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg><?php if ($unread > 0) { ?><span class="badge"><?php echo $unread; ?></span><?php } ?></a>
                    <a href="admin_profile.php" class="admin">
                        <span class="avatar"><?php echo e($initials); ?></span>
                        <div>
                            <strong><?php echo e($admin["AdminName"]); ?></strong>
                            <small>HEPA Administrator</small>
                        </div>
                        <svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </header>

            <main>
                <div class="page-top">
                    <div>
                        <p class="small-title">HEPA ADMINISTRATION</p>
                        <h1>System overview</h1>
                        <p class="subtitle">Monitor activity across the EARN &amp; LEARN platform.</p>
                    </div>
                    <div class="date-box"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><?php echo date("F Y"); ?></div>
                </div>

                <div class="stats4">
                    <div class="card stat-card">
                        <div class="icon-box teal"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2.2.6 3.5 2.4 3.5 5.5"/></svg></div>
                        <div>
                            <p class="label">Registered students</p>
                            <p class="number"><?php echo number_format($students); ?></p>
                            <p class="stat-note">+<?php echo $newStudents; ?> this month</p>
                        </div>
                    </div>
                    <div class="card stat-card">
                        <div class="icon-box grey"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/></svg></div>
                        <div>
                            <p class="label">PTJ representatives</p>
                            <p class="number"><?php echo number_format($ptjReps); ?></p>
                        </div>
                    </div>
                    <div class="card stat-card">
                        <div class="icon-box purple"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/></svg></div>
                        <div>
                            <p class="label">Job advertisements</p>
                            <p class="number"><?php echo number_format($jobs); ?></p>
                        </div>
                    </div>
                    <div class="card stat-card">
                        <div class="icon-box amber"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></div>
                        <div>
                            <p class="label">Total applications</p>
                            <p class="number"><?php echo number_format($totalApplications); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card mini-stats">
                    <div class="mini">
                        <span class="mini-bar fill-approved"></span>
                        <div><p class="label">Active jobs</p><p class="mini-number"><?php echo $openJobs; ?></p></div>
                    </div>
                    <div class="mini">
                        <span class="mini-bar fill-pending"></span>
                        <div><p class="label">Pending applications</p><p class="mini-number"><?php echo $status["Pending"]; ?></p></div>
                    </div>
                    <div class="mini">
                        <span class="mini-bar fill-approved"></span>
                        <div><p class="label">Approved applications</p><p class="mini-number"><?php echo $status["Approved"]; ?></p></div>
                    </div>
                    <div class="mini">
                        <span class="mini-bar fill-rejected"></span>
                        <div><p class="label">Rejected applications</p><p class="mini-number"><?php echo $status["Rejected"]; ?></p></div>
                    </div>
                </div>

                <div class="panels">
                    <div class="card panel">
                        <h2>Applications by status</h2>
                        <p class="panel-sub">Current platform-wide distribution</p>
                        <?php foreach ($status as $name => $total) { ?>
                        <div class="bar-row">
                            <span class="bar-label"><?php echo $name; ?></span>
                            <div class="bar-track"><div class="bar-fill fill-<?php echo strtolower($name); ?>" style="width: <?php echo $total / $maxStatus * 100; ?>%"></div></div>
                            <span class="bar-count"><?php echo $total; ?></span>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="card panel">
                        <h2>Platform activity</h2>
                        <p class="panel-sub">Latest system events</p>
                        <?php if (mysqli_num_rows($activity) == 0) { ?>
                        <p class="panel-sub">No activity yet.</p>
                        <?php } ?>
                        <?php while ($row = mysqli_fetch_assoc($activity)) { ?>
                        <div class="activity">
                            <div class="act-icon"><svg viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg></div>
                            <div>
                                <p class="act-title"><?php echo e($row["NotificationTitle"]); ?></p>
                                <p class="act-text"><?php echo e($row["NotificationMessage"]); ?></p>
                                <p class="act-date"><?php echo friendlyDate($row["NotificationDateTime"]); ?></p>
                            </div>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>