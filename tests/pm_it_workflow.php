<?php
// Run explicitly: php tests/pm_it_workflow.php --mysql
// Copies TABLE DEFINITIONS only into a random, disposable database. No live data is changed.
if (PHP_SAPI !== 'cli' || !in_array('--mysql', $argv, true)) {
    echo "Usage: php tests/pm_it_workflow.php --mysql\n";
    exit(1);
}
require __DIR__ . '/../app/Config/config.php';
spl_autoload_register(static function ($class) {
    foreach (['Core', 'Models', 'Controllers', 'Middleware'] as $dir) {
        $f = BASE_PATH . '/app/' . $dir . '/' . $class . '.php';
        if (is_file($f)) {
            require $f;
            return;
        }
    }
});
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$checks = 0;
// Controller rendering uses the same isolated PDO; notification count is unrelated to PM.
class Database
{
    public static PDO $db;
    public static function connect(): PDO
    {
        return self::$db;
    }
}
class PortalNotification
{
    public function unread(int $id, bool $restricted = false): int
    {
        return 0;
    }
}
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    ++$checks;
}
function denied(callable $fn, string $label): void
{
    try {
        $fn();
    } catch (DomainException $e) {
        check(true, $label);
        return;
    }
    throw new RuntimeException('FAIL (accepted): ' . $label);
}
function viewHtml(string $name, array $data): string
{
    extract($data);
    ob_start();
    try {
        require BASE_PATH . '/app/Views/pm_it/' . $name . '.php';
        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}
$host = env('DB_HOST', '127.0.0.1');
$port = env('DB_PORT', '3306');
$db = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", env('DB_USER', 'root'), env('DB_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
$source = env('DB_NAME', 'svpintranet');
if (!preg_match('/^[A-Za-z0-9_]+$/D', $source)) throw new RuntimeException('Unexpected database identifier');
$schema = 'svp_pm_it_test_' . bin2hex(random_bytes(6));
$created = false;
$tables = ['device_type', 'device', 'pm_it_template_groups', 'pm_it_templates', 'pm_it_templates_items', 'pm_schedule_batches', 'pm_schedule_it', 'pm_record_it', 'pm_record_items', 'pm_operations', 'pm_attachments', 'pm_audit_logs'];
try {
    $definitions = [];
    if (in_array('--install', $argv, true)) $tables = ['device_type', 'device'];
    $tables[] = 'portal_notifications';
    foreach ($tables as $table) {
        $sql = $db->query("SHOW CREATE TABLE `$source`.`$table`")->fetch(PDO::FETCH_NUM)[1];
        if (preg_match('/REFERENCES\s+`[^`]+`\./i', $sql)) throw new RuntimeException('Unexpected cross-schema foreign key');
        $definitions[$table] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql);
    }
    $db->exec("CREATE DATABASE `$schema` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $db->exec("USE `$schema`");
    Database::$db = $db;
    $db->exec("CREATE TABLE department(svp_department_id INT UNSIGNED PRIMARY KEY,svp_department_name VARCHAR(150)) ENGINE=InnoDB");
    $db->exec("CREATE TABLE users(svp_user_id INT UNSIGNED PRIMARY KEY,svp_department_id INT UNSIGNED,first_name VARCHAR(100),last_name VARCHAR(100),user_role VARCHAR(20),is_active TINYINT) ENGINE=InnoDB");
    if (in_array('--install', $argv, true)) {
        foreach (['device_type', 'device', 'portal_notifications'] as $base) $db->exec($definitions[$base]);
        $db->exec(file_get_contents(BASE_PATH . '/database/pm_mould.sql'));
        $db->exec(file_get_contents(BASE_PATH . '/database/pm_user_replies.sql'));
    } else {
        foreach ($definitions as $sql) $db->exec($sql);
    }
    $db->exec("INSERT INTO department VALUES(2,'IT Test')");
    $db->exec("INSERT INTO users VALUES(1,2,'Admin','Test','admin',1),(2,2,'Inspector','Test','staff',1),(3,2,'Other','Test','staff',1)");
    $db->exec("INSERT INTO device_type(svp_device_type_id,svp_device_type_name) VALUES(1,'PC'),(2,'Printer')");
    $db->exec("INSERT INTO device(svp_device_id,svp_device_name,brand_name,model_name,serial_number,location_name,svp_device_type_id,svp_user_id,is_active) VALUES(1,'PC One','Brand','Model','SN1','Room',1,2,1),(2,'PC Two','Brand','Model','SN2','Room',1,2,1),(3,'Inactive','Brand','Model','SN3','Room',1,2,0),(4,'Printer','Brand','Model','SN4','Room',2,2,1)");
    $admin = ['svp_user_id' => 1, 'svp_department_id' => 2, 'user_role' => 'admin', 'is_active' => 1, 'first_name' => 'Test', 'last_name' => 'Administrator'];
    $staff = ['svp_user_id' => 2, 'svp_department_id' => 2, 'user_role' => 'staff', 'is_active' => 1];
    $other = array_replace($staff, ['svp_user_id' => 3]);
    $wf = new PmITWorkflow($db, $admin);
    $inspector = new PmITWorkflow($db, $staff);
    $another = new PmITWorkflow($db, $other);
    $_SESSION = ['user' => $admin];
    $_GET = [];
    denied(fn() => new PmITWorkflow($db, array_replace($staff, ['svp_department_id' => 3])), 'non-IT access blocked');
    denied(fn() => $inspector->saveGroup([]), 'staff cannot manage catalogs');
    $groupInput = ['svp_device_type_id' => 1, 'template_code' => 'PC', 'template_name' => 'PC Maintenance', 'description' => 'Fixture', 'status' => 'active'];
    $gid = $wf->saveGroup($groupInput);
    check($gid > 0, 'group created against actual schema');
    denied(fn() => $wf->saveGroup($groupInput), 'one group per device type');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $previous = date('Y-m-d', strtotime('-3 days'));
    $templateInput = ['pm_it_template_group_id' => $gid, 'revision' => 'PC-R0', 'frequency_days' => 90, 'effective_date' => $previous, 'expiry_date' => $previous, 'change_note' => 'Initial'];
    $t0 = $wf->saveTemplate($templateInput);
    denied(fn() => $wf->publish($t0), 'empty checklist cannot publish');
    $itemInput = ['pm_it_template_id' => $t0, 'sequence_no' => 1, 'section_name' => 'Hardware', 'item_code' => 'PC01', 'pm_it_name' => 'Check condition', 'inspection_method' => 'Inspect', 'standard' => 'Good', 'item_type' => 'pass_fail', 'options' => '', 'is_required' => 1, 'is_active' => 1];
    $wf->saveItem($itemInput);
    $wf->publish($t0);
    $initialItem = $wf->items->forTemplate($t0)[0];
    $wf->saveItem($itemInput, (int)$initialItem['pm_it_template_item_id']);
    check(count($wf->items->forTemplate($t0)) === 1, 'published checklist can be updated directly');
    $t1 = $wf->saveTemplate(array_replace($templateInput, ['revision' => 'PC-R1', 'effective_date' => date('Y-m-d', strtotime('-2 days')), 'expiry_date' => date('Y-m-d', strtotime('+1 year'))]), 0, $t0);
    check(count($wf->items->forTemplate($t1)) === 1, 'clone copies checklist to new revision');
    $types = ['number', 'text', 'select', 'checkbox'];
    $seq = 2;
    foreach ($types as $type) $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $t1, 'sequence_no' => $seq++, 'item_code' => $type, 'pm_it_name' => 'Check ' . $type, 'item_type' => $type, 'options' => "A\nB"]));
    $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $t1, 'sequence_no' => 6, 'item_code' => 'optional', 'is_required' => 0]));
    denied(fn() => $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $t1])), 'duplicate item sequence blocked');
    $wf->publish($t1);
    $overlap = $wf->saveTemplate(array_replace($templateInput, ['revision' => 'PC-Overlap', 'effective_date' => $today, 'expiry_date' => $tomorrow]), 0, $t0);
    denied(fn() => $wf->publish($overlap), 'overlapping publication blocked');
    $batchInput = ['batch_no' => 'B01', 'target_scope' => 'device_type', 'eq_device_type_id' => 1, 'scheduled_date' => $previous, 'due_date' => $today, 'assigned_to' => 2];
    $bid = $wf->createBatch($batchInput);
    $schedules = $wf->schedules->forBatch($bid);
    check(count($schedules) === 2, 'type batch generates only active devices');
    check((int)$wf->batches->requireRow($bid)['pm_it_template_id'] === $t0, 'batch uses revision effective on scheduled day');
    denied(fn() => $wf->createBatch(array_replace($batchInput, ['batch_no' => 'B02'])), 'duplicate device/date rejected across batches');
    check(count($wf->batches->listing()) === 1, 'failed batch rolled back completely');
    $sid = (int)$schedules[0]['pm_schedule_it_id'];
    $sid2 = (int)$schedules[1]['pm_schedule_it_id'];
    denied(fn() => $another->start($sid), 'different assigned inspector denied');
    $rid = $inspector->start($sid);
    check($inspector->start($sid) === $rid && count($wf->records->listing()) === 1, 'repeated start does not duplicate records');
    $bundle = $wf->record($rid);
    check((int)$bundle['record']['pm_it_templates_id'] === $t1, 'start resolves current published revision, not planning revision');
    check(count($bundle['answers']) === 6, 'snapshot covers active checklist');
    check(!PmRecordItem::payload($bundle['answers'][0])['answered'], 'new record has no preselected pass');
    check($bundle['record']['department_snapshot'] === 'IT Test', 'department snapshot from device owner');
    denied(fn() => $wf->cancelBatch($bid), 'cannot cancel batch after inspection starts');
    denied(fn() => $wf->assignSchedule($sid, 3), 'cannot reassign started inspection');
    $post = ['etag' => $bundle['etag'], 'answers' => []];
    denied(fn() => $inspector->saveAnswers($rid, $post, true), 'required unanswered checks block submission');
    $inputs = [];
    foreach ($bundle['answers'] as $a) {
        $p = PmRecordItem::payload($a);
        $value = ['number' => '12.5', 'text' => 'Observed', 'select' => 'A', 'checkbox' => 'yes', 'pass_fail' => ''][$p['type']];
        $inputs[$a['pm_record_items_id']] = ['presence_status' => 'present', 'result' => $p['required'] ? 'normal' : '', 'value' => $value, 'remark' => ''];
    }
    $first = (int)$bundle['answers'][0]['pm_record_items_id'];
    $num = (int)$bundle['answers'][1]['pm_record_items_id'];
    $partial = $inputs;
    unset($partial[$first]['remark']);
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $partial]), 'truncated form cannot clear saved answers');
    $bad = $inputs;
    $bad[$num]['value'] = 'no number';
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $bad]), 'typed number validation enforced');
    $bad = $inputs;
    $bad[$first]['presence_status'] = 'absent';
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $bad]), 'absent cannot pass');
    denied(fn() => $another->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $inputs]), 'non-owner cannot edit answers');
    $bad = $inputs;
    $bad[999999] = [];
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $bad]), 'foreign answer ID rejected');
    $inputs[$first] = ['presence_status' => 'present', 'result' => 'abnormal', 'value' => '', 'remark' => 'Cable damaged'];
    $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $inputs]);
    $ops = $wf->operations->forRecord($rid);
    check(count($ops) === 1 && PmOperation::sourceItem($ops[0]) === $first, 'failed result creates linked corrective action');
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $inputs]), 'stale form rejected');
    $bundle = $wf->record($rid);
    $inspector->saveAnswers($rid, ['etag' => $bundle['etag'], 'answers' => $inputs]);
    check(count($wf->operations->forRecord($rid)) === 1, 'saving twice does not duplicate corrective action');
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $wf->record($rid)['etag'], 'answers' => $inputs], true), 'unfinished correction blocks submission');
    $opid = (int)$ops[0]['pm_operations_id'];
    $inspector->saveOperation($rid, ['etag' => $wf->record($rid)['etag'], 'pm_it_name' => 'Check condition', 'status' => 'completed', 'result' => 'normal', 'detail' => 'Replaced cable and retested'], $opid);
    $previousEtag = $wf->record($rid)['etag'];
    $inputs[$first]['remark'] = 'Cable and connector damaged';
    $inspector->saveAnswers($rid, ['etag' => $wf->record($rid)['etag'], 'answers' => $inputs]);
    check($wf->operations->requireRow($opid)['status'] === 'incomplete', 'changed finding reopens previous correction');
    check($wf->operations->requireRow($opid)['detail'] === null, 'reopening clears old solution');
    $solution = ['pm_it_name' => 'Check condition', 'status' => 'completed', 'result' => 'normal', 'detail' => 'Replaced cable and connector; retested'];
    denied(fn() => $inspector->saveOperation($rid, ['etag' => $previousEtag] + $solution, $opid), 'old tab cannot close changed finding');
    $inspector->saveOperation($rid, ['etag' => $wf->record($rid)['etag']] + $solution, $opid);
    denied(fn() => $inspector->saveAnswers($rid, ['etag' => $wf->record($rid)['etag'], 'answers' => $inputs], true), 'correction needs evidence');
    $aid = $inspector->attach($rid, ['file_name' => 'evidence.pdf', 'file_path' => str_repeat('a', 48) . '.pdf', 'mime_type' => 'application/pdf', 'file_size' => 12]);
    check($aid > 0, 'evidence metadata persisted');
    $notifyPost = ['etag' => $wf->record($rid)['etag'], 'answers' => $inputs, 'notify_owner' => '1'];
    $history = ['inspection_date' => $yesterday, 'start_time' => '09:15', 'end_time' => '10:30'];
    foreach (['inspection_date' => $tomorrow, 'start_time' => '25:01', 'end_time' => '08:59'] as $field => $badTime) {
        denied(fn() => $inspector->saveAnswers($rid, [$field => $badTime] + $history + $notifyPost), 'reject invalid inspection ' . $field);
    }
    denied(fn() => $inspector->saveAnswers($rid, ['end_time' => ''] + $history + $notifyPost, true), 'historical submission needs end time');
    denied(fn() => $inspector->saveAnswers($rid, ['inspection_date' => $previous] + $history + $notifyPost), 'cannot change dates across revisions');
    $inspector->saveAnswers($rid, $history + $notifyPost);
    $draft = $wf->records->requireRow($rid);
    check($draft['inspection_date'] === $yesterday && (int)$draft['total_minutes'] === 75, 'draft stores historical time');
    $notifyPost['etag'] = $wf->record($rid)['etag'];
    $db->exec('UPDATE device SET svp_user_id=3 WHERE svp_device_id=1');
    denied(fn() => $inspector->saveAnswers($rid, $notifyPost, true), 'changed device owner requires refresh');
    check(!$db->query('SELECT COUNT(*) FROM portal_notifications')->fetchColumn(), 'draft and stale submission do not notify');
    $notifyPost['etag'] = $wf->record($rid)['etag'];
    $inspector->saveAnswers($rid, ['start_time' => '09:00'] + $notifyPost, true);
    $submitted = $wf->records->requireRow($rid);
    check($submitted['end_time'] === '10:30:00' && (int)$submitted['total_minutes'] === 90, 'submit retains end time and recalculates duration');
    $notice = $db->query('SELECT * FROM portal_notifications')->fetch();
    check(str_contains($notice['message'], date('d/m/Y', strtotime($yesterday))), 'summary uses inspection date');
    check((int)$notice['user_id'] === 3 && (int)$notice['work_id'] === 0 && str_contains($notice['message'], 'PC One'), 'summary sent to assigned user');
    check(!$wf->records->requireRow($rid)['user_acknowledged_by'], 'notification is not acknowledgement');
    $db->exec('UPDATE device SET svp_user_id=2 WHERE svp_device_id=1');
    check($wf->records->requireRow($rid)['status'] === 'submitted', 'complete inspection submitted');
    $replies = new PmUserReply();
    $nid = (int)$notice['id'];
    denied(fn() => $replies->notice($nid, 2), 'only recipient can view');
    denied(fn() => $replies->send($nid, $staff, 'test'), 'only recipient can reply');
    $owner = $other + ['first_name' => 'Other', 'last_name' => 'Test'];
    denied(fn() => $replies->send($nid, $owner, str_repeat('x', 1001)), 'reply length');
    $replies->send($nid, $owner, 'Please follow up');
    denied(fn() => $replies->send($nid, $owner, 'duplicate'), 'single reply per notice');
    check($replies->history($rid)[0]['pm_reply'] === 'Please follow up', 'reply visible to inspector');
    $ack = PmUserReply::acknowledgements($wf->records->requireRow($rid), $replies->history($rid));
    check($ack['confirmed'] === 'Other Test' && $ack['manual'] === '', 'real acknowledgement stored separately');
    check((int)$db->query('SELECT user_id FROM portal_notifications WHERE pm_response_to IS NOT NULL')->fetchColumn() === 2, 'inspector notified');
    denied(fn() => $inspector->saveOperation($rid, [], $opid), 'submitted inspection is immutable');
    $round = $wf->record($rid)['submission_id'];
    $db->prepare('UPDATE pm_record_it SET inspection_date=? WHERE pm_record_it_id=?')->execute([$previous, $rid]);
    denied(fn() => $wf->review($rid, true, $round), 'mismatched pre-upgrade submission cannot be approved');
    $db->prepare('UPDATE pm_record_it SET inspection_date=? WHERE pm_record_it_id=?')->execute([$yesterday, $rid]);
    denied(fn() => $inspector->review($rid, true, $round), 'inspector cannot approve');
    denied(fn() => $wf->review($rid, false, $round, ''), 'rejection requires reason');
    $wf->review($rid, false, $round, 'Please verify serial number');
    check($wf->record($rid)['rejection'] === 'Please verify serial number', 'rejection reason retained in audit');
    $inspector->saveAnswers($rid, ['etag' => $wf->record($rid)['etag'], 'answers' => $inputs], true);
    denied(fn() => $wf->review($rid, true, $round), 'old approval cannot close a new submission');
    denied(fn() => $wf->review($rid, false, $round, 'late'), 'old rejection cannot withdraw a new submission');
    $wf->review($rid, true, $wf->record($rid)['submission_id']);
    check((int)$db->query('SELECT COUNT(*) FROM portal_notifications')->fetchColumn() === 2, 'unchecked resubmission does not notify');
    check($wf->records->requireRow($rid)['status'] === 'approved' && $wf->schedules->requireRow($sid)['status'] === 'completed', 'approval closes schedule');
    denied(fn() => $inspector->saveAnswers($rid, []), 'approved answers immutable');
    denied(fn() => $inspector->attach($rid, []), 'approved attachments immutable');
    $before = $wf->record($rid)['answers'][0]['topic_snapshot'];
    $db->exec("UPDATE pm_it_templates_items SET pm_it_name='External catalog edit' WHERE pm_it_template_id=$t1");
    check($wf->record($rid)['answers'][0]['topic_snapshot'] === $before, 'history independent of later catalog edits');
    denied(fn() => $wf->endValidity($t1, date('Y-m-d', strtotime('-2 days'))), 'cannot shorten below existing inspection');
    $wf->endValidity($t1, $today);
    $t2 = $wf->saveTemplate(array_replace($templateInput, ['revision' => 'PC-R2', 'effective_date' => $tomorrow, 'expiry_date' => date('Y-m-d', strtotime('+2 years'))]), 0, $t1);
    $wf->publish($t2);
    $single = $wf->createBatch(array_replace($batchInput, ['batch_no' => 'B-single', 'target_scope' => 'device', 'eq_device_id' => 2, 'scheduled_date' => $tomorrow, 'due_date' => $tomorrow]));
    check(count($wf->schedules->forBatch($single)) === 1, 'device scope creates exactly one schedule');
    $futureId = (int)$wf->schedules->forBatch($single)[0]['pm_schedule_it_id'];
    denied(fn() => $wf->start($futureId), 'future inspection needs confirmation');
    denied(fn() => $wf->start($futureId, $today), 'stale appointment confirmation rejected');
    ob_start();
    (new PmScheduleITController())->index();
    $scheduleHtml = ob_get_clean();
    check(str_contains($scheduleHtml, 'เริ่มตรวจก่อนกำหนด') && str_contains($scheduleHtml, 'name="confirmed_date" value="' . $tomorrow . '"'), 'future schedule offers confirmation');
    $wf->cancelBatch($single);
    check($wf->schedules->forBatch($single)[0]['status'] === 'cancelled', 'batch cancellation propagates');
    $wf->assignSchedule($sid2, 3);
    check((int)$wf->schedules->requireRow($sid2)['assigned_to'] === 3, 'pending assignment supported');
    denied(fn() => $wf->audit->update(1, ['action' => 'tamper']), 'audit cannot be updated');
    denied(fn() => $wf->audit->delete(1), 'audit cannot be deleted');
    check(count($wf->audit->listing()) >= 20, 'workflow changes audited');

    // Render actual views with PHP notices promoted to errors, including every input type.
    $common = ['canManage' => true, 'actor' => 1, 'options' => $wf->devices->options(), 'pmError' => null, 'old' => []];
    $draftItems = $wf->items->forTemplate($overlap);
    $draftItemId = (int)$draftItems[0]['pm_it_template_item_id'];
    $draftView = ['row' => $wf->templates->requireRow($overlap), 'items' => $draftItems, 'checks' => []];
    check(str_contains(viewHtml('template', $common + $draftView), '/items/' . $draftItemId . '/delete'), 'draft checklist exposes remove action');
    check(!str_contains(viewHtml('template', array_replace($common, ['canManage' => false]) + $draftView), '/delete'), 'staff cannot see remove action');
    denied(fn() => $inspector->deleteItem($draftItemId), 'staff cannot remove checklist item');
    $wf->disableItem($draftItemId);
    check((int)$wf->items->requireRow($draftItemId)['is_active'] === 0, 'remove deactivates draft item');
    $originalItem = $wf->items->forTemplate($t0)[0];
    check((int)$originalItem['is_active'] === 1, 'removing cloned item preserves original revision');
    check(str_contains(viewHtml('template', $common + ['row' => $wf->templates->requireRow($t0), 'items' => [$originalItem], 'checks' => []]), '/items/create?template_id=' . $t0), 'published checklist offers direct create');
    $_GET = ['template_id' => (string)$overlap];
    ob_start();
    (new PmITTemplateItemController())->create();
    $itemForm = ob_get_clean();
    $_GET = [];
    check((bool)preg_match('/name="sequence_no"[^>]*value="2"/', $itemForm), 'new item defaults to next sequence including inactive items');
    $wf->deleteItem($draftItemId);
    check($wf->items->find($draftItemId) === null, 'unused draft item physically deleted');
    $newItem = $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $t1, 'sequence_no' => 99, 'item_code' => 'CRUD']));
    check($newItem > 0, 'create directly in published template');
    $wf->deleteItem($newItem);
    check($wf->items->find($newItem) === null, 'unused published item physically deleted');
    $usedItem = (int)$wf->record($rid)['answers'][0]['pm_it_templates_items_id'];
    $savedAnswers = $wf->record($rid)['answers'];
    $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $t1, 'pm_it_name' => 'Changed directly']), $usedItem);
    check($wf->record($rid)['answers'] === $savedAnswers, 'editing published item preserves all saved answer snapshots');
    $wf->deleteItem($usedItem);
    check((int)$wf->items->requireRow($usedItem)['is_active'] === 0, 'used item deactivated to preserve references');
    check($wf->record($rid)['answers'] === $savedAnswers, 'deleting used item preserves saved inspection');
    $wf->retire($overlap);
    $retiredItem = $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $overlap]));
    $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $overlap, 'pm_it_name' => 'Retired edit']), $retiredItem);
    $wf->deleteItem($retiredItem);
    check($wf->items->find($retiredItem) === null, 'retired template supports item create update delete');
    foreach (PmITReport::SECTIONS as $section => $definition) {
        $rows = $wf->$section->listing();
        $html = viewHtml('listing', $common + ['section' => $section, 'rows' => $rows, 'total' => count($rows), 'page' => 1, 'statuses' => array_unique(array_column($rows, 'status'))]);
        check(str_contains($html, 'Export Excel'), 'render ' . $section . ' listing');
    }
    foreach (['group', 'template', 'item'] as $kind) {
        $html = viewHtml('catalog_form', $common + ['kind' => $kind, 'row' => [], 'groups' => $wf->groups->listing(), 'templates' => $wf->templates->listing(), 'source' => 0]);
        check(str_contains($html, 'name="_csrf"'), 'render ' . $kind . ' form with csrf');
    }
    check(str_contains(viewHtml('batch_form', $common), 'target_scope'), 'batch form renders');
    check(str_contains(viewHtml('template', $common + ['row' => $wf->templates->requireRow($t1), 'items' => $wf->items->forTemplate($t1), 'checks' => []]), 'Checklist'), 'template detail renders');
    check(str_contains(viewHtml('record', $common + $wf->record($rid)), 'ผลตรวจ Checklist'), 'closed record renders');
    denied(fn() => $another->start($sid2, '', $tomorrow), 'historical date cannot be future');
    denied(fn() => $another->start($sid2, '', date('Y-m-d', strtotime('-4 days'))), 'historical revision must exist');
    $rid2 = $another->start($sid2, '', $previous);
    $back = $wf->record($rid2);
    check($back['record']['inspection_date'] === $previous && (int)$back['record']['pm_it_templates_id'] === $t0
        && count($back['answers']) === 1 && $back['record']['start_time'] === null, 'backfill snapshots old revision without fabricated time');
    check(str_contains(viewHtml('record', $common + $wf->record($rid2)), 'บันทึกฉบับร่าง'), 'draft record renders all typed inputs');
    $draftHtml = viewHtml('record', $common + $wf->record($rid2));
    foreach (array_keys($history) as $field) check(str_contains($draftHtml, 'name="' . $field . '"'), 'draft time input ' . $field);
    check(!str_contains(viewHtml('record', $common + $wf->record($rid)), 'name="start_time"'), 'closed record times are read only');
    $filtered = PmITReport::filter($wf->records->listing(), ['q' => 'PC One', 'status' => 'approved', 'from' => $yesterday, 'to' => $yesterday]);
    check(count($filtered) === 1, 'filter combines search dates status');
    $xlsx = PmITWorkbook::build(['Checklist' => PmITReport::sheet(PmITReport::answerRows($wf->answers->forRecord($rid))), 'Safety' => [['Value'], ['=HYPERLINK("https://example.test")'], ['ภาษาไทย & <xml>']]]);
    check(substr($xlsx, 0, 2) === 'PK', 'xlsx is real ZIP/OOXML');
    $tmp = tempnam(sys_get_temp_dir(), 'pm-test-');
    $zipPath = $tmp . '.zip';
    try {
        file_put_contents($zipPath, $xlsx);
        $zip = new PharData($zipPath);
        foreach (new RecursiveIteratorIterator($zip) as $entry) if (str_ends_with($entry->getPathname(), '.xml') || str_ends_with($entry->getPathname(), '.rels')) {
            $dom = new DOMDocument();
            check($dom->loadXML($entry->getContent(), LIBXML_NONET), 'valid OOXML ' . $entry->getFilename());
        }
        $sheet = $zip['xl/worksheets/sheet2.xml']->getContent();
        check(str_contains($sheet, '=HYPERLINK') && !str_contains($sheet, '<f>'), 'spreadsheet formula injection stays text');
        check(str_contains($sheet, 'ภาษาไทย &amp; &lt;xml&gt;'), 'Thai and XML text preserved');
    } finally {
        unset($entry, $zip);
        if (is_file($zipPath)) unlink($zipPath);
        unlink($tmp);
    }
    $routes = require BASE_PATH . '/app/Config/routes.php';
    foreach ($routes as $path => $handler) if (str_contains($path, '/pm-it') || str_contains($path, '/pm_it_template')) {
        check(class_exists($handler[0]) && method_exists($handler[0], $handler[1]), 'route target ' . $path);
        check(in_array('auth', $handler[2] ?? [], true), 'authenticated ' . $path);
    }
    // Exercise actual controllers, full layout, exports and Router CSRF middleware.
    foreach (['PmITTemplateGroupController', 'PmITTemplateController', 'PmScheduleBatchController', 'PmScheduleITController', 'PmRecordITController', 'PmOperationController', 'PmAuditLogController'] as $class) {
        $_GET = [];
        http_response_code(200);
        ob_start();
        (new $class())->index();
        $html = ob_get_clean();
        check(http_response_code() === 200 && str_contains($html, '<!DOCTYPE html>') && str_contains($html, 'Export Excel'), 'controller and layout ' . $class);
    }
    foreach ([['PmITTemplateGroupController', 'create', []], ['PmITTemplateController', 'create', []], ['PmITTemplateItemController', 'create', []], ['PmScheduleBatchController', 'create', []], ['PmITTemplateController', 'show', [$t1]], ['PmRecordITController', 'show', [$rid2]]] as [$class, $method, $args]) {
        ob_start();
        (new $class())->$method(...$args);
        $html = ob_get_clean();
        check(http_response_code() === 200 && str_contains($html, 'name="_csrf"'), 'controller form ' . $class . '::' . $method);
    }
    if (in_array('--preview', $argv, true)) {
        $html = str_replace('</body>', '<script>document.addEventListener("submit",event=>{event.preventDefault();alert("ข้อมูลทดสอบสำหรับตรวจหน้าจอเท่านั้น");});</script></body>', $html);
        file_put_contents(BASE_PATH . '/public/assets/pm-it-preview.html', $html);
    }
    ob_start();
    (new PmRecordITController())->exportRecord($rid);
    $export = ob_get_clean();
    check(substr($export, 0, 2) === 'PK', 'record controller exports workbook');
    $readForm = static function (string $bytes): array {
        $tmp = tempnam(sys_get_temp_dir(), 'pm-form-');
        $path = $tmp . '.zip';
        try {
            file_put_contents($path, $bytes);
            $zip = new PharData($path);
            $book = new DOMDocument();
            $book->loadXML($zip['xl/workbook.xml']->getContent(), LIBXML_NONET);
            check($book->getElementsByTagName('sheet')->length === 1 && !isset($zip['xl/worksheets/sheet2.xml']), 'only one IT-F-005 form');
            $xml = new DOMDocument();
            $xml->loadXML($zip['xl/worksheets/sheet1.xml']->getContent(), LIBXML_NONET);
            $cells = [];
            foreach ($xml->getElementsByTagName('c') as $c) $cells[$c->getAttribute('r')] = $c->textContent;
            check($xml->getElementsByTagName('f')->length === 0, 'record text stays literal');
            return [$cells, $book->getElementsByTagName('definedName')->item(0)->textContent];
        } finally {
            unset($zip);
            unlink($path);
            unlink($tmp);
        }
    };
    [$cells, $area] = $readForm($export);
    check($cells['C5'] === 'PC One' && $cells['C6'] === 'SN1' && $cells['C7'] === 'IT Test', 'IT-F-005 device header');
    check($cells['C8'] === date('d/m/Y', strtotime($yesterday)) && str_contains($cells['A9'], '09:00 ถึง 10:30') && str_contains($cells['F9'], '90 นาที'), 'IT-F-005 historical times');
    check($cells['G12'] === '✓' && $cells['J12'] === '✓' && $cells['I12'] === '' && $cells['I13'] === '✓', 'presence and inspection columns');
    check($cells['G53'] === '✓' && $cells['I53'] === '✓' && $cells['B20'] === '' && str_ends_with($area, '$L$79'), 'corrective work, no sample entries, print area');
    $large = $wf->record($rid) + ['serial' => 'SN1', 'manager' => '', 'inspector' => 'IT'];
    $large['answers'] = array_fill(0, 40, $large['answers'][0]);
    $large['answers'][] = array_replace($large['answers'][0], ['section_snapshot' => 'Safety', 'topic_snapshot' => '=Test']);
    $large['operations'] = array_fill(0, 6, $large['operations'][0]);
    [$cells, $area] = $readForm(PmITFormExport::build($large));
    check($cells['J51'] === '✓' && $cells['G59'] === '✓' && str_contains($cells['B62'], '=Test') && str_ends_with($area, '$L$81'), 'all overflow rows and safety section preserved');
    ob_start();
    (new PmAuditLogController())->exportAll();
    $export = ob_get_clean();
    check(substr($export, 0, 2) === 'PK', 'full module controller exports workbook');
    $_POST = ['_csrf' => 'invalid'];
    ob_start();
    (new Router($routes))->dispatch('POST', '/pm-it/batches');
    $response = ob_get_clean();
    check(http_response_code() === 403, 'router rejects invalid CSRF before mutation');
    http_response_code(200);
    $beforeTemplates = $wf->templates->listing();
    $beforeItems = $wf->items->all();
    denied(fn() => $inspector->deleteGroup($gid), 'staff cannot delete group');
    denied(fn() => $wf->deleteGroup($gid), 'group with PM history cannot be deleted');
    check($wf->templates->listing() === $beforeTemplates && $wf->items->all() === $beforeItems, 'blocked group deletion preserves templates and items');
    $emptyGroup = $wf->saveGroup(array_replace($groupInput, ['svp_device_type_id' => 2, 'template_code' => 'EMPTY']));
    $wf->deleteGroup($emptyGroup);
    check($wf->groups->find($emptyGroup) === null, 'empty group deleted');
    $unusedGroup = $wf->saveGroup(array_replace($groupInput, ['svp_device_type_id' => 2, 'template_code' => 'UNUSED']));
    $unusedTemplate = $wf->saveTemplate(array_replace($templateInput, ['pm_it_template_group_id' => $unusedGroup, 'revision' => 'Unused-R1']));
    $unusedItem = $wf->saveItem(array_replace($itemInput, ['pm_it_template_id' => $unusedTemplate]));
    $wf->publish($unusedTemplate);
    $wf->retire($unusedTemplate);
    $wf->saveGroup(array_replace($wf->groups->requireRow($unusedGroup), ['status' => 'inactive']), $unusedGroup);
    $db->exec("CREATE TRIGGER pm_test_delete_failure BEFORE INSERT ON pm_audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test delete audit failure'");
    try {
        $wf->deleteGroup($unusedGroup);
        throw new RuntimeException('Expected delete audit failure');
    } catch (PDOException $e) {
        check($wf->groups->find($unusedGroup) !== null && $wf->templates->find($unusedTemplate) !== null && $wf->items->find($unusedItem) !== null, 'audit failure rolls back group deletion');
    }
    $db->exec('DROP TRIGGER pm_test_delete_failure');
    $wf->deleteGroup($unusedGroup);
    check($wf->groups->find($unusedGroup) === null && $wf->templates->find($unusedTemplate) === null && $wf->items->find($unusedItem) === null, 'inactive unused group and its retired template and checklist deleted');
    $_POST = ['_csrf' => 'invalid'];
    ob_start();
    (new Router($routes))->dispatch('POST', '/pm-it/groups/' . $gid . '/delete');
    ob_end_clean();
    check(http_response_code() === 403 && $wf->groups->find($gid) !== null, 'group deletion requires CSRF');
    http_response_code(200);
    $beforeCount = count($wf->groups->listing());
    $db->exec("CREATE TRIGGER pm_test_audit_failure BEFORE INSERT ON pm_audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test audit failure'");
    try {
        $wf->saveGroup(array_replace($groupInput, ['svp_device_type_id' => 2, 'template_code' => 'PRINTER']));
        throw new RuntimeException('Expected audit failure');
    } catch (PDOException $e) {
        check(count($wf->groups->listing()) === $beforeCount, 'audit failure rolls back business changes');
    }
    $db->exec('DROP TRIGGER pm_test_audit_failure');
    // A locking read must see committed rows even after a REPEATABLE READ snapshot began.
    $second = new PDO("mysql:host=$host;port=$port;dbname=$schema;charset=utf8mb4", env('DB_USER', 'root'), env('DB_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->beginTransaction();
    $db->query('SELECT COUNT(*) FROM pm_schedule_it')->fetchColumn();
    $stmt = $second->prepare('INSERT INTO pm_schedule_it(pm_schedule_batch_id,eq_device_id,scheduled_date,due_date,status) VALUES(?,4,?,?,?)');
    $stmt->execute([$bid, $today, $today, 'pending']);
    check($wf->schedules->duplicate(4, $today), 'duplicate check sees concurrently committed schedule');
    $db->rollBack();
    $second = null;
    denied(fn() => $wf->start($futureId, $tomorrow), 'cannot start cancelled future schedule');
    $earlyBatch = $wf->createBatch(array_replace($batchInput, ['batch_no' => 'B-early', 'target_scope' => 'device', 'eq_device_id' => 1, 'scheduled_date' => $tomorrow, 'due_date' => $tomorrow]));
    $earlyId = (int)$wf->schedules->forBatch($earlyBatch)[0]['pm_schedule_it_id'];
    denied(fn() => $another->start($earlyId, $tomorrow), 'early start respects assignment');
    $earlyRecord = $inspector->start($earlyId, $tomorrow);
    $saved = $wf->records->requireRow($earlyRecord);
    $plan = $wf->schedules->requireRow($earlyId);
    check($saved['inspection_date'] === $today && (int)$saved['pm_it_templates_id'] === $t1, 'early start uses actual date and current revision');
    check($plan['scheduled_date'] === $tomorrow && $plan['due_date'] === $tomorrow && $plan['status'] === 'in_progress', 'early start preserves planned dates');
    check($inspector->start($earlyId, $tomorrow) === $earlyRecord, 'early start remains idempotent');
    echo "PASS: $checks PM IT checks against copied MySQL schema.\n";
} finally {
    if ($db->inTransaction()) $db->rollBack();
    if ($created && preg_match('/^svp_pm_it_test_[a-f0-9]{12}$/D', $schema)) {
        $db->exec("DROP DATABASE `$schema`");
        echo "Disposable test database removed.\n";
    }
}
