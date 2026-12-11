<!-- batch_form.php -->
<?php
$section = 'batches';
require __DIR__ . '/nav.php';

$v = $old;
$f = [PmITView::class, 'field'];

// ตัวเลือก Device Type
$typeChoices = array_column($options['types'], 'svp_device_type_name', 'svp_device_type_id');

// ตัวเลือกอุปกรณ์
$deviceChoices = [];
foreach ($options['devices'] as $d) {
    $deviceChoices[$d['svp_device_id']] = '#' . $d['svp_device_id'] . ' · ' . $d['svp_device_name'];
}

// ตัวเลือกผู้ตรวจ
$people = [];
foreach ($options['users'] as $u) {
    $people[$u['svp_user_id']] = $u['first_name'] . ' ' . $u['last_name'];
}

$scopeChoices = [
    'device_type' => 'อุปกรณ์ทั้งหมดใน Device Type',
    'device'      => 'เลือกอุปกรณ์เฉพาะ',
];
?>
<section class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h2 class="h4 mb-3">สร้างแผนตรวจ PM</h2>
        <p class="text-muted">
            ระบบเลือก Published Revision ที่มีผลในวันนัดตรวจ
            และสร้างงานแยกรายอุปกรณ์จากเป้าหมายที่เลือก
        </p>

        <?php if (!$canManage): ?>
            <p class="alert alert-warning">ต้องเป็นผู้ดูแลระบบหรือผู้จัดการ IT เพื่อสร้างแผน</p>
        <?php else: ?>
            <form method="post" action="<?= APP_URL ?>/pm-it/batches">
                <?= $csrf ?>

                <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
                    <div class="col">
                        <?php $f('batch_no', 'เลขที่แผน', $v['batch_no'] ?? ('PMB-' . date('Ymd-His')), 'text', [], true, 50); ?>
                    </div>

                    <div class="col">
                        <?php $f('target_scope', 'เลือกเป้าหมาย', $v['target_scope'] ?? 'device_type', 'select', $scopeChoices); ?>
                    </div>

                    <div class="col-12" id="type-target">
                        <?php $f('eq_device_type_id', 'Device Type', $v['eq_device_type_id'] ?? '', 'select', $typeChoices, false); ?>
                    </div>

                    <div class="col-12" id="device-target">
                        <?php $f('eq_device_id', 'อุปกรณ์', $v['eq_device_id'] ?? '', 'select', $deviceChoices, false); ?>
                    </div>

                    <div class="col">
                        <?php $f('scheduled_date', 'วันนัดตรวจ', $v['scheduled_date'] ?? date('Y-m-d'), 'date'); ?>
                    </div>

                    <div class="col">
                        <?php $f('due_date', 'วันครบกำหนด', $v['due_date'] ?? date('Y-m-d'), 'date'); ?>
                    </div>

                    <div class="col-12">
                        <?php $f('assigned_to', 'มอบหมายผู้ตรวจ (เว้นว่างเพื่อมอบหมายภายหลัง)', $v['assigned_to'] ?? '', 'select', $people, false); ?>
                    </div>
                </div>

                <div class="d-grid d-sm-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">สร้างแผนและงานรายอุปกรณ์</button>
                    <a class="btn btn-outline-secondary" href="<?= APP_URL ?>/pm-it/batches">กลับรายการ</a>
                </div>
            </form>

            <script>
                (() => {
                    const $ = (id) => document.getElementById(id);

                    const scope = $('pm_target_scope');
                    const typeBox = $('type-target');
                    const deviceBox = $('device-target');
                    const typeSel = $('pm_eq_device_type_id');
                    const deviceSel = $('pm_eq_device_id');
                    const scheduled = $('pm_scheduled_date');
                    const due = $('pm_due_date');

                    // สลับช่องเป้าหมายตามขอบเขตที่เลือก
                    const refreshTarget = () => {
                        const byType = scope.value === 'device_type';
                        typeBox.hidden = !byType;
                        deviceBox.hidden = byType;
                        typeSel.required = byType;
                        deviceSel.required = !byType;
                    };

                    // วันครบกำหนดต้องไม่ก่อนวันนัดตรวจ
                    const syncDates = () => {
                        due.min = scheduled.value;
                        if (due.value && due.value < scheduled.value) {
                            due.value = scheduled.value;
                        }
                    };

                    scope.addEventListener('change', refreshTarget);
                    scheduled.addEventListener('change', syncDates);

                    refreshTarget();
                    syncDates();
                })();
            </script>
        <?php endif; ?>
    </div>
</section>