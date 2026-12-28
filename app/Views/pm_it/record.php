<?php
$section = 'records';
require __DIR__ . '/nav.php';
$id = (int)$record['pm_record_it_id'];
$groups = PmITFormExport::sections($answers);
$ack = PmUserReply::acknowledgements($record, $replies ?? []);
// Never restore form input from a different record or an earlier round.
if (($old['etag'] ?? null) !== $etag) $old = [];
?>
<style>
.pm005 .card {width:100%;max-width:none}
.pm005 .sheet {border:1px solid #aec3cd;border-radius:12px;overflow:hidden;background:white}
.pm005 .sheet-head {display:grid;grid-template-columns:2fr 1fr 1fr;text-align:center}
.pm005 .sheet-head>div {padding:1rem;border-bottom:1px solid #aec3cd;overflow-wrap:anywhere}
.pm005 .sign {border-left:1px solid #aec3cd;display:flex;flex-direction:column;justify-content:center;gap:.5rem}
.pm005 .meta {display:grid;grid-template-columns:1fr 1fr;text-align:left;gap:.5rem 1rem}
.pm005 .grid {width:100%;table-layout:fixed;border-collapse:collapse}
.pm005 .grid th,.pm005 .grid td {border:1px solid #bccfd7;padding:.65rem;vertical-align:middle;overflow-wrap:anywhere}
.pm005 .grid th {background:#e7f2f4;color:#114956;text-align:center;font-size:.92rem}
.pm005 .grid td {white-space:pre-line}
.pm005 .grid td:last-child {white-space:normal}
.pm005 .grid select,.pm005 .grid textarea,.pm005 .grid input {font-size:.94rem;padding:.5rem}
.pm005 .grid select {padding-right:1.6rem;background-position:right .35rem center}
.pm005 .grid tr:focus-within {background:#f3fafc}
.pm005 .grid caption {caption-side:top;background:#135765;color:white;padding:.65rem 1rem}
@media(max-width:1150px){
.pm005 .sheet-head{grid-template-columns:1fr 1fr}
.pm005 .meta,.pm005 .heading{grid-column:1/-1}
.pm005 .grid,.pm005 .grid tbody,.pm005 .grid caption{display:block}
.pm005 .grid thead,.pm005 .grid colgroup{display:none}
.pm005 .grid tr{display:grid;grid-template-columns:1fr 1fr;border-bottom:3px solid #aec3cd}
.pm005 .grid td{display:block;grid-column:1/-1}
.pm005 .grid td:nth-child(5),.pm005 .grid td:nth-child(6){grid-column:auto}
.pm005 .grid td:before{content:attr(data-label);display:block;color:#125765;font-size:.85rem;font-weight:600}
}
</style>
<div class="pm005">
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <strong><?= $e($record['record_no']) ?></strong>
    <span class="badge bg-secondary"><?= $e(PmITView::label($record['status'])) ?></span>
    <a class="btn btn-outline-success ms-auto" href="<?= APP_URL ?>/pm-it/records/<?= $id ?>/export">Export IT-F-005 (.xlsx)</a>
</div>
<?php if (!empty($source_note)): ?><p class="small text-muted"><?= $e($source_note) ?></p><?php endif; ?>
<?php if ($rejection): ?><div class="alert alert-warning">ส่งกลับแก้ไข <?= $e($rejection) ?></div><?php endif; ?>
<form method="post" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/items">
    <?= $csrf ?><input type="hidden" name="etag" value="<?= $e($etag) ?>">
    <section class="sheet mb-4">
        <div class="sheet-head">
            <div class="heading" style="grid-column:1/-1"><h2 class="h4 mb-1"><?= $e(PmInspection::TITLE) ?></h2>SV POLYMER CO., LTD.</div>
            <div class="meta">
                <span>ชื่อเครื่องคอมพิวเตอร์</span><strong><?= $e($record['device_name_snapshot']) ?></strong>
                <span>หมายเลขเครื่อง</span><strong><?= $e($serial ?? $record['device_code_snapshot']) ?></strong>
                <span>แผนก / ฝ่าย</span><strong><?= $e($record['department_snapshot'] ?: '—') ?></strong>
                <?php if (!$editable): ?>
                <span>วันที่ตรวจสอบ</span><strong><?= $e(date('d/m/Y',strtotime($record['inspection_date']))) ?></strong>
                <?php endif; ?>
                <span>ประเภท / Revision</span><strong><?= $e($record['device_type_snapshot'].' · '.$record['template_revision_snapshot']) ?></strong>
                <?php if (isset($revisionPeriod)): ?>
                    <span>ช่วงที่ใช้แบบตรวจนี้</span>
                    <strong><?= $e(date('d/m/Y', strtotime($revisionPeriod[0]))) ?> – <?= $e(date('d/m/Y', strtotime($revisionPeriod[1]))) ?></strong>
                <?php endif; ?>
            </div>
            <div class="sign">ผู้จัดการแผนกไอที<strong><?= $e(($manager ?? '') ?: '—') ?></strong><small>IT MGR.</small></div>
            <div class="sign">ผู้รับผิดชอบการตรวจสอบ<strong><?= $e($inspector ?? $record['inspector_id']) ?></strong><small>IT</small></div>
        </div>
        <?php if ($editable): ?>
        <div class="p-3" id="inspection-times">
            <div class="d-flex flex-wrap align-items-end gap-3">
                <label>วันที่ตรวจสอบ
                    <input class="form-control mt-1" type="date" name="inspection_date" required min="<?= $e($revisionPeriod[0] ?? '1000-01-01') ?>" max="<?= $e(min($revisionPeriod[1] ?? '9999-12-31', date('Y-m-d'))) ?>" data-today="<?= date('Y-m-d') ?>" value="<?= $e($old['inspection_date'] ?? $record['inspection_date']) ?>">
                </label>
                <label>เวลาเริ่มตรวจ
                    <input class="form-control mt-1" type="time" step="1" name="start_time" required value="<?= $e($old['start_time'] ?? $record['start_time'] ?? '') ?>">
                </label>
                <label>เวลาสิ้นสุด
                    <input class="form-control mt-1" type="time" step="1" name="end_time" value="<?= $e($old['end_time'] ?? $record['end_time'] ?? '') ?>">
                </label>
                <output class="py-2 fw-bold text-primary"></output>
            </div>
            <div class="small text-muted mt-2">ลงผลย้อนหลังให้ระบุเวลาเริ่มและสิ้นสุดในวันเดียวกัน หากตรวจวันนี้และเว้นเวลาสิ้นสุดไว้ ระบบจะใช้เวลาที่ส่งผลตรวจ</div>
        </div>
        <script>
        (() => {
            const panel = document.getElementById('inspection-times');
            const {inspection_date: day, start_time: start, end_time: end} = panel.closest('form').elements;
            const refresh = () => {
                const duration = end.valueAsNumber - start.valueAsNumber;
                end.setCustomValidity(duration < 0 ? 'เวลาสิ้นสุดต้องไม่ก่อนเวลาเริ่มตรวจ' : '');
                panel.querySelector('output').textContent = duration >= 0
                    ? 'รวม ' + Math.floor(duration / 60000) + ' นาที'
                    : duration < 0 ? 'กรุณาตรวจสอบเวลา' : 'รวม — นาที';
            };
            panel.addEventListener('input', refresh);
            day.form.addEventListener('submit', event => {
                if (event.submitter?.hasAttribute('formaction') && day.value < day.dataset.today && !end.value) {
                    event.preventDefault();
                    end.setCustomValidity('กรุณาระบุเวลาสิ้นสุดสำหรับผลตรวจย้อนหลัง');
                    end.reportValidity();
                    end.setCustomValidity('');
                }
            });
            refresh();
        })();
        </script>
        <?php else: ?>
        <div class="px-3 py-2">เวลาตรวจ <?= $e($record['start_time']) ?> – <?= $e($record['end_time'] ?? '—') ?> น. · รวม <?= $e($record['total_minutes'] ?? '—') ?> นาที</div>
        <?php endif; ?>
        <div class="px-3 pb-3 small text-muted">* บังคับตรวจ · หากผิดปกติหรือเลือก N/A ให้ระบุเหตุผล · Excel ใช้ผลที่บันทึกแล้ว</div>
        <fieldset <?= !$editable ? 'disabled' : '' ?>>
        <?php foreach ($groups as $kind=>$items): if (!$items) continue; ?>
        <table class="grid">
        <caption><?= $kind==='safety'?'รายละเอียดการตรวจสอบด้านความปลอดภัย':'ผลตรวจ Checklist' ?></caption>
        <colgroup><?php foreach ([5,17,16,16,11,14,21] as $width): ?><col style="width:<?= $width ?>%"><?php endforeach; ?></colgroup>
        <thead><tr><th>NO.</th><th>หัวข้อที่ทำการตรวจสอบ</th><th>วิธีการตรวจสอบ</th><th>มาตรฐาน</th><th>สถานะ</th><th>ผลการตรวจสอบ</th><th>รายละเอียด</th></tr></thead>
        <tbody>
        <?php foreach ($items as $index=>$i):
            $iid = (int)$i['pm_record_items_id'];
            $p = PmRecordItem::payload($i);
            $a = $old['answers'][$iid] ?? [];
            $result = $a['result'] ?? ($p['answered'] ? $i['result'] : '');
            $value = $a['value'] ?? $p['value'];
            $presence = $a['presence_status'] ?? $i['presence_status'];
            $remark = $a['remark'] ?? $i['remark'];
        ?>
        <tr>
            <td data-label="ลำดับ" class="text-center"><?= (int)($p['sequence'] ?? $index+1) ?></td>
            <td data-label="หัวข้อ"><small class="text-muted d-block"><?= $e($i['section_snapshot']) ?></small><strong><?= $e($i['topic_snapshot']) ?></strong><?= $p['required']?'<span class="text-danger"> *</span>':'' ?></td>
            <td data-label="วิธีการตรวจสอบ"><?= $e($i['method_snapshot']) ?></td>
            <td data-label="มาตรฐาน"><?= $e($i['standard_snapshot']) ?></td>
            <td data-label="สถานะ"><select aria-label="สถานะ <?= $iid ?>" class="form-select" name="answers[<?= $iid ?>][presence_status]"><option value="present" <?= $presence==='present'?'selected':'' ?>>มี</option><option value="absent" <?= $presence==='absent'?'selected':'' ?>>ไม่มี</option></select></td>
            <td data-label="ผลการตรวจสอบ"><select aria-label="ผลตรวจ <?= $iid ?>" class="form-select" name="answers[<?= $iid ?>][result]"><option value="">ยังไม่ตรวจ</option><?php foreach (['normal'=>'ปกติ','abnormal'=>'ผิดปกติ','na'=>'N/A'] as $key=>$label): ?><option value="<?= $key ?>" <?= $result===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></td>
            <td data-label="รายละเอียด"><?php if ($p['type'] !== 'pass_fail'): ?><div class="mb-2"><label class="form-label" for="value-<?= $iid ?>">ค่าที่ตรวจพบ</label>
                                <?php if (in_array($p['type'], ['select', 'checkbox'], true)): ?><select id="value-<?= $iid ?>" class="form-select" name="answers[<?= $iid ?>][value]">
                                        <option value="">— เลือก —</option><?php $choices = $p['type'] === 'checkbox' ? ['yes' => 'ทำแล้ว', 'no' => 'ยังไม่ทำ'] : array_combine($p['options'], $p['options']);
                                                                            foreach ($choices as $k => $label): ?><option value="<?= $e($k) ?>" <?= (string)$value === (string)$k ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?>
                                    </select>
                                <?php else: ?><input id="value-<?= $iid ?>" class="form-control" type="<?= $p['type'] === 'number' ? 'number' : 'text' ?>" <?= $p['type'] === 'number' ? 'step="any"' : '' ?> name="answers[<?= $iid ?>][value]" value="<?= $e($value) ?>" maxlength="10000"><?php endif; ?></div><?php endif; ?>
            <textarea class="form-control" aria-label="รายละเอียดหรือเหตุผล <?= $iid ?>" placeholder="รายละเอียด / เหตุผล" name="answers[<?= $iid ?>][remark]" rows="2" maxlength="10000"><?= $e($remark) ?></textarea></td>
        </tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endforeach; ?>
        </fieldset>
        <div class="p-3">
            <?php if (!$editable): ?>
                <div>ชื่อที่บันทึกในแบบฟอร์ม <?= $e($ack['manual'] ?: '—') ?></div>
                <div>ผู้ตอบรับในระบบรอบนี้ <?= $e($ack['label']) ?></div>
            <?php endif; ?>
            <?php if ($editable): ?>
                <?php if ($recipient): ?>
                    <div class="alert alert-info">
                        <label class="d-flex align-items-center gap-2">
                            <input type="checkbox" class="form-check-input mt-0" name="notify_owner" value="1" <?= !isset($old['answers']) || isset($old['notify_owner']) ? 'checked' : '' ?>>
                            <span>ส่งสรุปผล PM ให้ผู้ใช้งานเครื่อง <strong><?= $e(trim($recipient['first_name'].' '.$recipient['last_name'])) ?></strong> (ID <?= (int)$recipient['svp_user_id'] ?>)</span>
                        </label>
                        <small>แจ้งผ่านกระดิ่งเมื่อกด “ส่งผลตรวจ / ขอปิดงาน” เท่านั้น การส่งไม่ถือว่าผู้ใช้รับทราบแล้ว</small>
                    </div>
                <?php else: ?>
                    <p class="alert alert-warning">ไม่พบผู้ใช้งานเครื่องที่เปิดใช้งานในทะเบียนอุปกรณ์ ขอปิดงานได้โดยไม่มีการแจ้งผู้ใช้</p>
                <?php endif; ?>
                <label class="form-label" for="acknowledged">ชื่อผู้รับทราบที่ผู้ตรวจกรอกเอง (ถ้ามี)</label><input class="form-control mb-3" id="acknowledged" name="user_acknowledged_by" maxlength="150" value="<?= $e($old['user_acknowledged_by'] ?? $ack['manual']) ?>">
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">บันทึกฉบับร่าง</button><button class="btn btn-success" formaction="<?= APP_URL ?>/pm-it/records/<?= $id ?>/submit" onclick="return confirm('ส่งผลตรวจเพื่ออนุมัติปิดงานหรือไม่?')">ส่งผลตรวจ / ขอปิดงาน</button></div>
                <p class="small text-muted mt-2 mb-0">หากพบปัญหา ให้บันทึกฉบับร่างก่อน แล้วดำเนินงานแก้ไขด้านล่าง</p>
            <?php endif; ?>
        </div>
    </section>
</form>
<?php if (!empty($replies)): ?>
<section class="card p-4 mb-4" id="pm-replies">
    <h3 class="h5">คำตอบจากผู้ใช้งานเครื่อง</h3>
    <?php foreach ($replies as $reply): ?>
        <div class="border-top pt-2 mt-2 text-break">
            <strong><?= $e($reply['pm_reply_name'] ?: trim($reply['first_name'].' '.$reply['last_name']) ?: 'ID '.$reply['user_id']) ?></strong>
            <?= $reply['pm_withdrawn'] ? ' · รอบที่ส่งกลับแก้ไข' : '' ?>
            <?= $reply['pm_reply_at'] ? ' · รับทราบเมื่อ '.$e($reply['pm_reply_at']) : ($reply['pm_withdrawn'] ? '' : ' · รอตอบกลับ') ?>
            <div><?= nl2br($e($reply['pm_reply'] ?? '')) ?></div>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<section class="card border-0 shadow-sm mb-4" id="operations">
    <div class="card-body p-4">
        <h3 class="h5">งานแก้ไข</h3>
        <?php if (!$operations): ?><p class="text-muted">ยังไม่มีงานแก้ไข</p><?php endif; ?>
        <?php foreach ($operations as $op): $oid = (int)$op['pm_operations_id']; ?>
            <form class="border rounded-3 p-3 mb-3" method="post" action="<?= APP_URL ?>/pm-it/operations/<?= $oid ?>/edit">
                <?= $csrf ?><fieldset <?= !$editable ? 'disabled' : '' ?>>
                    <input type="hidden" name="etag" value="<?= $e($etag) ?>">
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
                    <input type="hidden" name="etag" value="<?= $e($etag) ?>">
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
            <?php if ($submission_id): ?>
                <form method="post" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/approve" onsubmit="return confirm('อนุมัติและปิดงาน PM นี้หรือไม่?')">
                    <?= $csrf ?><input type="hidden" name="submission_id" value="<?= (int)$submission_id ?>">
                    <button class="btn btn-success">อนุมัติและปิดงาน</button>
                </form>
                <form method="post" class="mt-3" action="<?= APP_URL ?>/pm-it/records/<?= $id ?>/reject">
                    <?= $csrf ?><input type="hidden" name="submission_id" value="<?= (int)$submission_id ?>">
                    <label for="reject-reason" class="form-label">เหตุผลส่งกลับแก้ไข</label>
                    <textarea id="reject-reason" name="reason" required maxlength="3000" class="form-control mb-2"></textarea>
                    <button class="btn btn-outline-danger">ส่งกลับแก้ไข</button>
                </form>
            <?php else: ?>
                <p class="alert alert-warning">ไม่พบประวัติการส่งตรวจ กรุณาให้ผู้ดูแลตรวจสอบ Audit Log ก่อนปิดงาน</p>
            <?php endif; ?>
        </div>
    </section><?php endif; ?>
<div class="d-flex flex-wrap justify-content-between small text-muted"><span>Control Copy Lay Out · IT</span><span><?= $e(PmInspection::REVISION) ?></span></div>
</div>
