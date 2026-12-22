<?php require 'ptj_common.php';
$s=trim($_GET['s']??''); $st=$_GET['status']??'';
top('applications','APPLICATION WORKFLOW','Manage student applications','','Review candidates who applied to your department’s opportunities.');
echo '<form class="card filter"><input name="s" placeholder="Search student name or ID..." value="'.e($s).'"><select name="status" onchange="this.form.submit()"><option value="">All statuses</option>';
foreach(['Pending','Approved','Rejected'] as $o) echo '<option'.($st===$o?' selected':'').">$o</option>";
echo '</select></form>';
appTable(q(APPS." AND CONCAT(s.StudentName,' ',s.StudentMatric,' ',j.JobPosition) LIKE ? AND (?='' OR a.ApplicationStatus=?) ORDER BY a.ApplicationDate DESC",[$ptj,"%$s%",$st,$st])->fetchAll());
bottom();
