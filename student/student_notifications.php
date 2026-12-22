<?php
require __DIR__ . '/../includes/db_student.php';
need('student');
$u = me($pdo);
$unread = unread($pdo);
$uid = $_SESSION['uid'];
if (isset($_POST['markall'])) {          // "Mark all as read" button
    $pdo->prepare('UPDATE NOTIFICATIONS SET ReadStatus=1 WHERE StudentMatric=?')->execute([$uid]);
    header('Location: student_notifications.php');
    exit;
}
$notes = my_notifications($pdo);
$toast = take_flash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Notifications</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/student.css">
</head>

<body data-page="notifications" data-toast="<?= e($toast) ?>">
    <div class="app">
        <?php sidebar('notifications', $unread); ?>
        <div class="main">
            <?php topbar($u, $unread); ?>
            <main class="content">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">NOTIFICATIONS</p>
                        <h1>Updates and alerts</h1>
                        <p class="sub">Stay informed about activity relevant to your account.</p>
                    </div>
                    <form method="post"><button class="btn btn--ghost" name="markall" value="1">&#10003; Mark all as
                            read</button></form>
                </div>
                <section class="card notes">
                    <?php foreach ($notes as $n): ?>
                        <div class="note <?= $n['is_new'] ? 'unread' : '' ?>">
                            <span
                                class="dot"><?= ic(stripos($n['title'], 'approved') !== false ? 'check' : 'bell') ?></span>
                            <div><b><?= e($n['title']) ?></b><?= $n['is_new'] ? ' <span class="pill">New</span>' : '' ?>
                                <p><?= e($n['message']) ?></p><small><?= note_time($n['created_at']) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$notes): ?>
                        <p class="empty">You have no notifications.</p><?php endif; ?>
                </section>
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
    </script>
</body>

</html>