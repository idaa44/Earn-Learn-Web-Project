<?php
session_start();
require_once __DIR__ . '/config.php';

// Redirect if already signed in as PTJ staff
if (isset($_SESSION['user_role'])) {
  if ($_SESSION['user_role'] === 'PTJ_EMPLOYEE' && isset($_SESSION['ptj_employee_id'], $_SESSION['ptj_id'])) {
      header('Location: PTJ/ptj_dashboard.php');
      exit;
  }
  if ($_SESSION['user_role'] === 'STUDENT' && isset($_SESSION['student_id'])) {
      header('Location: student/student_dashboard.php');
      exit;
  }
  if ($_SESSION['user_role'] === 'HEPA' && isset($_SESSION['hepa_id'])) {
      header('Location: Admin/admin_dashboard.php');
      exit;
  }
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$allowedRoles = ['STUDENT', 'PTJ_EMPLOYEE', 'HEPA'];
$role = $_POST['role'] ?? ($_GET['role'] ?? 'STUDENT');
if (!in_array($role, $allowedRoles, true)) {
    $role = 'STUDENT';
}

$error = '';
$success = '';
$ptjList = [];

$formData = [
    'ptj_id' => '',
    'student_no' => '',
    'full_name' => '',
    'email' => '', 'phone' => '',
];

try {
    $ptjStmt = $pdo->query("SELECT `PTJID`, `PTJName` FROM `PTJ` ORDER BY `PTJName` ASC");
    $ptjList = $ptjStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Register PTJ list error: ' . $e->getMessage());
    $error = 'Failed to load PTJ list from database.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $formData['ptj_id'] = trim($_POST['ptj_id'] ?? '');
    $formData['student_no'] = strtoupper(trim($_POST['student_no'] ?? ''));
    $formData['full_name'] = trim($_POST['full_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $missingRequired =
        $formData['full_name'] === '' ||
        $formData['email'] === '' ||
        $password === '' ||
        $confirmPassword === '' ||
        ($role === 'PTJ_EMPLOYEE' && $formData['ptj_id'] === '') ||
        ($role === 'STUDENT' && $formData['student_no'] === '');

    if (!hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $error = 'Invalid request token. Please refresh and try again.';
    } elseif ($missingRequired) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = 'Password and confirmation password do not match.';
    } else {
        try {
          $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

          if ($role === 'PTJ_EMPLOYEE') {
            $ptjCheck = $pdo->prepare("SELECT `PTJID` FROM `PTJ` WHERE `PTJID` = :ptj_id LIMIT 1");
            $ptjCheck->execute([':ptj_id' => (int) $formData['ptj_id']]);

            if (!$ptjCheck->fetch()) {
                $error = 'Invalid PTJ selected.';
            } 
            else {
            // Check if the email already exists in the PTJ_EMPLOYEE table
            $checkStmt = $pdo->prepare("SELECT `PTJEmployeeID` FROM `PTJ_EMPLOYEE` WHERE `Email` = :email LIMIT 1");
            $checkStmt->execute([':email' => $formData['email']]);

            if ($checkStmt->fetch()) {
                $error = 'This email is already registered in the PTJ system.';
            } else {
                $insertStmt = $pdo->prepare("
                    INSERT INTO `PTJ_EMPLOYEE` (`PTJID`, `PTJEmployeeName`, `Email`, `Password`)
                    VALUES (:ptj_id, :employee_name, :email, :password)
                ");
                $insertStmt->execute([
                    ':ptj_id' => (int) $formData['ptj_id'],
                    ':employee_name' => $formData['full_name'],
                    ':email' => $formData['email'],
                    ':password' => $hashedPassword,
                ]);
                // Rotate CSRF token after successful registration
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $success = 'PTJ Staff registration successful! You can now log in.';         
              }
            }
          } elseif ($role === 'STUDENT') {
                // Semak & sesuaikan nama table/column STUDENT jika berbeza dalam earn&learndb
                $checkStmt = $pdo->prepare("
                    SELECT `StudentMatric` FROM `STUDENT`
                    WHERE `Email` = :email OR `StudentMatric` = :matric_no
                    LIMIT 1
                ");
                $checkStmt->execute([
                    ':email'     => $formData['email'],
                    ':matric_no' => $formData['student_no'],
                ]);

                if ($checkStmt->fetch()) {
                    $error = 'This student email or ID is already registered.';
                } else {
                    $insertStmt = $pdo->prepare("
                        INSERT INTO `STUDENT` (`StudentMatric`, `StudentName`, `Email`, `Password`)
                        VALUES (:matric_no, :student_name, :email, :password)
                    ");
                    $insertStmt->execute([
                        ':matric_no'    => $formData['student_no'],
                        ':student_name' => $formData['full_name'],
                        ':email'        => $formData['email'],
                        ':password'     => $hashedPassword,
                    ]);
                    $success = 'Student registration successful! You can now log in.';
                }
            } else {
                // Semak & sesuaikan nama table/column HEPA_ADMIN jika berbeza dalam earn&learndb
                $checkStmt = $pdo->prepare("SELECT `HEPAID` FROM `HEPA` WHERE `Email` = :email LIMIT 1");
                $checkStmt->execute([':email' => $formData['email']]);

                if ($checkStmt->fetch()) {
                    $error = 'This HEPA Admin email is already registered.';
                } else {
                    $insertStmt = $pdo->prepare("
                        INSERT INTO `HEPA` (`AdminName`, `Email`, `Password`)
                        VALUES (:admin_name, :email, :password)
                    ");
                    $insertStmt->execute([
                        ':admin_name' => $formData['full_name'],
                        ':email'      => $formData['email'],
                        ':password'   => $hashedPassword,
                    ]);
                    $success = 'HEPA Admin registration successful! You can now log in.';
                }
            }
        
            if ($error === '' && $success !== '') {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $formData = [
                    'ptj_id'     => '',
                    'student_no' => '',
                    'full_name'  => '',
                    'email'      => '',
                ];
            }
        } catch (PDOException $e) {
            error_log('Register PTJ staff error: ' . $e->getMessage());
            $error = 'Error occurred while saving registration record.';
    
            }
    }
}

$roleMeta = [
    'STUDENT' => [
        'tag'      => 'STUDENT REGISTRATION',
        'heading'  => 'Register Student',
        'subtitle' => 'Earn & Learn Student Portal — UTeM',
        'nameLbl'  => 'Student Full Name',
        'namePh'   => 'Contoh: Nur Inas binti Tazaruddin',
        'emailLbl' => 'UTeM Student Email',
    ],
    'PTJ_EMPLOYEE' => [
        'tag'      => 'PTJ REGISTRATION',
        'heading'  => 'Register PTJ Staff',
        'subtitle' => 'Earn & Learn PTJ Portal — UTeM',
        'nameLbl'  => 'Staff Full Name',
        'namePh'   => 'Contoh: Nurul Huda binti Ahmad',
        'emailLbl' => 'PTJ Email',
    ],
    'HEPA' => [
        'tag'      => 'HEPA REGISTRATION',
        'heading'  => 'Register HEPA Admin',
        'subtitle' => 'Earn & Learn Admin Portal — UTeM',
        'nameLbl'  => 'Admin Full Name',
        'namePh'   => 'Contoh: Ahmad bin Razak',
        'emailLbl' => 'HEPA Email',
    ],
];
$meta = $roleMeta[$role];

?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register Account — Earn &amp; Learn UTeM</title>
  <link rel="stylesheet" href="css/auth.css">
</head>
<body>
  <div class="auth-split">
    <aside class="brand-panel">
      <div>
        <a class="back-home" href="index.php">&larr; Back to home</a>
        <div class="brand-top">
          <div class="brand-badge-box">EL</div>
          <div>
            <div class="brand-name">EARN &amp; LEARN</div>
            <div class="brand-sub">UTeM Student Job Portal</div>
          </div>
        </div>
        <div class="community-pill">UTeM community only</div>
        <div class="brand-hero">
          <h1>Campus opportunities, <span>within your reach.</span></h1>
          <p>A secure, centralised platform connecting UTeM students with trusted part-time roles across university departments.</p>
        </div>
      </div>
      <div class="brand-footer">Secure role-based access</div>
    </aside>

    <main class="form-panel">
      <div class="form-box">
        <div class="welcome-tag" id="roleTag"><?= htmlspecialchars($meta['tag'], ENT_QUOTES, 'UTF-8') ?></div>
        <h2 class="auth-title" id="roleHeading"><?= htmlspecialchars($meta['heading'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="auth-subtitle" id="roleSubtitle"><?= htmlspecialchars($meta['subtitle'], ENT_QUOTES, 'UTF-8') ?></p>

        <?php if ($error !== ''): ?>
          <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
          <div class="alert-success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            <a href="login.php">Go to Login</a>
          </div>
        <?php endif; ?>

        <div class="tabs" role="tablist" aria-label="Account role">
          <button type="button" data-role="STUDENT" class="<?= $role === 'STUDENT' ? 'on' : '' ?>">Student</button>
          <button type="button" data-role="PTJ_EMPLOYEE" class="<?= $role === 'PTJ_EMPLOYEE' ? 'on' : '' ?>">PTJ Staff</button>
          <button type="button" data-role="HEPA" class="<?= $role === 'HEPA' ? 'on' : '' ?>">HEPA Admin</button>
        </div>

        <form method="POST" action="register.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">

          <div class="form-group" id="studentNoGroup" <?= ($role ?? '') !== 'STUDENT' ? 'hidden' : '' ?>>
            <label for="student_no">Student ID / Matric No</label>
            <input
              type="text"
              id="student_no"
              name="student_no"
              value="<?= htmlspecialchars($formData['student_no'], ENT_QUOTES, 'UTF-8') ?>"
              placeholder="Contoh: D032510410"
            >
          </div>

          <div class="form-group" id="ptjGroup" <?= ($role ?? '') !== 'PTJ_EMPLOYEE' ? 'hidden' : '' ?>>
            <label for="ptj_id">Pusat Tanggungjawab (PTJ)</label>
            <select id="ptj_id" name="ptj_id">
              <option value="">-- Choose PTJ --</option>
              <?php foreach ($ptjList as $ptj): ?>
                <?php
                  $ptjId = (int) ($ptj['PTJID'] ?? 0);
                  $ptjName = (string) ($ptj['PTJName'] ?? '');
                  $selectedId = (string) ($formData['ptj_id'] ?? '');
                ?>
                <option value="<?= $ptjId ?>" <?= $selectedId === (string) $ptjId ? 'selected' : '' ?>>
                  <?= htmlspecialchars($ptjName, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="full_name" id="nameLabel"><?= htmlspecialchars($meta['nameLbl'], ENT_QUOTES, 'UTF-8') ?></label>
            <input
              type="text"
              id="full_name"
              name="full_name"
              value="<?= htmlspecialchars($formData['full_name'], ENT_QUOTES, 'UTF-8') ?>"
              placeholder="<?= htmlspecialchars($meta['namePh'], ENT_QUOTES, 'UTF-8') ?>"
              required
            >
          </div>

          <div class="form-group">
            <label for="email" id="emailLabel"><?= htmlspecialchars($meta['emailLbl'], ENT_QUOTES, 'UTF-8') ?></label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?= htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') ?>"
              placeholder="contoh@utem.edu.my"
              required
            >
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="password-wrap">
              <input
                type="password"
                id="password"
                name="password"
                placeholder="At least 8 characters"
                autocomplete="new-password"
                required
              >
              <button type="button" class="toggle-pass-btn" id="togglePassword">Show</button>
            </div>
          </div>

          <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input
              type="password"
              id="confirm_password"
              name="confirm_password"
              placeholder="Retype your password"
              autocomplete="new-password"
              required
            >
          </div>

          <button type="submit" class="btn-submit">Register Account</button>
        </form>

        <div class="auth-meta">
          <span>Already have an account?</span>
          <a href="login.php">Log in here</a>
        </div>
      </div>
    </main>
  </div>

  <script>
    const roleConfig = {
      STUDENT: {
        tag: 'STUDENT REGISTRATION',
        heading: 'Register Student',
        subtitle: 'Earn & Learn Student Portal — UTeM',
        nameLbl: 'Student Full Name',
        namePh: 'Contoh: Nur Inas binti Tazaruddin',
        emailLbl: 'UTeM Student Email'
      },
      PTJ_EMPLOYEE: {
        tag: 'PTJ REGISTRATION',
        heading: 'Register PTJ Staff',
        subtitle: 'Earn & Learn PTJ Portal — UTeM',
        nameLbl: 'Staff Full Name',
        namePh: 'Contoh: Nurul Huda binti Ahmad',
        emailLbl: 'PTJ Email'
      },
      HEPA: {
        tag: 'HEPA REGISTRATION',
        heading: 'Register HEPA Admin',
        subtitle: 'Earn & Learn Admin Portal — UTeM',
        nameLbl: 'Admin Full Name',
        namePh: 'Contoh: Ahmad bin Razak',
        emailLbl: 'HEPA Email'
      }
    };

    const tabs = document.querySelectorAll('.tabs button[data-role]');
    const roleInput = document.getElementById('roleInput');
    const ptjGroup = document.getElementById('ptjGroup');
    const studentNoGroup = document.getElementById('studentNoGroup');

    tabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        const r = btn.dataset.role;
        roleInput.value = r;
        tabs.forEach((b) => b.classList.toggle('on', b === btn));

        ptjGroup.hidden = r !== 'PTJ_EMPLOYEE';
        studentNoGroup.hidden = r !== 'STUDENT';

        const cfg = roleConfig[r];
        document.getElementById('roleTag').textContent = cfg.tag;
        document.getElementById('roleHeading').textContent = cfg.heading;
        document.getElementById('roleSubtitle').textContent = cfg.subtitle;
        document.getElementById('nameLabel').textContent = cfg.nameLbl;
        document.getElementById('full_name').placeholder = cfg.namePh;
        document.getElementById('emailLabel').textContent = cfg.emailLbl;
      });
    });

    const toggleBtn = document.getElementById('togglePassword');
    const passInput = document.getElementById('password');
    if (toggleBtn && passInput) {
      toggleBtn.addEventListener('click', () => {
        const isPass = passInput.type === 'password';
        passInput.type = isPass ? 'text' : 'password';
        toggleBtn.textContent = isPass ? 'Hide' : 'Show';
      });
    }
  </script>
</body>
</html>