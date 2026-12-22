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

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"];
    $name = clean($conn, $_POST["ptj_name"]);
    $code = clean($conn, $_POST["ptj_code"]);
    $representative = clean($conn, $_POST["representative"]);

    if ($name == "" || $code == "" || $representative == "") {
        $error = "Please fill in every field.";
    } elseif (strlen($name) > 50) {
        $error = "The department name must be 50 characters or less.";
    } else {
        if ($action == "add") {
            $ok = mysqli_query($conn, "INSERT INTO PTJ (HEPAID, PTJName, PTJCode, Representative) VALUES ($adminId, '$name', '$code', '$representative')");
        } else {
            $ptjId = (int) $_POST["ptj_id"];
            $ptjStatus = "Registered";
            if ($_POST["ptj_status"] == "Inactive") {
                $ptjStatus = "Inactive";
            }
            $ok = mysqli_query($conn, "UPDATE PTJ SET PTJName = '$name', PTJCode = '$code', Representative = '$representative', PTJStatus = '$ptjStatus' WHERE PTJID = $ptjId");
        }

        if ($ok) {
            header("Location: admin_ptj_management.php");
            exit;
        }
        $error = "The PTJ code is already used by another department.";
    }
}

// Every PTJ with its number of job advertisements
$departments = mysqli_query($conn, "SELECT PTJ.*, COUNT(JOB_POSTING.JobID) AS TotalJobs FROM PTJ LEFT JOIN JOB_POSTING ON JOB_POSTING.PTJID = PTJ.PTJID GROUP BY PTJ.PTJID ORDER BY PTJ.PTJID");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PTJ Management | Earn &amp; Learn</title>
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
                    <li><a href="admin_ptj_management.php" class="active"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/></svg>PTJ Management</a></li>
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
                        <p class="small-title">PTJ MANAGEMENT</p>
                        <h1>Registered PTJ departments</h1>
                        <p class="subtitle">Manage authorised internal departments and representatives.</p>
                    </div>
                    <button type="button" class="btn-main" id="openAdd"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Add PTJ department</button>
                </div>

                <?php if ($error != "") { ?>
                <div class="notice notice-error"><?php echo e($error); ?></div>
                <?php } ?>

                <div class="ptj-grid">
                    <?php while ($row = mysqli_fetch_assoc($departments)) { ?>
                    <div class="card ptj-card">
                        <div class="ptj-top">
                            <div class="icon-box"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/></svg></div>
                            <span class="pill <?php echo strtolower($row["PTJStatus"]); ?>"><?php echo e($row["PTJStatus"]); ?></span>
                        </div>
                        <h3 class="ptj-name"><?php echo e($row["PTJName"]); ?></h3>
                        <p class="ptj-code"><?php echo e($row["PTJCode"]); ?></p>
                        <div class="ptj-line"><span>Representative</span><strong class="ptj-rep"><?php echo e($row["Representative"]); ?></strong></div>
                        <div class="ptj-line"><span>Advertisements</span><strong><?php echo $row["TotalJobs"]; ?> <?php echo $row["TotalJobs"] == 1 ? "job" : "jobs"; ?></strong></div>
                        <button type="button" class="btn-manage" value="<?php echo $row["PTJID"]; ?>">Manage PTJ details <svg viewBox="0 0 24 24"><path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg></button>
                    </div>
                    <?php } ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Register / manage PTJ popup -->
    <div class="popup" id="popupPtj">
        <form class="popup-box" method="post" action="admin_ptj_management.php">
            <input type="hidden" name="action" id="ptjAction" value="add">
            <input type="hidden" name="ptj_id" id="ptjId">

            <div class="popup-head">
                <div>
                    <small>EARN &amp; LEARN</small>
                    <h2 id="ptjTitle">Register PTJ department</h2>
                </div>
                <button type="button" class="close-x close-popup"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>

            <div class="popup-body">
                <label for="ptjName">Department name</label>
                <input type="text" name="ptj_name" id="ptjName" maxlength="50" required>

                <label for="ptjCode">PTJ code</label>
                <input type="text" name="ptj_code" id="ptjCode" required>

                <label for="ptjRep">Authorised representative</label>
                <input type="text" name="representative" id="ptjRep" required>

                <div id="statusBox">
                    <label for="ptjStatus">Status</label>
                    <select name="ptj_status" id="ptjStatus">
                        <option>Registered</option>
                        <option>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="popup-foot">
                <button type="button" class="btn-big close-popup">Cancel</button>
                <button type="submit" class="btn-main" id="ptjSubmit">Register department</button>
            </div>
        </form>
    </div>

    <script>
        const popupPtj = document.getElementById("popupPtj");

        // Add a new department
        document.getElementById("openAdd").addEventListener("click", function () {
            document.getElementById("ptjTitle").textContent = "Register PTJ department";
            document.getElementById("ptjAction").value = "add";
            document.getElementById("ptjId").value = "";
            document.getElementById("ptjName").value = "";
            document.getElementById("ptjCode").value = "";
            document.getElementById("ptjRep").value = "";
            document.getElementById("statusBox").style.display = "none";
            document.getElementById("ptjSubmit").textContent = "Register department";
            popupPtj.classList.add("show");
        });

        // Manage a department: the form is filled with the data of the card
        function openManage(card, id) {
            document.getElementById("ptjTitle").textContent = "Manage PTJ department";
            document.getElementById("ptjAction").value = "edit";
            document.getElementById("ptjId").value = id;
            document.getElementById("ptjName").value = card.querySelector(".ptj-name").textContent;
            document.getElementById("ptjCode").value = card.querySelector(".ptj-code").textContent;
            document.getElementById("ptjRep").value = card.querySelector(".ptj-rep").textContent;
            document.getElementById("ptjStatus").value = card.querySelector(".pill").textContent;
            document.getElementById("statusBox").style.display = "block";
            document.getElementById("ptjSubmit").textContent = "Save changes";
            popupPtj.classList.add("show");
        }

        const manageButtons = document.querySelectorAll(".btn-manage");
        for (let i = 0; i < manageButtons.length; i++) {
            manageButtons[i].addEventListener("click", function () {
                openManage(manageButtons[i].closest(".ptj-card"), manageButtons[i].value);
            });
        }

        // Every X and Cancel button closes its popup
        const closeButtons = document.querySelectorAll(".close-popup");
        for (let i = 0; i < closeButtons.length; i++) {
            closeButtons[i].addEventListener("click", function () {
                closeButtons[i].closest(".popup").classList.remove("show");
            });
        }
    </script>
</body>
</html>