<?php
if (PHP_SAPI !== 'cli') exit;
define('BASE_PATH', dirname(__DIR__));
define('APP_URL', '/svp_intranet');
define('APP_NAME', 'SVP Intranet');
spl_autoload_register(static function ($class) {
    foreach (['Core','Models','Controllers','Middleware'] as $dir) {
        $path = BASE_PATH."/app/$dir/$class.php";
        if (is_file($path)) { require $path; return; }
    }
});
class Database
{
    public static PDO $db;
    public static function connect(): PDO { return self::$db; }
}
class PortalNotification
{
    public function unread(int $id, bool $restricted): int { return 0; }
}
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
$db = Database::$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec("CREATE TABLE users(svp_user_id INTEGER,username TEXT,first_name TEXT,last_name TEXT,email TEXT,user_role TEXT,svp_department_id INTEGER,svp_position_id INTEGER,is_active INTEGER);
CREATE TABLE department(svp_department_id INTEGER,svp_department_name TEXT);
CREATE TABLE position(svp_position_id INTEGER,position_name TEXT);
CREATE TABLE device_type(svp_device_type_id INTEGER,svp_device_type_name TEXT);
CREATE TABLE pm_it_templates(pm_it_template_id INTEGER,frequency_days INTEGER);
CREATE TABLE pm_record_it(pm_record_it_id INTEGER,eq_device_id INTEGER,record_no TEXT,inspection_date TEXT,template_revision_snapshot TEXT,pm_it_templates_id INTEGER,status TEXT);
CREATE TABLE pm_record_items(pm_record_it_id INTEGER,result TEXT);
CREATE TABLE pm_schedule_batches(pm_schedule_batch_id INTEGER,status TEXT);
CREATE TABLE pm_schedule_it(pm_schedule_it_id INTEGER,eq_device_id INTEGER,pm_schedule_batch_id INTEGER,scheduled_date TEXT,due_date TEXT,status TEXT);
INSERT INTO pm_it_templates VALUES(1,90);
INSERT INTO pm_record_it VALUES(1,1,'PM-OLD','2025-12-01','01',1,'approved'),(2,1,'PM-NEW','2026-01-01','02',1,'approved'),
(3,1,'PM-DRAFT','2026-02-01','02',1,'draft'),(4,4,'PM-OTHER','2026-02-01','02',1,'approved');
INSERT INTO pm_record_items VALUES(2,'abnormal'),(2,'normal');
INSERT INTO pm_schedule_batches VALUES(1,'scheduled'),(2,'cancelled');
INSERT INTO pm_schedule_it VALUES(1,2,1,'2099-02-01','2099-02-04','pending'),(2,2,1,'2099-01-10','2099-01-11','pending'),
(3,2,2,'2099-01-03','2099-01-04','pending'),(4,2,1,'2099-01-04','2099-01-05','cancelled'),
(5,2,1,'2020-01-01','2020-01-07','in_progress');
CREATE TABLE device(svp_device_id INTEGER,svp_device_name TEXT,brand_name TEXT,model_name TEXT,serial_number TEXT,location_name TEXT,svp_device_type_id INTEGER,svp_user_id INTEGER,is_active INTEGER);
INSERT INTO users VALUES (1,'alpha','One','Test','one@example.test','user',13,1,1),(2,'beta','Two','Test',NULL,'admin',NULL,NULL,1);
ALTER TABLE users ADD COLUMN photo_1 TEXT;
ALTER TABLE users ADD COLUMN photo_2 TEXT;
ALTER TABLE users ADD COLUMN photo_3 TEXT;
INSERT INTO department VALUES(13,'DCC');
INSERT INTO position VALUES(1,'Coordinator');
INSERT INTO device_type VALUES(1,'Laptop');
INSERT INTO device VALUES(1,'PC <A>','Brand','Model','SN1','Office',1,1,1),(2,'Monitor','','','SN2','Hall',NULL,1,1),
(3,'Inactive','','','SN3','Room',1,1,0),(4,'Other','','','SN4','Room',1,2,1),(5,'Unassigned','','','SN5','Room',1,NULL,1);");
$routes = require BASE_PATH.'/app/Config/routes.php';
if (!in_array('auth', $routes['GET /profile'][2], true)) throw new RuntimeException('Missing authentication');
function renderProfile(int $id): string
{
    global $routes;
    $_SESSION = ['user'=>['svp_user_id'=>$id]];
    $_GET = ['id'=>2, 'svp_user_id'=>2];
    $_SERVER['REQUEST_URI'] = APP_URL.'/profile?id=2';
    ob_start();
    (new Router($routes))->dispatch('GET','/profile');
    return ob_get_clean();
}
$html = renderProfile(1);
foreach (['01/04/2026','ประมาณจากรอบ 90 วัน','10/01/2099','เกินกำหนด','พบข้อผิดปกติ 1 ข้อ','PM-NEW','PM-OLD'] as $expected) {
    if (!str_contains($html,$expected)) throw new RuntimeException("Missing PM detail $expected");
}
if (strpos($html,'PM-NEW') > strpos($html,'PM-OLD')) throw new RuntimeException('Incorrect PM ordering');
foreach (['PM-OTHER','PM-DRAFT','03/01/2099','04/01/2099','01/02/2099'] as $excluded) {
    if (str_contains($html,$excluded)) throw new RuntimeException("Unexpected PM detail $excluded");
}
$db->exec("INSERT INTO pm_schedule_it VALUES(6,1,1,'2099-03-01','2099-03-04','pending')");
$updated = renderProfile(1);
if (!str_contains($updated,'01/03/2099') || str_contains($updated,'ประมาณจากรอบ')) throw new RuntimeException('Actual appointment must supersede estimate');
foreach (['one@example.test','Coordinator','PC &lt;A&gt;','Laptop','SN1','SN2','Hall','2 รายการ','href="/svp_intranet/profile"'] as $expected) {
    if (!str_contains($html,$expected)) throw new RuntimeException("Missing $expected");
}
foreach (['SN3','SN4','SN5','PC <A>'] as $excluded) {
    if (str_contains($html,$excluded)) throw new RuntimeException("Unexpected $excluded");
}
$db->exec('UPDATE device SET svp_user_id=1 WHERE svp_device_id=4');
if (!str_contains(renderProfile(2),'ยังไม่มีอุปกรณ์') || !str_contains(renderProfile(1),'SN4')) {
    throw new RuntimeException('Reassignment or empty profile failed');
}
echo "PASS: authenticated profile, DCC, isolation, reassignment and empty state\n";
