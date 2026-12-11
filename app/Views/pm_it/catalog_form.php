<?php
$section = $kind === 'group' ? 'groups' : 'templates';
require __DIR__ . '/nav.php';

$f = [PmITView::class, 'field'];

// ---------------------------------------------------------------------------
// ค่าตั้งต้นตามประเภทฟอร์ม
// ---------------------------------------------------------------------------
$idKeys = [
    'group'    => 'pm_it_template_group_id',
    'template' => 'pm_it_template_id',
    'item'     => 'pm_it_template_item_id',
];
$paths = [
    'group'    => 'groups',
    'template' => 'templates',
    'item'     => 'items',
];
$titles = [
    'group'    => 'กลุ่มแบบฟอร์มตาม Device Type',
    'template' => 'Template Revision',
    'item'     => 'หัวข้อ Checklist',
];

$id     = (int)($row[$idKeys[$kind]] ?? 0);
$v      = array_replace($row, $old);
$action = '/pm-it/' . $paths[$kind] . ($id ? '/' . $id . '/edit' : '');

// ---------------------------------------------------------------------------
// ตัวเลือกของ select
// ---------------------------------------------------------------------------
$statusChoices = ['active' => 'ใช้งาน', 'inactive' => 'ปิดใช้งาน'];

$typeChoices = array_column($options['types'], 'svp_device_type_name', 'svp_device_type_id');

$groupChoices = [];
foreach ($groups ?? [] as $g) {
    $groupChoices[$g['pm_it_template_group_id']] =
        $g['template_code'] . ' · ' . $g['template_name'] . ' (' . PmITView::label($g['status']) . ')';
}

$templateChoices = [];
foreach ($templates ?? [] as $t) {
    $templateChoices[$t['pm_it_template_id']] =
        $t['template_code'] . ' · ' . $t['revision'] . ' (' . PmITView::label($t['status']) . ')';
}

$itemTypeChoices = [
    'pass_fail' => 'ผ่าน / ไม่ผ่าน',
    'checkbox'  => 'ทำแล้ว / ยังไม่ทำ',
    'text'      => 'ข้อความ',
    'number'    => 'ตัวเลข',
    'select'    => 'เลือกจากรายการ',
];

// ตัวเลือกของหัวข้อ (1 ตัวเลือกต่อบรรทัด)
$optionsText = $v['options']
    ?? implode("\n", json_decode($v['options_json'] ?? '[]', true) ?: []);
