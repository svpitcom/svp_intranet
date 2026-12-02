<!-- pm_it_template_group Form -->
<?php
$isEdit = isset($pm_it_template_group) && $pm_it_template_group !== null;
$currentUser = Session::get('user');
$errors = Session::get('errors');
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1"><?= $isEdit ? 'แก้ไขอุปกรณ์' : 'เพิ่มอุปกรณ์ใหม่' ?></h4>
</div>

<?php if ($errors): ?>
    <div class="alert-modern alert-danger-modern align-items-start">
        <i class="bi bi-exclamation-circle-fill mt-1"></i>
        <div>
            <?php if (is_array($errors)): ?>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?= htmlspecialchars($errors) ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form method="POST"
    action="<?= APP_URL ?><?= $isEdit ? '/pm_it_template_group/' . $pm_it_template_group['pm_it_template_group_id'] . '/edit' : '/pm_it_template_group/create' ?>"
    class="form-card" style="max-width: 680px;">

    <div class="form-section">
        <div class="section-label"><i class="bi bi-laptop"></i> Template Group</div>

        <div class="mb-3">
            <label for="svp_device_name" class="form-label-modern">ชื่ออุปกรณ์</label>
            <input
                type="text"
                name="svp_device_name"
                id="svp_device_name"
                class="form-control form-control-modern"
                value="<?= htmlspecialchars($pm_it_template_group['svp_pm_it_template_group_name'] ?? '') ?>"
                required
                autofocus>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="brand_name" class="form-label-modern">ยี่ห้อ</label>
                <input
                    type="text"
                    name="brand_name"
                    id="brand_name"
                    class="form-control form-control-modern"
                    value="<?= htmlspecialchars($pm_it_template_group['brand_name'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="model_name" class="form-label-modern">รุ่น</label>
                <input
                    type="text"
                    name="model_name"
                    id="model_name"
                    class="form-control form-control-modern"
                    value="<?= htmlspecialchars($pm_it_template_group['model_name'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-1">
            <label for="serial_number" class="form-label-modern">หมายเลข Serial Number</label>
            <div class="input-group-modern">
                <span class="input-icon"><i class="bi bi-upc-scan"></i></span>
                <input
                    type="text"
                    name="serial_number"
                    id="serial_number"
                    class="form-control form-control-modern"
                    value="<?= htmlspecialchars($pm_it_template_group['serial_number'] ?? '') ?>"
                    required>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="section-label"><i class="bi bi-diagram-3-fill"></i> การจัดสรร</div>

        <div class="mb-3">
            <label for="svp_pm_it_template_group_type_id" class="form-label-modern">ประเภทอุปกรณ์</label>
            <select name="svp_pm_it_template_group_type_id" id="svp_pm_it_template_group_type_id" class="form-select form-control-modern">
                <option value="">-- เลือกประเภทอุปกรณ์ --</option>
                <?php foreach ($pm_it_template_groupTypes as $type): ?>
                    <option value="<?= $type['svp_pm_it_template_group_type_id'] ?>"
                        <?= (($pm_it_template_group['svp_pm_it_template_group_type_id'] ?? null) == $type['svp_pm_it_template_group_type_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($type['svp_pm_it_template_group_type_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="svp_user_id" class="form-label-modern">ผู้ถือครอง</label>
            <select name="svp_user_id" id="svp_user_id" class="form-select form-control-modern">
                <option value="">-- ไม่ระบุผู้ถือครอง --</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= $user['svp_user_id'] ?>"
                        <?= (($pm_it_template_group['svp_user_id'] ?? null) == $user['svp_user_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">แผนกจะแสดงตามแผนกของผู้ถือครองโดยอัตโนมัติ</div>
        </div>

        <div class="mb-1">
            <label for="location_name" class="form-label-modern">สถานที่</label>
            <input
                type="text"
                name="location_name"
                id="location_name"
                class="form-control form-control-modern"
                value="<?= htmlspecialchars($pm_it_template_group['location_name'] ?? '') ?>">
        </div>
    </div>

    <?php if ($isEdit): ?>
        <div class="form-section" style="border-bottom: none; margin-bottom: 0.5rem; padding-bottom: 0;">
            <label class="switch-modern">
                <input type="checkbox" name="is_active" id="is_active" value="1" <?= !empty($pm_it_template_group['is_active']) ? 'checked' : '' ?>>
                <span class="switch-track"></span>
                <span class="switch-text">ใช้งานอยู่</span>
            </label>
        </div>
    <?php endif; ?>

    <div class="d-flex gap-2 pt-2">
        <button type="submit" class="btn-primary-modern">
            <i class="bi bi-check-lg"></i> <?= $isEdit ? 'บันทึกการแก้ไข' : 'เพิ่มอุปกรณ์' ?>
        </button>
        <a href="<?= APP_URL ?>/pm_it_template_group" class="btn-secondary-modern">ยกเลิก</a>
    </div>
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
</form>