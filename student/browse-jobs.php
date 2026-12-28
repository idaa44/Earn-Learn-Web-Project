<?php
require __DIR__ . '/../includes/db_student.php';
need('student');
$u = me($pdo);
$unread = unread($pdo);
$uid = $_SESSION['uid'];
if (isset($_POST['apply'])) {            // Submit an application using the team's schema
    $jid = (int) ($_POST['job_id'] ?? 0);
    $job = rows($pdo, "SELECT j.JobID, j.JobPosition, j.PTJID, p.HEPAID
                    FROM JOB_POSTING j INNER JOIN PTJ p ON p.PTJID=j.PTJID
                    WHERE j.JobID=? AND j.JobStatus='Open'", [$jid]);
    $already = rows($pdo, 'SELECT ApplicationID FROM APPLICATION WHERE StudentMatric=? AND JobID=? LIMIT 1', [$uid, $jid]);
    if ($job && !$already) {
        try {
            $pdo->beginTransaction();
            $description = 'Application submitted through the Earn & Learn UTeM Student Portal.';
            $ins = $pdo->prepare("INSERT INTO APPLICATION (StudentMatric, JobID, ApplicationDescription) VALUES (?, ?, ?)");
            $ins->execute([$uid, $jid, $description]);
            $applicationId = (int) $pdo->lastInsertId();
            $message = 'Your application for ' . $job[0]['JobPosition'] . ' has been received and is pending review.';
            $note = $pdo->prepare("INSERT INTO NOTIFICATIONS (StudentMatric, PTJID, HEPAID, ApplicationID, NotificationTitle, NotificationMessage, ReadStatus) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $note->execute([$uid, $job[0]['PTJID'], $job[0]['HEPAID'], $applicationId, 'Application received', $message]);
            $pdo->commit();
            flash('Application submitted for ' . $job[0]['JobPosition']);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            error_log('Student application submission failed: ' . $ex->getMessage());
            flash('Your application could not be submitted. Please try again.');
        }
    } elseif ($already) {
        flash('You have already applied for this job.');
    } else {
        flash('This job is no longer available.');
    }
    header('Location: browse-jobs.php');
    exit;
}
$jobs = job_rows($pdo, "WHERE j.JobStatus='Open'");
$applied = array_column(rows($pdo, 'SELECT JobID AS job_id FROM APPLICATION WHERE StudentMatric=?', [$uid]), 'job_id');
$depts = array_unique(array_column($jobs, 'dept'));
$cats = array_unique(array_column($jobs, 'category'));
$toast = take_flash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Browse Jobs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/student.css">
</head>

<body data-page="browse-jobs" data-toast="<?= e($toast) ?>">
    <div class="app">
        <?php sidebar('browse-jobs', $unread); ?>
        <div class="main">
            <?php topbar($u, $unread); ?>
            <main class="content">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">OPPORTUNITIES</p>
                        <h1>Browse PTJ part-time jobs</h1>
                        <p class="sub">Find verified on-campus roles that fit your interests and schedule.</p>
                    </div>
                </div>
                <div class="filters">
                    <label class="field"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="M21 21l-4.3-4.3" />
                        </svg>
                        <input id="q" type="search" placeholder="Search job title or keyword…"
                            aria-label="Search jobs"></label>
                    <label class="field"><select id="dept" aria-label="Department">
                            <option value="">All departments</option>
                            <?php foreach ($depts as $d): ?>
                                <option><?= e($d) ?></option><?php endforeach; ?>
                        </select></label>
                    <label class="field"><select id="cat" aria-label="Category">
                            <option value="">All categories</option>
                            <?php foreach ($cats as $c): ?>
                                <option><?= e($c) ?></option><?php endforeach; ?>
                        </select></label>
                </div>
                <div class="result-bar"><b id="count"></b><span>Only verified UTeM PTJ advertisements are shown</span>
                </div>
                <section class="jobs" id="jobs" aria-live="polite">
                    <?php foreach ($jobs as $j):
                        $done = in_array($j['id'], $applied); ?>
                        <article class="card job" id="job-<?= $j['id'] ?>" data-dept="<?= e($j['dept']) ?>"
                            data-cat="<?= e($j['category']) ?>"
                            data-text="<?= e(strtolower($j['title'] . ' ' . $j['dept'] . ' ' . $j['description'])) ?>">
                            <div class="job__top"><span class="opp__icon"><?= ic('briefcase') ?></span><span
                                    class="pill"><?= $done ? 'Applied' : 'Open' ?></span></div>
                            <h3><?= e($j['title']) ?></h3><span class="dept"><?= e($j['dept']) ?></span>
                            <p><?= e($j['description']) ?></p>
                            <div class="meta"><?= job_meta($j) ?></div>
                            <div class="job__foot">
                                <div><small>PAYMENT</small><strong><?= e($j['pay']) ?></strong></div>
                                <button class="btn btn--ghost" data-open="jobtpl-<?= $j['id'] ?>">View details
                                    <?= ic('chev') ?></button>
                            </div>
                        </article>
                        <template id="jobtpl-<?= $j['id'] ?>">
                            <h3><?= e($j['title']) ?></h3><span class="dept dlg-dept"><?= e($j['dept']) ?></span>
                            <p><?= e($j['description']) ?></p>
                            <div class="meta"><?= job_meta($j) ?><span><b><?= e($j['pay']) ?></b></span></div>
                            <form method="post" class="actions"><input type="hidden" name="job_id" value="<?= $j['id'] ?>">
                                <button type="button" class="btn btn--ghost" data-close>Close</button>
                                <button class="btn" name="apply" value="1" <?= $done ? 'disabled' : '' ?>><?= $done ? 'Already applied' : 'Apply now' ?></button>
                            </form>
                        </template>
                    <?php endforeach; ?>
                    <p class="empty" id="none" hidden>No jobs match your search. Try a different keyword or clear the
                        filters.</p>
                </section>
                <dialog id="detail"></dialog>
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

        // ----- Browse Jobs: live search + filters -----
        var q = document.getElementById('q'), dept = document.getElementById('dept'), cat = document.getElementById('cat');
        var cards = document.querySelectorAll('#jobs .job');
        function render() {
            var term = q.value.trim().toLowerCase(), shown = 0;
            cards.forEach(function (c) {
                var ok = (!dept.value || c.dataset.dept === dept.value) && (!cat.value || c.dataset.cat === cat.value) && (!term || c.dataset.text.indexOf(term) > -1);
                c.hidden = !ok; if (ok) shown++;
            });
            document.getElementById('count').textContent = shown + ' open ' + (shown === 1 ? 'opportunity' : 'opportunities');
            document.getElementById('none').hidden = shown > 0;
        }
        [q, dept, cat].forEach(function (el) { el.addEventListener('input', render); });
        render();
        var m = location.hash.match(/^#job-(\d+)/);            // arriving from the dashboard
        if (m) openTpl('jobtpl-' + m[1]);
    </script>
</body>

</html>  //