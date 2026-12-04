<?php
$isEdit = isset($pm_it_template_group) && $pm_it_template_group !== null;

$errors = Session::get('errors');
$old = Session::get('old') ?? [];

$group = $pm_it_template_group ?? [];

$value = function ($field, $default = '') use ($group, $old) {
    return htmlspecialchars(
        (string) ($old[$field] ?? $group[$field] ?? $default),
        ENT_QUOTES,
        'UTF-8'
    );
};

$status = $old['status'] ?? $group['status'] ?? 'active';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">
        <?= $isEdit ? 'แก้ไขกลุ่ม Template' : 'เพิ่มกลุ่ม Template' ?>
    </h4>
    <p class="text-muted mb-0">
        กำหนดกลุ่ม Template สำหรับประเภทอุปกรณ์
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert-modern alert-danger-modern align-items-start">
        <i class="bi bi-exclamation-circle-fill mt-1"></i>
        <div>
            <?php if (is_array($errors)): ?>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?= htmlspecialchars($errors, ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form
    method="POST"
    action="<?= APP_URL ?>/pm_it_template_group/<?= $isEdit
                                                    ? (int) $group['pm_it_template_group_id'] . '/edit'
                                                    : 'create' ?>"
    class="form-card"
    style="max-width: 680px;">

    <!-- Template Group Information -->
    <div class="form-section">

        <div class="section-label">
            <i class="bi bi-diagram-3-fill"></i>
            ข้อมูลกลุ่ม Template
        </div>

        <!-- Device Type -->
        <div class="mb-3">
            <label for="svp_device_type_id" class="form-label-modern">
                ประเภทอุปกรณ์ <span class="text-danger">*</span>
            </label>

            <select
                name="svp_device_type_id"
                id="svp_device_type_id"
                class="form-select form-control-modern"
                required>
                <option value="">-- เลือกประเภทอุปกรณ์ --</option>

                <?php foreach ($pm_it_template_groupTypes as $type): ?>
                    <option
                        value="<?= (int) $type['svp_device_type_id'] ?>"
                        <?= ($value('svp_device_type_id') == $type['svp_device_type_id'])
                            ? 'selected'
                            : '' ?>>
                        <?= htmlspecialchars(
                            $type['svp_device_type_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <div class="form-text">
                เลือกประเภทอุปกรณ์ที่ต้องการกำหนด Template
            </div>
        </div>

        <!-- Template Code -->
        <div class="mb-3">
            <label for="template_code" class="form-label-modern">
                รหัสกลุ่ม Template <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                name="template_code"
                id="template_code"
                class="form-control form-control-modern"
                placeholder="เช่น PC-PM, PRINTER-PM"
                value="<?= $value('template_code') ?>"
                maxlength="50"
                required>

            <div class="form-text">
                กำหนดรหัสสำหรับอ้างอิงกลุ่ม Template
            </div>
        </div>

        <!-- Template Name -->
        <div class="mb-3">
            <label for="template_name" class="form-label-modern">
                ชื่อกลุ่ม Template <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                name="template_name"
                id="template_name"
                class="form-control form-control-modern"
                placeholder="เช่น Computer PM Template"
                value="<?= $value('template_name') ?>"
                maxlength="150"
                required>
        </div>

        <!-- Description -->
        <div class="mb-1">
            <label for="description" class="form-label-modern">
                รายละเอียด
            </label>

            <textarea
                name="description"
                id="description"
                class="form-control form-control-modern"
                rows="4"
                placeholder="รายละเอียดเพิ่มเติมของกลุ่ม Template"><?= $value('description') ?></textarea>
        </div>

    </div>

    <!-- Status -->
    <div class="form-section"
        style="border-bottom: none; margin-bottom: 0.5rem; padding-bottom: 0;">

        <div class="mb-3">
            <label for="status" class="form-label-modern">
                สถานะ
            </label>

            <select
                name="status"
                id="status"
                class="form-select form-control-modern">
                <option value="active"
                    <?= $status === 'active' ? 'selected' : '' ?>>
                    Active - เปิดใช้งาน
                </option>

                <option value="inactive"
                    <?= $status === 'inactive' ? 'selected' : '' ?>>
                    Inactive - ปิดใช้งาน
                </option>
            </select>
        </div>

    </div>

    <!-- Actions -->
    <div class="d-flex gap-2 pt-2">

        <button type="submit" class="btn-primary-modern">
            <i class="bi bi-check-lg"></i>
            <?= $isEdit ? 'บันทึกการแก้ไข' : 'เพิ่มกลุ่ม Template' ?>
        </button>

        <a
            href="<?= APP_URL ?>/pm_it_template_group"
            class="btn-secondary-modern">
            ยกเลิก
        </a>

    </div>

    <!-- CSRF -->
    <input
        type="hidden"
        name="_csrf"
        value="<?= htmlspecialchars(
                    Session::csrfToken(),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">

</form>