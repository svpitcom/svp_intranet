<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/regression.php';
$start = $checks;
$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE pm_record_it (pm_record_it_id INTEGER PRIMARY KEY, pm_schedule_it_id INTEGER, record_no TEXT, device_name_snapshot TEXT, inspection_date TEXT, status TEXT);
    CREATE TABLE pm_schedule_it (pm_schedule_it_id INTEGER PRIMARY KEY, pm_schedule_batch_id INTEGER);
    INSERT INTO pm_schedule_it VALUES (1,11),(2,12)");
$insert = $pdo->prepare('INSERT INTO pm_record_it VALUES (?,?,?,?,?,?)');
for ($i = 1; $i <= 563; ++$i) {
    $insert->execute([$i, 1 + $i % 2, 'PM-'.$i, 'เครื่องตรวจ NB', sprintf('2026-01-%02d', 1 + $i % 28), $i % 3 ? 'approved' : 'draft']);
}
$model = new PmRecordIT($pdo);
$all = $model->listing();
foreach ([[], ['status'=>'approved'], ['from'=>'2026-01-11','to'=>'2026-01-13'], ['q'=>'เครื่องตรวจ nb'],
    ['q'=>'NB 2026-01-0','status'=>'draft'], ['q'=>'ไม่มี'], ['q'=>'PM-50 '], ['batch_id'=>'11']] as $filter) {
    $expected = isset($filter['batch_id']) ? array_values(array_filter($all, fn($row) => $row['pm_schedule_it_id'] === 1))
        : PmITReport::filter($all, $filter);
    check($model->reportRows($filter) === $expected, 'all filtered rows exported');
    foreach ([0, 1, 2, 999] as $page) {
        $result = $model->reportRows($filter, $page);
        $target = max(1, min($page, (int)ceil(count($expected) / 50)));
        check($result['page'] === $target && $result['total'] === count($expected), 'page and count');
        check($result['rows'] === array_slice($expected, ($target - 1) * 50, 50), 'page contents match full export');
        check($result['statuses'] === ['approved','draft'], 'filter options remain available');
    }
}
foreach ([['q'=>[]],['from'=>"2026-01-01\0"],['to'=>'2026-02-29'],['from'=>'2026-01-02','to'=>'2026-01-01'],['batch_id'=>'-1'],['batch_id'=>[]]] as $bad) {
    try {
        $model->reportRows($bad, 1);
        check(false, 'invalid filter accepted');
    } catch (DomainException $e) {
        check(true, 'invalid filter rejected');
    }
}
echo 'PASS: ' . ($checks - $start) . " PM IT pagination and export checks\n";
