<?php
session_start();
require_once __DIR__ . '/config.php';

// Where each role goes after login. Change these names if your teammates use different files.
$pages = array(
    'student'      => 'student/student_dashboard.php',
    'PTJ_EMPLOYEE' => 'PTJ/ptj_dashboard.php',
    'HEPA'         => 'Admin/admin_dashboard.php'
);

// accepts a hashed password or a plain one (data.sql has plain passwords)
function check_password($typed, $saved) {
    return password_verify($typed, $saved) || $typed === $saved;
}

$role = 'student';      // the tab that is selected
$loginId = '';
$error = '';

if (isset($_GET['timeout'])) {
    $error = 'Your session has expired. Please sign in again.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = isset($_POST['role']) ? $_POST['role'] : 'student';
    if (!isset($pages[$role])) { $role = 'student'; }
    $loginId = trim($_POST['login_id']);
    $password = $_POST['password'];
    $idnum = ctype_digit($loginId) ? (int) $loginId : 0;     // for logging in with a number ID

    if ($loginId == '' || $password == '') {
        $error = 'Please enter your ID or email and your password.';
    } else {
        try {
            // 1) find the user in the table that matches the tab
            if ($role == 'student') {
                $st = $pdo->prepare('SELECT * FROM STUDENT WHERE StudentMatric = ? OR Email = ?');
                $st->execute(array($loginId, $loginId));
            } elseif ($role == 'PTJ_EMPLOYEE') {
                $st = $pdo->prepare('SELECT e.*, p.PTJName FROM PTJ_EMPLOYEE e JOIN PTJ p ON p.PTJID = e.PTJID WHERE e.Email = ? OR e.PTJEmployeeID = ?');
                $st->execute(array($loginId, $idnum));
            } else {
                $st = $pdo->prepare('SELECT * FROM HEPA WHERE Email = ? OR HEPAID = ?');
                $st->execute(array($loginId, $idnum));
            }
            $user = $st->fetch();

            // 2) check the password
            if (!$user || !check_password($password, $user['Password'])) {
                $error = 'Wrong ID, email or password.';
            } else {
                // 3) save the login in the session
                session_regenerate_id(true);
                $_SESSION['role'] = $role;
                if ($role == 'student') {
                    $_SESSION['uid'] = $user['StudentMatric'];
                    $_SESSION['user_id'] = $user['StudentMatric'];
                    $_SESSION['user_name'] = $user['StudentName'];
                } elseif ($role == 'PTJ_EMPLOYEE') {
                    $_SESSION['user_id'] = $user['PTJEmployeeID'];
                    $_SESSION['ptj_employee_id'] = $user['PTJEmployeeID'];
                    $_SESSION['ptj_id'] = $user['PTJID'];
                    $_SESSION['ptj_name'] = $user['PTJName'];
                    $_SESSION['user_name'] = $user['PTJEmployeeName'];
                } else {
                    $_SESSION['user_id'] = $user['HEPAID'];
                    $_SESSION['hepa_id'] = $user['HEPAID'];
                    $_SESSION['user_name'] = $user['AdminName'];
                }
                header('Location: ' . $pages[$role]);
                exit;
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'Something went wrong. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - Earn &amp; Learn UTeM</title>
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
<div class="auth-split">
    <aside class="brand-panel">
        <div class="brand-top">
            <div class="brand-badge-box">EL</div>
            <div>
                <div class="brand-name">EARN &amp; LEARN</div>
                <div class="brand-caption">UTeM Student Job Portal</div>
            </div>
        </div>
        <div class="community-pill">UTeM community only</div>
        <div class="brand-hero">
            <h1>Campus opportunities, <span>within your reach.</span></h1>
            <p>A secure, centralised platform connecting UTeM students with trusted part-time roles across university departments.</p>
        </div>
        <div class="security-box">
            <div class="security-title">Secure role-based access</div>
            <p>Your account is protected and access is limited to your authorised workspace.</p>
        </div>
    </aside>

    <main class="form-panel">
        <div class="form-box">
            <div class="welcome-tag">WELCOME BACK</div>
            <h2>Sign in to your account</h2>
            <p class="form-sub">Use your UTeM student or staff credentials.</p>

            <!-- choose who you are -->
            <div class="tabs">
                <button type="button" data-role="student">Student</button>
                <button type="button" data-role="PTJ_EMPLOYEE">PTJ Representative</button>
                <button type="button" data-role="HEPA">HEPA Admin</button>
            </div>

            <?php if ($error != '') { ?>
                <div class="auth-alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php } ?>

            <form method="post" action="login.php">
                <input type="hidden" name="role" id="role" value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">

                <div class="field-group">
                    <label for="login_id" id="idLabel">UTeM student ID or email</label>
                    <input type="text" id="login_id" name="login_id" value="<?= htmlspecialchars($loginId, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="field-group">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <button type="button" class="toggle-pass-btn" id="togglePassword">Show</button>
                    </div>
                </div>

                <div class="options-row">
                    <label class="remember-label"><input type="checkbox" name="remember_me"> Remember me</label>
                    <a href="#" id="forgot">Forgot password?</a>
                </div>

                <button type="submit" class="btn-signin">Sign in securely &rarr;</button>
            </form>

            <p class="bottom-register">New Student / PTJ staff? <a href="register.php">Register here</a></p>
            <p class="bottom-register">Need help accessing your account? Contact <b>HEPA UTeM</b></p>
        </div>
    </main>
</div>

<script src="login.js"></script>
<script>
    // the text that changes for each tab: [label, placeholder]
    var texts = {
        student:      ['UTeM student ID or email', 'e.g. B032310245'],
        PTJ_EMPLOYEE: ['UTeM staff ID or email', 'e.g. name@utem.edu.my'],
        HEPA:         ['UTeM staff ID or email', 'e.g. name@utem.edu.my']
    };
    var tabs = document.querySelectorAll('.tabs button');
    var roleInput = document.getElementById('role');

    function pick(role) {
        roleInput.value = role;
        for (var i = 0; i < tabs.length; i++) {
            tabs[i].className = (tabs[i].dataset.role == role) ? 'on' : '';
        }
        document.getElementById('idLabel').textContent = texts[role][0];
        document.getElementById('login_id').placeholder = texts[role][1];
    }
    for (var i = 0; i < tabs.length; i++) {
        tabs[i].onclick = function () { pick(this.dataset.role); };
    }
    pick(roleInput.value);

    document.getElementById('forgot').onclick = function (e) {
        e.preventDefault();
        alert('Please contact HEPA UTeM to reset your password.');
    };
</script>
</body>
</html>
