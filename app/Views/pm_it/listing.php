<?php
require __DIR__.'/nav.php';
[$title,$pk,$columns]=PmITReport::SECTIONS[$section];
$query=array_intersect_key($_GET,array_flip(['q','from','to','status','batch_id']));
?>
<section class="card border-0 shadow-sm"><div class="card-body p-4">
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
<h2 class="h4 me-auto mb-0"><?= $e($title) ?></h2>
<a class="btn btn-outline-success" href="<?= APP_URL ?>/pm-it/<?= $section ?>/export?<?= $e(http_build_query($query)) ?>">Export Excel (.xlsx)</a>
<?php if($canManage&&in_array($section,['groups','templates','batches'],true)): ?>
<a class="btn btn-primary" href="<?= APP_URL ?>/pm-it/<?= $section ?>/create">+ เพิ่ม<?= $e($title) ?></a>
<?php endif; ?>
</div>
<form method="get" class="row g-2 mb-3">
<?php if(!empty($query['batch_id'])): ?><input type="hidden" name="batch_id" value="<?= (int)$query['batch_id'] ?>"><?php endif; ?>
<div class="col-md-4"><label for="pm-q" class="form-label">ค้นหา</label><input id="pm-q" class="form-control" name="q" value="<?= $e($query['q']??'') ?>"></div>
<div class="col-md-2"><label for="pm-from" class="form-label">ตั้งแต่วันที่</label><input id="pm-from" class="form-control" type="date" name="from" value="<?= $e($query['from']??'') ?>"></div>
<div class="col-md-2"><label for="pm-to" class="form-label">ถึงวันที่</label><input id="pm-to" class="form-control" type="date" name="to" value="<?= $e($query['to']??'') ?>"></div>
<div class="col-md-2"><label for="pm-status" class="form-label">สถานะ</label><select id="pm-status" class="form-select" name="status"><option value="">ทั้งหมด</option>
<?php foreach($statuses as $s): ?><option value="<?= $e($s) ?>" <?= ($query['status']??'')===$s?'selected':'' ?>><?= $e(PmITView::label($s)) ?></option><?php endforeach; ?>
</select></div>
<div class="col-md-2 align-self-end"><button class="btn btn-primary">ค้นหา</button> <a href="<?= APP_URL ?>/pm-it/<?= $section ?>">ล้าง</a></div>
</form>
<p class="text-muted small"><?= $total ?> รายการ · หน้าละ 50 รายการ · Excel รวมทุกรายการที่ตรงกับตัวกรอง</p>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>ID</th>
<?php foreach($columns as $label): ?><th><?= $e($label) ?></th><?php endforeach; ?><th>จัดการ</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="<?= count($columns)+2 ?>" class="text-center text-muted py-5">ยังไม่มีรายการ</td></tr><?php endif; ?>
<?php foreach($rows as $r): $id=(int)$r[$pk]; ?><tr><td><?= $id ?></td>
<?php foreach($columns as $key=>$label): ?><td>
<?php if($key==='status'): ?><span class="badge bg-<?= in_array($r[$key],['approved','completed','published'],true)?'success':(in_array($r[$key],['rejected','cancelled'],true)?'danger':'secondary') ?>"><?= $e(PmITView::label($r[$key])) ?></span>
<?php elseif(in_array($key,['result','target_scope'],true)): ?><?= $e(PmITView::label($r[$key]??'')) ?>
<?php else: ?><?= $e($r[$key]??'—') ?><?php endif; ?>
<?php if($key==='due_date'&&$r[$key]<date('Y-m-d')&&(in_array($r['status'],['pending','in_progress'],true)||($r['status']==='scheduled'&&($r['open_count']??0)>0))): ?><div class="text-danger small">เกินกำหนด</div><?php endif; ?>
</td><?php endforeach; ?>
<td<?= $section==='templates'?' style="min-width:200px;white-space:normal"':' class="text-nowrap"' ?>>
<?php if($section==='groups'&&$canManage): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/groups/<?= $id ?>/edit">แก้ไข</a>
<form class="d-inline" method="post" action="<?= APP_URL ?>/pm-it/groups/<?= $id ?>/delete" onsubmit="return confirm('ยืนยันลบกลุ่มแบบฟอร์มนี้ รวมถึง Revision และหัวข้อตรวจในกลุ่ม? ลบได้เฉพาะกลุ่มที่ไม่มีแผน PM หรือประวัติผลตรวจอ้างอิง')"><?= $csrf ?><button class="btn btn-sm btn-outline-danger">ลบ</button></form>
<?php elseif($section==='templates'): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/templates/<?= $id ?>">จัดการหัวข้อ PM</a>
<?php if($canManage): ?><div class="mt-2"><a class="btn btn-sm btn-primary" href="<?= APP_URL ?>/pm-it/items/create?template_id=<?= $id ?>">+ เพิ่มหัวข้อตรวจ</a></div><?php endif; ?>
<?php elseif($section==='batches'): ?>
<a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/schedules?batch_id=<?= $id ?>">ดูงานตรวจ</a>
<?php if($canManage&&$r['status']!=='cancelled'): ?><form method="post" action="<?= APP_URL ?>/pm-it/batches/<?= $id ?>/cancel" class="d-inline" onsubmit="return confirm('ยกเลิกแผนทั้งชุดหรือไม่?')"><?= $csrf ?><button class="btn btn-sm btn-outline-danger">ยกเลิก</button></form><?php endif; ?>
<?php elseif($section==='schedules'): ?>
<?php if(!empty($r['record_id'])): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/records/<?= (int)$r['record_id'] ?>">เปิดผลตรวจ</a>
<?php elseif($r['status']==='pending'&&($canManage||empty($r['assigned_to'])||(int)$r['assigned_to']===$actor)): ?><form method="post" action="<?= APP_URL ?>/pm-it/schedules/<?= $id ?>/start"><?= $csrf ?><button class="btn btn-sm btn-primary">เริ่มตรวจ</button></form><?php endif; ?>
<?php if($canManage&&$r['status']==='pending'): ?><details class="mt-2"><summary>มอบหมายผู้ตรวจ</summary><form method="post" action="<?= APP_URL ?>/pm-it/schedules/<?= $id ?>/assign"><?= $csrf ?><select class="form-select form-select-sm my-2" name="assigned_to" aria-label="ผู้ตรวจ"><option value="">ยังไม่มอบหมาย</option><?php foreach($options['users'] as $u): ?><option value="<?= (int)$u['svp_user_id'] ?>" <?= (int)$r['assigned_to']===(int)$u['svp_user_id']?'selected':'' ?>><?= $e($u['first_name'].' '.$u['last_name']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">บันทึกผู้ตรวจ</button></form></details><?php endif; ?>
<?php elseif($section==='records'): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/records/<?= $id ?>">ดูผลตรวจ</a>
<?php elseif($section==='operations'): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/records/<?= (int)$r['pm_record_it_id'] ?>#operations">จัดการงานแก้ไข</a>
<?php elseif($section==='audit'): ?><details><summary>รายละเอียด</summary><div style="max-width:500px;white-space:normal"><strong>ก่อน</strong><pre class="text-wrap"><?= $e($r['old_values']??'—') ?></pre><strong>หลัง</strong><pre class="text-wrap"><?= $e($r['new_values']??'—') ?></pre></div></details>
<?php endif; ?>
</td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if($total>50): ?><nav class="d-flex justify-content-between align-items-center">
<a class="btn btn-outline-secondary <?= $page<=1?'disabled':'' ?>" href="?<?= $e(http_build_query($query+['page'=>max(1,$page-1)])) ?>">ก่อนหน้า</a>
<span>หน้า <?= $page ?> / <?= (int)ceil($total/50) ?></span>
<a class="btn btn-outline-secondary <?= $page>=ceil($total/50)?'disabled':'' ?>" href="?<?= $e(http_build_query($query+['page'=>$page+1])) ?>">ถัดไป</a></nav><?php endif; ?>
</div></section>
