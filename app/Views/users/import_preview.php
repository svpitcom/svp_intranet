<?php
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="card-modern p-4">
    <h1 class="h4">ตรวจการแก้ไขรายชื่อผู้ใช้จาก Excel</h1>
    <p class="text-muted mb-3"><?= $escape(SharePointClient::USER_DEMO_NAME) ?> · SharePoint / IT</p>
    <?php if (!$preview): ?>
        <div class="alert alert-info">ไม่มีข้อมูลที่ต้องเปลี่ยน ระบบไม่ได้แก้ไขบัญชีหรือไฟล์ Excel</div>
        <a class="btn btn-outline-primary" href="<?= APP_URL ?>/users">กลับหน้าผู้ใช้งาน</a>
    <?php else: ?>
        <p>พบการแก้ไข <?= number_format(count($preview)) ?> บัญชี กรุณาตรวจสอบสิทธิ์และสถานะก่อนยืนยัน ระบบยังไม่ได้บันทึกการเปลี่ยนแปลง</p>
        <div class="table-responsive mb-3">
            <table class="table table-hover align-middle">
                <thead><tr>
                    <th scope="col">แถว Excel</th><th scope="col">บัญชีผู้ใช้</th>
                    <th scope="col">ข้อมูล</th><th scope="col">ค่าในระบบ</th><th scope="col">ค่าใหม่ใน Excel</th>
                </tr></thead>
                <tbody>
                <?php foreach ($preview as $row): ?>
                    <?php foreach ($row['changes'] as $change): ?>
                    <tr>
                        <td><?= (int)$row['line'] ?></td>
                        <th scope="row" class="text-break"><?= $escape($row['username']) ?> <small class="text-muted">#<?= (int)$row['id'] ?></small></th>
                        <td><?= $escape($change['field']) ?></td>
                        <td class="text-break"><?= $change['from'] === '' ? '—' : $escape($change['from']) ?></td>
                        <td class="text-break fw-bold"><?= $change['to'] === '' ? 'ล้างค่า' : $escape($change['to']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-muted">หลังบันทึกบัญชี ระบบจะส่งรายชื่อปัจจุบันกลับไปยังไฟล์ Excel บน SharePoint หากไฟล์เปลี่ยนระหว่างตรวจสอบ กรุณาเปิดดูรายการใหม่</p>
        <form method="post" action="<?= APP_URL ?>/users/import-excel" class="d-flex flex-wrap gap-2">
            <input type="hidden" name="_csrf" value="<?= $escape(Session::csrfToken()) ?>">
            <input type="hidden" name="confirm_import" value="<?= $escape($token) ?>">
            <button class="btn btn-primary" type="submit">ยืนยันนำเข้า <?= number_format(count($preview)) ?> บัญชี</button>
            <a class="btn btn-outline-secondary" href="<?= APP_URL ?>/users">ยกเลิก</a>
        </form>
    <?php endif; ?>
</section>
