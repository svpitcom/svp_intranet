<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/regression.php';
$startChecks = $checks;
$_GET = ['search' => ['invalid']];
check(Search::term() === '', 'array search input ignored');
$_GET = ['search' => '  สมชาย  '];
check(Search::term() === 'สมชาย', 'search trimmed');
check(str_contains(Search::suffix(), rawurlencode('สมชาย')), 'query links encode search');
$rows = [
    ['name' => 'ฝ่ายบัญชี', 'code' => 'ACC', 'secret' => 'hidden'],
    ['name' => 'เทคโนโลยีสารสนเทศ', 'code' => 'IT'],
];
check(count(Search::rows($rows, '', ['name', 'code'])) === 2, 'empty query returns all');
check(count(Search::rows($rows, 'บัญชี acc', ['name', 'code'])) === 1, 'Thai and case-insensitive multi-field tokens');
check(!Search::rows($rows, 'hidden', ['name', 'code']), 'only allowed fields searched');
check(!Search::rows($rows, 'ไม่พบ', ['name', 'code']), 'no results');
check(count(Search::rows([['result_status' => 'issue_found']], 'พบปัญหา', ['result_status'])) === 1, 'Thai record status');
check(count(Search::rows([['pm_status' => 'overdue']], 'เกินกำหนด', ['pm_status'])) === 1, 'Thai schedule status');
check(count(Search::rows([['first_name' => 'สมชาย', 'last_name' => 'ตัวอย่าง']], 'สมชาย ตัวอย่าง', ['first_name', 'last_name'])) === 1, 'full name search');

Database::$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db = Database::$db;
$db->exec('CREATE TABLE device_type (svp_device_type_id INTEGER PRIMARY KEY, svp_device_type_name TEXT)');
$db->exec('CREATE TABLE department (svp_department_id INTEGER PRIMARY KEY, svp_department_name TEXT)');
$db->exec('CREATE TABLE users (svp_user_id INTEGER PRIMARY KEY, first_name TEXT, last_name TEXT, svp_department_id INTEGER)');
$db->exec('CREATE TABLE device (svp_device_id INTEGER PRIMARY KEY, svp_device_name TEXT, brand_name TEXT, model_name TEXT, serial_number TEXT, is_active INTEGER, svp_device_type_id INTEGER, svp_user_id INTEGER, location_name TEXT)');
$db->exec("INSERT INTO device_type VALUES (1,'Notebook'); INSERT INTO department VALUES (1,'ฝ่ายบัญชี'); INSERT INTO users VALUES (1,'สมชาย','ตัวอย่าง',1)");
$insert = $db->prepare('INSERT INTO device VALUES (?,?,?,?,?,1,1,1,NULL)');
for ($i = 1; $i <= 12; $i++) $insert->execute([$i, 'Device ' . $i, 'Lenovo', 'ThinkPad', $i === 12 ? 'TARGET_100%' : 'SERIAL-' . $i]);
$db->exec("INSERT INTO device_type VALUES (2,'Machine')");
$device = new Device();
check($device->countAll() === 12, 'unfiltered device count');
check(count($device->paginate(1, 10)) === 10, 'unfiltered first page');
check($device->countAll('TARGET') === 1 && $device->paginate(1, 10, 'svp_device_id', 'asc', 'TARGET')[0]['svp_device_id'] === 12, 'search includes devices beyond first page');
check($device->countAll('ฝ่ายบัญชี สมชาย') === 12, 'joined department and owner search');
check($device->countAll('Notebook thinkpad') === 12, 'type and model search');
foreach (['%', '_', 'TARGET_100%'] as $literal) check($device->countAll($literal) === 1, 'literal wildcard characters');
check($device->countAll("' OR 1=1 --") === 0, 'SQL-like query handled as data');
check(count($device->paginate(2, 10, 'svp_device_id', 'desc', 'Lenovo')) === 2, 'filtered pagination');
check($device->countAll('not-found') === 0 && $device->paginate(1, 10, 'svp_device_id', 'asc', 'not-found') === [], 'empty SQL result');
$_GET = ['search' => '"><script>alert(1)</script>', 'sort' => 'name', 'dir' => 'desc', 'page' => '5'];
$html = render('partials/search', ['searchPath' => '/devices', 'searchPlaceholder' => 'ค้นหาอุปกรณ์', 'resultCount' => 0]);
check(!str_contains($html, '<script>'), 'search field and summary escaped');
check(!str_contains($html, 'name="page"') && str_contains($html, 'name="sort"'), 'new search resets page but keeps sort');
$db->exec("UPDATE device SET svp_device_type_id=2 WHERE svp_device_id=12");
check($device->countAll('', 'it') === 11 && $device->countAll('', 'machine') === 1, 'device groups have distinct counts');
check($device->countAll('TARGET', 'it') === 0 && $device->countAll('TARGET', 'machine') === 1, 'search respects selected group');
check(count($device->paginate(2, 10, 'svp_device_id', 'asc', '', 'it')) === 1, 'pagination respects group count');
check($device->paginate(1, 10, 'svp_device_id', 'asc', '', 'machine')[0]['asset_group'] === 'machine', 'group returned with device');
check(Device::groupFilter(['machine']) === '' && Device::groupFilter('bad') === '', 'invalid filters ignored');
$_GET = ['group' => 'machine', 'search' => 'TARGET'];
$html = render('devices/index', ['devices' => $device->paginate(1, 10, 'svp_device_id', 'asc', 'TARGET', 'machine'), 'totalDevices' => 1, 'currentPage' => 1, 'totalPages' => 1, 'sort' => 'svp_device_id', 'dir' => 'asc', 'group' => 'machine']);
check(str_contains($html, 'name="group" value="machine"') && str_contains(html_entity_decode($html), '&group=machine'), 'search and sort retain group');
check($device->paginate(1,10,'device_type_name')[0]['device_type_name'] === 'Machine','sort with display key');
class DeviceIndexHarness extends DeviceController {
    protected function view(string $view,array $data=[],string $layout='main'): void {
        echo render($view, $data);
    }
}
$_GET = ['search'=>'TARGET'];
ob_start(); (new DeviceIndexHarness())->index(); $html=ob_get_clean();
check(str_contains($html,'action="'.APP_URL.'/devices"') && str_contains($html,'Device 12') && !str_contains($html,'Device 11'), 'form path and search agree');
$token = Device::editToken($device->findByDeviceId(1));
check($device->updateCurrent(1,['brand_name'=>'Example'],$token), 'save current version');
check(!$device->updateCurrent(1,['brand_name'=>'Old'],$token) && $device->findByDeviceId(1)['brand_name']==='Example', 'old device edit rejected');
check(!$device->update(9999,['brand_name'=>'Unknown']), 'update missing device rejected');
echo 'PASS: ' . ($checks - $startChecks) . " search checks (isolated SQLite)\n";
