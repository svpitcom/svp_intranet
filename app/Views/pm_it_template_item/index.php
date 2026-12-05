<?php
$currentUser = Session::get('user');
$isAdmin = ($currentUser['user_role'] ?? '') === 'admin';
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'sequence_no';
$dir  = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$nextDir = $dir === 'asc' ? 'desc' : 'asc';
$templateQuery = $selectedTemplateId ? '&template_id=' . $selectedTemplateId : '';

function sortLink(string $column, string $label, string $sort, string $dir, string $nextDir, string $templateQuery): string
{
    $icon = '';
    if ($sort === $column) {
        $icon = $dir === 'asc' ? ' ▲' : ' ▼';
    }
    $url = APP_URL . '/pm_it_template_item?sort=' . urlencode($column) . '&dir=' . ($sort === $column ? $nextDir : 'asc') . $templateQuery . Search::suffix();
    return '<a href="' . $url . '" class="text-white text-decoration-none">' . htmlspecialchars($label) . $icon . '</a>';
}

function renderItemTypeBadge(string $type): string
{
    return match ($type) {
        'pass_fail' => '<span class="badge bg-primary">Pass / Fail</span>',
        'checkbox'  => '<span class="badge bg-info text-dark">Checkbox</span>',
        'number'    => '<span class="badge bg-secondary">Number</span>',
        'select'    => '<span class="badge bg-dark">Select</span>',
        default     => '<span class="badge bg-light text-dark border">Text</span>',
    };
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>รายการตรวจเช็ก (PM Template Items)</h1>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/pm_it_template" class="btn btn-outline-secondary btn-sm">← กลับหน้า Templates</a>
        <?php if ($isAdmin): ?>
            <a href="<?= APP_URL ?>/pm_it_template_item/create<?= $selectedTemplateId ? '?template_id=' . $selectedTemplateId : '' ?>" class="btn btn-primary btn-sm">+ เพิ่มหัวข้อตรวจเช็ก</a>
        <?php endif; ?>
    </div>
</div>

<!-- ตัวกรองตาม Template -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/pm_it_template_item" class="row g-2 align-items-center">
            <div class="col-auto">
                <label for="filter_template_id" class="col-form-label fw-semibold">เลือก Template:</label>
            </div>
            <div class="col-md-5">
                <select name="template_id" id="filter_template_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- แสดงทั้งหมดทุก Template --</option>
                    <?php foreach ($templates as $tpl): ?>
                        <?php $tid = (int) $tpl['pm_it_template_id']; ?>
                        <option value="<?= $tid ?>" <?= $selectedTemplateId === $tid ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($tpl['template_code'] ?? '') . ' - ' . ($tpl['template_name'] ?? '') . ' (Rev: ' . ($tpl['revision'] ?? '-') . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($selectedTemplateId): ?>
                <div class="col-auto">
                    <a href="<?= APP_URL ?>/pm_it_template_item" class="btn btn-sm btn-outline-secondary">ล้างตัวกรอง</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php
$searchPath = '/pm_it_template_item';
$searchPlaceholder = 'หมวดหมู่, รหัสหัวข้อ หรือชื่อรายการตรวจเช็ก';
$resultCount = count($items);
require BASE_PATH . '/app/Views/partials/search.php';
?>

<div class="table-responsive">
    <table class="table table-striped table-hover align-middle bg-white">
        <thead class="table-dark">
            <tr>
                <?php if (!$selectedTemplateId): ?>
                    <th style="cursor:pointer;"><?= sortLink('template_name', 'Template (Rev)', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <?php endif; ?>
                <th style="cursor:pointer;" class="text-center"><?= sortLink('sequence_no', 'ลำดับ', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <th style="cursor:pointer;"><?= sortLink('section_name', 'หมวดหมู่', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <th style="cursor:pointer;"><?= sortLink('item_code', 'รหัสข้อ', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <th style="cursor:pointer;"><?= sortLink('pm_it_name', 'หัวข้อการตรวจเช็ก', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <th style="cursor:pointer;"><?= sortLink('item_type', 'รูปแบบผล', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <th style="cursor:pointer;" class="text-center"><?= sortLink('is_required', 'บังคับกรอก', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <th style="cursor:pointer;" class="text-center"><?= sortLink('is_active', 'สถานะ', $sort, $dir, $nextDir, $templateQuery) ?></th>
                <?php if ($isAdmin): ?><th class="text-end">จัดการ</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $row): ?>
                <tr>
                    <?php if (!$selectedTemplateId): ?>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($row['template_name'] ?? '-') ?></div>
                            <small class="text-muted">Rev: <?= htmlspecialchars($row['template_revision'] ?? '-') ?></small>
                        </td>
                    <?php endif; ?>
                    <td class="text-center fw-bold"><?= htmlspecialchars((string) ($row['sequence_no'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars($row['section_name'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($row['item_code'] ?: '-') ?></td>
                    <td>
                        <div><?= htmlspecialchars($row['pm_it_name'] ?? '-') ?></div>
                        <?php if (!empty($row['standard'])): ?>
                            <small class="text-muted">เกณฑ์มาตรฐาน: <?= htmlspecialchars($row['standard']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= renderItemTypeBadge($row['item_type'] ?? 'pass_fail') ?></td>
                    <td class="text-center">
                        <?= !empty($row['is_required']) ? '<span class="badge bg-danger">จำเป็น</span>' : '<span class="text-muted">-</span>' ?>
                    </td>
                    <td class="text-center">
                        <?= !empty($row['is_active']) ? '<span class="badge bg-success">ใช้งาน</span>' : '<span class="badge bg-secondary">ปิด</span>' ?>
                    </td>
                    <?php if ($isAdmin): ?>
                        <td class="text-end text-nowrap">
                            <a href="<?= APP_URL ?>/pm_it_template_item/<?= $row['pm_it_template_item_id'] ?>/edit" class="btn btn-sm btn-outline-primary">แก้ไข</a>
                            <form action="<?= APP_URL ?>/pm_it_template_item/<?= $row['pm_it_template_item_id'] ?>/delete" method="POST" class="d-inline"
                                onsubmit="return confirm('ยืนยันการลบรายการตรวจเช็กนี้?');">
                                <button type="submit" class="btn btn-sm btn-outline-danger">ลบ</button>
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?>
                <?php
                $colCount = 7 + (!$selectedTemplateId ? 1 : 0) + ($isAdmin ? 1 : 0);
                ?>
                <tr>
                    <td colspan="<?= $colCount ?>" class="text-center text-muted py-4">ยังไม่มีรายการตรวจเช็กใน Template นี้</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>