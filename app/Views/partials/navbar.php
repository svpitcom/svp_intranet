<?php
$navUser = Session::get('user');
$sectionName = 'หน้าแรก';
foreach ($navGroups as $items) {
    foreach ($items as [$path, $label]) {
        if ($currentPath === $path || str_starts_with($currentPath, $path . '/')) $sectionName = $label;
    }
}
$roleNames = ['admin' => 'ผู้ดูแลระบบ', 'manager' => 'ผู้จัดการ', 'user' => 'ผู้ใช้งาน'];
if ($currentPath === '/profile') $sectionName = 'โปรไฟล์ของฉัน';
if (str_starts_with($currentPath, '/work/')) $sectionName = 'รายละเอียดงาน / คำขอ';
?>
<header class="app-topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="menu-toggle d-none d-lg-inline-flex" id="sidebar-toggle" type="button" aria-controls="app-sidebar" aria-expanded="true" aria-label="ย่อเมนูด้านข้าง" title="ย่อเมนูด้านข้าง">
            <svg class="sidebar-toggle-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <path d="M9 4v16m7-12-4 4 4 4" />
            </svg>
        </button>
        <button class="menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#app-sidebar" aria-controls="app-sidebar" aria-label="เปิดเมนูหลัก"><span aria-hidden="true">☰</span></button>
        <div class="topbar-breadcrumb"><span>พื้นที่ทำงาน</span><span class="breadcrumb-divider">/</span><strong><?= htmlspecialchars($sectionName) ?></strong></div>
    </div>
    <?php if ($navUser): ?>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="print-page" class="btn btn-outline-primary text-nowrap"
                    title="พิมพ์หน้านี้" aria-label="พิมพ์หน้านี้">
                <i class="bi bi-printer" aria-hidden="true"></i>
                <span class="d-none d-md-inline">พิมพ์</span>
            </button>
            <?php $unreadNotifications = (new PortalNotification())->unread((int)$navUser['svp_user_id'], DccWorkspace::restricted($navUser)); ?>
            <a href="<?= APP_URL ?>/notifications" class="btn btn-outline-primary position-relative" aria-label="การแจ้งเตือน ยังไม่อ่าน <?= $unreadNotifications ?> รายการ" title="การแจ้งเตือน">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <?php if ($unreadNotifications > 0): ?><span class="badge bg-danger"><?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?></span><?php endif; ?>
            </a>
            <div class="dropdown">
                <button class="user-menu-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="เมนูบัญชีผู้ใช้">
                    <span class="user-avatar overflow-hidden"><?php if ($mainPhoto = UserPhotos::primary($navUser)): ?><img class="w-100 h-100" style="object-fit:cover" src="<?= UserPhotos::url($navUser, $mainPhoto) ?>" alt=""><?php else: ?><?= htmlspecialchars(mb_substr($navUser['first_name'], 0, 1)) ?><?php endif; ?></span>
                    <span class="user-identity"><strong><?= htmlspecialchars($navUser['first_name'] . ' ' . $navUser['last_name']) ?></strong><small><?= $roleNames[$navUser['user_role']] ?? 'ผู้ใช้งาน' ?></small></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end mt-2">
                    <li><span class="dropdown-header">บัญชีผู้ใช้งาน</span></li>
                    <li><a class="dropdown-item" href="<?= APP_URL ?>/profile"><i class="bi bi-person-circle me-2" aria-hidden="true"></i>โปรไฟล์ของฉัน</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?= APP_URL ?>/logout">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>ออกจากระบบ</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    <?php endif; ?>
</header>
