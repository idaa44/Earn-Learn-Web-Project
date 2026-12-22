<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();
$unread = unread();

// Close button
if (isset($_POST['close'])) {
    run("UPDATE JOB_POSTING SET JobStatus = 'Closed' WHERE JobID = ? AND PTJID = ?", array($_POST['id'], $ptjid));
    flash('Advertisement closed.');
    go('ptj_jobs.php');
}
// Delete button (a job that already has applications can only be closed)
if (isset($_POST['delete'])) {
    $has = count_of('SELECT COUNT(*) FROM APPLICATION WHERE JobID = ?', array($_POST['id']));
    if ($has > 0) {
        flash('This job has applications, so close it instead of deleting it.');
    } else {
        run('DELETE FROM JOB_POSTING WHERE JobID = ? AND PTJID = ?', array($_POST['id'], $ptjid));
        flash('Advertisement deleted.');
    }
    go('ptj_jobs.php');
}

$msg = take_flash();
$jobs = rows('SELECT j.*, (SELECT COUNT(*) FROM APPLICATION a WHERE a.JobID = j.JobID) AS total
              FROM JOB_POSTING j WHERE j.PTJID = ? ORDER BY j.WorkingDate DESC', array($ptjid));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Manage Advertisements</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('jobs', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <?php if ($msg != '') { ?><p class="flash"><?= e($msg) ?></p><?php } ?>
    <div class="head">
        <div>
            <small class="eyebrow">JOB ADVERTISEMENT MANAGEMENT</small>
            <h1>Your job advertisements</h1>
            <p>Publish, update, close, or remove opportunities owned by your PTJ.</p>
        </div>
        <a class="btn" href="ptj_job_form.php">+ Create new job</a>
    </div>

    <div class="card scroll">
        <table>
            <tr><th>Advertisement</th><th>Schedule</th><th>Vacancies</th><th>Applications</th><th>Status</th><th>Actions</th></tr>
            <?php foreach ($jobs as $j) { ?>
                <tr>
                    <td><b><?= e($j['JobPosition']) ?></b><br>
                        <small><?= e($j['JobCategory']) ?><?php if ($j['ApplicationDeadline']) { echo ' - Deadline ' . d($j['ApplicationDeadline']); } ?></small></td>
                    <td><?= d($j['WorkingDate']) ?><?php if ($j['WorkingEndDate']) { echo ' - ' . d($j['WorkingEndDate']); } ?><br>
                        <small><?= e($j['Schedule']) ?></small></td>
                    <td><?= $j['JobVacancy'] ?></td>
                    <td><?= $j['total'] ?></td>
                    <td><?= badge($j['JobStatus']) ?></td>
                    <td>
                        <form method="post" class="row">
                            <input type="hidden" name="id" value="<?= $j['JobID'] ?>">
                            <a class="btn ghost" href="ptj_job_form.php?id=<?= $j['JobID'] ?>" title="Edit"><?= icon('edit') ?></a>
                            <button class="btn ghost" name="close" value="1" title="Close" onclick="return confirm('Close this advertisement?')"><?= icon('x') ?></button>
                            <button class="btn ghost red" name="delete" value="1" title="Delete" onclick="return confirm('Delete this advertisement?')"><?= icon('trash') ?></button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            <?php if (!$jobs) { ?><tr><td colspan="6">You have not posted any job yet.</td></tr><?php } ?>
        </table>
    </div>
</section>
</main>
</body>
</html>
