<?php
$e    = [PmITView::class, 'e'];
$csrf = PmITView::csrf();

$current = $section ?? '';

// ขั้นตอนการทำงานของโมดูล
$workflow = [
    'ประเภทอุปกรณ์',
    'แบบฟอร์ม',
    'Revision',
    'แผนตรวจ',
    'ผลตรวจ',
    'งานแก้ไข',
    'ปิดงาน',
];
?>
<header class="p-3 p-md-4 mb-4 rounded-4 text-white" style="background:#125765">
    <small class="text-uppercase opacity-75">Preventive Maintenance · IT</small>
    <h1 class="h3 mt-2 mb-3" style="font-size:clamp(1.25rem,1rem + 1.2vw,1.75rem)">จัดการงาน PM อุปกรณ์ IT</h1>

    <ol class="list-unstyled d-flex flex-wrap align-items-center gap-2 mb-0 small">
        <?php foreach ($workflow as $i => $step): ?>
            <li class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill bg-white bg-opacity-25 fw-normal px-3 py-2"><?= $e($step) ?></span>
                <?php if ($i < count($workflow) - 1): ?><span aria-hidden="true" class="opacity-75">→</span><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</header>

<nav class="d-flex flex-nowrap flex-md-wrap gap-2 mb-4 pb-2 pb-md-0 overflow-auto"
    aria-label="เมนู PM IT">
    <?php foreach (PmITReport::SECTIONS as $key => $d): ?>
        <?php if ($key === 'audit' && !$canManage) continue; ?>
        <?php $active = $current === $key; ?>
        <a class="btn text-nowrap <?= $active ? 'btn-primary' : 'btn-outline-secondary' ?>"
            href="<?= APP_URL ?>/pm-it/<?= $key ?>"
            <?= $active ? 'aria-current="page"' : '' ?>><?= $e($d[0]) ?></a>
    <?php endforeach; ?>

    <?php if ($canManage): ?>
        <a class="btn btn-outline-success text-nowrap ms-md-auto" href="<?= APP_URL ?>/pm-it/export">
            Export ทั้งโมดูล (.xlsx)
        </a>
    <?php endif; ?>
</nav>

<?php if (!empty($pmError)): ?>
    <div role="alert" class="alert alert-danger"><?= $e($pmError) ?></div>
<?php endif; ?>