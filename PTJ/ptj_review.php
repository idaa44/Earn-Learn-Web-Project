<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$list = applications('AND a.ApplicationID = ?', array($id));      // only this PTJ's applications
if (!$list) { flash('Application not found.'); go('ptj_applications.php'); }
$a = $list[0];

// opening the page marks its notification as read
run('UPDATE NOTIFICATIONS SET ReadStatus = 1 WHERE ApplicationID = ? AND PTJID = ?', array($id, $ptjid));

// Approve / Reject buttons
if (isset($_POST['decision']) && $a['ApplicationStatus'] == 'Pending') {
    $new = $_POST['decision'];
    if ($new == 'Approved' || $new == 'Rejected') {
        $filled = count_of("SELECT COUNT(*) FROM APPLICATION WHERE JobID = ? AND ApplicationStatus = 'Approved'", array($a['JobID']));
        $job = one('SELECT JobVacancy FROM JOB_POSTING WHERE JobID = ?', array($a['JobID']));
        if ($new == 'Approved' && $filled >= $job['JobVacancy']) {
            flash('All vacancies for this job are already filled.');
            go('ptj_review.php?id=' . $id);
        }
        run('UPDATE APPLICATION SET ApplicationStatus = ? WHERE ApplicationID = ?', array($new, $id));
        // tell the student (PTJID stays empty so it only shows for the student)
        run('INSERT INTO NOTIFICATIONS (StudentMatric, ApplicationID, NotificationTitle, NotificationMessage) VALUES (?, ?, ?, ?)',
            array($a['StudentMatric'], $id, 'Application ' . $new, 'Your application for ' . $a['JobPosition'] . ' was ' . strtolower($new) . '.'));
        flash('Application ' . strtolower($new) . '.');
        go('ptj_applications.php');
    }
}

$unread = unread();
$msg = take_flash();
$details = array('Matric number' => $a['StudentMatric'], 'Faculty' => $a['Faculty'], 'Programme' => $a['Programme'],
                 'Email' => $a['Email'], 'Phone' => $a['PhoneNumber'], 'Applied role' => $a['JobPosition'],
                 'Applied on' => d($a['ApplicationDate']), 'Application note' => $a['ApplicationDescription']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Review Application</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('applications', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <?php if ($msg != '') { ?><p class="flash"><?= e($msg) ?></p><?php } ?>
    <div class="head">
        <div><small class="eyebrow">APPLICATION WORKFLOW</small><h1>Review application</h1></div>
        <a class="btn ghost" href="ptj_applications.php">Back</a>
    </div>
    <div class="card">
        <h2><?= e($a['StudentName']) ?> <?= badge($a['ApplicationStatus']) ?></h2>
        <dl>
            <?php foreach ($details as $label => $value) { ?>
                <dt><?= $label ?></dt><dd><?= e($value) ?></dd>
            <?php } ?>
        </dl>
        <?php if ($a['ApplicationStatus'] == 'Pending') { ?>
            <form method="post" class="row">
                <button class="btn" name="decision" value="Approved">Approve</button>
                <button class="btn ghost red" name="decision" value="Rejected" onclick="return confirm('Reject this application?')">Reject</button>
            </form>
        <?php } ?>
    </div>
</section>
</main>
</body>
</html>
