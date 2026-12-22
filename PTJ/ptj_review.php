<?php require 'ptj_common.php';
$id=(int)($_GET['id']??0);
$a=q(APPS.' AND a.ApplicationID=?',[$ptj,$id])->fetch();
if(!$a) go('ptj_applications.php','Application not found.');
q('UPDATE NOTIFICATIONS SET ReadStatus=1 WHERE ApplicationID=? AND PTJID=?', [$id, $ptj]);
if($_SERVER['REQUEST_METHOD']==='POST'){
  $new=$_POST['status']??'';
  if(!in_array($new,['Approved','Rejected'],true)) go("ptj_review.php?id=$id");
  $pdo->beginTransaction();
  $max=q('SELECT JobVacancy FROM JOB_POSTING WHERE JobID=? FOR UPDATE',[$a['JobID']])->fetchColumn();
  $used=q("SELECT COUNT(*) FROM APPLICATION WHERE JobID=? AND ApplicationStatus='Approved' FOR UPDATE",[$a['JobID']])->fetchColumn();
  if($new==='Approved' && $used>=$max){ $pdo->rollBack(); go("ptj_review.php?id=$id",'All vacancies for this job are filled.'); }
  if(q("UPDATE APPLICATION SET ApplicationStatus=? WHERE ApplicationID=? AND ApplicationStatus='Pending'",[$new,$id])->rowCount())
    q('INSERT INTO NOTIFICATIONS (StudentMatric,ApplicationID,NotificationTitle,NotificationMessage) VALUES (?,?,?,?)',[$a['StudentMatric'],$id,"Application $new","Your application for {$a['JobPosition']} was ".strtolower($new).'.']);
  $pdo->commit();
  go('ptj_applications.php',"Application $new.");
}
top('applications','APPLICATION WORKFLOW','Review application');
echo '<div class="card"><h2>'.e($a['StudentName']).' '.badge($a['ApplicationStatus']).'</h2><dl>';
foreach(['Matric number'=>'StudentMatric','Faculty'=>'Faculty','Programme'=>'Programme','Email'=>'Email','Phone'=>'PhoneNumber','Applied role'=>'JobPosition','Applied on'=>'ApplicationDate','Application note'=>'ApplicationDescription'] as $l=>$k) echo "<dt>$l</dt><dd>".e($a[$k]).'</dd>';
echo '</dl>';
if($a['ApplicationStatus']==='Pending') echo '<form method="post" class="row">'.csrf().'<button class="btn" name="status" value="Approved">Approve</button><button class="btn ghost red" name="status" value="Rejected">Reject</button></form>';
echo '</div>'; bottom();
