<?php
require_once __DIR__.'/../auth_check.php';
require_once __DIR__.'/../config.php';
requireRole(['PTJ_EMPLOYEE']);
const UPLOAD_DIR = '../uploads'; // folder for PTJ profile photos (change the name here only)
$ptj = (int)$_SESSION['ptj_id'];
$me  = (int)$_SESSION['ptj_employee_id'];
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf_token'], $_POST['csrf'] ?? '')) { http_response_code(400); die('Invalid request. Refresh the page and try again.'); }

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function q(string $sql, array $p=[]){ global $pdo; $s=$pdo->prepare($sql); $s->execute($p); return $s; }
function csrf(){ return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf_token']).'">'; }
function badge($s){ return '<span class="badge '.e(strtolower($s)).'">'.e($s).'</span>'; }
function go($url,$msg=''){ $_SESSION['flash']=$msg; header("Location: $url"); exit; }

// Icons are image files in the icons/ folder. Replace a file to change an icon.
function icon($n){
  $u='url(../icons/'.$n.'.svg)';
  return '<span class="ic" style="-webkit-mask-image:'.$u.';mask-image:'.$u.'"></span>';
}
function avatar($n,$img,$c=''){
  return $img ? '<img class="avatar '.$c.'" src="'.UPLOAD_DIR.'/'.e($img).'" alt="">' : '<span class="avatar '.$c.'">'.e(initials($n)).'</span>';
}
function initials($n){ $w=preg_split('/\s+/',trim(preg_replace('/^(Dr|En|Pn)\.?\s+/i','',$n))); return strtoupper(substr($w[0],0,1).substr($w[1]??'',0,1)); }
function shortName(){ $o=''; foreach(explode(' ',$_SESSION['ptj_name']??'') as $w) if($w!=='dan') $o.=substr($w,0,1); return strtoupper($o); }
function top(string $active, string $eyebrow, string $title, string $action='', string $sub=''){
  global $ptj,$me;
  $photo=q('SELECT ProfileImage FROM PTJ_EMPLOYEE WHERE PTJEmployeeID=?',[$me])->fetchColumn();
  $unread=q('SELECT COUNT(*) FROM NOTIFICATIONS WHERE PTJID=? AND ReadStatus=0',[$ptj])->fetchColumn();
  $pill=$unread?"<i>$unread</i>":''; $name=$_SESSION['user_name']??'';
  $menu=['dashboard'=>'Dashboard','jobs'=>'Manage Advertisements','job_form'=>'Create New Job','applications'=>'Manage Applications','notifications'=>'Notifications','profile'=>'PTJ Profile'];
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | Earn &amp; Learn</title><link rel="stylesheet" href="../css/ptj.css"></head><body><aside><div class="brand"><span class="logo">'.icon('jobs').'</span><div><b>EARN &amp; LEARN</b><small>UTeM Student Job Portal</small></div></div><small class="ws">PTJ WORKSPACE</small><nav>';
  foreach($menu as $f=>$l) echo '<a href="ptj_'.$f.'.php"'.($f===$active?' class="on"':'').'>'.icon($f).$l.($f==='notifications'?$pill:'').'</a>';
  echo '</nav><div class="out"><a href="../logout.php">'.icon('out').'Log out</a><small>Earn &amp; Learn v1.0</small></div></aside><main><header><span>'.e($_SESSION['ptj_name']??'').'</span><div class="row"><a class="bell" href="ptj_notifications.php" aria-label="Notifications">'.icon('notifications').$pill.'</a><a class="user" href="ptj_profile.php">'.avatar($name,$photo).'<span><b>'.e($name).'</b><small>'.e(shortName()).' Representative</small></span><span>&rsaquo;</span></a></div></header><section><div class="head"><div><small class="eyebrow">'.e($eyebrow).'</small><h1>'.e($title).'</h1><p>'.e($sub).'</p></div>'.$action.'</div>';
  if(!empty($_SESSION['flash'])){ echo '<p class="flash">'.e($_SESSION['flash']).'</p>'; unset($_SESSION['flash']); }
}
function bottom(){ echo '</section></main></body></html>'; }

function appTable(array $rows){
  echo '<div class="card scroll"><table><tr><th>Applicant</th><th>Faculty &amp; Programme</th><th>Applied job</th><th>Date</th><th>Status</th><th></th></tr>';
  foreach($rows as $r) echo '<tr><td><b>'.e($r['StudentName']).'</b><br><small>'.e($r['StudentMatric']).'</small></td><td>'.e($r['Programme']).'</td><td>'.e($r['JobPosition']).'</td><td>'.date('j M Y',strtotime($r['ApplicationDate'])).'</td><td>'.badge($r['ApplicationStatus']).'</td><td><a class="btn ghost" href="ptj_review.php?id='.(int)$r['ApplicationID'].'">Review</a></td></tr>';
  if(!$rows) echo '<tr><td colspan="6">No applications found.</td></tr>';
  echo '</table></div>';
}
const APPS='SELECT a.*,s.StudentName,s.Programme,s.Faculty,s.Email,s.PhoneNumber,j.JobPosition FROM APPLICATION a JOIN STUDENT s USING(StudentMatric) JOIN JOB_POSTING j USING(JobID) WHERE j.PTJID=?';
