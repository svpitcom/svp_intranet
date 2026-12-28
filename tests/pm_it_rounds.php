<?php
// php tests/pm_it_rounds.php — standalone, in-memory SQLite, no application configuration.
if (PHP_SAPI !== 'cli') exit(1);
define('BASE_PATH', dirname(__DIR__));
define('APP_URL', '/svp_intranet');
spl_autoload_register(static function (string $class): void {
    foreach (['Core', 'Models'] as $dir) {
        $file = BASE_PATH."/app/$dir/$class.php";
        if (is_file($file)) { require $file; return; }
    }
});
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
class Database
{
    public static PDO $db;
    public static function connect(): PDO { return self::$db; }
}
function verify(bool $ok, string $label): void
{
    if (!$ok) throw new RuntimeException($label);
}
function conflict(callable $fn): void
{
    try { $fn(); }
    catch (DomainException $e) {
        if ($e->getCode() !== 409) throw $e;
        return;
    }
    throw new RuntimeException('Stale action accepted');
}
function renderRecord(array $bundle): string
{
    extract($bundle);
    $canManage = true;
    ob_start();
    try {
        require BASE_PATH.'/app/Views/pm_it/record.php';
        return ob_get_contents();
    } finally { ob_end_clean(); }
}
function readHeader(array $bundle): string
{
    $path = sys_get_temp_dir().'/pm-it-round-'.bin2hex(random_bytes(12)).'.zip';
    try {
        file_put_contents($path, PmITFormExport::build($bundle + ['serial'=>'SN','manager'=>'','inspector'=>'IT']));
        $zip = new PharData($path);
        $xml = new DOMDocument();
        $xml->loadXML($zip['xl/worksheets/sheet1.xml']->getContent(), LIBXML_NONET);
        foreach ($xml->getElementsByTagName('c') as $cell) {
            if ($cell->getAttribute('r') === 'F9') return $cell->textContent;
        }
        throw new RuntimeException('Missing header');
    } finally {
        unset($zip);
        if (is_file($path)) unlink($path);
    }
}

$db = Database::$db = new PDO('sqlite::memory:');
$db->exec(<<<'SQL'
    CREATE TABLE pm_record_it(pm_record_it_id INTEGER PRIMARY KEY, pm_schedule_it_id INT, eq_device_id INT,
        inspection_date, start_time, end_time, total_minutes, status, user_acknowledged_by, approved_by, approved_at,
        manager_id, record_no, inspector_id, device_name_snapshot, device_code_snapshot, department_snapshot,
        device_type_snapshot, template_revision_snapshot);
    CREATE TABLE pm_schedule_it(pm_schedule_it_id INT, status, completed_at);
    CREATE TABLE pm_record_items(pm_record_items_id INT, pm_record_it_id INT, result, presence_status, detail,
        remark, topic_snapshot, section_snapshot, method_snapshot, standard_snapshot);
    CREATE TABLE pm_operations(pm_operations_id INTEGER PRIMARY KEY, pm_record_it_id INT, pm_it_name, pm_it_detail,
        status, result, detail, performed_by, performed_at);
    CREATE TABLE pm_attachments(pm_attachment_id INT, pm_record_it_id INT, file_name, file_size, created_at);
    CREATE TABLE pm_audit_logs(pm_audit_log_id INTEGER PRIMARY KEY, entity_type, entity_id INT, action, old_values,
        new_values, performed_by);
    CREATE TABLE device(svp_device_id INT, svp_user_id INT, is_active);
    CREATE TABLE users(svp_user_id INT, first_name, last_name, is_active);
    CREATE TABLE portal_notifications(id INTEGER PRIMARY KEY, pm_record_id INT, pm_withdrawn INT DEFAULT 0,
        pm_response_to, user_id INT, work_id INT, message, created_at, pm_reply, pm_reply_name, pm_reply_at, read_at);
    INSERT INTO pm_record_it VALUES(7,9,6,'2020-01-01','09:00','09:30',30,'draft',NULL,NULL,NULL,NULL,
        'PM7',1,'Laptop','SN','IT','PC','01');
    ALTER TABLE pm_record_it ADD COLUMN pm_it_templates_id INT DEFAULT 1;
    CREATE TABLE pm_it_templates(pm_it_template_id INT, revision, effective_date, expiry_date);
    INSERT INTO pm_it_templates VALUES(1,'01','2020-01-01','2020-12-31');
    INSERT INTO pm_schedule_it VALUES(9,'in_progress',NULL);
    INSERT INTO pm_record_items VALUES(1,7,'normal','present','','','Cable','Hardware','Check','OK');
    INSERT INTO device VALUES(6,3,1);
    INSERT INTO users VALUES(3,'Owner','Test',1);
    INSERT INTO pm_attachments VALUES(1,7,'test.pdf',25,'2020-01-01');
SQL);
$admin = fn($id) => new PmITWorkflow($db, ['svp_user_id'=>$id, 'is_active'=>1, 'user_role'=>'admin']);
$a = $admin(1);
$b = $admin(2);
$reply = new PmUserReply();
$form = fn() => $a->record(7) + ['replies'=>$reply->history(7)];
$input = ['answers'=>[1=>['presence_status'=>'present','result'=>'abnormal','remark'=>'Issue A']]];
$a->saveAnswers(7, ['etag'=>$form()['etag']] + $input);
$draft = $form();
verify(substr_count(renderRecord($draft), 'name="etag" value="'.$draft['etag'].'"') === 3, 'Missing operation guard');
$op = (int)$draft['operations'][0]['pm_operations_id'];
$fix = ['pm_it_name'=>'Cable', 'status'=>'completed', 'result'=>'normal', 'detail'=>'Fix A'];
$b->saveOperation(7, ['etag'=>$draft['etag']] + $fix, $op);
conflict(fn() => $a->saveOperation(7, ['etag'=>$draft['etag']] + $fix, $op));
conflict(fn() => $a->saveOperation(7, $fix));
$closed = $form();
$input['answers'][1]['remark'] = 'Issue B';
$a->saveAnswers(7, ['etag'=>$closed['etag']] + $input);
$reopened = $form();
verify(count($reopened['operations']) === 1 && $reopened['operations'][0]['detail'] === null
    && $reopened['operations'][0]['status'] === 'incomplete', 'Old correction remains');
