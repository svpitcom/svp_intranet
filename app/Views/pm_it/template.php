<?php $section = 'templates';
require __DIR__ . '/nav.php';
$id = (int)$row['pm_it_template_id']; ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between gap-3">
            <div>
                <h2 class="h4">Revision <?= $e($row['revision']) ?></h2><span class="badge bg-secondary"><?= $e(PmITView::label($row['status'])) ?></span>
            </div>
            <?php if ($canManage): ?><div class="d-flex gap-2 align-items-start">
                    <?php if ($row['status'] === 'draft'): ?><a class="btn btn-outline-primary" href="<?= APP_URL ?>/pm-it/templates/<?= $id ?>/edit">แก้ไข Revision</a><?php endif; ?>
                    <a class="btn btn-outline-primary" href="<?= APP_URL ?>/pm-it/templates/create?source=<?= $id ?>">คัดลอกเป็น Revision ใหม่</a>
                </div><?php endif; ?>
        </div>
        <p class="mt-3 mb-1">มีผล <?= $e($row['effective_date']) ?> ถึง <?= $e($row['expiry_date']) ?> · ตรวจทุก <?= (int)$row['frequency_days'] ?> วัน</p>
        <p class="text-muted"><?= nl2br($e($row['change_note'])) ?></p>
        <?php if ($row['status'] === 'published'): ?><p class="small">Published: <?= $e($row['published_at']) ?></p><?php endif; ?>
        <?php if ($checks): ?><div class="alert alert-warning"><strong>ยังไม่พร้อม Publish</strong>
                <ul class="mb-0 mt-2"><?php foreach ($checks as $check): ?><li><?= $e($check) ?></li><?php endforeach; ?></ul>
            </div>
        <?php elseif ($row['status'] === 'retired'): ?><div class="alert alert-secondary">Revision นี้เลิกใช้แล้ว เก็บไว้สำหรับอ้างอิงประวัติผลตรวจ</div><?php else: ?><div class="alert alert-success">ตรวจสอบ Checklist ผ่าน พร้อมใช้งานตามช่วงวันที่ที่กำหนด</div><?php endif; ?>
        <?php if ($canManage && $row['status'] === 'draft'): ?><form method="post" action="<?= APP_URL ?>/pm-it/templates/<?= $id ?>/publish" onsubmit="return confirm('ยืนยันเผยแพร่แบบฟอร์มนี้หรือไม่?')"><?= $csrf ?><button class="btn btn-success" <?= $checks ? 'disabled' : '' ?>>Publish Template</button></form><?php endif; ?>
        <?php if ($canManage && $row['status'] === 'published'): ?><details>
                <summary>สิ้นสุดการใช้ Revision</summary>
                <form class="d-flex flex-wrap gap-2 mt-3" method="post" action="<?= APP_URL ?>/pm-it/templates/<?= $id ?>/end-validity"><?= $csrf ?><label class="align-self-center" for="end-date">วันที่สิ้นสุด</label><input class="form-control w-auto" id="end-date" type="date" name="expiry_date" value="<?= $e($row['expiry_date']) ?>" required><button class="btn btn-outline-primary">บันทึกวันสิ้นสุด</button></form>
                <p class="small mt-2">ใช้ก่อน Publish Revision ใหม่ เพื่อไม่ให้ช่วงวันที่ทับซ้อนกัน</p>
                <form method="post" action="<?= APP_URL ?>/pm-it/templates/<?= $id ?>/retire" onsubmit="return confirm('เลิกใช้ Revision นี้หรือไม่?')"><?= $csrf ?><button class="btn btn-outline-danger">เลิกใช้ Revision</button></form>
            </details><?php endif; ?>
    </div>
</section>
<section class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
            <h3 class="h5">Checklist</h3>
            <?php if ($canManage): ?><a class="btn btn-primary" href="<?= APP_URL ?>/pm-it/items/create?template_id=<?= $id ?>">+ เพิ่มหัวข้อตรวจ</a><?php endif; ?>
        </div>
        <p class="text-muted small">เพิ่ม แก้ไข และลบหัวข้อได้ทันที การเปลี่ยนแปลงใช้กับงานตรวจที่เริ่มใหม่ ผลตรวจที่บันทึกแล้วคงข้อมูลเดิม หัวข้อที่มีประวัติจะปิดใช้งานแทนการลบถาวร</p>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ลำดับ / หมวด</th>
                        <th>หัวข้อ</th>
                        <th>วิธีตรวจ / เกณฑ์</th>
                        <th>รูปแบบ</th>
                        <th>สถานะ</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $i): ?><tr>
                            <td><?= (int)$i['sequence_no'] ?> · <?= $e($i['section_name']) ?></td>
                            <td><?= $e($i['item_code']) ?><br><strong><?= $e($i['pm_it_name']) ?></strong></td>
                            <td><?= nl2br($e($i['inspection_method'])) ?>
                                <hr class="my-2"><?= nl2br($e($i['standard'])) ?>
                            </td>
                            <td><?= $e($i['item_type']) ?><br><?= $i['is_required'] ? 'บังคับตรวจ' : 'ไม่บังคับ' ?></td>
                            <td><?= $i['is_active'] ? 'ใช้งาน' : 'ปิดใช้งาน' ?></td>
                            <td><?php if ($canManage): ?><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/items/<?= (int)$i['pm_it_template_item_id'] ?>/edit">แก้ไข</a>
                                    <form class="d-inline" method="post" action="<?= APP_URL ?>/pm-it/items/<?= (int)$i['pm_it_template_item_id'] ?>/delete" onsubmit="return confirm('ยืนยันลบหัวข้อนี้หรือไม่? หากมีประวัติผลตรวจ ระบบจะปิดใช้งานเพื่อรักษาประวัติ')"><?= $csrf ?><button class="btn btn-sm btn-outline-danger">ลบหัวข้อ</button></form>
                                <?php endif; ?>
                            </td>
                        </tr><?php endforeach; ?><?php if (!$items): ?><tr>
                            <td colspan="6" class="text-muted text-center py-4">ยังไม่มีหัวข้อตรวจ</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>