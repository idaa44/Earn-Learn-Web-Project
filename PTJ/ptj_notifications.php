<?php
require __DIR__ . '/../includes/db_ptj.php';
$u = me();

// "Mark all as read" button
if (isset($_POST['markall'])) {
    run('UPDATE NOTIFICATIONS SET ReadStatus = 1 WHERE PTJID = ?', array($ptjid));
    flash('All notifications marked as read.');
    go('ptj_notifications.php');
}

$unread = unread();
$msg = take_flash();
$notes = rows('SELECT * FROM NOTIFICATIONS WHERE PTJID = ? ORDER BY NotificationDateTime DESC', array($ptjid));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Earn &amp; Learn - Notifications</title>
    <link rel="stylesheet" href="../css/ptj.css">
</head>
<body>
<?php sidebar('notifications', $unread); ?>
<main>
<?php topbar($u, $unread); ?>
<section>
    <?php if ($msg != '') { ?><p class="flash"><?= e($msg) ?></p><?php } ?>
    <div class="head">
        <div>
            <small class="eyebrow">NOTIFICATIONS</small>
            <h1>Updates and alerts</h1>
            <p>Stay informed about activity relevant to your account.</p>
        </div>
        <form method="post"><button class="btn ghost" name="markall" value="1">&#10003; Mark all as read</button></form>
    </div>

    <?php foreach ($notes as $n) { ?>
        <a class="card note <?= $n['ReadStatus'] ? '' : 'unread' ?>" href="ptj_review.php?id=<?= $n['ApplicationID'] ?>">
            <span class="tile"><?= icon('notifications') ?></span>
            <div>
                <b><?= e($n['NotificationTitle']) ?></b>
                <?php if (!$n['ReadStatus']) { ?><span class="badge new">New</span><?php } ?>
                <p><?= e($n['NotificationMessage']) ?></p>
                <small><?= date('j M Y, g:i A', strtotime($n['NotificationDateTime'])) ?></small>
            </div>
            <span>&rsaquo;</span>
        </a>
    <?php } ?>
    <?php if (!$notes) { ?><div class="card">You have no notifications.</div><?php } ?>
</section>
</main>
</body>
</html>
