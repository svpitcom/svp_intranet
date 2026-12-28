<?php $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); ?>
<section class="card p-4">
    <h1 class="h4">ตรวจรายการอุปกรณ์จาก Excel</h1>
    <?php if (!$preview): ?>
        <p>ไม่มีรายการเพิ่มหรือแก้ไขในไฟล์ ระบบไม่ได้เปลี่ยนข้อมูลในทะเบียน</p>
    <?php else: ?>
        <p>พบ <?= number_format(count($preview)) ?> รายการที่เปลี่ยนแปลง ยังไม่ได้บันทึกลงทะเบียน</p>
        <div class="table-responsive mb-3">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>แถว</th>
                        <th>อุปกรณ์</th>
                        <th>รายการ</th>
                        <th>เดิม</th>
                        <th>ใหม่</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preview as $change): ?>
                        <?php foreach ($change['diff'] as $field => [$before, $after]): ?>
                            <tr>
                                <td><?= (int)$change['line'] ?></td>
                                <td><?= $change['id'] ? '#' . (int)$change['id'] : 'เพิ่มใหม่' ?> · <?= $escape($change['payload']['svp_device_name']) ?></td>
                                <td><?= $escape($field) ?></td>
                                <td><?= $escape($before === '' ? '—' : $before) ?></td>
                                <td><?= $escape($after === '' ? '—' : $after) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form method="post" action="<?= APP_URL ?>/devices/import-excel" class="mb-3">
            <input type="hidden" name="_csrf" value="<?= $escape(Session::csrfToken()) ?>">
            <input type="hidden" name="confirm_import" value="<?= $escape($token) ?>">
            <button class="btn btn-success">ยืนยันนำเข้าและอัปเดต Excel บน SharePoint</button>
        </form>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/devices">กลับทะเบียนอุปกรณ์</a>
</section>