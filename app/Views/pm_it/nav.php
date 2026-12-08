<?php
$e=[PmITView::class,'e'];$csrf=PmITView::csrf();
?>
<div class="p-4 mb-4 rounded-4 text-white" style="background:#125765">
    <small class="text-uppercase">Preventive Maintenance · IT</small>
    <h1 class="h3 mt-2 mb-2">จัดการงาน PM อุปกรณ์ IT</h1>
    <div>ประเภทอุปกรณ์ → แบบฟอร์ม → Revision → แผนตรวจ → ผลตรวจ → งานแก้ไข → ปิดงาน</div>
</div>
<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="เมนู PM IT">
<?php foreach(PmITReport::SECTIONS as $key=>$d): if($key==='audit'&&!$canManage)continue; ?>
    <a class="btn <?= ($section??'')===$key?'btn-primary':'btn-outline-secondary' ?>" href="<?= APP_URL ?>/pm-it/<?= $key ?>"><?= $e($d[0]) ?></a>
<?php endforeach; ?>
<?php if($canManage): ?><a class="btn btn-outline-success ms-auto" href="<?= APP_URL ?>/pm-it/export">Export ทั้งโมดูล (.xlsx)</a><?php endif; ?>
</nav>
<?php if(!empty($pmError)): ?><div role="alert" class="alert alert-danger"><?= $e($pmError) ?></div><?php endif; ?>
