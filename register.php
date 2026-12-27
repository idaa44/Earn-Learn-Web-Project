<?php
session_start();
require_once __DIR__ . '/config.php';

// Redirect if already signed in as PTJ staff
if (
    isset($_SESSION['user_role'], $_SESSION['ptj_employee_id'], $_SESSION['ptj_id'])
    && $_SESSION['user_role'] === 'PTJ_EMPLOYEE'
) {
    header('Location: PTJ/ptj_dashboard.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';
$ptjList = [];

$formData = [
    'ptj_id' => '',
    'employee_name' => '',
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
    $formData['employee_name'] = trim($_POST['employee_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $error = 'Invalid request token. Please refresh and try again.';
    } elseif ($formData['ptj_id'] === '' || $formData['employee_name'] === '' || $formData['email'] === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = 'Password and confirmation password do not match.';
    } else {
        try {

            // Confirm selected PTJ exists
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
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $pdo->prepare("
                    INSERT INTO `PTJ_EMPLOYEE` (`PTJID`, `PTJEmployeeName`, `Email`, `Password`)
                    VALUES (:ptj_id, :employee_name, :email, :password)
                ");
                $insertStmt->execute([
                    ':ptj_id' => (int) $formData['ptj_id'],
                    ':employee_name' => $formData['employee_name'],
                    ':email' => $formData['email'],
                    ':password' => $hashedPassword,
                ]);

                // Rotate CSRF token after successful registration
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $success = 'Registration successful! You can now log in.';
                $formData = [
                    'ptj_id' => '',
                    'employee_name' => '',
                    'email' => '',
                ];
              }
            }
        } catch (PDOException $e) {
            error_log('Register PTJ staff error: ' . $e->getMessage());
            $error = 'Error occurred while saving registration record.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register PTJ Staff Account — Earn &amp; Learn UTeM</title>
  <link rel="stylesheet" href="css/auth.css">
</head>
<body>
  <main class="register-wrapper">
    <section class="register-card">
      <div class="register-header">
        <h1>Register PTJ Staff</h1>
        <p>Earn &amp; Learn PTJ Portal — UTeM</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <?php if ($success !== ''): ?>
        <div class="alert-success">
          <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
          <a href="login.php">Go to Login</a>
        </div>
      <?php endif; ?>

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
        <div class="register-card">
          <div class="welcome-tag">PTJ REGISTRATION</div>
          <h2 class="auth-title">Register PTJ Staff</h2>
          <p class="auth-subtitle">Earn &amp; Learn PTJ Portal &mdash; UTeM</p>
          
          <form method="POST" action="register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
          <label for="ptj_id">Pusat Tanggungjawab (PTJ)</label>
          <select id="ptj_id" name="ptj_id" required>
            <option value="">-- Choose PTJ --</option>
            <?php foreach ($ptjList as $ptj): ?>
              <option
                value="<?= (int) $ptj['PTJID'] ?>"
                <?= (string) $formData['ptj_id'] === (string) $ptj['PTJID'] ? 'selected' : '' ?>
              >
                <?= htmlspecialchars($ptj['PTJName'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="employee_name">Staff Full Name</label>
          <input
            type="text"
            id="employee_name"
            name="employee_name"
            value="<?= htmlspecialchars($formData['employee_name'], ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Contoh: Nurul Huda binti Ahmad"
            required
          >
        </div>

        <div class="form-group">
          <label for="email"> PTJ Email</label>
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

        </div>
      </main>
    </div>

    

      <div class="register-footer">
        <span>Already have an account?</span>
        <a href="login.php">Log in here</a>
      </div>
    </section>
  </main>

  <script src="login.js"></script>
</body>
</html>