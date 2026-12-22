<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();
$unread = unread();
$msg = take_flash();

// search box and status filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$apps = applications("AND (s.StudentName LIKE ? OR s.StudentMatric LIKE ? OR j.JobPosition LIKE ?)
                      AND (? = '' OR a.ApplicationStatus = ?) ORDER BY a.ApplicationDate DESC",
                      array('%' . $search . '%', '%' . $search . '%', '%' . $search . '%', $status, $status));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Manage Applications</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('applications', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <?php if ($msg != '') { ?><p class="flash"><?= e($msg) ?></p><?php } ?>
    <div class="head">
        <div>
            <small class="eyebrow">APPLICATION WORKFLOW</small>
            <h1>Manage student applications</h1>
            <p>Review candidates who applied to your department's opportunities.</p>
        </div>
    </div>

    <form method="get" class="card filter">
        <input type="text" name="search" placeholder="Search student name or ID..." value="<?= e($search) ?>">
        <select name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (array('Pending', 'Approved', 'Rejected') as $s) { ?>
                <option <?= $status == $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php } ?>
        </select>
    </form>
    <?php app_table($apps); ?>
</section>
</main>
</body>
</html>
