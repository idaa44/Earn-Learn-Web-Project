<?php
mysqli_report(MYSQLI_REPORT_OFF);

// Connect to the database (XAMPP default login)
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

$message = "";
$error = "";

if (isset($_GET["msg"]) && $_GET["msg"] == "saved") {
    $message = "Profile updated.";
}
if (isset($_GET["msg"]) && $_GET["msg"] == "password") {
    $message = "Password changed.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_POST["action"] == "profile") {
        $name = clean($conn, $_POST["full_name"]);
        $email = clean($conn, $_POST["email"]);
        $phone = clean($conn, $_POST["phone"]);

        if ($name == "" || $email == "") {
            $error = "Please fill in your name and email.";
        } else {
            $ok = mysqli_query($conn, "UPDATE HEPA SET AdminName = '$name', Email = '$email', PhoneNumber = '$phone' WHERE HEPAID = $adminId");
            if ($ok) {
                header("Location: admin_profile.php?msg=saved");
                exit;
            }
            $error = "That email is already used by another account.";
        }
    } else {
        $current = $_POST["current_password"];
        $new = $_POST["new_password"];
        $confirm = $_POST["confirm_password"];

        if (!password_verify($current, $admin["Password"])) {
            $error = "The current password is not correct.";
        } elseif (strlen($new) < 6) {
            $error = "The new password must be at least 6 characters.";
        } elseif ($new != $confirm) {
            $error = "The new passwords do not match.";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE HEPA SET Password = '$hash', PasswordChangedAt = NOW() WHERE HEPAID = $adminId");
            header("Location: admin_profile.php?msg=password");
            exit;
        }
    }
}

// "Last changed 42 days ago"
if ($admin["PasswordChangedAt"] == null) {
    $changedText = "Password has not been changed yet";
} else {
    $days = floor((time() - strtotime($admin["PasswordChangedAt"])) / 86400);
    $changedText = "Last changed $days days ago";
    if ($days == 0) {
        $changedText = "Last changed today";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile | Earn &amp; Learn</title>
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
                    <li><a href="admin_report_and_statistics.php"><svg viewBox="0 0 24 24"><path d="M4 20V4M4 20h16M9 20v-8M14 20V8M19 20v-5"/></svg>Reports &amp; Statistics</a></li>
                    <li><a href="admin_notifications.php"><svg viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg>Notifications<?php if ($unread > 0) { ?><span class="badge"><?php echo $unread; ?></span><?php } ?></a></li>
                    <li><a href="admin_profile.php" class="active"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>Admin Profile</a></li>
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
                        <p class="small-title">ACCOUNT MANAGEMENT</p>
                        <h1>Profile information</h1>
                        <p class="subtitle">Review and update the information connected to your account.</p>
                    </div>
                </div>

                <?php if ($message != "") { ?>
                <div class="notice notice-ok"><?php echo e($message); ?></div>
                <?php } ?>
                <?php if ($error != "") { ?>
                <div class="notice notice-error"><?php echo e($error); ?></div>
                <?php } ?>

                <div class="profile-grid">
                    <div class="card profile-left">
                        <div class="big-avatar"><?php echo e($initials); ?></div>
                        <h2><?php echo e($admin["AdminName"]); ?></h2>
                        <p class="profile-role">HEPA Administrator</p>
                        <span class="pill <?php echo strtolower($admin["Status"]); ?>"><?php echo e($admin["Status"]); ?> account</span>
                    </div>

                    <div class="card profile-right">
                        <div class="details-head">
                            <div>
                                <h2>Personal details</h2>
                                <p>Keep your contact information current.</p>
                            </div>
                            <button type="button" class="btn-big" id="openProfile"><svg viewBox="0 0 24 24"><path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg>Edit profile</button>
                        </div>

                        <div class="field-grid">
                            <div class="field"><small>FULL NAME</small><p><?php echo e($admin["AdminName"]); ?></p></div>
                            <div class="field"><small>UTEM ID</small><p><?php echo e($admin["UTeMID"]); ?></p></div>
                            <div class="field"><small>EMAIL ADDRESS</small><p><?php echo e($admin["Email"]); ?></p></div>
                            <div class="field"><small>DEPARTMENT / UNIT</small><p>Hal Ehwal Pelajar dan Alumni</p></div>
                            <div class="field"><small>CONTACT NUMBER</small><p><?php echo e($admin["PhoneNumber"]); ?></p></div>
                            <div class="field"><small>ACCOUNT ROLE</small><p>HEPA Administrator</p></div>
                        </div>

                        <div class="security">
                            <svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg>
                            <div>
                                <strong>Password &amp; security</strong>
                                <small><?php echo $changedText; ?></small>
                            </div>
                            <button type="button" class="btn-big" id="openPassword">Change password</button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit profile popup -->
    <div class="popup" id="popupProfile">
        <form class="popup-box" method="post" action="admin_profile.php">
            <input type="hidden" name="action" value="profile">
            <div class="popup-head">
                <div>
                    <small>EARN &amp; LEARN</small>
                    <h2>Edit profile</h2>
                </div>
                <button type="button" class="close-x close-popup"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="popup-body">
                <label for="profileName">Full name</label>
                <input type="text" name="full_name" id="profileName" value="<?php echo e($admin["AdminName"]); ?>" required>

                <label for="profileEmail">Email address</label>
                <input type="email" name="email" id="profileEmail" value="<?php echo e($admin["Email"]); ?>" required>

                <label for="profilePhone">Contact number</label>
                <input type="text" name="phone" id="profilePhone" value="<?php echo e($admin["PhoneNumber"]); ?>">
            </div>
            <div class="popup-foot">
                <button type="button" class="btn-big close-popup">Cancel</button>
                <button type="submit" class="btn-main">Save changes</button>
            </div>
        </form>
    </div>

    <!-- Change password popup -->
    <div class="popup" id="popupPassword">
        <form class="popup-box" method="post" action="admin_profile.php">
            <input type="hidden" name="action" value="password">
            <div class="popup-head">
                <div>
                    <small>EARN &amp; LEARN</small>
                    <h2>Change password</h2>
                </div>
                <button type="button" class="close-x close-popup"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="popup-body">
                <label for="currentPassword">Current password</label>
                <input type="password" name="current_password" id="currentPassword" required>

                <label for="newPassword">New password</label>
                <input type="password" name="new_password" id="newPassword" required>

                <label for="confirmPassword">Confirm new password</label>
                <input type="password" name="confirm_password" id="confirmPassword" required>
            </div>
            <div class="popup-foot">
                <button type="button" class="btn-big close-popup">Cancel</button>
                <button type="submit" class="btn-main">Change password</button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById("openProfile").addEventListener("click", function () {
            document.getElementById("popupProfile").classList.add("show");
        });

        document.getElementById("openPassword").addEventListener("click", function () {
            document.getElementById("popupPassword").classList.add("show");
        });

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