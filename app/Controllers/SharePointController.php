<?php
class SharePointController extends Controller
{
    protected function client(): SharePointClient
    {
        return new SharePointClient();
    }
    private function destinationClient(): SharePointClient
    {
        return (new SharePointClient())->forDepartment($this->input('department_target', ''));
    }
    protected function itClient(): SharePointClient
    {
        return (new SharePointClient())->forDepartment('IT');
    }
    public function index(): void
    {
        $user = $this->currentUser();
        if (!SharePointAccess::allows($user)) {
            http_response_code(403);
            return;
        }
        if (!SharePointAccess::admin($user)) {
            $this->departmentIndex($user);
            return;
        }
        $client = $this->client();
        $missing = $client->missingSettings();
        $site = null;
        $page = ['items' => [], 'cursor' => ''];
        $error = null;
        $folder = $this->input('folder', '');
        if (!$missing) {
            try {
                $site = $client->site();
                $page = $client->files($folder, $this->input('cursor', ''));
            } catch (RuntimeException | InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }
        $this->view('sharepoint/index', compact('missing', 'site', 'page', 'error', 'folder') + ['canExport' => $client->canExport()]);
    }

    private function departmentIndex(array $user): void
    {
        $department = SharePointAccess::department($user);
        $label = SharePointAccess::LABELS[$department ?? ''] ?? 'แผนกของฉัน';
        $page = ['items' => [], 'cursor' => '', 'folder' => []];
        $error = '';
        try {
            if ($department === null) throw new RuntimeException('ยังไม่ได้ระบุแผนกหรือยังไม่ได้จับคู่พื้นที่ของแผนก กรุณาติดต่อผู้ดูแลระบบ');
            $client = $this->client();
            if ($client->missingSettings()) throw new RuntimeException('SharePoint ยังไม่พร้อมใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
            // Never accept department_target, department_id, or a root from the browser.
            $page = $client->departmentFiles($department, $this->input('folder', ''), $this->input('cursor', ''));
        } catch (RuntimeException | InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        $this->view('sharepoint/department', compact('page', 'error', 'label', 'department'));
    }

    public function export(): void
    {
        try {
            $client = $this->destinationClient();
            if (!$client->canExport()) throw new RuntimeException('กรุณาตั้งค่าการเชื่อมต่อและโฟลเดอร์ส่งออกก่อน');
            $result = $client->exportRecords((new PmRecord())->allWithRelations());
            Session::flash('success', 'ส่งออกประวัติ PM ไปยัง SharePoint แล้ว: ' . ($result['name'] ?? 'รายงาน CSV'));
        } catch (Throwable $e) {
            Session::flash('error', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'ส่งออกรายงานไม่สำเร็จ กรุณาตรวจสอบข้อมูลและลองใหม่');
        }
        $this->redirect('/sharepoint');
    }

    public function syncDevices(): void
    {
        try {
            $devices = (new Device())->allWithDevice();
            $this->itClient()->syncDeviceDemo($devices);
            Session::flash('success', 'อัปเดต Excel ทดสอบบน SharePoint แล้ว ' . count($devices) . ' รายการ');
        } catch (Throwable $e) {
            Session::flash('error', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'อัปเดต Excel ไม่สำเร็จ กรุณาตรวจสอบไฟล์ปลายทางก่อนลองใหม่');
        }
        $this->redirect('/devices');
    }

    public function importDevices(): void
    {
        try {
            $client = $this->itClient();
            $download = $client->downloadDeviceDemo();
            $rows = DeviceWorkbook::parse($download['bytes']);
            $actor = (int)$this->currentUser()['svp_user_id'];
            $signature = hash('sha256', $actor."\0".$download['eTag']."\0".$download['bytes']);
            $previous = Session::get('devices_import_preview');
            Session::remove('devices_import_preview');
            if (!isset($_POST['confirm_import'])) {
                $preview = DeviceWorkbook::preview($rows, Database::connect());
                $token = bin2hex(random_bytes(16));
                if ($preview) {
                    Session::set('devices_import_preview', [
                        'token' => $token, 'signature' => $signature,
                        'changes' => hash('sha256', json_encode($preview, JSON_THROW_ON_ERROR)),
                    ]);
                }
                $this->view('devices/import_preview', compact('preview', 'token'));
                return;
            }
            if (!$previous || !hash_equals($previous['token'], $this->input('confirm_import', ''))
                || !hash_equals($previous['signature'], $signature)) {
                throw new RuntimeException('ไฟล์เปลี่ยนหรือหน้ายืนยันหมดอายุ กรุณาตรวจรายการใหม่');
            }
            $result = DeviceWorkbook::import($rows, Database::connect(), $previous['changes']);
            $message = 'นำเข้าจาก Excel แล้ว: เพิ่ม ' . $result['created'] . ' รายการ, แก้ไข ' . $result['updated'] . ' รายการ';
            try {
                $client->syncDeviceDemo((new Device())->allWithDevice(), $download['eTag']);
                $message .= ' และอัปเดต Excel ให้แสดงรหัสใหม่จาก Intranet แล้ว';
                Session::flash('success', $message);
            } catch (Throwable $e) {
                Session::flash('error', $message . $this->writeBackWarning($e) . ' ตรวจรหัสอุปกรณ์ใหม่ในระบบก่อนนำเข้าซ้ำ');
            }
        } catch (Throwable $e) {
            Session::flash('error', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'นำเข้าจาก Excel ไม่สำเร็จ ข้อมูลใน Intranet ยังไม่เปลี่ยน');
        }
        $this->redirect('/devices');
    }

    public function syncUsers(): void
    {
        try {
            $users = (new User())->allWithDepartmentAndPosition();
            $this->itClient()->syncUserDemo($users);
            Session::flash('success', 'อัปเดต Excel รายชื่อผู้ใช้งาน DEMO แล้ว ' . count($users) . ' รายการ');
        } catch (Throwable $e) {
            Session::flash('error', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'อัปเดต Excel ผู้ใช้งานไม่สำเร็จ');
        }
        $this->redirect('/users');
    }

    public function importUsers(): void
    {
        try {
            $client = $this->itClient();
            $download = $client->downloadUserDemo();
            $actor = (int)$this->currentUser()['svp_user_id'];
            $signature = hash('sha256', $actor."\0".$download['eTag']."\0".$download['bytes']);
            $rows = UserWorkbook::parse($download['bytes']);
            if (!isset($_POST['confirm_import'])) {
                Session::remove('users_import_preview');
                $preview = UserWorkbook::preview($rows, Database::connect(), $actor);
                $token = bin2hex(random_bytes(16));
                if ($preview) {
                    Session::set('users_import_preview', [
                        'token'=>$token, 'signature'=>$signature, 'ids'=>array_column($preview, 'id'),
                    ]);
                }
                $this->view('users/import_preview', compact('preview', 'token'));
                return;
            }
            $previous = Session::get('users_import_preview');
            Session::remove('users_import_preview');
            if (!$previous || !hash_equals($previous['token'], $this->input('confirm_import', ''))
                || !hash_equals($previous['signature'], $signature)) {
                throw new RuntimeException('ไฟล์ Excel เปลี่ยนหรือหน้ายืนยันหมดอายุ กรุณาตรวจรายการอีกครั้ง');
            }
            $result = UserWorkbook::import($rows, Database::connect(), $actor, $previous['ids']);
            $message = 'นำเข้าการแก้ไขรายชื่อผู้ใช้งานแล้ว ' . $result['updated'] . ' รายการ';
            try {
                $client->syncUserDemo((new User())->allWithDepartmentAndPosition(), $download['eTag']);
                Session::flash('success', $message . ' และอัปเดต Excel กลับแล้ว');
            } catch (Throwable $e) {
                Session::flash('error', $message . $this->writeBackWarning($e));
            }
        } catch (Throwable $e) {
            Session::flash('error', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'นำเข้ารายชื่อผู้ใช้งานไม่สำเร็จ ข้อมูลเดิมยังไม่เปลี่ยน');
        }
        $this->redirect('/users');
    }

    private function writeBackWarning(Throwable $e): string
    {
        $reason = in_array($e->getCode(), [409, 412], true)
            ? 'ไฟล์บน SharePoint เปลี่ยนระหว่างนำเข้า ระบบไม่ได้เขียนทับ'
            : 'ยังยืนยันการอัปเดตไฟล์ Excel บน SharePoint ไม่ได้';
        return ' ข้อมูลใน Intranet บันทึกแล้ว แต่' . $reason . ' กรุณาสำรองไฟล์และเปรียบเทียบการแก้ไขก่อนส่งออกอีกครั้ง';
    }

    public function exportTables(): void
    {
        $type = $this->input('type', '');
        if ($type !== 'all' && !isset(SharePointTables::LABELS[$type])) {
            Session::flash('error', 'กรุณาเลือกประเภทข้อมูลที่ต้องการส่งออก');
            $this->redirect('/sharepoint');
            return;
        }
        try {
            $client = in_array($type, ['devices', 'device_types'], true) ? $this->itClient() : $this->destinationClient();
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/sharepoint');
            return;
        }
        if (!$client->canExport()) {
            Session::flash('error', 'กรุณาตั้งค่าการเชื่อมต่อและโฟลเดอร์ส่งออกก่อน');
            $this->redirect('/sharepoint');
            return;
        }
        $types = $type === 'all' ? array_keys(SharePointTables::LABELS) : [$type];
        $sent = $failed = [];
        foreach ($types as $key) {
            try {
                $rows = SharePointTables::rows($key);
                $target = $type === 'all' && in_array($key, ['devices', 'device_types'], true) ? $this->itClient() : $client;
                $target->exportTable($key, $rows);
                $sent[] = SharePointTables::LABELS[$key] . ' (' . count($rows) . ' รายการ)';
            } catch (Throwable $e) {
                $failed[] = SharePointTables::LABELS[$key];
            }
        }
        if ($sent) Session::flash('success', 'ส่งไป SharePoint แล้ว: ' . implode(', ', $sent));
        if ($failed) Session::flash('error', 'ส่งไม่สำเร็จหรือยังยืนยันผลไม่ได้: ' . implode(', ', $failed) . ' กรุณาตรวจโฟลเดอร์ปลายทางก่อนส่งซ้ำเฉพาะประเภทที่ขาด');
        $this->redirect('/sharepoint');
    }
}
