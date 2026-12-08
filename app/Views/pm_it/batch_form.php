<?php $section='batches';require __DIR__.'/nav.php';$v=$old;$f=[PmITView::class,'field']; ?>
<section class="card border-0 shadow-sm"><div class="card-body p-4" style="max-width:960px">
<h2 class="h4 mb-3">สร้างแผนตรวจ PM</h2>
<p class="text-muted">ระบบเลือก Published Revision ที่มีผลในวันนัดตรวจ และสร้างงานแยกรายอุปกรณ์จากเป้าหมายที่เลือก</p>
<?php if(!$canManage): ?><p class="alert alert-warning">ต้องเป็นผู้ดูแลระบบหรือผู้จัดการ IT เพื่อสร้างแผน</p><?php else: ?>
<form method="post" action="<?= APP_URL ?>/pm-it/batches"><?= $csrf ?>
<?php
$f('batch_no','เลขที่แผน',$v['batch_no']??('PMB-'.date('Ymd-His')),'text',[],true,50);
$f('target_scope','เลือกเป้าหมาย',$v['target_scope']??'device_type','select',['device_type'=>'อุปกรณ์ทั้งหมดใน Device Type','device'=>'เลือกอุปกรณ์เฉพาะ']);
?>
<div id="type-target"><?php $f('eq_device_type_id','Device Type',$v['eq_device_type_id']??'','select',array_column($options['types'],'svp_device_type_name','svp_device_type_id'),false); ?></div>
<div id="device-target"><?php $choices=[];foreach($options['devices'] as $d)$choices[$d['svp_device_id']]='#'.$d['svp_device_id'].' · '.$d['svp_device_name'];$f('eq_device_id','อุปกรณ์',$v['eq_device_id']??'','select',$choices,false); ?></div>
<?php
$f('scheduled_date','วันนัดตรวจ',$v['scheduled_date']??date('Y-m-d'),'date');
$f('due_date','วันครบกำหนด',$v['due_date']??date('Y-m-d'),'date');
$people=[];foreach($options['users'] as $u)$people[$u['svp_user_id']]=$u['first_name'].' '.$u['last_name'];
$f('assigned_to','มอบหมายผู้ตรวจ (เว้นว่างเพื่อมอบหมายภายหลัง)',$v['assigned_to']??'','select',$people,false);
?>
<button class="btn btn-primary">สร้างแผนและงานรายอุปกรณ์</button> <a class="btn btn-outline-secondary" href="<?= APP_URL ?>/pm-it/batches">กลับรายการ</a>
</form>
<script>
(() => { const scope=document.getElementById('pm_target_scope');
const refresh=()=>{const byType=scope.value==='device_type';document.getElementById('type-target').hidden=!byType;document.getElementById('device-target').hidden=byType;document.getElementById('pm_eq_device_type_id').required=byType;document.getElementById('pm_eq_device_id').required=!byType;};scope.addEventListener('change',refresh);refresh();})();
</script><?php endif; ?></div></section>
