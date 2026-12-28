<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/regression.php';
$start = $checks;
$row = ['svp_device_id' => '1', 'svp_device_name' => 'Test laptop', 'brand_name' => 'Test', 'model_name' => 'M1', 'serial_number' => '00123', 'device_type_name' => 'Laptop', 'svp_department_name' => 'IT', 'first_name' => 'Test', 'last_name' => 'Owner', 'is_active' => '1'];
$bytes = DeviceWorkbook::build([$row]);
$config = ['tenant_id' => 'test.example', 'client_id' => 'app', 'client_secret' => 'secret', 'site_id' => 'site', 'drive_id' => 'drive', 'export_folder_id' => 'folder'];
$metadataCalls = 0;
$changed = false;
$client = new SharePointClient($config, static function ($method, $url, $headers, $body) use ($bytes, &$metadataCalls, &$changed) {
    if ($method === 'POST') return ['status' => 200, 'body' => '{"access_token":"token","expires_in":3600}'];
    check($method === 'GET', 'download never writes remote files');
    if ($url === 'https://download.example/test') {
        check($headers === [], 'bearer token not forwarded to download URL');
        return ['status' => 200, 'body' => $bytes];
    }
    if (str_ends_with($url, '/content')) return ['status' => 302, 'body' => '', 'headers' => ['location' => 'https://download.example/test']];
    $metadataCalls++;
    return ['status' => 200, 'body' => json_encode(['id' => 'demo', 'name' => SharePointClient::DEVICE_DEMO_NAME, 'eTag' => ($changed && $metadataCalls % 2 === 0) ? 'v2' : 'v1', 'parentReference' => ['id' => 'folder']])];
});
$download = $client->downloadDeviceDemo();
check($download['bytes'] === $bytes && $download['eTag'] === 'v1', 'download returns workbook and version');
$rows = DeviceWorkbook::parse($download['bytes']);
check($rows[0]['serial_number'] === '00123', 'round-trip preserves serial leading zeroes');
check($rows[0]['_row'] === 7, 'parser retains worksheet row for validation messages');
$changed = true;
try {
    $client->downloadDeviceDemo();
    check(false, 'changed workbook rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'เปลี่ยนระหว่าง'), 'download detects concurrent edit');
}
$db = new TestPDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE device_type (svp_device_type_id INTEGER, svp_device_type_name TEXT); CREATE TABLE department (svp_department_id INTEGER, svp_department_name TEXT); CREATE TABLE users (svp_user_id INTEGER, first_name TEXT, last_name TEXT, svp_department_id INTEGER); CREATE TABLE device (svp_device_id INTEGER PRIMARY KEY AUTOINCREMENT, svp_device_name TEXT, brand_name TEXT, model_name TEXT, serial_number TEXT, svp_device_type_id INTEGER, svp_user_id INTEGER, is_active INTEGER)');
$db->exec("INSERT INTO device_type VALUES (3,'Laptop'); INSERT INTO department VALUES (1,'IT'),(2,'HR'); INSERT INTO users VALUES (5,'Test','Owner',1); INSERT INTO device (svp_device_id,svp_device_name) VALUES (1,'Old')");
$new = $row;
$new['svp_device_id'] = '';
$new['serial_number'] = 'NEW-001';
$original = $row;
$row = array_replace(DeviceWorkbook::parse(DeviceWorkbook::build([['svp_device_id'=>1,'svp_device_name'=>'Old','is_active'=>0]]))[0], $row);
$db->exec('UPDATE device SET is_active=0');
$result = DeviceWorkbook::import([$row, $new], $db);
check($result === ['updated' => 1, 'created' => 1], 'existing device updates and blank ID inserts');
check($db->query('SELECT serial_number FROM device WHERE svp_device_id=1')->fetchColumn() === '00123', 'values saved to isolated database');
check((int)$db->query('SELECT COUNT(*) FROM device WHERE svp_device_type_id=3 AND svp_user_id=5')->fetchColumn() === 2, 'both operations store actual type and owner IDs');
Database::$db = $db;
$export = (new Device())->allWithDevice();
$row = DeviceWorkbook::parse(DeviceWorkbook::build($export))[0];
check($export[0]['svp_department_name'] === 'IT' && $export[0]['device_type_name'] === 'Laptop', 'department and type round trip through device model joins');
foreach ([
    [$new, 'Serial Number'],
    [array_replace($row, ['svp_department_name' => 'HR']), 'แผนก'],
    [array_replace($row, ['first_name' => '', 'last_name' => '']), 'แผนก'],
] as [$badRow, $expected]) {
    try {
        DeviceWorkbook::import([$badRow], $db);
        check(false, 'invalid row rejected');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), $expected), 'duplicate retries and department conflicts identified');
    }
}
$new['serial_number'] = 'NEW-002';
$invalid = $row;
$invalid['svp_device_id'] = '999';
$invalid['_row'] = 15;
try {
    DeviceWorkbook::import([$new, $invalid], $db);
    check(false, 'missing ID rejected');
} catch (RuntimeException $e) {
    check((int)$db->query('SELECT COUNT(*) FROM device')->fetchColumn() === 2, 'failed import rolls back all inserts');
    check(str_contains($e->getMessage(), '15') && str_contains($e->getMessage(), 'คอลัมน์ A'), 'changed ID gives actual row and corrective action');
}
$invalid = $row;
$invalid['device_type_name'] = 'Unknown';
try {
    DeviceWorkbook::import([$invalid], $db);
    check(false, 'unknown type rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'ประเภทอุปกรณ์'), 'reference validation explains missing type');
}
check((require BASE_PATH . '/app/Config/routes.php')['POST /devices/import-excel'][2] === ['auth', 'role:admin'], 'import requires admin');
DeviceWorkbook::import([array_replace($row, ['first_name' => '', 'last_name' => '', 'svp_department_name' => ''])], $db);
check((int)$db->query('SELECT COUNT(*) FROM device WHERE svp_user_id IS NULL')->fetchColumn() === 1, 'unassigned devices remain supported');
check(DeviceWorkbook::preview([$row],$db)===[], 'untouched stale workbook skipped');
check(DeviceWorkbook::import([$row],$db)['updated']===0, 'unchanged stale row never restores owner');
foreach ([$original, array_replace($row,['model_name'=>'Changed'])] as $stale) {
    try { DeviceWorkbook::import([$new,$stale],$db); check(false,'stale or unversioned row accepted'); }
    catch (RuntimeException $e) { check(!$db->inTransaction() && (int)$db->query('SELECT COUNT(*) FROM device')->fetchColumn()===2, 'reject entire stale batch'); }
}
$edited=DeviceWorkbook::parse(DeviceWorkbook::build((new Device())->allWithDevice()))[0];
$edited['brand_name']='New Brand';
$preview=DeviceWorkbook::preview([$edited],$db);
check(count($preview)===1 && $preview[0]['diff']['ยี่ห้อ']===['Test','New Brand'],'preview only edited cells');
$db->exec("UPDATE device SET model_name='New model' WHERE svp_device_id=1");
try { DeviceWorkbook::import([$edited],$db,hash('sha256',json_encode($preview))); check(false,'change after preview'); }
catch (RuntimeException $e) { check(str_contains($e->getMessage(),'เปลี่ยนหลังส่งออก'),'concurrent edit rejected on confirmation'); }
class DevicePreviewClient extends SharePointClient
{
    public int $writes=0;
    public string $tag='initial';
    public function __construct(public string $bytes) {}
    public function downloadDeviceDemo(): array { return ['eTag'=>$this->tag, 'bytes'=>$this->bytes]; }
    public function syncDeviceDemo(array $devices, ?string $expectedETag=null): array
    {
        check($this->tag===$expectedETag,'write-back checks SharePoint version');
        ++$this->writes;
        return [];
    }
}
class DevicePreviewController extends SharePointController
{
    public string $html='';
    public function __construct(public DevicePreviewClient $client) {}
    protected function itClient(): SharePointClient { return $this->client; }
    protected function view(string $view,array $data=[],string $layout='main'): void { $this->html=render($view,$data); }
    protected function redirect(string $path): void { check($path==='/devices','returns to registry'); }
}
$_SESSION=['user'=>['svp_user_id'=>1,'is_active'=>1,'user_role'=>'admin']];
$_POST=$_GET=[];
$controller=new DevicePreviewController(new DevicePreviewClient(DeviceWorkbook::build([$new])));
$count=fn()=>(int)$db->query('SELECT COUNT(*) FROM device')->fetchColumn();
$controller->importDevices();
check($count()===2 && str_contains($controller->html,'NEW-002') && str_contains($controller->html,'name="_csrf"'),'preview does not insert');
$_POST=['confirm_import'=>Session::get('devices_import_preview')['token']];
$controller->client->tag='other';
$controller->importDevices();
check($count()===2 && !$controller->client->writes,'file changed after preview');
$_POST=[];
$controller->importDevices();
$_POST=['confirm_import'=>Session::get('devices_import_preview')['token']];
$controller->importDevices();
check($count()===3 && $controller->client->writes===1,'confirmed preview writes once');
$controller->importDevices();
check($count()===3 && $controller->client->writes===1,'confirmation cannot be replayed');
echo 'PASS: ' . ($checks - $start) . " device import checks (isolated database, no remote writes)\n";
