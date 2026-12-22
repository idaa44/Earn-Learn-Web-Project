<?php require 'ptj_common.php';
$u=q('SELECT * FROM PTJ_EMPLOYEE WHERE PTJEmployeeID=?',[$me])->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_FILES['photo'])){
    $fl=$_FILES['photo']; $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][mime_content_type($fl['tmp_name'])??''] ?? null;
    if($fl['error']!==UPLOAD_ERR_OK||$fl['size']>2*1024*1024||!$ext||!getimagesize($fl['tmp_name'])) go('ptj_profile.php','Choose a JPG, PNG or WEBP photo under 2 MB.');
    if(!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR,0755);
    $name="ptj_{$me}_".bin2hex(random_bytes(4)).".$ext";
    move_uploaded_file($fl['tmp_name'],UPLOAD_DIR."/$name");
    if($u['ProfileImage']) @unlink(UPLOAD_DIR.'/'.basename($u['ProfileImage']));
    q('UPDATE PTJ_EMPLOYEE SET ProfileImage=? WHERE PTJEmployeeID=?',[$name,$me]);
    go('ptj_profile.php','Photo updated.');
  }
  if(isset($_POST['new_password'])){
    $old=(string)$_POST['old_password']; $new=(string)$_POST['new_password'];
    if(!(password_verify($old,$u['Password'])||hash_equals($u['Password'],$old))) go('ptj_profile.php','Current password is incorrect.');
    if(strlen($new)<8) go('ptj_profile.php','Use at least 8 characters for the new password.');
    q('UPDATE PTJ_EMPLOYEE SET Password=? WHERE PTJEmployeeID=?',[password_hash($new,PASSWORD_DEFAULT),$me]);
    go('ptj_profile.php','Password changed.');
  }
  $n=trim($_POST['name']??''); $m=trim($_POST['email']??''); $t=trim($_POST['phone']??'');
  if($n===''||$t===''||!filter_var($m,FILTER_VALIDATE_EMAIL)) go('ptj_profile.php','Enter a name, a valid email and a phone number.');
  if(q('SELECT 1 FROM PTJ_EMPLOYEE WHERE Email=? AND PTJEmployeeID<>?',[$m,$me])->fetch()) go('ptj_profile.php','That email is already used.');
  q('UPDATE PTJ_EMPLOYEE SET PTJEmployeeName=?,Email=?,PhoneNumber=? WHERE PTJEmployeeID=?',[$n,$m,$t,$me]);
  $_SESSION['user_name']=$n; go('ptj_profile.php','Profile saved.');
}
top('profile','ACCOUNT MANAGEMENT','Profile information','','Review and update the information connected to your account.');
$rows=['Full name'=>$u['PTJEmployeeName'],'UTeM ID'=>sprintf('PTJ%04d',$me),'Email address'=>$u['Email'],'Department / unit'=>$_SESSION['ptj_name']??'','Contact number'=>$u['PhoneNumber'],'Account role'=>'PTJ Representative'];
echo '<div class="profile"><div class="card center">'.avatar($u['PTJEmployeeName'],$u['ProfileImage'],'big').'<form method="post" enctype="multipart/form-data">'.csrf().'<label class="btn ghost">Change photo<input type="file" name="photo" accept="image/png,image/jpeg,image/webp" hidden onchange="this.form.submit()"></label></form><h2>'.e($u['PTJEmployeeName']).'</h2><p>PTJ Representative</p><span class="badge open">Active account</span></div><div class="card"><div class="head"><div><h2>Personal details</h2><p>Keep your contact information current.</p></div><button class="btn ghost" data-open="edit">Edit profile</button></div><dl class="grid">';
foreach($rows as $k=>$v) echo '<div><dt>'.$k.'</dt><dd>'.e($v).'</dd></div>';
echo '</dl><form method="post" id="edit" class="grid" hidden>'.csrf().'<label>Full name<input name="name" value="'.e($u['PTJEmployeeName']).'" required></label><label>Email address<input type="email" name="email" value="'.e($u['Email']).'" required></label><label>Contact number<input name="phone" value="'.e($u['PhoneNumber']).'" required></label><div class="wide row end"><button class="btn">Save changes</button></div></form>';
echo '<div class="head secure"><div><b>Password &amp; security</b><p>Protect your account with a strong password.</p></div><button class="btn ghost" data-open="pass">Change password</button></div><form method="post" id="pass" class="grid" hidden>'.csrf().'<label>Current password<input type="password" name="old_password" required></label><label>New password<input type="password" name="new_password" minlength="8" required></label><div class="wide row end"><button class="btn">Update password</button></div></form></div></div>';
echo "<script>document.querySelectorAll('[data-open]').forEach(b=>b.onclick=()=>{const f=document.getElementById(b.dataset.open);f.hidden=!f.hidden;});</script>";
bottom();
