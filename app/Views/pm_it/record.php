<?php $section = 'records';
require __DIR__ . '/nav.php';
$id = (int)$record['pm_record_it_id']; ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between">
            <div>
                <h2 class="h4"><?= $e($record['record_no']) ?></h2><span class="badge bg-secondary"><?= $e(PmITView::label($record['status'])) ?></span>
            </div><a class="btn btn-outline-success align-self-start" href="<?= APP_URL ?>/pm-it/records/<?= $id ?>/export">Export ผลตรวจ (.xlsx)</a>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6"><strong><?= $e($record['device_name_snapshot']) ?></strong><br>รหัส <?= $e($record['device_code_snapshot']) ?> · <?= $e($record['device_type_snapshot']) ?><br>แผนก: <?= $e($record['department_snapshot'] ?: '—') ?></div>
            <div class="col-md-6">วันที่ตรวจ <?= $e($record['inspection_date']) ?><br>Revision ที่ใช้ตรวจ: <strong><?= $e($record['template_revision_snapshot']) ?></strong><br>ผู้ตรวจ ID <?= (int)$record['inspector_id'] ?> · เวลา <?= $e($record['start_time']) ?> – <?= $e($record['end_time'] ?? '') ?></div>
        </div>
        <?php if ($rejection): ?><div class="alert alert-warning mt-3">ส่งกลับแก้ไข: <?= $e($rejection) ?></div><?php endif; ?>
    </div>
</section>
<form method="post" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/items">
    <?= $csrf ?><input type="hidden" name="etag" value="<?= $e($etag) ?>">
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h3 class="h5">ผลตรวจ Checklist</h3>
            <p class="text-muted small">ข้อมูลหัวข้อตรวจบันทึกไว้ ณ วันที่เปิดงาน · N/A และผลไม่ผ่านต้องระบุเหตุผล</p>
            <?php foreach ($answers as $i):
                $iid = (int)$i['pm_record_items_id'];
                $p = PmRecordItem::payload($i);
                $a = $old['answers'][$iid] ?? [];
                $result = $a['result'] ?? ($p['answered'] ? $i['result'] : '');
                $value = $a['value'] ?? $p['value'];
                $presence = $a['presence_status'] ?? $i['presence_status'];
                $remark = $a['remark'] ?? $i['remark'];
            ?>
                <fieldset class="border rounded-3 p-3 mb-3" <?= !$editable ? 'disabled' : '' ?>>
                    <legend class="float-none w-auto px-2 fs-6"><?= $e(($p['sequence'] ?? '') . ' · ' . $i['section_snapshot']) ?></legend>
                    <div class="fw-semibold"><?= $e($i['topic_snapshot']) ?> <?= !empty($p['required']) ? '<span class="text-danger">* บังคับตรวจ</span>' : '' ?></div>
                    <div class="row my-2">
                        <div class="col-md-6"><small class="text-muted">วิธีตรวจ</small>
                            <div><?= nl2br($e($i['method_snapshot'])) ?></div>
                        </div>
                        <div class="col-md-6"><small class="text-muted">เกณฑ์มาตรฐาน</small>
                            <div><?= nl2br($e($i['standard_snapshot'])) ?></div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label" for="presence-<?= $iid ?>">พบรายการ</label><select id="presence-<?= $iid ?>" class="form-select" name="answers[<?= $iid ?>][presence_status]">
                                <option value="present" <?= $presence === 'present' ? 'selected' : '' ?>>พบ</option>
                                <option value="absent" <?= $presence === 'absent' ? 'selected' : '' ?>>ไม่พบ</option>
                            </select></div>
                        <div class="col-md-3"><label class="form-label" for="result-<?= $iid ?>">ผลตรวจ</label><select id="result-<?= $iid ?>" class="form-select" name="answers[<?= $iid ?>][result]">
                                <option value="">ยังไม่ได้ตรวจ</option><?php foreach (['normal' => 'ผ่าน', 'abnormal' => 'ไม่ผ่าน', 'na' => 'N/A'] as $k => $label): ?><option value="<?= $k ?>" <?= $result === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                            </select></div>
                        <?php if ($p['type'] !== 'pass_fail'): ?><div class="col-md-6"><label class="form-label" for="value-<?= $iid ?>">ค่าที่ตรวจพบ</label>
                                <?php if (in_array($p['type'], ['select', 'checkbox'], true)): ?><select id="value-<?= $iid ?>" class="form-select" name="answers[<?= $iid ?>][value]">
                                        <option value="">— เลือก —</option><?php $choices = $p['type'] === 'checkbox' ? ['yes' => 'ทำแล้ว', 'no' => 'ยังไม่ทำ'] : array_combine($p['options'], $p['options']);
                                                                            foreach ($choices as $k => $label): ?><option value="<?= $e($k) ?>" <?= (string)$value === (string)$k ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?>
                                    </select>
                                <?php else: ?><input id="value-<?= $iid ?>" class="form-control" type="<?= $p['type'] === 'number' ? 'number' : 'text' ?>" <?= $p['type'] === 'number' ? 'step="any"' : '' ?> name="answers[<?= $iid ?>][value]" value="<?= $e($value) ?>" maxlength="10000"><?php endif; ?></div><?php endif; ?>
                        <div class="col-12"><label class="form-label" for="remark-<?= $iid ?>">รายละเอียด / เหตุผล</label><textarea id="remark-<?= $iid ?>" class="form-control" name="answers[<?= $iid ?>][remark]" rows="2" maxlength="10000"><?= $e($remark) ?></textarea></div>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <?php if ($editable): ?>
                <label class="form-label" for="acknowledged">ผู้รับทราบผล (ถ้ามี)</label><input class="form-control mb-3" id="acknowledged" name="user_acknowledged_by" maxlength="150" value="<?= $e($old['user_acknowledged_by'] ?? $record['user_acknowledged_by'] ?? '') ?>">
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">บันทึกฉบับร่าง</button><button class="btn btn-success" formaction="<?= APP_URL ?>/pm-it/records/<?= $id ?>/submit" onclick="return confirm('ส่งผลตรวจเพื่ออนุมัติปิดงานหรือไม่?')">ส่งผลตรวจ / ขอปิดงาน</button></div>
                <p class="small text-muted mt-2 mb-0">หากพบปัญหา ให้บันทึกฉบับร่างก่อน แล้วดำเนินงานแก้ไขด้านล่าง</p>
            <?php endif; ?>
        </div>
    </section>
