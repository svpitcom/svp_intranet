<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/regression.php';
$start = $checks;
$db = Database::$db = new TestPDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec("CREATE TABLE department (svp_department_id INTEGER, svp_department_name TEXT);
    CREATE TABLE position (svp_position_id INTEGER, position_name TEXT);
    CREATE TABLE users (svp_user_id INTEGER PRIMARY KEY, username TEXT UNIQUE, first_name TEXT, last_name TEXT,
        email TEXT UNIQUE, svp_department_id INTEGER, svp_position_id INTEGER, user_role TEXT, is_active INTEGER);
    INSERT INTO department VALUES(1,'IT'),(2,'HR');
    INSERT INTO position VALUES(3,'Staff');
    INSERT INTO users VALUES (1,'admin','A','One','admin@example.test',1,3,'admin',1),
        (2,'worker','B','Two','user@example.test',1,3,'user',1),
        (3,'reviewer','C','Three','review@example.test',NULL,NULL,'manager',1)");
$users = (new User())->allWithDepartmentAndPosition();
$bytes = UserWorkbook::build($users);
$rows = UserWorkbook::parse($bytes);
check(count($rows) === 3 && strlen($rows[0]['_baseline_v1']) === 64, 'baseline survives XLSX round trip');
try {
    UserWorkbook::parse(file_get_contents(BASE_PATH . '/app/Templates/users-demo.xlsx'));
    check(false, 'old workbook should not be imported');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'ไฟล์เก่า'), 'legacy XLSX prompts the administrator to save edits before refresh');
}
check((require BASE_PATH . '/app/Config/routes.php')['POST /users/import-excel'][2] === ['auth', 'role:admin'], 'only administrators can import workbook edits');
check(UserWorkbook::import($rows, $db, 1)['updated'] === 0, 'unchanged accounts do not issue updates');
$reject = static function (array $input, string $expected) use ($db): void {
    try {
        UserWorkbook::import($input, $db, 1);
        check(false, 'unsafe import accepted');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), $expected) && !$db->inTransaction(), 'expected rejection: ' . $expected);
    }
};
$legacy = $rows[1];
unset($legacy['_baseline_v1']);
$reject([$legacy], 'เวอร์ชัน');
$reject([array_replace($rows[0], ['user_role' => 'user'])], 'ผู้ดูแล');
$reject([array_replace($rows[1], ['svp_user_id' => ''])], 'คอลัมน์ A');
$reject([$rows[1], $rows[1]], 'ซ้ำ');
$rows[1]['first_name'] = 'ทดสอบ';
$rows[1]['svp_department_name'] = 'HR';
$rows[1]['user_role'] = 'manager';
$rows[2]['last_name'] = 'Changed';
$db->exec("UPDATE users SET user_role='user', is_active=0 WHERE svp_user_id=3");
$reject(array_reverse($rows), 'ยกเลิกทั้งชุด');
check($db->query('SELECT first_name FROM users WHERE svp_user_id=2')->fetchColumn() === 'B', 'a later conflict rolls back valid edits');
$rows[2]['last_name'] = 'Three';
check(UserWorkbook::import($rows, $db, 1)['updated'] === 1, 'only edited accounts are applied');
$saved = $db->query('SELECT * FROM users WHERE svp_user_id=2')->fetch();
check($saved['first_name'] === 'ทดสอบ' && $saved['user_role'] === 'manager' && (int)$saved['svp_department_id'] === 2, 'valid edits keep account management features');
$later = $db->query('SELECT * FROM users WHERE svp_user_id=3')->fetch();
check($later['user_role'] === 'user' && (int)$later['is_active'] === 0, 'stale unedited account cannot restore role or active status');
check(UserWorkbook::import($rows, $db, 1)['updated'] === 0, 'replaying a successful import is a no-op');

$config = ['tenant_id' => 'test.example', 'client_id' => 'app', 'client_secret' => 'test', 'site_id' => 'site',
    'drive_id' => 'drive', 'export_folder_id' => 'folder', 'department_folders' => ['IT' => 'it']];
