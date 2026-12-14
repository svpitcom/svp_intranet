<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <h1 class="h3">การแจ้งเตือนของฉัน</h1>
    <form method="post" action="<?= APP_URL ?>/notifications/read"><input type="hidden" name="_csrf" value="<?= Portal::esc(Session::csrfToken()) ?>"><button class="btn btn-outline-primary">ทำเครื่องหมายว่าอ่านแล้วทั้งหมด</button></form>
</div>
<div class="card">
    <ul class="list-group list-group-flush">
        <?php foreach ($rows as $row): ?>
            <li class="list-group-item p-3">
                <?php if (!$row['read_at']): ?><span class="badge bg-primary me-2">ใหม่</span><?php endif; ?>
                <?php if ((int)$row['work_id'] > 0): ?>
                    <a href="<?= APP_URL ?>/work/<?= (int)$row['work_id'] ?>"><?= Portal::esc($row['message']) ?></a>
                <?php else: ?>
                    <span><?= Portal::esc($row['message']) ?></span>
                <?php endif; ?>
                <?php if (!empty($row['pm_response_to'])): ?>
                    <a class="btn btn-sm btn-outline-primary ms-2" href="<?= APP_URL ?>/pm-it/records/<?= (int)$row['pm_record_id'] ?>#pm-replies">ดูคำตอบ</a>
                <?php elseif (!empty($row['pm_record_id'])): ?>
                    <a class="btn btn-sm btn-primary ms-2" href="<?= APP_URL ?>/notifications/<?= (int)$row['id'] ?>/pm"><?= $row['pm_reply_at'] ? 'ดูคำตอบของฉัน' : ($row['pm_withdrawn'] ? 'ดูผลเดิม' : 'รับทราบ / ตอบกลับ') ?></a>
                <?php endif; ?>
                <small class="d-block text-muted mt-1"><?= Portal::esc($row['created_at']) ?></small>
            </li>
        <?php endforeach; ?>
        <?php if (!$rows): ?><li class="list-group-item text-center p-5 text-muted">ยังไม่มีการแจ้งเตือน</li><?php endif; ?>
    </ul>
    <?php $listPath = '/notifications';
    $listQuery = [];
    require BASE_PATH . '/app/Views/partials/portal_pagination.php'; ?>
</div>
