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

$totalJobs = getNumber($conn, "SELECT COUNT(*) FROM JOB_POSTING");
$openJobs = getNumber($conn, "SELECT COUNT(*) FROM JOB_POSTING WHERE JobStatus = 'Open'");
$totalApplications = getNumber($conn, "SELECT COUNT(*) FROM APPLICATION");
$activeDepartments = getNumber($conn, "SELECT COUNT(*) FROM PTJ WHERE PTJStatus = 'Registered'");

// Jobs by PTJ department
$byPtj = array();
$result = mysqli_query($conn, "SELECT PTJ.PTJCode, COUNT(JOB_POSTING.JobID) AS total FROM PTJ LEFT JOIN JOB_POSTING ON JOB_POSTING.PTJID = PTJ.PTJID GROUP BY PTJ.PTJID, PTJ.PTJCode ORDER BY PTJ.PTJID");
while ($row = mysqli_fetch_assoc($result)) {
    $byPtj[$row["PTJCode"]] = (int) $row["total"];
}
$maxPtj = 1;
if (count($byPtj) > 0 && max($byPtj) > 0) {
    $maxPtj = max($byPtj);
}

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

// Advertisements in the last 6 months (months without jobs stay 0)
$months = array();
for ($i = 5; $i >= 0; $i--) {
    $months[date("Y-m", strtotime("first day of -$i month"))] = 0;
}
$result = mysqli_query($conn, "SELECT DATE_FORMAT(CreatedAt, '%Y-%m') AS ym, COUNT(*) AS total FROM JOB_POSTING GROUP BY ym");
while ($row = mysqli_fetch_assoc($result)) {
    if (isset($months[$row["ym"]])) {
        $months[$row["ym"]] = (int) $row["total"];
    }
}
$maxMonth = max($months);
if ($maxMonth == 0) {
    $maxMonth = 1;
}

// Export summary downloads to CSV
if (isset($_GET["export"])) {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=platform_summary.csv");
    echo "Summary,Total\n";
    echo "Total advertisements,$totalJobs\n";
    echo "Open opportunities,$openJobs\n";
    echo "Student applications,$totalApplications\n";
    echo "Active departments,$activeDepartments\n";
    echo "\nJobs by PTJ department,Total\n";
    foreach ($byPtj as $code => $total) {
        echo "$code,$total\n";
    }
    echo "\nApplication status,Total\n";
    foreach ($status as $name => $total) {
        echo "$name,$total\n";
    }
    echo "\nMonth,Advertisements\n";
    foreach ($months as $month => $total) {
        echo date("M Y", strtotime($month . "-01")) . ",$total\n";
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Statistics | Earn &amp; Learn</title>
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
                    <li><a href="admin_dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>Dashboard</a></li>
                    <li><a href="admin_user_management.php"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2.2.6 3.5 2.4 3.5 5.5"/></svg>User Management</a></li>
                    <li><a href="admin_ptj_management.php"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/></svg>PTJ Management</a></li>
                    <li><a href="admin_job_monitoring.php"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/></svg>Job Monitoring</a></li>
                    <li><a href="admin_applications.php"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>Application Monitoring</a></li>
                    <li><a href="admin_report_and_statistics.php" class="active"><svg viewBox="0 0 24 24"><path d="M4 20V4M4 20h16M9 20v-8M14 20V8M19 20v-5"/></svg>Reports &amp; Statistics</a></li>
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
                        <p class="small-title">REPORTS &amp; STATISTICS</p>
                        <h1>Platform performance</h1>
                        <p class="subtitle">Basic summaries of jobs, applications, and PTJ activity.</p>
                    </div>
                    <a href="admin_report_and_statistics.php?export=1" class="btn-big"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>Export summary</a>
                </div>

                <div class="stats4">
                    <div class="card stat-card">
                        <div class="icon-box purple"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/></svg></div>
                        <div><p class="label">Total advertisements</p><p class="number"><?php echo $totalJobs; ?></p></div>
                    </div>
                    <div class="card stat-card">
                        <div class="icon-box teal"><svg viewBox="0 0 24 24"><path d="M5 12l5 5L20 7"/></svg></div>
                        <div><p class="label">Open opportunities</p><p class="number"><?php echo $openJobs; ?></p></div>
                    </div>
                    <div class="card stat-card">
                        <div class="icon-box teal"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></div>
                        <div><p class="label">Student applications</p><p class="number"><?php echo $totalApplications; ?></p></div>
                    </div>
                    <div class="card stat-card">
                        <div class="icon-box grey"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/></svg></div>
                        <div><p class="label">Active departments</p><p class="number"><?php echo $activeDepartments; ?></p></div>
                    </div>
                </div>

                <div class="panels2">
                    <div class="card panel">
                        <h2>Jobs by PTJ department</h2>
                        <p class="panel-sub">Current advertisement distribution</p>
                        <?php foreach ($byPtj as $code => $total) { ?>
                        <div class="bar-row">
                            <span class="bar-label"><?php echo e($code); ?></span>
                            <div class="bar-track"><div class="bar-fill fill-blue" style="width: <?php echo $total / $maxPtj * 100; ?>%"></div></div>
                            <span class="bar-count"><?php echo $total; ?></span>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="card panel">
                        <h2>Application status summary</h2>
                        <p class="panel-sub">All submitted applications</p>
                        <?php foreach ($status as $name => $total) { ?>
                        <div class="bar-row">
                            <span class="bar-label"><?php echo $name; ?></span>
                            <div class="bar-track"><div class="bar-fill fill-<?php echo strtolower($name); ?>" style="width: <?php echo $total / $maxStatus * 100; ?>%"></div></div>
                            <span class="bar-count"><?php echo $total; ?></span>
                        </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="card panel">
                    <h2>Monthly advertisements</h2>
                    <p class="panel-sub">Basic six-month activity summary</p>
                    <div class="chart">
                        <?php foreach ($months as $month => $total) { ?>
                        <div class="chart-col">
                            <?php echo $total; ?>
                            <div class="chart-bar" style="height: <?php echo $total / $maxMonth * 180; ?>px"></div>
                        </div>
                        <?php } ?>
                    </div>
                    <div class="chart-months">
                        <?php foreach ($months as $month => $total) { ?>
                        <span><?php echo date("M", strtotime($month . "-01")); ?></span>
                        <?php } ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>