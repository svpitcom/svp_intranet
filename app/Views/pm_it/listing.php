<?php
require __DIR__ . '/nav.php';

[$title, $pk, $columns] = PmITReport::SECTIONS[$section];
$query    = array_intersect_key($_GET, array_flip(['q', 'from', 'to', 'status', 'batch_id']));
$perPage  = 50;
$lastPage = (int)ceil($total / $perPage);
$today    = date('Y-m-d');
$canAdd   = $canManage && in_array($section, ['groups', 'templates', 'batches'], true);

// สีของป้ายสถานะ
$statusColor = static function (?string $s): string {
    if (in_array($s, ['approved', 'completed', 'published'], true)) return 'success';
    if (in_array($s, ['rejected', 'cancelled'], true))              return 'danger';
    if (in_array($s, ['pending', 'in_progress'], true))             return 'warning';
    if ($s === 'scheduled')                                         return 'info';
    return 'secondary';
};

// แสดงวันที่ในรูปแบบ วว/ดด/ปปปป (ค่าอื่นแสดงตามเดิม)
$fmtValue = static function (string $key, $val) {
    if ($val === null || $val === '') return '—';
    if (str_ends_with($key, '_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$val)) {
        return date('d/m/Y', strtotime($val));
    }
    return $val;
};

// งานเกินกำหนดหรือไม่
$isOverdue = static function (array $r, string $key) use ($today): bool {
    return $key === 'due_date'
        && !empty($r[$key])
        && $r[$key] < $today
        && (
            in_array($r['status'], ['pending', 'in_progress'], true)
            || ($r['status'] === 'scheduled' && ($r['open_count'] ?? 0) > 0)
        );
};
?>
<style>
    .pm-table thead th {
        background: #125765;
        color: #fff;
        font-weight: 500;
        white-space: nowrap;
        border: 0;
    }

    .pm-table thead th:first-child {
        border-top-left-radius: .5rem;
    }

    .pm-table thead th:last-child {
        border-top-right-radius: .5rem;
    }

    .pm-table tbody tr:hover>* {
        background: rgba(18, 87, 101, .06);
    }

    .pm-table td,
    .pm-table th {
        padding: .75rem 1rem;
    }

    .pm-table .pm-id {
        color: #6c757d;
        font-variant-numeric: tabular-nums;
    }
</style>

<section class="card border-0 shadow-sm w-100" style="max-width:none">
    <div class="card-body p-3 p-md-4">

        <!-- หัวรายการ + ปุ่มหลัก -->
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h2 class="h4 me-auto mb-0"><?= $e($title) ?></h2>
            <a class="btn btn-outline-success" href="<?= APP_URL ?>/pm-it/<?= $section ?>/export?<?= $e(http_build_query($query)) ?>">
                Export Excel (.xlsx)
            </a>
            <?php if ($canAdd): ?>
                <a class="btn btn-primary" href="<?= APP_URL ?>/pm-it/<?= $section ?>/create">+ เพิ่ม<?= $e($title) ?></a>
            <?php endif; ?>
        </div>

        <!-- ตัวกรอง -->
        <form method="get" class="bg-light rounded-3 p-3 mb-3">
            <?php if (!empty($query['batch_id'])): ?>
                <input type="hidden" name="batch_id" value="<?= (int)$query['batch_id'] ?>">
            <?php endif; ?>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="pm-q" class="form-label small mb-1">ค้นหา</label>
                    <input id="pm-q" class="form-control" name="q" value="<?= $e($query['q'] ?? '') ?>">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="pm-from" class="form-label small mb-1">ตั้งแต่วันที่</label>
                    <input id="pm-from" class="form-control" type="date" name="from" value="<?= $e($query['from'] ?? '') ?>">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="pm-to" class="form-label small mb-1">ถึงวันที่</label>
                    <input id="pm-to" class="form-control" type="date" name="to" value="<?= $e($query['to'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="pm-status" class="form-label small mb-1">สถานะ</label>
                    <select id="pm-status" class="form-select" name="status">
                        <option value="">ทั้งหมด</option>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= $e($s) ?>" <?= ($query['status'] ?? '') === $s ? 'selected' : '' ?>>
                                <?= $e(PmITView::label($s)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill">ค้นหา</button>
                    <a class="btn btn-outline-secondary" href="<?= APP_URL ?>/pm-it/<?= $section ?>">ล้าง</a>
                </div>
            </div>
        </form>

        <p class="text-muted small mb-2">
            <?= number_format($total) ?> รายการ · หน้าละ <?= $perPage ?> รายการ · Excel รวมทุกรายการที่ตรงกับตัวกรอง
        </p>

        <!-- ตาราง -->
        <div class="table-responsive rounded-3 border">
            <table class="table pm-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <?php foreach ($columns as $label): ?>
                            <th><?= $e($label) ?></th>
                        <?php endforeach; ?>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="<?= count($columns) + 2 ?>" class="text-center text-muted py-5">
                                <div class="fs-2 opacity-50" aria-hidden="true">📭</div>
                                ยังไม่มีรายการ
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($rows as $r): $id = (int)$r[$pk]; ?>
                        <tr>
                            <td class="pm-id"><?= $id ?></td>

                            <?php foreach ($columns as $key => $label): ?>
                                <td>
                                    <?php if ($key === 'status'): ?>
                                        <span class="badge rounded-pill text-bg-<?= $statusColor($r[$key] ?? null) ?> fw-normal px-3">
                                            <?= $e(PmITView::label($r[$key])) ?>
                                        </span>
                                    <?php elseif (in_array($key, ['result', 'target_scope'], true)): ?>
                                        <?= $e(PmITView::label($r[$key] ?? '')) ?>
                                    <?php else: ?>
                                        <?= $e($fmtValue($key, $r[$key] ?? null)) ?>
                                    <?php endif; ?>

                                    <?php if ($isOverdue($r, $key)): ?>
                                        <div><span class="badge text-bg-danger fw-normal">เกินกำหนด</span></div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>

                            <!-- ปุ่มจัดการ -->
                            <td<?= $section === 'templates' ? ' style="min-width:200px"' : '' ?>>
                                <div class="d-flex flex-wrap gap-1 align-items-start">

                                    <?php if ($section === 'groups' && $canManage): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/groups/<?= $id ?>/edit">แก้ไข</a>
                                        <form method="post" action="<?= APP_URL ?>/pm-it/groups/<?= $id ?>/delete"
                                            onsubmit="return confirm('ยืนยันลบกลุ่มแบบฟอร์มนี้ รวมถึง Revision และหัวข้อตรวจในกลุ่ม? ลบได้เฉพาะกลุ่มที่ไม่มีแผน PM หรือประวัติผลตรวจอ้างอิง')">
                                            <?= $csrf ?>
                                            <button class="btn btn-sm btn-outline-danger">ลบ</button>
                                        </form>

                                    <?php elseif ($section === 'templates'): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/templates/<?= $id ?>">จัดการหัวข้อ PM</a>
                                        <?php if ($canManage): ?>
                                            <a class="btn btn-sm btn-primary" href="<?= APP_URL ?>/pm-it/items/create?template_id=<?= $id ?>">+ เพิ่มหัวข้อตรวจ</a>
                                        <?php endif; ?>

                                    <?php elseif ($section === 'batches'): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/schedules?batch_id=<?= $id ?>">ดูงานตรวจ</a>
                                        <?php if ($canManage && $r['status'] !== 'cancelled'): ?>
                                            <form method="post" action="<?= APP_URL ?>/pm-it/batches/<?= $id ?>/cancel"
                                                onsubmit="return confirm('ยกเลิกแผนทั้งชุดหรือไม่?')">
                                                <?= $csrf ?>
                                                <button class="btn btn-sm btn-outline-danger">ยกเลิก</button>
                                            </form>
                                        <?php endif; ?>

                                    <?php elseif ($section === 'schedules'): ?>
                                        <?php if (!empty($r['record_id'])): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/records/<?= (int)$r['record_id'] ?>">เปิดผลตรวจ</a>
                                        <?php elseif ($r['status'] === 'pending' && ($canManage || empty($r['assigned_to']) || (int)$r['assigned_to'] === $actor)): ?>
                                            <?php $early = $r['scheduled_date'] > date('Y-m-d'); ?>
                                            <form method="post" action="<?= APP_URL ?>/pm-it/schedules/<?= $id ?>/start"
                                                <?php if ($early): ?>onsubmit="return confirm('เริ่มตรวจวันนี้ก่อนวันนัด <?= date('d/m/Y', strtotime($r['scheduled_date'])) ?> ใช่ไหม? ระบบจะใช้แบบฟอร์มที่มีผลวันนี้และเก็บวันนัดเดิมไว้')"<?php endif; ?>>
                                                <?= $csrf ?>
                                                <?php if ($early): ?><input type="hidden" name="confirmed_date" value="<?= $e($r['scheduled_date']) ?>"><?php endif; ?>
                                                <button class="btn btn-sm btn-primary"><?= $early ? 'เริ่มตรวจก่อนกำหนด' : 'เริ่มตรวจ' ?></button>
                                            </form>
                                            <details class="w-100 mt-1">
                                                <summary class="small text-primary">ลงผลย้อนหลัง</summary>
                                                <form method="post" action="<?= APP_URL ?>/pm-it/schedules/<?= $id ?>/start"
                                                      onsubmit="return confirm('เปิดงานด้วย Revision ของวันที่เลือกและเก็บวันนัดเดิมไว้ ใช่ไหม?')">
                                                    <?= $csrf ?>
                                                    <?php if ($early): ?><input type="hidden" name="confirmed_date" value="<?= $e($r['scheduled_date']) ?>"><?php endif; ?>
                                                    <label class="small">วันที่ตรวจจริง
                                                        <input type="date" name="historical_date" class="form-control form-control-sm" required max="<?= date('Y-m-d', strtotime('-1 day')) ?>">
                                                    </label>
                                                    <button class="btn btn-sm btn-outline-primary mt-1">เปิดแบบตรวจตามวันที่</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>

                                        <?php if ($canManage && $r['status'] === 'pending'): ?>
                                            <details class="w-100 mt-1">
                                                <summary class="small text-primary" style="cursor:pointer">มอบหมายผู้ตรวจ</summary>
                                                <form method="post" action="<?= APP_URL ?>/pm-it/schedules/<?= $id ?>/assign">
                                                    <?= $csrf ?>
                                                    <select class="form-select form-select-sm my-2" name="assigned_to" aria-label="ผู้ตรวจ">
                                                        <option value="">ยังไม่มอบหมาย</option>
                                                        <?php foreach ($options['users'] as $u): ?>
                                                            <option value="<?= (int)$u['svp_user_id'] ?>"
                                                                <?= (int)$r['assigned_to'] === (int)$u['svp_user_id'] ? 'selected' : '' ?>>
                                                                <?= $e($u['first_name'] . ' ' . $u['last_name']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button class="btn btn-sm btn-outline-primary">บันทึกผู้ตรวจ</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>

                                    <?php elseif ($section === 'records'): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/records/<?= $id ?>">ดูผลตรวจ</a>

                                    <?php elseif ($section === 'operations'): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/pm-it/records/<?= (int)$r['pm_record_it_id'] ?>#operations">จัดการงานแก้ไข</a>

                                    <?php elseif ($section === 'audit'): ?>
                                        <details>
                                            <summary class="small text-primary" style="cursor:pointer">รายละเอียด</summary>
                                            <div class="mt-2" style="max-width:500px;white-space:normal">
                                                <strong>ก่อน</strong>
                                                <pre class="text-wrap bg-light rounded p-2 small"><?= $e($r['old_values'] ?? '—') ?></pre>
                                                <strong>หลัง</strong>
                                                <pre class="text-wrap bg-light rounded p-2 small"><?= $e($r['new_values'] ?? '—') ?></pre>
                                            </div>
                                        </details>
                                    <?php endif; ?>

                                </div>
                                </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- แบ่งหน้า -->
        <?php if ($total > $perPage): ?>
            <nav class="d-flex justify-content-between align-items-center gap-2 mt-3" aria-label="แบ่งหน้า">
                <a class="btn btn-outline-secondary <?= $page <= 1 ? 'disabled' : '' ?>"
                    href="?<?= $e(http_build_query($query + ['page' => max(1, $page - 1)])) ?>">ก่อนหน้า</a>
                <span class="small text-muted">หน้า <?= $page ?> / <?= $lastPage ?></span>
                <a class="btn btn-outline-secondary <?= $page >= $lastPage ? 'disabled' : '' ?>"
                    href="?<?= $e(http_build_query($query + ['page' => $page + 1])) ?>">ถัดไป</a>
            </nav>
        <?php endif; ?>
    </div>
</section>
