<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();

// 1) Change photo
if (isset($_POST['save_photo'])) {
    $file = $_FILES['photo'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($file['error'] != 0) {
        flash('Please choose a photo.');
    } elseif (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'))) {
        flash('Only JPG, PNG or WEBP photos are allowed.');
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        flash('The photo must be smaller than 2 MB.');
    } elseif (!getimagesize($file['tmp_name'])) {
        flash('That file is not a real image.');
    } else {
        $newname = 'ptj_' . $myid . '_' . time() . '.' . $ext;
        move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $newname);
        if ($u['ProfileImage'] != '') { @unlink(UPLOAD_DIR . '/' . $u['ProfileImage']); }   // remove the old photo
        run('UPDATE PTJ_EMPLOYEE SET ProfileImage = ? WHERE PTJEmployeeID = ?', array($newname, $myid));
        flash('Photo updated.');
    }
    go('ptj_profile.php');
}

// 2) Edit profile
if (isset($_POST['save_info'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $used = count_of('SELECT COUNT(*) FROM PTJ_EMPLOYEE WHERE Email = ? AND PTJEmployeeID <> ?', array($email, $myid));
    if ($name == '' || $phone == '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Enter your name, a valid email and your phone number.');
    } elseif ($used > 0) {
        flash('That email is already used by another account.');
    } else {
        run('UPDATE PTJ_EMPLOYEE SET PTJEmployeeName = ?, Email = ?, PhoneNumber = ? WHERE PTJEmployeeID = ?', array($name, $email, $phone, $myid));
        $_SESSION['user_name'] = $name;
        flash('Profile saved.');
    }
    go('ptj_profile.php');
}

// 3) Change password
if (isset($_POST['save_password'])) {
    $old = $_POST['old_password'];
    $new = $_POST['new_password'];
    $oldok = password_verify($old, $u['Password']) || $old == $u['Password'];   // second check = old plain-text passwords
    if (!$oldok) {
        flash('Your current password is incorrect.');
    } elseif (strlen($new) < 8) {
        flash('The new password must have at least 8 characters.');
    } else {
        run('UPDATE PTJ_EMPLOYEE SET Password = ? WHERE PTJEmployeeID = ?', array(password_hash($new, PASSWORD_DEFAULT), $myid));
        flash('Password changed.');
    }
    go('ptj_profile.php');
}

$unread = unread();
$msg = take_flash();
$details = array('Full name' => $u['PTJEmployeeName'], 'UTeM ID' => 'PTJ' . str_pad($myid, 4, '0', STR_PAD_LEFT),
                 'Email address' => $u['Email'], 'Department / unit' => $u['PTJName'],
                 'Contact number' => $u['PhoneNumber'], 'Account role' => 'PTJ Representative');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - PTJ Profile</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('profile', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <?php if ($msg != '') { ?><p class="flash"><?= e($msg) ?></p><?php } ?>
    <div class="head">
        <div>
            <small class="eyebrow">ACCOUNT MANAGEMENT</small>
            <h1>Profile information</h1>
            <p>Review and update the information connected to your account.</p>
        </div>
    </div>

    <div class="profile">
        <div class="card center">
            <?= avatar($u, 'big') ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="save_photo" value="1">
                <label class="btn ghost">Change photo
                    <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" hidden onchange="this.form.submit()">
                </label>
            </form>
            <h2><?= e($u['PTJEmployeeName']) ?></h2>
            <p>PTJ Representative</p>
            <span class="badge open">Active account</span>
        </div>

        <div class="card">
            <div class="head">
                <div><h2>Personal details</h2><p>Keep your contact information current.</p></div>
                <button class="btn ghost" type="button" onclick="toggle('edit')">Edit profile</button>
            </div>
            <dl class="grid">
                <?php foreach ($details as $label => $value) { ?>
                    <div><dt><?= $label ?></dt><dd><?= e($value) ?></dd></div>
                <?php } ?>
            </dl>

            <form method="post" id="edit" class="grid" hidden>
                <label>Full name <input type="text" name="name" value="<?= e($u['PTJEmployeeName']) ?>" required></label>
                <label>Email address <input type="email" name="email" value="<?= e($u['Email']) ?>" required></label>
                <label>Contact number <input type="text" name="phone" value="<?= e($u['PhoneNumber']) ?>" required></label>
                <div class="wide row end"><button class="btn" name="save_info" value="1">Save changes</button></div>
            </form>

            <div class="head secure">
                <div><b>Password &amp; security</b><p>Protect your account with a strong password.</p></div>
                <button class="btn ghost" type="button" onclick="toggle('pass')">Change password</button>
            </div>
            <form method="post" id="pass" class="grid" hidden>
                <label>Current password <input type="password" name="old_password" required></label>
                <label>New password <input type="password" name="new_password" minlength="8" required></label>
                <div class="wide row end"><button class="btn" name="save_password" value="1">Update password</button></div>
            </form>
        </div>
    </div>
</section>
</main>
<script>
    // show or hide a form
    function toggle(id) {
        var form = document.getElementById(id);
        form.hidden = !form.hidden;
    }
</script>
</body>
</html>
