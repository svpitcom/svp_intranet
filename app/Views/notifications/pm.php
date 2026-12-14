<section class="card-modern p-4 mx-auto" style="max-width:780px">
    <a href="<?= APP_URL ?>/notifications">← การแจ้งเตือนของฉัน</a>
    <h1 class="h4 mt-4">รับทราบผลตรวจ PM</h1>
    <p class="text-muted">ส่งเมื่อ <?= Portal::esc($notice['created_at']) ?></p>
    <div class="alert alert-info"><?= Portal::esc($notice['message']) ?></div>
    <?php if ($notice['pm_withdrawn']): ?>
        <p class="alert alert-warning">ผลรอบนี้ถูกส่งกลับแก้ไขแล้ว กรุณารอผลตรวจใหม่</p>
    <?php elseif ($notice['status']==='approved'): ?>
        <p class="text-success">สถานะปัจจุบัน อนุมัติปิดงานแล้ว</p>
    <?php endif; ?>
    <?php if ($notice['pm_reply_at']): ?>
        <h2 class="h5">คำตอบของฉัน</h2>
        <p><?= Portal::esc($notice['pm_reply_name']) ?> รับทราบเมื่อ <?= Portal::esc($notice['pm_reply_at']) ?></p>
        <div class="text-break"><?= nl2br(Portal::esc($notice['pm_reply'])) ?></div>
    <?php elseif (!$notice['pm_withdrawn'] && in_array($notice['status'],['submitted','approved'],true)): ?>
        <form method="post" action="<?= APP_URL ?>/notifications/<?= (int)$notice['id'] ?>/pm">
            <input type="hidden" name="_csrf" value="<?= Portal::esc(Session::csrfToken()) ?>">
            <label class="form-label" for="reply">ข้อความถึงผู้ตรวจ (ถ้ามี)</label>
            <textarea class="form-control" id="reply" rows="4" name="reply" maxlength="1000" placeholder="เช่น ยังมีปัญหาหลังตรวจ กรุณาติดต่อกลับ"></textarea>
            <p class="small text-muted mt-2">ตอบได้ครั้งเดียวต่อการแจ้งผล ระบบจะบันทึกชื่อและเวลาที่รับทราบ โดยไม่มีผลต่อการอนุมัติปิดงาน</p>
            <button class="btn btn-primary">รับทราบและส่งคำตอบ</button>
        </form>
    <?php endif; ?>
</section>
