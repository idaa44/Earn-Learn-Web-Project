<?php require 'ptj_common.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $p=[(int)$_POST['id'],$ptj];
  if($_POST['do']==='close'){ q("UPDATE JOB_POSTING SET JobStatus='Closed' WHERE JobID=? AND PTJID=?",$p); go('ptj_jobs.php','Advertisement closed.'); }
  $n=q('DELETE FROM JOB_POSTING WHERE JobID=? AND PTJID=? AND NOT EXISTS(SELECT 1 FROM APPLICATION a WHERE a.JobID=JOB_POSTING.JobID)',$p)->rowCount();
  go('ptj_jobs.php',$n?'Advertisement deleted.':'This job has applications, so close it instead of deleting it.');
}
$s=trim($_GET['s']??''); $st=$_GET['status']??'';
top('jobs','JOB ADVERTISEMENT MANAGEMENT','Your job advertisements','<a class="btn" href="ptj_job_form.php">+ Create new job</a>','Publish, update, close, or remove opportunities owned by your PTJ.');
echo '<div class="card scroll"><table><tr><th>Advertisement</th><th>Schedule</th><th>Vacancies</th><th>Applications</th><th>Status</th><th>Actions</th></tr>';
$rows=q("SELECT j.*,(SELECT COUNT(*) FROM APPLICATION a WHERE a.JobID=j.JobID) n FROM JOB_POSTING j WHERE PTJID=? AND CONCAT(JobPosition,' ',JobDescription) LIKE ? AND (?='' OR JobStatus=?) ORDER BY WorkingDate DESC",[$ptj,"%$s%",$st,$st]);
foreach($rows as $r){
  echo '<tr><td><b>'.e($r['JobPosition']).'</b><br><small>'.e($r['JobCategory']).($r['ApplicationDeadline']?' - Deadline '.date('j M Y',strtotime($r['ApplicationDeadline'])):'').'</small></td><td>'.date('j M',strtotime($r['WorkingDate'])).' – '.date('j M Y',strtotime($r['WorkingEndDate']??$r['WorkingDate'])).'<br><small>'.e($r['Schedule']).'</small></td><td>'.(int)$r['JobVacancy'].'</td><td>'.(int)$r['n'].'</td><td>'.badge($r['JobStatus']).'</td><td><form method="post" class="row">'.csrf().'<input type="hidden" name="id" value="'.(int)$r['JobID'].'"><a class="btn ghost" href="ptj_job_form.php?id='.(int)$r['JobID'].'" title="Edit" aria-label="Edit">'.icon('edit').'</a><button class="btn ghost" name="do" value="close" title="Close" aria-label="Close" onclick="return confirm(\'Close this advertisement?\')">'.icon('x').'</button><button class="btn ghost red" name="do" value="delete" onclick="return confirm(\'Delete this advertisement?\')" title="Delete" aria-label="Delete">'.icon('trash').'</button></form></td></tr>';
}
echo '</table></div>'; bottom();