$status = 200;
$writes = [];
$name = SharePointClient::USER_DEMO_NAME;
$client = (new SharePointClient($config, static function ($method, $url, $headers, $body) use (&$status, &$writes, &$name) {
    if ($method === 'POST') return ['status' => 200, 'body' => '{"access_token":"token","expires_in":3600}'];
    if ($method === 'GET' && str_contains($url, '/items/it?')) {
        return ['status' => 200, 'body' => '{"id":"it","folder":{},"parentReference":{"driveId":"drive"}}'];
    }
    if ($method === 'GET') return ['status' => $status, 'body' => json_encode([
        'name' => $name, 'id' => 'demo', 'eTag' => 'v2', 'parentReference' => ['id' => 'it'],
    ])];
    $writes[] = compact('url', 'headers');
    return ['status' => 200, 'body' => '{"id":"demo"}'];
}))->forDepartment('IT');
$client->syncUserDemo($users);
check(in_array('If-Match: v2', $writes[0]['headers'], true), 'manual user update uses current ETag');
foreach ([200, 404, 403] as $status) {
    try {
        $client->syncUserDemo($users, 'v1');
        check(false, 'write-back after conflict should fail');
    } catch (RuntimeException $e) {
        check($e->getCode() === ($status === 200 ? 412 : $status) && count($writes) === 1, 'write-back cannot overwrite a changed or missing remote file');
    }
}
$status = 404;
$client->syncUserDemo($users);
check(in_array('If-None-Match: *', $writes[1]['headers'], true) && str_contains($writes[1]['url'], 'conflictBehavior=fail'), 'initial creation requests no overwrite');
$status = 200;
$name = SharePointClient::DEVICE_DEMO_NAME;
$client->syncDeviceDemo([]);
check(in_array('If-Match: v2', $writes[2]['headers'], true), 'IT department device export also uses current ETag');
// Simulate an administrator viewing and confirming a modified workbook.
class PreviewClient extends SharePointClient
{
    public int $writes = 0;
    public string $tag = 'tag1';
    public function __construct(public string $bytes) {}
    public function downloadUserDemo(): array { return ['bytes'=>$this->bytes, 'eTag'=>$this->tag]; }
    public function syncUserDemo(array $users, ?string $expectedETag = null): array
    {
        check($expectedETag === $this->tag, 'confirmation uses previewed file version');
        ++$this->writes;
        return [];
    }
}
class PreviewController extends SharePointController
{
    public string $html = '';
    public function __construct(public PreviewClient $testClient) {}
    protected function itClient(): SharePointClient { return $this->testClient; }
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        $this->html = render($view, $data);
    }
    protected function redirect(string $path): void { check($path === '/users', 'redirect back to users'); }
}
$path = tempnam(sys_get_temp_dir(), 'preview-');
try {
    file_put_contents($path, UserWorkbook::build((new User())->allWithDepartmentAndPosition()));
    $zip = new ZipArchive();
    check($zip->open($path) === true, 'open XLSX for editing');
    $sheet = 'xl/worksheets/sheet1.xml';
    $xml = str_replace('ทดสอบ', 'Preview&lt;Name&gt;', $zip->getFromName($sheet));
    $zip->addFromString($sheet, $xml);
    $zip->close();
    $previewClient = new PreviewClient(file_get_contents($path));
} finally {
    unlink($path);
}
$_SESSION = ['user'=>['svp_user_id'=>1,'user_role'=>'admin','is_active'=>1]];
$_GET = $_POST = [];
$controller = new PreviewController($previewClient);
$getFirstName = fn() => $db->query('SELECT first_name FROM users WHERE svp_user_id=2')->fetchColumn();
$controller->importUsers();
check(str_contains($controller->html, 'Preview&lt;Name&gt;') && str_contains($controller->html,'ทดสอบ')
    && str_contains($controller->html, 'name="_csrf"'), 'preview shows escaped before and after values and CSRF');
check($getFirstName() === 'ทดสอบ' && !$previewClient->writes, 'preview does not write');
$_POST = ['confirm_import'=>Session::get('users_import_preview')['token']];
$previewClient->tag = 'tag2';
$controller->importUsers();
check($getFirstName() === 'ทดสอบ' && !$previewClient->writes && Session::flash('error'), 'changed file rejected before writing');
$_POST = [];
$controller->importUsers();
$_POST = ['confirm_import'=>Session::get('users_import_preview')['token']];
$controller->importUsers();
check($getFirstName() === 'Preview<Name>' && $previewClient->writes === 1, 'confirmed import updates user and writes once');
$controller->importUsers();
check($previewClient->writes === 1 && Session::flash('error'), 'cannot replay confirmation');
echo 'PASS: ' . ($checks - $start) . " user workbook and conditional sync checks (SQLite, mock HTTP)\n";
