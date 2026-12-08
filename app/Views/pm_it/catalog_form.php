<?php
$section=$kind==='group'?'groups':'templates';require __DIR__.'/nav.php';
$keys=['group'=>'pm_it_template_group_id','template'=>'pm_it_template_id','item'=>'pm_it_template_item_id'];
$id=(int)($row[$keys[$kind]]??0);$v=array_replace($row,$old);$f=[PmITView::class,'field'];
$path=['group'=>'groups','template'=>'templates','item'=>'items'][$kind];
$action='/pm-it/'.$path.($id?'/'.$id.'/edit':'');
$titles=['group'=>'กลุ่มแบบฟอร์มตาม Device Type','template'=>'Template Revision','item'=>'หัวข้อ Checklist'];
?>
<section class="card border-0 shadow-sm"><div class="card-body p-4" style="max-width:960px">
<h2 class="h4 mb-4"><?= $id?'แก้ไข':'สร้าง' ?> <?= $e($titles[$kind]) ?></h2>
<?php if(!$canManage): ?><p class="alert alert-warning">ต้องเป็นผู้ดูแลระบบหรือผู้จัดการ IT เพื่อแก้ไขแบบฟอร์ม</p><?php else: ?>
<form method="post" action="<?= APP_URL.$action ?>"><?= $csrf ?>
<?php if($kind==='group'):
$f('svp_device_type_id','Device Type',$v['svp_device_type_id']??'','select',array_column($options['types'],'svp_device_type_name','svp_device_type_id'));
$f('template_code','รหัสกลุ่ม',$v['template_code']??'','text',[],true,50);
$f('template_name','ชื่อแบบฟอร์ม',$v['template_name']??'','text',[],true,256);
$f('description','คำอธิบาย',$v['description']??'','textarea',[],false,60000);
$f('status','สถานะ',$v['status']??'active','select',['active'=>'ใช้งาน','inactive'=>'ปิดใช้งาน']);
elseif($kind==='template'):
$groupChoices=[];foreach($groups as $g)$groupChoices[$g['pm_it_template_group_id']]=$g['template_code'].' · '.$g['template_name'].' ('.PmITView::label($g['status']).')';
$f('pm_it_template_group_id','กลุ่มแบบฟอร์ม',$v['pm_it_template_group_id']??'','select',$groupChoices);
$f('revision','ชื่อ Revision เช่น PC-R01 (ต้องไม่ซ้ำ)',$v['revision']??'','text',[],true,20);
$f('frequency_days','ความถี่การตรวจ (วัน)',$v['frequency_days']??90,'number');
$f('effective_date','วันที่เริ่มใช้',$v['effective_date']??date('Y-m-d'),'date');
$f('expiry_date','วันที่สิ้นสุดการใช้',$v['expiry_date']??'','date');
$f('change_note','รายละเอียดการเปลี่ยนแปลง',$v['change_note']??'','textarea',[],false,60000);
?>
<input type="hidden" name="source" value="<?= (int)($v['source']??$source??0) ?>">
<p class="text-muted">บันทึกเป็นฉบับร่างก่อน จากนั้นเพิ่ม Checklist และตรวจสอบก่อน Publish</p>
<?php else:
$choices=[];foreach($templates as $t)if($t['status']==='draft'||(int)$t['pm_it_template_id']===(int)($v['pm_it_template_id']??0))$choices[$t['pm_it_template_id']]=$t['template_code'].' · '.$t['revision'].' ('.$t['status'].')';
$f('pm_it_template_id','Template Revision',$v['pm_it_template_id']??'','select',$choices);
$f('sequence_no','ลำดับ',$v['sequence_no']??1,'number');
$f('section_name','หมวดหมู่',$v['section_name']??'','text',[],false,50);
$f('item_code','รหัสข้อ',$v['item_code']??'','text',[],true,50);
$f('pm_it_name','หัวข้อการตรวจ',$v['pm_it_name']??'');
$f('inspection_method','วิธีตรวจ',$v['inspection_method']??'','textarea',[],true,60000);
$f('standard','เกณฑ์มาตรฐาน',$v['standard']??'','textarea',[],true,60000);
$f('item_type','รูปแบบค่าที่ตรวจ',$v['item_type']??'pass_fail','select',['pass_fail'=>'ผ่าน / ไม่ผ่าน','checkbox'=>'ทำแล้ว / ยังไม่ทำ','text'=>'ข้อความ','number'=>'ตัวเลข','select'=>'เลือกจากรายการ']);
$f('options','ตัวเลือก (รูปแบบเลือกจากรายการเท่านั้น; 1 ตัวเลือกต่อบรรทัด)',$v['options']??implode("\n",json_decode($v['options_json']??'[]',true)?:[]),'textarea',[],false,20000);
$f('is_required','บังคับตรวจ',$v['is_required']??1,'select',[1=>'บังคับ',0=>'ไม่บังคับ']);
$f('is_active','ใช้งานหัวข้อนี้',$v['is_active']??1,'select',[1=>'ใช้งาน',0=>'ปิดใช้งาน']);
endif; ?>
<button class="btn btn-primary">บันทึก</button> <a href="<?= APP_URL ?>/pm-it/<?= $section ?>" class="btn btn-outline-secondary">กลับรายการ</a>
</form><?php endif; ?>
</div></section>