verify(str_contains($db->query("SELECT old_values FROM pm_audit_logs WHERE action='reopen'")->fetchColumn(), 'Fix A'), 'Lost history');
conflict(fn() => $b->saveOperation(7, ['etag'=>$closed['etag']] + $fix, $op));
$a->saveOperation(7, ['etag'=>$reopened['etag'],'detail'=>'Fix B'] + $fix, $op);
$a->saveAnswers(7, ['etag'=>$form()['etag'],'user_acknowledged_by'=>'Manual Name','notify_owner'=>'1'] + $input, true);
$first = $form();
$round = $first['submission_id'];
verify($round > 0 && substr_count(renderRecord($first), 'name="submission_id" value="'.$round.'"') === 2, 'Missing review guard');
verify(PmUserReply::acknowledgements($first['record'], $first['replies'])['confirmed'] === '', 'Manual name treated as confirmation');
verify(str_contains(readHeader($first), 'รอตอบกลับ') && str_contains(renderRecord($first), 'รอตอบกลับ'), 'Missing pending reply');
$reply->send(1, ['svp_user_id'=>3,'first_name'=>'Owner','last_name'=>'Test'], 'Received');
$answered = $form();
verify($answered['submission_id'] === $round, 'A reply changed the submission');
foreach ([renderRecord($answered), readHeader($answered)] as $report) {
    verify(str_contains($report, 'ชื่อที่บันทึกในแบบฟอร์ม Manual Name')
        && str_contains($report, 'ผู้ตอบรับในระบบรอบนี้ Owner Test · '.$answered['replies'][0]['pm_reply_at']), 'Mixed acknowledgements');
}
$b->review(7, false, $round, 'Revise');
$returned = $form();
verify($returned['record']['user_acknowledged_by'] === null && $returned['replies'][0]['pm_withdrawn']
    && $returned['replies'][0]['pm_reply'] === 'Received', 'Rejection lost history or carried name');
verify(str_contains(renderRecord($returned), 'name="user_acknowledged_by" maxlength="150" value=""'), 'Prefilled old name');
$db->exec("UPDATE pm_record_it SET user_acknowledged_by='Owner Test' WHERE pm_record_it_id=7");
verify($form()['record']['user_acknowledged_by'] === null, 'Legacy rejection prefilled old name');
$a->saveAnswers(7, ['etag'=>$form()['etag'],'user_acknowledged_by'=>'Owner Test'] + $input);
verify($form()['record']['user_acknowledged_by'] === 'Owner Test', 'Lost deliberate new draft entry');
$a->saveAnswers(7, ['etag'=>$form()['etag']] + $input, true);
$second = $form();
verify($round !== $second['submission_id'], 'Same answers must still create a new round');
conflict(fn() => $a->review(7, true, $round));
conflict(fn() => $a->review(7, false, $round, 'Stale'));
conflict(fn() => $a->review(7, true, 0));
verify($form()['record']['status'] === 'submitted', 'Stale review changed state');
$b->review(7, true, $second['submission_id']);
$approved = $form();
verify($approved['record']['status'] === 'approved' && $a->schedules->requireRow(9)['status'] === 'completed', 'Approval failed');
verify(!str_contains(readHeader($approved), 'Owner Test') && str_contains(renderRecord($approved), 'Received'), 'Wrong round on report');
verify(str_contains(readHeader($approved), 'ยังไม่ได้ส่งให้ผู้ใช้'), 'Missing no-notice status');
$log = $a->audit;
verify($log->reportSnapshot(7) === ['manager'=>'ID 2'], 'Legacy rows must not invent original values');
$log->log('record', 8, 'start', null, ['report'=>['serial'=>'SN123', 'inspector'=>'First Inspector']], 1);
$log->log('record', 8, 'approve', null, ['report'=>['manager'=>'First Manager']], 2);
verify($log->reportSnapshot(8) === ['serial'=>'SN123','inspector'=>'First Inspector','manager'=>'First Manager'], 'Lost reporting metadata');
echo "PM IT rounds, corrective work, replies and Excel passed\n";
