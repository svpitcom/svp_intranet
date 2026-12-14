<?php
$display = static fn($value) => Portal::esc(trim((string)$value) !== '' ? $value : '—');
$name = trim($profile['first_name'] . ' ' . $profile['last_name']) ?: $profile['username'];
$role = ['admin'=>'ผู้ดูแลระบบ', 'manager'=>'ผู้จัดการ', 'user'=>'ผู้ใช้งาน'][$profile['user_role']] ?? 'ผู้ใช้งาน';
$pmDate = static fn(string $date) => (new DateTimeImmutable($date))->format('d/m/Y');
?>
<div class="my-profile">
    <h1 class="h3 mb-4">โปรไฟล์ของฉัน</h1>
    <section class="card-modern mb-4 overflow-hidden" aria-labelledby="profile-name">
        <div class="profile-band d-flex align-items-center gap-3 p-3 p-md-4">
            <span class="profile-initial overflow-hidden" aria-hidden="true"><?php if ($mainPhoto = UserPhotos::primary($profile)): ?><img src="<?= UserPhotos::url($profile, $mainPhoto) ?>" class="w-100 h-100" style="object-fit:cover" alt=""><?php else: ?><?= $display(mb_substr($name, 0, 1)) ?><?php endif; ?></span>
            <div>
                <h2 id="profile-name" class="h4 text-white mb-1"><?= $display($name) ?></h2>
                <span><?= $display($profile['username']) ?> · <?= $display($role) ?></span>
            </div>
        </div>
        <dl class="row g-3 m-0 px-3 px-md-4 pb-4">
            <?php foreach (['svp_department_name'=>'แผนก', 'position_name'=>'ตำแหน่ง', 'email'=>'อีเมล'] as $key=>$label): ?>
                <div class="col-md-4">
                    <dt class="text-muted small fw-normal mb-1"><?= $label ?></dt>
                    <dd class="fw-semibold mb-0"><?= $display($profile[$key]) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>
    <form class="card-modern p-3 p-md-4 mb-4" method="post" enctype="multipart/form-data" action="<?= APP_URL ?>/profile/photos">
        <input type="hidden" name="_csrf" value="<?= Portal::esc(Session::csrfToken()) ?>">
        <?php $photoUser = $profile; require __DIR__ . '/_photos.php'; ?>
        <button class="btn btn-primary" type="submit">บันทึกรูปภาพ</button>
    </form>
    <section class="card-modern overflow-hidden" aria-labelledby="profile-devices">
        <div class="d-flex align-items-center flex-wrap gap-2 p-3 p-md-4">
            <h2 class="h5 mb-0" id="profile-devices">อุปกรณ์ที่กำลังใช้งาน</h2>
            <span class="badge rounded-pill bg-primary-subtle text-primary"><?= count($devices) ?> รายการ</span>
        </div>
        <?php if (!$devices): ?>
            <p class="text-center text-muted border-top p-4 mb-0">ยังไม่มีอุปกรณ์ที่มอบหมายให้คุณใช้งาน</p>
        <?php else: ?>
            <ul class="list-unstyled mb-0">
                <?php foreach ($devices as $device):
                    $pm = $maintenance[$device['svp_device_id']] ?? [];
                    $history = $pm['history'] ?? [];
                ?>
                    <li class="border-top px-3 px-md-4 py-3">
                        <div class="row align-items-center gy-3">
                            <div class="col-12 col-xl-4 d-flex align-items-center gap-3">
                                <span class="user-avatar flex-shrink-0" aria-hidden="true"><i class="bi bi-pc-display"></i></span>
                                <div>
                                    <h3 class="h6 mb-1"><?= $display($device['svp_device_name']) ?></h3>
                                    <span class="small text-muted">#<?= (int)$device['svp_device_id'] ?> · <?= $display($device['svp_device_type_name']) ?></span>
                                </div>
                            </div>
                            <?php foreach ([
                                'ยี่ห้อ / รุ่น'=>trim($device['brand_name'].' '.$device['model_name']),
                                'Serial Number'=>$device['serial_number'],
                                'สถานที่ใช้งาน'=>$device['location_name']
                            ] as $label=>$value): ?>
                                <div class="col-12 col-sm-4 col-xl">
                                    <div class="small text-muted mb-1"><?= $label ?></div>
                                    <div><?= $display($value) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3 p-3 rounded-3 bg-body-tertiary">
                            <div class="row g-3 align-items-start">
                                <div class="col-12 col-sm-5 col-xl-4">
                                    <div class="small text-muted">PM ล่าสุดที่อนุมัติแล้ว</div>
                                    <strong><?= $history ? $pmDate($history[0]['inspection_date']) : 'ยังไม่มีประวัติ' ?></strong>
                                </div>
                                <div class="col-12 col-sm-7 col-xl-8">
                                    <div class="small text-muted">PM ครั้งถัดไป</div>
                                    <?php if (isset($pm['next'])): ?>
                                        <strong class="text-primary"><?= $pmDate($pm['next']) ?></strong>
                                        <span class="ms-1 small"><?= $pm['next'] === $today ? 'นัดวันนี้' : 'ตามแผน' ?></span>
                                    <?php elseif (isset($pm['estimate'])): ?>
                                        <strong><?= $pmDate($pm['estimate']) ?></strong>
                                        <span class="small ms-1">ประมาณจากรอบ <?= (int)$history[0]['frequency_days'] ?> วัน · ยังไม่ได้นัด</span>
                                        <?php if ($pm['estimate'] < $today): ?><span class="badge text-bg-warning">เลยรอบที่คาดไว้</span><?php endif; ?>
                                    <?php else: ?>
                                        <strong>ยังไม่กำหนดวันนัด</strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php foreach ($pm['open'] ?? [] as $plan): ?>
                                <div class="mt-2 small">
                                    <?= $plan['status'] === 'in_progress' ? 'อยู่ระหว่างดำเนินการ' : 'รอตรวจ' ?>
                                    · นัดเดิม <?= $pmDate($plan['scheduled_date']) ?>
                                    · ครบกำหนด <?= $pmDate($plan['due_date']) ?>
                                    <?php if ($plan['due_date'] < $today): ?><span class="badge text-bg-danger">เกินกำหนด</span><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($history): ?>
                                <details class="mt-3 border-top pt-2">
                                    <summary class="text-primary fw-semibold">ประวัติ PM รายเครื่อง (<?= count($history) ?> ครั้ง)</summary>
                                    <ul class="list-unstyled mb-0">
                                        <?php foreach ($history as $entry): ?>
                                            <li class="d-flex flex-wrap align-items-center gap-2 pt-2">
                                                <strong><?= $pmDate($entry['inspection_date']) ?></strong>
                                                <span><?= $display($entry['record_no']) ?></span>
                                                <small class="text-muted">Rev. <?= $display($entry['template_revision_snapshot']) ?></small>
                                                <span class="small ms-sm-auto"><?= $entry['issues'] ? 'พบข้อผิดปกติ '.(int)$entry['issues'].' ข้อ' : 'ไม่มีข้อผิดปกติที่บันทึกไว้' ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
