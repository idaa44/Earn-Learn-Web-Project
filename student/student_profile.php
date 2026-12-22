<?php
require __DIR__ . '/../includes/db_student.php';
need('student');
$u = me($pdo);
$unread = unread($pdo);
$uid = $_SESSION['uid'];
$details = [
    ['FULL NAME', $u['name']],
    ['UTeM ID', $u['user_id']],
    ['EMAIL ADDRESS', $u['email']],
    ['FACULTY', $u['faculty']],
    ['CONTACT NUMBER', $u['phone']],
    ['ACCOUNT ROLE', ucfirst($u['role'])]
];
$toast = take_flash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Profile</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/student.css">
</head>

<body data-page="profile" data-toast="<?= e($toast) ?>">
    <div class="app">
        <?php sidebar('profile', $unread); ?>
        <div class="main">
            <?php topbar($u, $unread); ?>
            <main class="content">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">ACCOUNT MANAGEMENT</p>
                        <h1>Profile information</h1>
                        <p class="sub">Review and update the information connected to your account.</p>
                    </div>
                </div>
                <div class="profile">
                    <section class="card profile__side">
                        <div class="avatar avatar--lg"><?= e($u['initials']) ?></div>
                        <h3><?= e($u['name']) ?></h3>
                        <p class="sub">UTeM Student</p><span class="pill">Active account</span>
                    </section>
                    <section class="card profile__main">
                        <div class="head">
                            <h3>Personal details</h3>
                            <button class="btn btn--ghost" id="editBtn" type="button"><?= ic('edit') ?> Edit
                                profile</button>
                        </div>
                        <div class="details"><?php foreach ($details as $d): ?>
                                <div><small><?= $d[0] ?></small><?= e($d[1]) ?></div><?php endforeach; ?>
                        </div>
                        <div class="sec-row"><span><b>Password &amp; security</b><small>Last changed 42 days
                                    ago</small></span>
                            <button class="btn btn--ghost" id="pwBtn" type="button">Change password</button>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
    <script>
        // ----- shared by every page: toast, mobile menu, pop-up dialog -----
        function toast(msg) {
            var t = document.querySelector('.toast');
            if (!t) { t = document.createElement('div'); t.className = 'toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
            t.textContent = msg; t.classList.add('show');
            clearTimeout(toast.id); toast.id = setTimeout(function () { t.classList.remove('show'); }, 2600);
        }
        var sidebar = document.getElementById('sidebar'), menuBtn = document.getElementById('menuBtn');
        var scrim = document.createElement('div'); scrim.className = 'scrim'; document.body.appendChild(scrim);
        function setOpen(open) {
            sidebar.classList.toggle('open', open); scrim.classList.toggle('show', open);
            menuBtn.setAttribute('aria-expanded', String(open));
        }
        menuBtn.addEventListener('click', function () { setOpen(!sidebar.classList.contains('open')); });
        scrim.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
        window.addEventListener('resize', function () { if (innerWidth > 860) setOpen(false); });

        var dlg = document.getElementById('detail');          // <dialog> used for "View details"
        function openTpl(id) {
            var t = document.getElementById(id); if (!t || !dlg) return;
            dlg.innerHTML = t.innerHTML; dlg.showModal();
            dlg.querySelectorAll('[data-close]').forEach(function (b) { b.onclick = function () { dlg.close(); }; });
        }
        if (dlg) dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        document.addEventListener('click', function (e) { var b = e.target.closest('[data-open]'); if (b) openTpl(b.dataset.open); });
        if (document.body.dataset.toast) toast(document.body.dataset.toast);

        document.getElementById('editBtn').addEventListener('click', function () { toast('Edit profile is not available in this prototype yet.'); });
        document.getElementById('pwBtn').addEventListener('click', function () { toast('Change password is not available in this prototype yet.'); });
    </script>
</body>

</html>