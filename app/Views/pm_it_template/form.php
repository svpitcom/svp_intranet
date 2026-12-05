<?php
$isEdit = isset($pm_it_template) && !empty($pm_it_template['pm_it_template_id']);
$oldRaw = Session::flash('old');
$old = is_string($oldRaw) ? (json_decode($oldRaw, true) ?? []) : (is_array($oldRaw) ? $oldRaw : []);

// ฟังก์ชันช่วยดึงค่า: ให้ความสำคัญกับค่าเก่าที่เพิ่งกรอกผิด -> ค่าจากฐานข้อมูล (กรณีแก้ไข) -> ค่าเริ่มต้น
$val = function (string $key, mixed $default = '') use ($old, $pm_it_template) {
    if (array_key_exists($key, $old) && $old[$key] !== null) {
        return $old[$key];
    }
    if (isset($pm_it_template[$key]) && $pm_it_template[$key] !== null) {
        return $pm_it_template[$key];
    }
    return $default;
};

$actionUrl = $isEdit
    ? APP_URL . '/pm_it_template/' . $pm_it_template['pm_it_template_id'] . '/update'
    : APP_URL . '/pm_it_template/store';

$selectedGroupId = (string) $val('pm_it_template_group_id');
$selectedStatus  = (string) $val('status', 'draft');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1><?= $isEdit ? 'แก้ไข PM IT Template' : 'เพิ่ม PM IT Template' ?></h1>
    <a href="<?= APP_URL ?>/pm_it_template" class="btn btn-outline-secondary btn-sm">← กลับหน้ารายการ</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="<?= $actionUrl ?>" method="POST">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="row g-3">
                <!-- กลุ่ม Template -->
                <div class="col-md-6">
                    <label for="pm_it_template_group_id" class="form-label">กลุ่ม Template (Template Group) <span class="text-danger">*</span></label>
                    <select name="pm_it_template_group_id" id="pm_it_template_group_id" class="form-select" required>
                        <option value="">-- เลือกกลุ่ม Template --</option>
                        <?php foreach ($templateGroups as $group): ?>
                            <?php $gid = (string) $group['pm_it_template_group_id']; ?>
                            <option value="<?= htmlspecialchars($gid) ?>" <?= $selectedGroupId === $gid ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($group['template_code'] ?? '') . ' - ' . ($group['template_name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- เลข Revision -->
                <div class="col-md-3">
                    <label for="revision" class="form-label">Revision <span class="text-danger">*</span></label>
                    <input type="text"
                        name="revision"
                        id="revision"
                        class="form-control"
                        maxlength="50"
                        placeholder="เช่น 1.0, Rev.01"
                        value="<?= htmlspecialchars((string) $val('revision')) ?>"
                        required>
                </div>

                <!-- รอบระยะเวลา (วัน) -->
                <div class="col-md-3">
                    <label for="frequency_days" class="form-label">รอบตรวจ (วัน) <span class="text-danger">*</span></label>
                    <input type="number"
                        name="frequency_days"
                        id="frequency_days"
                        class="form-control"
                        min="1"
                        step="1"
                        value="<?= htmlspecialchars((string) $val('frequency_days', '180')) ?>"
                        required>
                </div>

                <!-- วันที่มีผลบังคับใช้ -->
                <div class="col-md-4">
                    <label for="effective_date" class="form-label">วันที่มีผลบังคับใช้ (Effective Date) <span class="text-danger">*</span></label>
                    <input type="date"
                        name="effective_date"
                        id="effective_date"
                        class="form-control"
                        value="<?= htmlspecialchars((string) $val('effective_date')) ?>"
                        required>
                </div>

                <!-- วันที่หมดอายุ -->
                <div class="col-md-4">
                    <label for="expiry_date" class="form-label">วันที่หมดอายุ (Expiry Date) <span class="text-danger">*</span></label>
                    <input type="date"
                        name="expiry_date"
                        id="expiry_date"
                        class="form-control"
                        value="<?= htmlspecialchars((string) $val('expiry_date')) ?>"
                        required>
                </div>

                <!-- สถานะ -->
                <div class="col-md-4">
                    <label for="status" class="form-label">สถานะ <span class="text-danger">*</span></label>
                    <select name="status" id="status" class="form-select" required>
                        <option value="draft" <?= $selectedStatus === 'draft' ? 'selected' : '' ?>>Draft (ฉบับร่าง)</option>
                        <option value="published" <?= $selectedStatus === 'published' ? 'selected' : '' ?>>Published (ใช้งานจริง)</option>
                        <option value="retired" <?= $selectedStatus === 'retired' ? 'selected' : '' ?>>Retired (ยกเลิกใช้งาน)</option>
                    </select>
                </div>

                <!-- หมายเหตุการแก้ไข -->
                <div class="col-12">
                    <label for="change_note" class="form-label">หมายเหตุการแก้ไข (Change Note)</label>
                    <textarea name="change_note"
                        id="change_note"
                        rows="3"
                        class="form-control"
                        placeholder="ระบุรายละเอียดการปรับปรุงใน Revision นี้ (ถ้ามี)"><?= htmlspecialchars((string) $val('change_note')) ?></textarea>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= APP_URL ?>/pm_it_template" class="btn btn-secondary">ยกเลิก</a>
                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'บันทึกการแก้ไข' : 'บันทึกข้อมูล' ?>
                </button>
            </div>
        </form>
    </div>
</div>