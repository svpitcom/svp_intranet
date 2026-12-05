<?php
$currentUser = Session::get('user');
$isAdmin = ($currentUser['user_role'] ?? '') === 'admin';
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'template_name';
$dir  = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$nextDir = $dir === 'asc' ? 'desc' : 'asc';

function sortLink(string $column, string $label, string $sort, string $dir, string $nextDir): string
{
    $icon = '';
    if ($sort === $column) {
        $icon = $dir === 'asc' ? ' ▲' : ' ▼';
    }
    $url = APP_URL . '/pm_it_template?sort=' . urlencode($column) . '&dir=' . ($sort === $column ? $nextDir : 'asc') . Search::suffix();
    return '<a href="' . $url . '" class="text-white text-decoration-none">' . htmlspecialchars($label) . $icon . '</a>';
}

function renderStatusBadge(string $status): string
{
    return match ($status) {
        'published' => '<span class="badge bg-success">Published</span>',
        'retired'   => '<span class="badge bg-secondary">Retired</span>',
        default     => '<span class="badge bg-warning text-dark">Draft</span>',
    };
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>PM IT Templates</h1>
    <?php if ($isAdmin): ?>
        <a href="<?= APP_URL ?>/pm_it_template/create" class="btn btn-primary btn-sm">+ เพิ่ม PM Template</a>
    <?php endif; ?>
</div>

<?php
$searchPath = '/pm_it_template';
$searchPlaceholder = 'รหัส, ชื่อกลุ่ม Template, Revision หรือสถานะ';
$resultCount = count($pm_it_templates);
require BASE_PATH . '/app/Views/partials/search.php';
?>

<div class="table-responsive">
    <table class="table table-striped table-hover align-middle bg-white">
        <thead class="table-dark">
            <tr>
                <th style="cursor:pointer;"><?= sortLink('pm_it_template_id', 'ID', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('template_code', 'รหัสกลุ่ม', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('template_name', 'ชื่อกลุ่ม Template', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('revision', 'Revision', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('frequency_days', 'รอบตรวจ (วัน)', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('effective_date', 'วันที่มีผล', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('expiry_date', 'วันหมดอายุ', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('status', 'สถานะ', $sort, $dir, $nextDir) ?></th>
                <?php if ($isAdmin): ?><th class="text-end">จัดการ</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pm_it_templates as $tpl): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($tpl['pm_it_template_id'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars($tpl['template_code'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($tpl['template_name'] ?? '-') ?></td>
                    <td><span class="fw-semibold"><?= htmlspecialchars($tpl['revision'] ?? '-') ?></span></td>
                    <td><?= htmlspecialchars((string) ($tpl['frequency_days'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars($tpl['effective_date'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($tpl['expiry_date'] ?? '-') ?></td>
                    <td><?= renderStatusBadge($tpl['status'] ?? 'draft') ?></td>
                    <?php if ($isAdmin): ?>
                        <td class="text-end text-nowrap">
                            <a href="<?= APP_URL ?>/pm_it_template/<?= $tpl['pm_it_template_id'] ?>/edit" class="btn btn-sm btn-outline-primary">แก้ไข</a>
                            <form action="<?= APP_URL ?>/pm_it_template/<?= $tpl['pm_it_template_id'] ?>/delete" method="POST" class="d-inline"
                                onsubmit="return confirm('ยืนยันการลบ PM Template นี้?');">
                                <button type="submit" class="btn btn-sm btn-outline-danger">ลบ</button>
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($pm_it_templates)): ?>
                <tr>
                    <td colspan="<?= $isAdmin ? '9' : '8' ?>" class="text-center text-muted py-4">ยังไม่มีข้อมูล PM Template</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>