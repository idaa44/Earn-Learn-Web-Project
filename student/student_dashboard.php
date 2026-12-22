<?php
require __DIR__ . '/../includes/db_student.php';
need('student');
$u = me($pdo);
$unread = unread($pdo);
$uid = $_SESSION['uid'];
$jobs = job_rows($pdo, 'WHERE j.JobStatus=\'Open\'');
$apps = my_apps($pdo);
$count = fn($s) => count(array_filter($apps, fn($a) => $a['status'] === $s));
$notes = my_notifications($pdo);
$h = (int) date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
$stats = [
    ['briefcase', 't-teal', 'Active opportunities', count($jobs), 'Across verified PTJs'],
    ['file', 't-blue', 'Applications submitted', count($apps), ''],
    ['clock', 't-amber', 'Pending review', $count('pending'), ''],
    ['check', 't-green', 'Approved', $count('approved'), '']
];
$toast = take_flash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/student.css">
</head>

<body data-page="dashboard" data-toast="<?= e($toast) ?>">
    <div class="app">
        <?php sidebar('dashboard', $unread); ?>
        <div class="main">
            <?php topbar($u, $unread); ?>
            <main class="content">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">STUDENT DASHBOARD</p>
                        <h1>
                            <?= $greet ?>,
                            <?= e($u['first']) ?>.
                        </h1>
                        <p class="sub">Here's what's happening with your opportunities and applications.</p>
                    </div>
                    <a class="btn" href="browse-jobs.php">Browse opportunities
                        <?= ic('arrow') ?>
                    </a>
                </div>
                <section class="stats" aria-label="Summary">
                    <?php foreach ($stats as $s): ?>
                        <div class="card stat"><span class="stat__icon <?= $s[1] ?>">
                                <?= ic($s[0]) ?>
                            </span>
                            <div><small>
                                    <?= $s[2] ?>
                                </small><strong>
                                    <?= $s[3] ?>
                                </strong>
                                <?= $s[4] ? '<span>' . $s[4] . '</span>' : '' ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
                <div class="grid-2">
                    <section class="card panel">
                        <div class="panel__head">
                            <div>
                                <h2>Recent opportunities</h2>
                                <p class="sub">Newly posted by verified PTJs</p>
                            </div><a class="link" href="browse-jobs.php">View all</a>
                        </div>
                        <div>
                            <?php foreach ($jobs as $j): ?>
                                <a class="opp" href="browse-jobs.php#job-<?= $j['id'] ?>">
                                    <span class="opp__icon">
                                        <?= ic('briefcase') ?>
                                    </span>
                                    <div class="opp__body"><b>
                                            <?= e($j['title']) ?>
                                        </b><span class="dept">
                                            <?= e($j['dept']) ?>
                                        </span>
                                        <div class="meta"><span>
                                                <?= ic('pin') ?>
                                                <?= e($j['place']) ?>
                                            </span><span>
                                                <?= e($j['pay']) ?>
                                            </span></div>
                                    </div>
                                    <span class="pill">Open</span><span class="chev">
                                        <?= ic('chev') ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <section class="card panel">
                        <div class="panel__head">
                            <div>
                                <h2>Recent updates</h2>
                                <p class="sub">Your latest activity</p>
                            </div>
                        </div>
                        <div>
                            <?php foreach ($notes as $n): ?>
                                <div class="update"><span class="dot">
                                        <?= ic(stripos($n['title'], 'approved') !== false ? 'check' : 'bell') ?>
                                    </span>
                                    <div><b>
                                            <?= e($n['title']) ?>
                                        </b>
                                        <p>
                                            <?= e($n['message']) ?>
                                        </p><small>
                                            <?= note_time($n['created_at']) ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a class="btn btn--ghost" href="student_notifications.php">View all notifications</a>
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
    </script>
</body>

</html>