?>
<section class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h2 class="h4 mb-4"><?= $id ? 'แก้ไข' : 'สร้าง' ?> <?= $e($titles[$kind]) ?></h2>

        <?php if (!$canManage): ?>
            <p class="alert alert-warning">ต้องเป็นผู้ดูแลระบบหรือผู้จัดการ IT เพื่อแก้ไขแบบฟอร์ม</p>
        <?php else: ?>
            <form method="post" action="<?= APP_URL . $action ?>">
                <?= $csrf ?>

                <?php if ($kind === 'group'): ?>
                    <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
                        <div class="col">
                            <?php $f('svp_device_type_id', 'Device Type', $v['svp_device_type_id'] ?? '', 'select', $typeChoices); ?>
                        </div>
                        <div class="col">
                            <?php $f('template_code', 'รหัสกลุ่ม', $v['template_code'] ?? '', 'text', [], true, 50); ?>
                        </div>
                        <div class="col">
                            <?php $f('template_name', 'ชื่อแบบฟอร์ม', $v['template_name'] ?? '', 'text', [], true, 256); ?>
                        </div>
                        <div class="col">
                            <?php $f('status', 'สถานะ', $v['status'] ?? 'active', 'select', $statusChoices); ?>
                        </div>
                        <div class="col-12">
                            <?php $f('description', 'คำอธิบาย', $v['description'] ?? '', 'textarea', [], false, 60000); ?>
                        </div>
                    </div>

                <?php elseif ($kind === 'template'): ?>
                    <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
                        <div class="col-12">
                            <?php $f('pm_it_template_group_id', 'กลุ่มแบบฟอร์ม', $v['pm_it_template_group_id'] ?? '', 'select', $groupChoices); ?>
                        </div>
                        <div class="col">
                            <?php $f('revision', 'ชื่อ Revision เช่น PC-R01 (ต้องไม่ซ้ำ)', $v['revision'] ?? '', 'text', [], true, 20); ?>
                        </div>
                        <div class="col">
                            <?php $f('frequency_days', 'ความถี่การตรวจ (วัน)', $v['frequency_days'] ?? 90, 'number'); ?>
                        </div>
                        <div class="col">
                            <?php $f('effective_date', 'วันที่เริ่มใช้', $v['effective_date'] ?? date('Y-m-d'), 'date'); ?>
                        </div>
                        <div class="col">
                            <?php $f('expiry_date', 'วันที่สิ้นสุดการใช้', $v['expiry_date'] ?? '', 'date'); ?>
                        </div>
                        <div class="col-12">
                            <?php $f('change_note', 'รายละเอียดการเปลี่ยนแปลง', $v['change_note'] ?? '', 'textarea', [], false, 60000); ?>
                        </div>
                    </div>

                    <input type="hidden" name="source" value="<?= (int)($v['source'] ?? $source ?? 0) ?>">
                    <p class="text-muted mt-3 mb-0">
                        บันทึกเป็นฉบับร่างก่อน จากนั้นเพิ่ม Checklist และตรวจสอบก่อน Publish
                    </p>

                <?php else: ?>
                    <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
                        <div class="col-12">
                            <?php $f('pm_it_template_id', 'Template Revision', $v['pm_it_template_id'] ?? '', 'select', $templateChoices); ?>
                        </div>
                        <div class="col">
                            <?php $f('sequence_no', 'ลำดับ', $v['sequence_no'] ?? 1, 'number'); ?>
                        </div>
                        <div class="col">
                            <?php $f('section_name', 'หมวดหมู่', $v['section_name'] ?? '', 'text', [], false, 50); ?>
                        </div>
                        <div class="col">
                            <?php $f('item_code', 'รหัสข้อ', $v['item_code'] ?? '', 'text', [], true, 50); ?>
                        </div>
                        <div class="col-12">
                            <?php $f('pm_it_name', 'หัวข้อการตรวจ', $v['pm_it_name'] ?? ''); ?>
                        </div>
                        <div class="col">
                            <?php $f('inspection_method', 'วิธีตรวจ', $v['inspection_method'] ?? '', 'textarea', [], true, 60000); ?>
                        </div>
                        <div class="col">
                            <?php $f('standard', 'เกณฑ์มาตรฐาน', $v['standard'] ?? '', 'textarea', [], true, 60000); ?>
                        </div>
                        <div class="col">
                            <?php $f('item_type', 'รูปแบบค่าที่ตรวจ', $v['item_type'] ?? 'pass_fail', 'select', $itemTypeChoices); ?>
                        </div>
                        <div class="col">
                            <?php $f('options', 'ตัวเลือก (รูปแบบเลือกจากรายการเท่านั้น; 1 ตัวเลือกต่อบรรทัด)', $optionsText, 'textarea', [], false, 20000); ?>
                        </div>
                        <div class="col">
                            <?php $f('is_required', 'บังคับตรวจ', $v['is_required'] ?? 1, 'select', [1 => 'บังคับ', 0 => 'ไม่บังคับ']); ?>
                        </div>
                        <div class="col">
                            <?php $f('is_active', 'ใช้งานหัวข้อนี้', $v['is_active'] ?? 1, 'select', [1 => 'ใช้งาน', 0 => 'ปิดใช้งาน']); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="d-grid d-sm-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                    <a href="<?= APP_URL ?>/pm-it/<?= $section ?>" class="btn btn-outline-secondary">กลับรายการ</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>