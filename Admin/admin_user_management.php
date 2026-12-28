<?php
require __DIR__ . "/../includes/db_admin.php";

$error = "";
$resetInfo = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"];
    $role = $_POST["role"];
    $name = clean($conn, $_POST["full_name"] ?? "");
    $faculty = clean($conn, $_POST["faculty"] ?? "");
    $key = clean($conn, $_POST["key"] ?? "");

    // Which table the role belongs to
    if ($role == "Student") {
        $table = "STUDENT";
        $keyColumn = "StudentMatric";
        $nameColumn = "StudentName";
    } elseif ($role == "PTJ Representative") {
        $table = "PTJ_EMPLOYEE";
        $keyColumn = "PTJEmployeeID";
        $nameColumn = "PTJEmployeeName";
    } else {
        $table = "HEPA";
        $keyColumn = "HEPAID";
        $nameColumn = "AdminName";
    }

    if ($action == "create") {
        $utemId = clean($conn, $_POST["utem_id"]);
        $email = $role == "Student" ? strtolower($utemId) . "@student.utem.edu.my" : strtolower($utemId);
        $password = password_hash("password", PASSWORD_DEFAULT);

        if ($name == "" || $utemId == "" || ($role != "Student" && !preg_match('/^[^@\s]+@utem\.edu\.my$/', $email))) {
            $error = "Enter the full name, and a matric number (student) or @utem.edu.my email (staff).";
        } else {
            if ($role == "Student") {
                $ok = mysqli_query($conn, "INSERT INTO STUDENT (StudentMatric, StudentName, Email, Faculty, PhoneNumber, Password, Programme) VALUES ('$utemId', '$name', '$email', '$faculty', '-', '$password', '-')");
            } elseif ($role == "PTJ Representative") {
                // The PTJ is found with the code typed in Faculty / unit (PTJ 1 if not found)
                $result = mysqli_query($conn, "SELECT PTJID FROM PTJ WHERE PTJCode = '$faculty'");
                $ptjId = 1;
                if (mysqli_num_rows($result) > 0) {
                    $ptjId = mysqli_fetch_assoc($result)["PTJID"];
                }
                $ok = mysqli_query($conn, "INSERT INTO PTJ_EMPLOYEE (PTJID, PTJEmployeeName, Email, PhoneNumber, Password, Faculty) VALUES ($ptjId, '$name', '$email', '-', '$password', '$faculty')");
            } else {
                $ok = mysqli_query($conn, "INSERT INTO HEPA (AdminName, Email, PhoneNumber, Password) VALUES ('$name', '$email', '-', '$password')");
            }

            if ($ok) {
                header("Location: admin_user_management.php");
                exit;
            }
            $error = "The account could not be created. The matric number or email may already exist.";
        }
    } elseif ($action == "edit") {
        $sql = "UPDATE $table SET $nameColumn = '$name' WHERE $keyColumn = '$key'";
        if ($role != "HEPA Administrator") {
            $sql = "UPDATE $table SET $nameColumn = '$name', Faculty = '$faculty' WHERE $keyColumn = '$key'";
        }
        mysqli_query($conn, $sql);
        header("Location: admin_user_management.php");
        exit;
    } elseif ($action == "reset") {
        // Give a random temporary password and show it once to HEPA
        $temp = bin2hex(random_bytes(4));
        $hash = password_hash($temp, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE $table SET Password = '$hash' WHERE $keyColumn = '$key'");
        $resetInfo = "Temporary password for " . ($_POST["reset_name"] ?? "user") . ": " . $temp . " (shown once). Ask them to change it in their profile.";
    } elseif ($action == "toggle") {
        // An admin cannot deactivate their own account
        if (!($role == "HEPA Administrator" && $key == $adminId)) {
            mysqli_query($conn, "UPDATE $table SET Status = IF(Status = 'Active', 'Inactive', 'Active') WHERE $keyColumn = '$key'");
        }
        header("Location: admin_user_management.php");
        exit;
    }
}

