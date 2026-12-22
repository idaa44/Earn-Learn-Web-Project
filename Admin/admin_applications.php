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

// Approve or Reject from the popup
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $applicationId = (int) $_POST["application_id"];
    $newStatus = $_POST["new_status"];
    if ($newStatus == "Approved" || $newStatus == "Rejected") {
        mysqli_query($conn, "UPDATE APPLICATION SET ApplicationStatus = '$newStatus' WHERE ApplicationID = $applicationId");
    }
    header("Location: admin_applications.php");
    exit;
}

// All applications, newest first
$sql = "SELECT APPLICATION.ApplicationID, APPLICATION.ApplicationDate, APPLICATION.ApplicationStatus,
               APPLICATION.ApplicationDescription, STUDENT.StudentName, STUDENT.StudentMatric,
               STUDENT.Faculty, STUDENT.Programme, JOB_POSTING.JobPosition
        FROM APPLICATION
        JOIN STUDENT ON APPLICATION.StudentMatric = STUDENT.StudentMatric
        JOIN JOB_POSTING ON APPLICATION.JobID = JOB_POSTING.JobID
        ORDER BY APPLICATION.ApplicationDate DESC";
$applications = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Monitoring | Earn &amp; Learn</title>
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
                    <li><a href="admin_applications.php" class="active"><svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>Application Monitoring</a></li>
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
                        <p class="small-title">PLATFORM MONITORING</p>
                        <h1>Application monitoring</h1>
                        <p class="subtitle">Track student applications across every registered PTJ.</p>
                    </div>
                </div>

                <div class="card table-card"><div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>APPLICANT</th>
                                <th>FACULTY &amp; PROGRAMME</th>
                                <th>APPLIED JOB</th>
                                <th>DATE</th>
                                <th>STATUS</th>
                                <th></th>
                                <th class="message-col">MESSAGE</th>
                            </tr>
                        </thead>
                        <tbody id="appBody">
                            <?php if (mysqli_num_rows($applications) == 0) { ?>
                            <tr><td colspan="6" class="empty">No applications yet.</td></tr>
                            <?php } ?>
                            <?php while ($row = mysqli_fetch_assoc($applications)) { ?>
                            <tr>
                                <td><span class="name"><?php echo e($row["StudentName"]); ?></span><span class="matric"><?php echo e($row["StudentMatric"]); ?></span></td>
                                <td><span class="faculty"><?php echo e($row["Faculty"]); ?></span><span class="programme"><?php echo e($row["Programme"]); ?></span></td>
                                <td><?php echo e($row["JobPosition"]); ?></td>
                                <td><?php echo date("j M Y", strtotime($row["ApplicationDate"])); ?></td>
                                <td><span class="pill <?php echo strtolower($row["ApplicationStatus"]); ?>"><?php echo e($row["ApplicationStatus"]); ?></span></td>
                                <td><button type="button" class="btn btn-review" value="<?php echo $row["ApplicationID"]; ?>">Review</button></td>
                                <td class="message-col"><?php echo e($row["ApplicationDescription"]); ?></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div></div>
            </main>
        </div>
    </div>

    <!-- Review popup -->
    <div class="popup" id="popupReview">
        <form class="popup-box" method="post" action="admin_applications.php">
            <input type="hidden" name="application_id" id="applicationId">

            <div class="popup-head">
                <div>
                    <small>EARN &amp; LEARN</small>
                    <h2>Review application</h2>
                </div>
                <button type="button" class="close-x close-popup"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>

            <div class="popup-body">
                <p><strong>Applicant:</strong> <span id="pName"></span> (<span id="pMatric"></span>)</p>
                <p><strong>Faculty:</strong> <span id="pFaculty"></span></p>
                <p><strong>Applied job:</strong> <span id="pJob"></span></p>
                <p><strong>Date applied:</strong> <span id="pDate"></span></p>
                <p><strong>Status:</strong> <span id="pStatus" class="pill"></span></p>
                <div class="message-box" id="pMessage"></div>
            </div>

            <div class="popup-foot">
                <button type="button" class="btn-big close-popup">Close</button>
                <div class="button-group" id="pendingButtons">
                    <button type="submit" name="new_status" value="Rejected" class="btn-big">Reject</button>
                    <button type="submit" name="new_status" value="Approved" class="btn-main">Approve</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        const popupReview = document.getElementById("popupReview");
        const pendingButtons = document.getElementById("pendingButtons");
        const reviewButtons = document.querySelectorAll(".btn-review");

        // Fill the popup with the data of one row, then show it
        function openReview(row, id) {
            const status = row.querySelector(".pill").textContent;
            const faculty = row.querySelector(".faculty").textContent;
            const programme = row.querySelector(".programme").textContent;

            document.getElementById("applicationId").value = id;
            document.getElementById("pName").textContent = row.querySelector(".name").textContent;
            document.getElementById("pMatric").textContent = row.querySelector(".matric").textContent;
            document.getElementById("pFaculty").textContent = `${faculty} - ${programme}`;
            document.getElementById("pJob").textContent = row.cells[2].textContent;
            document.getElementById("pDate").textContent = row.cells[3].textContent;
            document.getElementById("pMessage").textContent = row.cells[6].textContent;

            const pStatus = document.getElementById("pStatus");
            pStatus.textContent = status;
            pStatus.className = "pill " + status.toLowerCase();

            // Approve and Reject only for pending applications
            if (status === "Pending") {
                pendingButtons.style.display = "flex";
            } else {
                pendingButtons.style.display = "none";
            }

            popupReview.classList.add("show");
        }

        // Connect every Review button to the popup
        for (let i = 0; i < reviewButtons.length; i++) {
            reviewButtons[i].addEventListener("click", function () {
                openReview(reviewButtons[i].closest("tr"), reviewButtons[i].value);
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