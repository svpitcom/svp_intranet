<?php
$isEdit = isset($item) && !empty($item['pm_it_template_item_id']);
$oldRaw = Session::flash('old');
$old = is_string($oldRaw) ? (json_decode($oldRaw, true) ?? []) : (is_array($oldRaw) ? $oldRaw : []);

$val = function (string $key, mixed $default = '') use ($old, $item) {
    if (array_key_exists($key, $old) && $old[$key] !== null) {
        return $old[$key];
    }
    if (isset($item[$key]) && $item[$key] !== null) {
        return $item[$key];
    }
    return $default;
};

$actionUrl = $isEdit
    ? APP_URL . '/pm_it_template_item/' . $item['pm_it_template_item_id'] . '/update'
    : APP_URL . '/pm_it_template_item/store';

$selectedTemplateId = (string) $val('pm_it_template_id', (string) ($defaultTemplateId ?? ''));
$selectedItemType   = (string) $val('item_type', 'pass_fail');
$isRequired         = (string) $val('is_required', '1') === '1';
$isActive           = (string) $val('is_active', '1') === '1';
$backUrl            = $selectedTemplateId !== ''
    ? APP_URL . '/pm_it_template_item?template_id=' . urlencode($selectedTemplateId)
    : APP_URL . '/pm_it_template_item';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1><?= $isEdit ? 'แก้ไขรายการตรวจเช็ก (Checklist Item)' : 'เพิ่มรายการตรวจเช็ก (Checklist Item)' ?></h1>
    <a href="<?= $backUrl ?>" class="btn btn-outline-secondary btn-sm">← กลับหน้ารายการ</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="<?= $actionUrl ?>" method="POST">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="row g-3">
                <!-- เลือก Template -->
                <div class="col-md-8">
                    <label for="pm_it_template_id" class="form-label">PM Template <span class="text-danger">*</span></label>
                    <select name="pm_it_template_id" id="pm_it_template_id" class="form-select" required>
                        <option value="">-- เลือก PM Template --</option>
                        <?php foreach ($templates as $tpl): ?>
                            <?php $tid = (string) $tpl['pm_it_template_id']; ?>
                            <option value="<?= htmlspecialchars($tid) ?>" <?= $selectedTemplateId === $tid ? 'selected' : '' ?>>
                                <?= htmlspecialchars(($tpl['template_code'] ?? '') . ' - ' . ($tpl['template_name'] ?? '') . ' (Rev: ' . ($tpl['revision'] ?? '-') . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ลำดับข้อ -->
                <div class="col-md-4">
                    <label for="sequence_no" class="form-label">ลำดับข้อ (Sequence No) <span class="text-danger">*</span></label>
                    <input type="number"
                        name="sequence_no"
                        id="sequence_no"
                        class="form-control"
                        min="1"
                        step="1"
                        value="<?= htmlspecialchars((string) $val('sequence_no', (string) ($defaultSequenceNo ?? 1))) ?>"
                        required>
                </div>

                <!-- หมวดหมู่ -->
                <div class="col-md-6">
                    <label for="section_name" class="form-label">หมวดหมู่ (Section Name)</label>
                    <input type="text"
                        name="section_name"
                        id="section_name"
                        class="form-control"
                        maxlength="150"
                        placeholder="เช่น Hardware, Software, Network, ความสะอาดทั่วไป"
                        value="<?= htmlspecialchars((string) $val('section_name')) ?>">
                </div>

                <!-- รหัสหัวข้อ -->
                <div class="col-md-6">
                    <label for="item_code" class="form-label">รหัสหัวข้อ (Item Code)</label>
                    <input type="text"
                        name="item_code"
                        id="item_code"
                        class="form-control"
                        maxlength="50"
                        placeholder="เช่น CHK-01"
                        value="<?= htmlspecialchars((string) $val('item_code')) ?>">
                </div>

                <!-- หัวข้อการตรวจเช็ก -->
                <div class="col-12">
                    <label for="pm_it_name" class="form-label">หัวข้อการตรวจเช็ก <span class="text-danger">*</span></label>
                    <input type="text"
                        name="pm_it_name"
                        id="pm_it_name"
                        class="form-control"
                        maxlength="255"
                        placeholder="เช่น ตรวจสอบการทำงานของพัดลมระบายความร้อน CPU"
                        value="<?= htmlspecialchars((string) $val('pm_it_name')) ?>"
                        required>
                </div>

                <!-- วิธีการตรวจสอบ -->
                <div class="col-md-6">
                    <label for="inspection_method" class="form-label">วิธีการตรวจสอบ (Inspection Method)</label>
                    <textarea name="inspection_method"
                        id="inspection_method"
                        rows="3"
                        class="form-control"
                        placeholder="ระบุขั้นตอนหรือวิธีการตรวจเช็ก"><?= htmlspecialchars((string) $val('inspection_method')) ?></textarea>
                </div>

                <!-- เกณฑ์มาตรฐาน -->
                <div class="col-md-6">
                    <label for="standard" class="form-label">เกณฑ์มาตรฐาน (Standard)</label>
                    <textarea name="standard"
                        id="standard"
                        rows="3"
                        class="form-control"
                        placeholder="เช่น พัดลมหมุนปกติ ไม่มีเสียงดังผิดปกติ อุณหภูมิไม่เกิน 75°C"><?= htmlspecialchars((string) $val('standard')) ?></textarea>
                </div>

                <!-- รูปแบบการบันทึกผล -->
                <div class="col-md-4">
                    <label for="item_type" class="form-label">รูปแบบการบันทึกผล <span class="text-danger">*</span></label>
                    <select name="item_type" id="item_type" class="form-select" required onchange="toggleOptionsBox()">
                        <option value="pass_fail" <?= $selectedItemType === 'pass_fail' ? 'selected' : '' ?>>Pass / Fail (ปกติ / ผิดปกติ)</option>
                        <option value="checkbox" <?= $selectedItemType === 'checkbox' ? 'selected' : '' ?>>Checkbox (ติ๊กถูก)</option>
                        <option value="text" <?= $selectedItemType === 'text' ? 'selected' : '' ?>>Text (กรอกข้อความ)</option>
                        <option value="number" <?= $selectedItemType === 'number' ? 'selected' : '' ?>>Number (กรอกตัวเลข)</option>
                        <option value="select" <?= $selectedItemType === 'select' ? 'selected' : '' ?>>Select (ตัวเลือก Dropdown)</option>
                    </select>
                </div>

                <!-- ตัวเลือกเพิ่มเติม (แสดงเฉพาะเมื่อเลือก Select) -->
                <div class="col-md-8" id="options_box" style="display: <?= $selectedItemType === 'select' ? 'block' : 'none' ?>;">
                    <label for="options_text" class="form-label">รายการตัวเลือก (ใส่บรรทัดละ 1 ตัวเลือก) <span class="text-danger">*</span></label>
                    <textarea name="options_text"
                        id="options_text"
                        rows="3"
                        class="form-control"
                        placeholder="ดีมาก
ปานกลาง
ต้องเปลี่ยนอะไหล่"><?= htmlspecialchars((string) $val('options_text')) ?></textarea>
                </div>

                <!-- Checkbox สถานะ -->
                <div class="col-12 d-flex gap-4 pt-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_required" id="is_required" value="1" <?= $isRequired ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_required">บังคับกรอกผล (Required)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">เปิดใช้งานรายการนี้ (Active)</label>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= $backUrl ?>" class="btn btn-secondary">ยกเลิก</a>
                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'บันทึกการแก้ไข' : 'บันทึกข้อมูล' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleOptionsBox() {
        const type = document.getElementById('item_type').value;
        const box = document.getElementById('options_box');
        box.style.display = (type === 'select') ? 'block' : 'none';
    }
</script>