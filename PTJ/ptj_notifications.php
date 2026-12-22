<?php require 'ptj_common.php';
if($_SERVER['REQUEST_METHOD']==='POST'){ q('UPDATE NOTIFICATIONS SET ReadStatus=1 WHERE PTJID=?',[$ptj]); go('ptj_notifications.php','All notifications marked as read.'); }
top('notifications','NOTIFICATIONS','Updates and alerts','<form method="post">'.csrf().'<button class="btn ghost">&#10003; Mark all as read</button></form>','Stay informed about activity relevant to your account.');
$rows=q('SELECT * FROM NOTIFICATIONS WHERE PTJID=? ORDER BY NotificationDateTime DESC',[$ptj])->fetchAll();
foreach($rows as $n) echo '<a class="card note'.($n['ReadStatus']?'':' unread').'" href="'.($n['ApplicationID']?'ptj_review.php?id='.(int)$n['ApplicationID']:'#').'"><span class="tile">'.icon('notifications').'</span><div><b>'.e($n['NotificationTitle']).'</b> '.($n['ReadStatus']?'':'<span class="badge new">New</span>').'<p>'.e($n['NotificationMessage']).'</p><small>'.date('j M Y, g:i A',strtotime($n['NotificationDateTime'])).'</small></div><span>&rsaquo;</span></a>';
// '<div class="card'.($n['ReadStatus']?'':' unread').'"><b>'.e($n['NotificationTitle']).'</b><p>'.e($n['NotificationMessage']).'</p><small>'.e($n['NotificationDateTime']).'</small>'.($n['ApplicationID']?' <a href="ptj_review.php?id='.(int)$n['ApplicationID'].'">View application</a>':'').'</div>';
if(!$rows) echo '<div class="card">No notifications yet.</div>';
bottom();