// Students, PTJ representatives and admins in one list
$sql = "SELECT * FROM (SELECT 'Student' AS Role, StudentMatric AS UserKey, StudentMatric AS UtemId, StudentName AS FullName, Email, Faculty, Status FROM STUDENT
        UNION ALL
        SELECT 'PTJ Representative', PTJEmployeeID, PTJEmployeeID, PTJEmployeeName, Email, Faculty, Status FROM PTJ_EMPLOYEE
        UNION ALL
        SELECT 'HEPA Administrator', HEPAID, HEPAID, AdminName, Email, 'HEPA', Status FROM HEPA) AS u
        ORDER BY Status = 'Pending' DESC";   // accounts waiting for approval come first
$users = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Earn &amp; Learn</title>

    <link rel="stylesheet" href="../css/admin.css">
</head>

<body class="page-user_management">
    <div id="wrapper">

        <!-- Sidebar menu -->
        <aside id="sidebar">
            <div class="brand">
                <div class="logo"><?= icon('briefcase') ?></div>
                <div>
                    <h2>EARN &amp; LEARN</h2>
                    <p>UTeM Student Job Portal</p>
                </div>
            </div>

            <p class="menu-title">ADMINISTRATION</p>
            <nav>
                <ul>
                    <li><a href="admin_dashboard.php"><?= icon('dashboard') ?>Dashboard</a></li>
                    <li><a href="admin_user_management.php" class="active"><?= icon('users') ?>User Management</a></li>
                    <li><a href="admin_ptj_management.php"><?= icon('building') ?>PTJ Management</a></li>
                    <li><a href="admin_job_monitoring.php"><?= icon('briefcase') ?>Job Monitoring</a></li>
                    <li><a href="admin_applications.php"><?= icon('applications') ?>Application Monitoring</a></li>
                    <li><a href="admin_report_and_statistics.php"><?= icon('reports') ?>Reports &amp; Statistics</a></li>
                    <li><a href="admin_notifications.php"><?= icon('notifications') ?>Notifications<?php if ($unread > 0) { ?><span class="badge"><?php echo $unread; ?></span><?php } ?></a></li>
                    <li><a href="admin_profile.php"><?= icon('profile') ?>Admin Profile</a></li>
                </ul>
            </nav>

            <div class="side-bottom">
                <a href="../logout.php" class="logout"><?= icon('logout') ?>Log out</a>
                <p class="version">Earn &amp; Learn v1.0</p>
            </div>
        </aside>

        <div id="content">
            <!-- Top bar -->
            <header>
                <span class="where">HEPA Central Administration</span>
                <div class="header-right">
                    <a href="admin_notifications.php" class="bell"><?= icon('notifications') ?><?php if ($unread > 0) { ?><span class="badge"><?php echo $unread; ?></span><?php } ?></a>
                    <a href="admin_profile.php" class="admin">
                        <span class="avatar"><?php echo e($initials); ?></span>
                        <div>
                            <strong><?php echo e($admin["AdminName"]); ?></strong>
                            <small>HEPA Administrator</small>
                        </div>
                        <?= icon('chevron') ?>
                    </a>
                </div>
            </header>

            <main>
                <div class="page-top">
                    <div>
                        <p class="small-title">USER &amp; ACCESS MANAGEMENT</p>
                        <h1>Registered users</h1>
                        <p class="subtitle">Manage student, PTJ representative, and administrator accounts.</p>
                    </div>
                    <button type="button" class="btn-main" id="openCreate"><?= icon('plus') ?>Create account</button>
                </div>

                <?php if ($resetInfo != "") { ?>
                <div class="notice" role="status"><strong><?php echo e($resetInfo); ?></strong></div>
                <?php } ?>
                <?php if ($error != "") { ?>
                <div class="notice notice-error"><?php echo e($error); ?></div>
                <?php } ?>

                <div class="card filter-bar">
                    <div class="search-box">
                        <?= icon('search') ?>
                        <input type="text" id="searchBox" placeholder="Search name or ID...">
                    </div>
                    <select id="roleFilter">
                        <option value="">All roles</option>
                        <option>Student</option>
                        <option>PTJ Representative</option>
                        <option>HEPA Administrator</option>
                    </select>
                </div>

                <div class="card table-card"><div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>ID</th>
                                <th>ROLE</th>
                                <th>FACULTY / UNIT</th>
                                <th>STATUS</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="userBody">
                            <?php while ($row = mysqli_fetch_assoc($users)) { ?>
                            <tr>
                                <td><span class="name"><?php echo e($row["FullName"]); ?></span><span class="small"><?php echo e($row["Email"]); ?></span></td>
                                <td class="utem-id"><?php echo e($row["UtemId"]); ?></td>
                                <td class="role"><?php echo e($row["Role"]); ?></td>
                                <td class="faculty"><?php echo e($row["Faculty"]); ?></td>
                                <td><span class="pill <?php echo strtolower($row["Status"]); ?>"><?php echo e($row["Status"]); ?></span></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="icon-btn btn-reset" value="<?php echo e($row["UserKey"]); ?>" title="Reset password">Reset</button>
                                        <button type="button" class="icon-btn btn-edit" value="<?php echo e($row["UserKey"]); ?>" title="Edit"><?= icon('edit') ?></button>
                                        <?php if (!($row["Role"] == "HEPA Administrator" && $row["UserKey"] == $adminId)) { ?>
                                            <?php if ($row["Status"] == "Active") { ?>
                                            <button type="button" class="icon-btn btn-toggle" value="<?php echo e($row["UserKey"]); ?>" title="Deactivate"><?= icon('x') ?></button>
                                            <?php } else { ?>
                                            <button type="button" class="icon-btn btn-toggle" value="<?php echo e($row["UserKey"]); ?>" title="Activate"><?= icon('check') ?></button>
                                            <?php } ?>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div></div>
            </main>
        </div>
    </div>

    <!-- Create / edit account popup -->
    <div class="popup" id="popupUser">
        <form class="popup-box" method="post" action="admin_user_management.php">
            <input type="hidden" name="action" id="userAction" value="create">
            <input type="hidden" name="key" id="userKey">
            <input type="hidden" name="role" id="roleHidden" value="Student">

            <div class="popup-head">
                <div>
                    <small>EARN &amp; LEARN</small>
                    <h2 id="userTitle">Create user account</h2>
                </div>
                <button type="button" class="close-x close-popup"><?= icon('x') ?></button>
            </div>

            <div class="popup-body">
                <label for="fullName">Full name</label>
                <input type="text" name="full_name" id="fullName" required>

                <label for="utemId">Matric number (student) or UTeM email (staff)</label>
                <input type="text" name="utem_id" id="utemId" required>

                <div class="two-columns">
                    <div>
                        <label for="roleSelect">Account role</label>
                        <select id="roleSelect">
                            <option>Student</option>
                            <option>PTJ Representative</option>
                            <option>HEPA Administrator</option>
                        </select>
                    </div>
                    <div>
                        <label for="faculty">Faculty / unit</label>
                        <input type="text" name="faculty" id="faculty" value="FTMK">
                    </div>
                </div>
            </div>

            <div class="popup-foot">
                <button type="button" class="btn-big close-popup">Cancel</button>
                <button type="submit" class="btn-main" id="userSubmit">Create account</button>
            </div>
        </form>
    </div>

    <!-- Activate / deactivate -->
    <form id="toggleForm" method="post" action="admin_user_management.php">
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="role" id="toggleRole">
        <input type="hidden" name="key" id="toggleKey">
    </form>

    <script src="js/admin_user_management.js"></script>
<script src="../js/validate.js"></script>
</body>
</html>