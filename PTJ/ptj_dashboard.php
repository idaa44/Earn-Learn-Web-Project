<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();
$unread = unread();
$msg = take_flash();

// numbers for the four cards
$total_jobs   = count_of('SELECT COUNT(*) FROM JOB_POSTING WHERE PTJID = ?', array($ptjid));
$open_jobs    = count_of("SELECT COUNT(*) FROM JOB_POSTING WHERE PTJID = ? AND JobStatus = 'Open'", array($ptjid));
$total_apps   = count(applications());
$pending_apps = count(applications("AND a.ApplicationStatus = 'Pending'"));
$cards = array(
    array('Total jobs posted', $total_jobs, 'jobs', ''),
    array('Active advertisements', $open_jobs, 'check', ''),
    array('Total applications', $total_apps, 'users', 't2'),
    array('Pending review', $pending_apps, 'clock', 't3'));
$recent = applications('ORDER BY a.ApplicationDate DESC LIMIT 5');
$name = explode(' ', $u['PTJEmployeeName']);
$first = $name[0] . (isset($name[1]) ? ' ' . $name[1] : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - PTJ Dashboard</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('dashboard', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <?php if ($msg != '') { ?><p class="flash"><?= e($msg) ?></p><?php } ?>
    <div class="head">
        <div>
            <small class="eyebrow">PTJ DASHBOARD</small>
            <h1>Welcome back, <?= e($first) ?>.</h1>
            <p>Manage <?= e(ptj_code($u['PTJName'])) ?> opportunities and student applications from one place.</p>
        </div>
        <a class="btn" href="ptj_job_form.php">+ Create new job</a>
    </div>

    <div class="card dept">
        <span class="tile"><?= icon('profile') ?></span>
        <div><small>YOUR REGISTERED PTJ</small><b><?= e($u['PTJName']) ?></b><small><?= e(ptj_code($u['PTJName'])) ?> - Authorised representative account</small></div>
        <span class="badge open">Verified PTJ</span>
    </div>

    <div class="stats">
        <?php foreach ($cards as $c) { ?>
            <div class="card stat">
                <span class="tile <?= $c[3] ?>"><?= icon($c[2]) ?></span>
                <div><?= $c[0] ?><strong><?= $c[1] ?></strong></div>
            </div>
        <?php } ?>
    </div>

    <div class="head">
        <div><h2>Recently received applications</h2><p>Applications for your department's opportunities</p></div>
        <a class="link" href="ptj_applications.php">Manage all &rarr;</a>
    </div>
    <?php app_table($recent); ?>
</section>
</main>
</body>
</html>
