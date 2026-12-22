<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();
$unread = unread();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;     // 0 = create a new job, otherwise edit
$fields = array('JobPosition', 'JobCategory', 'JobDescription', 'Location', 'WorkingDate', 'WorkingEndDate', 'Schedule',
                'JobVacancy', 'PaymentPerHour', 'ApplicationDeadline', 'Responsibilities', 'Requirements', 'Qualifications');
$categories = array('AJK Program', 'AJK Sukan', 'Medical & First Aid', 'Campaign & Volunteering', 'Learning Assistant', 'Other');

// start with an empty form
$job = array();
foreach ($fields as $f) { $job[$f] = ''; }
$job['JobCategory'] = 'AJK Program';
$job['JobVacancy'] = 1;

// editing: load the job (only if it belongs to this PTJ)
if ($id > 0) {
    $found = one('SELECT * FROM JOB_POSTING WHERE JobID = ? AND PTJID = ?', array($id, $ptjid));
    if (!$found) { flash('Advertisement not found.'); go('ptj_jobs.php'); }
    foreach ($fields as $f) { $job[$f] = $found[$f]; }
}

$error = '';
if (isset($_POST['save'])) {
    foreach ($fields as $f) { $job[$f] = isset($_POST[$f]) ? trim($_POST[$f]) : ''; }

    if ($job['JobPosition'] == '' || $job['JobDescription'] == '' || $job['Location'] == '' || $job['WorkingDate'] == ''
        || $job['Schedule'] == '' || $job['JobVacancy'] == '' || $job['PaymentPerHour'] == '') {
        $error = 'Please fill in all the required fields.';
    } elseif ($job['JobVacancy'] < 1 || $job['PaymentPerHour'] <= 0) {
        $error = 'Vacancies and payment must be more than zero.';
    } elseif ($job['WorkingEndDate'] != '' && $job['WorkingEndDate'] < $job['WorkingDate']) {
        $error = 'The end date must be on or after the start date.';
    } elseif ($job['ApplicationDeadline'] != '' && $job['ApplicationDeadline'] > $job['WorkingDate']) {
        $error = 'The deadline must be on or before the working date.';
    } else {
        // empty optional dates are saved as NULL
        $end = ($job['WorkingEndDate'] == '') ? null : $job['WorkingEndDate'];
        $deadline = ($job['ApplicationDeadline'] == '') ? null : $job['ApplicationDeadline'];
        $values = array($job['JobPosition'], $job['JobCategory'], $job['JobDescription'], $job['Location'], $job['WorkingDate'], $end,
                        $job['Schedule'], $job['JobVacancy'], $job['PaymentPerHour'], $deadline,
                        $job['Responsibilities'], $job['Requirements'], $job['Qualifications']);
        if ($id > 0) {
            $values[] = $id;
            $values[] = $ptjid;
            run('UPDATE JOB_POSTING SET JobPosition=?, JobCategory=?, JobDescription=?, Location=?, WorkingDate=?, WorkingEndDate=?,
                 Schedule=?, JobVacancy=?, PaymentPerHour=?, ApplicationDeadline=?, Responsibilities=?, Requirements=?, Qualifications=?
                 WHERE JobID=? AND PTJID=?', $values);
            flash('Advertisement updated.');
        } else {
            $values[] = $ptjid;
            run('INSERT INTO JOB_POSTING (JobPosition, JobCategory, JobDescription, Location, WorkingDate, WorkingEndDate,
                 Schedule, JobVacancy, PaymentPerHour, ApplicationDeadline, Responsibilities, Requirements, Qualifications, PTJID)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $values);
            flash('Advertisement published.');
        }
        go('ptj_jobs.php');
    }
}
if (!in_array($job['JobCategory'], $categories)) { array_unshift($categories, $job['JobCategory']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Create Job</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('job_form', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <div class="head">
        <div>
            <small class="eyebrow">JOB ADVERTISEMENT MANAGEMENT</small>
            <h1><?= $id > 0 ? 'Edit opportunity' : 'Create a new opportunity' ?></h1>
            <p>Publish a verified part-time role for UTeM students.</p>
        </div>
    </div>
    <?php if ($error != '') { ?><p class="flash error"><?= e($error) ?></p><?php } ?>

    <form method="post" class="card grid narrow">
        <h3 class="wide">Basic information</h3>
        <label class="wide">Job title
            <input type="text" name="JobPosition" maxlength="100" placeholder="e.g. Laboratory Support Assistant" value="<?= e($job['JobPosition']) ?>" required></label>
        <label>Job category
            <select name="JobCategory">
                <?php foreach ($categories as $c) { ?>
                    <option <?= $job['JobCategory'] == $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php } ?>
            </select></label>
        <label>PTJ department
            <input type="text" value="<?= e($u['PTJName']) ?>" disabled></label>
        <label class="wide">Job description
            <textarea name="JobDescription" rows="3" maxlength="1000" placeholder="Describe the purpose and scope of this opportunity." required><?= e($job['JobDescription']) ?></textarea></label>

        <h3 class="wide line">Schedule &amp; compensation</h3>
        <label>Job location
            <input type="text" name="Location" maxlength="150" value="<?= e($job['Location']) ?>" required></label>
        <label>Working date (start)
            <input type="date" name="WorkingDate" value="<?= e($job['WorkingDate']) ?>" required></label>
        <label>Working hours
            <input type="text" name="Schedule" maxlength="255" placeholder="e.g. Mon, 9:00 AM - 12:00 PM" value="<?= e($job['Schedule']) ?>" required></label>
        <label>Working date (end) <small>(optional)</small>
            <input type="date" name="WorkingEndDate" value="<?= e($job['WorkingEndDate']) ?>"></label>
        <label>Number of vacancies
            <input type="number" name="JobVacancy" min="1" value="<?= e($job['JobVacancy']) ?>" required></label>
        <label>Payment rate (RM / hour)
            <input type="number" name="PaymentPerHour" min="0" step="0.01" placeholder="e.g. 6.00" value="<?= e($job['PaymentPerHour']) ?>" required></label>
        <label>Application deadline <small>(optional)</small>
            <input type="date" name="ApplicationDeadline" value="<?= e($job['ApplicationDeadline']) ?>"></label>

        <h3 class="wide line">Role details</h3>
        <label class="wide">Responsibilities <small>(optional)</small>
            <textarea name="Responsibilities" rows="3" maxlength="1000"><?= e($job['Responsibilities']) ?></textarea></label>
        <label class="wide">Requirements <small>(optional)</small>
            <textarea name="Requirements" rows="3" maxlength="1000"><?= e($job['Requirements']) ?></textarea></label>
        <label class="wide">Qualifications <small>(optional)</small>
            <textarea name="Qualifications" rows="3" maxlength="1000"><?= e($job['Qualifications']) ?></textarea></label>

        <div class="wide row end">
            <a class="btn ghost" href="ptj_jobs.php">Cancel</a>
            <button class="btn" name="save" value="1"><?= $id > 0 ? 'Save changes' : 'Publish advertisement' ?></button>
        </div>
    </form>
</section>
</main>
</body>
</html>