</form>
<section class="card border-0 shadow-sm mb-4" id="operations">
    <div class="card-body p-4">
        <h3 class="h5">งานแก้ไข</h3>
        <?php if (!$operations): ?><p class="text-muted">ยังไม่มีงานแก้ไข</p><?php endif; ?>
        <?php foreach ($operations as $op): $oid = (int)$op['pm_operations_id']; ?>
            <form class="border rounded-3 p-3 mb-3" method="post" action="<?= APP_URL ?>/pm-it/operations/<?= $oid ?>/edit">
                <?= $csrf ?><fieldset <?= !$editable ? 'disabled' : '' ?>>
                    <input type="hidden" name="pm_it_name" value="<?= $e($op['pm_it_name']) ?>">
                    <h4 class="h6"><?= $e($op['pm_it_name']) ?></h4>
                    <p><?= nl2br($e(PmOperation::issue($op))) ?></p>
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label" for="op-status-<?= $oid ?>">สถานะ</label><select class="form-select" id="op-status-<?= $oid ?>" name="status"><?php foreach (['incomplete' => 'ยังไม่เสร็จ', 'completed' => 'แก้ไขเสร็จแล้ว'] as $k => $label): ?><option value="<?= $k ?>" <?= $op['status'] === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3"><label class="form-label" for="op-result-<?= $oid ?>">ผลแก้ไข</label><select id="op-result-<?= $oid ?>" class="form-select" name="result">
                                <option value="">ยังไม่ระบุ</option>
                                <option value="normal" <?= $op['result'] === 'normal' ? 'selected' : '' ?>>ผ่าน</option>
                                <option value="abnormal" <?= $op['result'] === 'abnormal' ? 'selected' : '' ?>>ไม่ผ่าน</option>
                            </select></div>
                        <div class="col-md-6"><label class="form-label" for="op-detail-<?= $oid ?>">วิธีดำเนินการและผล</label><textarea id="op-detail-<?= $oid ?>" class="form-control" name="detail" maxlength="60000"><?= $e($op['detail']) ?></textarea></div>
                    </div>
                    <?php if ($editable): ?><button class="btn btn-outline-primary mt-3">บันทึกงานแก้ไข</button><?php endif; ?>
                </fieldset>
            </form><?php endforeach; ?>
        <?php if ($editable): ?><details>
                <summary>+ เพิ่มงานแก้ไขเพิ่มเติม</summary>
                <form class="mt-3" method="post" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/operations"><?= $csrf ?>
                    <?php PmITView::field('pm_it_name', 'หัวข้องานแก้ไข');
                    PmITView::field('pm_it_detail', 'ปัญหาที่พบ', '', 'textarea', [], false, 60000); ?>
                    <input type="hidden" name="status" value="incomplete"><button class="btn btn-outline-primary">เพิ่มงานแก้ไข</button>
                </form>
            </details><?php endif; ?>
    </div>
</section>
<section class="card border-0 shadow-sm mb-4" id="attachments">
    <div class="card-body p-4">
        <h3 class="h5">หลักฐานการตรวจ / การแก้ไข</h3>
        <?php foreach ($attachments as $a): ?><div class="mb-2"><a href="<?= APP_URL ?>/pm-it/attachments/<?= (int)$a['pm_attachment_id'] ?>"><?= $e($a['file_name']) ?></a> <small class="text-muted">(<?= number_format((int)$a['file_size'] / 1024, 1) ?> KB) · <?= $e($a['created_at']) ?></small></div><?php endforeach; ?>
        <?php if ($editable): ?><form method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/attachments"><?= $csrf ?><label class="form-label" for="evidence">แนบ JPEG, PNG หรือ PDF (สูงสุด 10 MB หรือตามที่เซิร์ฟเวอร์อนุญาต)</label><input id="evidence" type="file" name="attachment" accept="image/jpeg,image/png,application/pdf" required class="form-control mb-2"><button class="btn btn-outline-primary">แนบหลักฐาน</button></form><?php endif; ?>
    </div>
</section>
<?php if ($canManage && $record['status'] === 'submitted'): ?><section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h3 class="h5">ตรวจทานและปิดงาน</h3>
            <form method="post" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/approve" onsubmit="return confirm('อนุมัติและปิดงาน PM นี้หรือไม่?')"><?= $csrf ?><button class="btn btn-success">อนุมัติและปิดงาน</button></form>
            <form method="post" class="mt-3" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/reject"><?= $csrf ?><label for="reject-reason" class="form-label">เหตุผลส่งกลับแก้ไข</label><textarea id="reject-reason" name="reason" required maxlength="3000" class="form-control mb-2"></textarea><button class="btn btn-outline-danger">ส่งกลับแก้ไข</button></form>
        </div>
    </section><?php endif; ?>