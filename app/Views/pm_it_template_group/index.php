<?php
$currentUser = Session::get('user');
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'pm_it_template_group_id';
$dir  = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$nextDir = $dir === 'asc' ? 'desc' : 'asc';

function sortLink(string $column, string $label, string $sort, string $dir, string $nextDir): string
{
    $icon = '';
    if ($sort === $column) {
        $icon = $dir === 'asc' ? ' ▲' : ' ▼';
    }
    $url = APP_URL . '/pm_it_template_group?sort=' . urlencode($column) . '&dir=' . ($sort === $column ? $nextDir : 'asc') . Search::suffix();
    return '<a href="' . $url . '" class="text-white text-decoration-none">' . htmlspecialchars($label) . $icon . '</a>';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>กลุ่ม PM IT</h1>
    <?php if ($currentUser['user_role'] === 'admin'): ?>
        <a href="<?= APP_URL ?>/pm_it_template_group/create" class="btn btn-primary btn-sm">+ เพิ่มกลุ่ม PM อุปกรณ์</a>
    <?php endif; ?>
</div>

<?php $searchPath = '/pm_it_template_group';
$searchPlaceholder = 'รหัสประเภท หรือชื่อประเภทอุปกรณ์';
$resultCount = count($pm_it_template_group);
require BASE_PATH . '/app/Views/partials/search.php'; ?>
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle bg-white">
        <thead class="table-dark">
            <tr>
                <th style="cursor:pointer;"><?= sortLink('pm_it_template_group_id', 'Group ID', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('template_name', 'ชื่อกลุ่ม Template', $sort, $dir, $nextDir) ?></th>
                <th style="cursor:pointer;"><?= sortLink('device_type_name', 'ชื่อประเภทอุปกรณ์', $sort, $dir, $nextDir) ?></th>
                <?php if ($currentUser['user_role'] === 'admin'): ?><th class="text-end">จัดการ</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pm_it_template_group as $dt): ?>
                <tr>
                    <td><?= htmlspecialchars($dt['pm_it_template_group_id'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($dt['template_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($dt['device_type_name'] ?? '-') ?></td>
                    <?php if ($currentUser['user_role'] === 'admin'): ?>
                        <td class="text-end">
                            <a href="<?= APP_URL ?>/pm_it_template_group/<?= $dt['pm_it_template_group_id'] ?>/edit" class="btn btn-sm btn-outline-primary">แก้ไข</a>
                            <form action="<?= APP_URL ?>/pm_it_template_group/<?= $dt['pm_it_template_group_id'] ?>/delete" method="POST" class="d-inline"
                                onsubmit="return confirm('ยืนยันการลบประเภทอุปกรณ์นี้?');">
                                <button type="submit" class="btn btn-sm btn-outline-danger">ลบ</button>
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($pm_it_template_group)): ?>
                <tr>
                    <td colspan="3" class="text-center text-muted py-4">ยังไม่มีข้อมูลประเภทอุปกรณ์</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>