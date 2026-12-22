<?php require 'ptj_common.php';
$id=(int)($_GET['id']??0);
// column => [label, type, max length]
$f=['JobPosition'=>['Job title','text',100],'JobCategory'=>['Job category','cat',50],'JobDescription'=>['Job description','area',1000],
'Location'=>['Job location','text',150],'WorkingDate'=>['Working date (start)','date',10],'WorkingEndDate'=>['Working date (end)','date',10],
'Schedule'=>['Working hours','text',255],'JobVacancy'=>['Number of vacancies','number',4],'PaymentPerHour'=>['Payment rate (RM / hour)','number',9],'ApplicationDeadline'=>['Application deadline','date',10],
'Responsibilities'=>['Responsibilities','area',1000],'Requirements'=>['Requirements','area',1000],'Qualifications'=>['Qualifications','area',1000]];
$opt=['WorkingEndDate','ApplicationDeadline','Responsibilities','Requirements','Qualifications']; // optional fields
$job=$id?q('SELECT * FROM JOB_POSTING WHERE JobID=? AND PTJID=?',[$id,$ptj])->fetch():['JobVacancy'=>1];
if(!$job) go('ptj_jobs.php','Advertisement not found.');
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  foreach($f as $k=>$_) $job[$k]=trim($_POST[$k]??'');
  if(in_array('',array_diff_key(array_intersect_key($job,$f),array_flip($opt)),true)) $err='Fill in all required fields.';
  elseif((int)$job['JobVacancy']<1 || (int)$job['JobVacancy']>65535 || (float)$job['PaymentPerHour']<=0) $err='Vacancies and payment must be more than zero.';
  elseif($job['WorkingEndDate']!==''&&$job['WorkingEndDate']<$job['WorkingDate']) $err='The end date must be on or after the start date.';
  elseif($job['ApplicationDeadline']!==''&&$job['ApplicationDeadline']>$job['WorkingDate']) $err='The deadline must be on or before the working date.';
  else{
    $v=array_map(fn($k)=>($job[$k]===''&&in_array($k,['WorkingEndDate','ApplicationDeadline']))?null:$job[$k],array_keys($f));
    if($id) q('UPDATE JOB_POSTING SET '.implode('=?,',array_keys($f)).'=? WHERE JobID=? AND PTJID=?',[...$v,$id,$ptj]);
    else q('INSERT INTO JOB_POSTING ('.implode(',',array_keys($f)).',PTJID) VALUES ('.str_repeat('?,',count($f)).'?)',[...$v,$ptj]);
    go('ptj_jobs.php',$id?'Advertisement updated.':'Advertisement published.');
  }
}
top('job_form','JOB ADVERTISEMENT MANAGEMENT',$id?'Edit opportunity':'Create a new opportunity','','Publish a verified part-time role for UTeM students.');
if($err) echo '<p class="flash error">'.e($err).'</p>';
echo '<form method="post" class="card grid narrow">'.csrf().'<h3 class="wide">Basic information<small>Provide a clear title and overview for students.</small></h3>';
foreach($f as $k=>[$label,$type,$max]){
  $v=e($job[$k]??''); $req=in_array($k,$opt)?'':' required';
  if($k==='Location') echo '<h3 class="wide line">Schedule &amp; compensation<small>Set expectations for availability and payment.</small></h3>';
  if($k==='Responsibilities') echo '<h3 class="wide line">Role details</h3>';
  echo '<label'.($type==='area'||$k==='JobPosition'?' class="wide"':'').">$label".($req===''?' <small>(optional)</small>':'');
  if($type==='area') echo "<textarea name=\"$k\" maxlength=\"$max\" rows=\"3\"$req>$v</textarea>";
  elseif($type==='cat'){ echo "<select name=\"$k\">"; $cur=$job[$k]??''; foreach(array_unique(array_filter(['AJK Program','AJK Sukan','Medical & First Aid','Campaign & Volunteering','Learning Assistant','Other',$cur])) as $o) echo '<option'.($cur===$o?' selected':'').'>'.e($o).'</option>'; echo '</select>'; }
  else echo "<input type=\"$type\" name=\"$k\" value=\"$v\" maxlength=\"$max\"".($type==='number'?' min="0" step="'.($k==='JobVacancy'?'1':'0.01').'"':'').$req.'>';
  echo '</label>';
  if($k==='JobCategory') echo '<label>PTJ department<input value="'.e($_SESSION['ptj_name']??'').'" disabled></label>';
}
echo '<div class="wide row end"><a class="btn ghost" href="ptj_jobs.php">Cancel</a><button class="btn">'.($id?'Save changes':'Publish advertisement').'</button></div></form>';
bottom();
