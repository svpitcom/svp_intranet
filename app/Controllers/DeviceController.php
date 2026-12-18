<?php

class DeviceController extends Controller
{
    private const PER_PAGE = 20;

    public function itDevices(): void
    {
        $this->listing('it');
    }

    public function index(): void
    {
        $this->listing(Device::groupFilter($_GET['group'] ?? ''));
    }

    private function listing(string $group): void
    {
        if (($group === 'it' && !ItDeviceAccess::allows($this->currentUser()))
            || ($group === 'machine' && !MachineAccess::allows($this->currentUser()))) {
            http_response_code(403);
            require BASE_PATH . '/app/Views/errors/403.php';
            return;
        }
        $sort = (string) $this->input('sort', 'svp_device_name');
        if (!isset(Device::SORT_SQL[$sort])) {
            $sort = 'svp_device_name';
        }
        $dir = strtolower((string) $this->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $search = array_key_exists('search', $_GET) ? Search::term() : $this->input('q', '');
        $page   = max(1, (int) $this->input('page', 1));

        $model = new Device();

        $totalDevices = $model->countAll($search, $group);
        $totalPages   = max(1, (int) ceil($totalDevices / self::PER_PAGE));
        $currentPage  = min($page, $totalPages);

        $devices = $model->paginate(
            $currentPage,
            self::PER_PAGE,
            $sort,
            $dir,
            $search,
            $group
        );

        $this->view('devices/index', compact(
            'devices', 'group', 'search',
            'totalDevices',
            'totalPages',
            'currentPage',
            'sort',
            'dir'
        ));
    }

    public function create(): void
    {
        $this->view('devices/form', [
            'deviceTypes' => (new DeviceType())->all(),
            'users'       => (new User())->all(),
        ]);
    }

    public function store(): void
    {
        $errors = $this->validate();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect('/devices/create');
        }

        (new Device())->insert([
            'svp_device_name'    => $this->input('svp_device_name'),
            'brand_name'         => $this->input('brand_name', ''),
            'model_name'         => $this->input('model_name', ''),
            'serial_number'      => $this->input('serial_number'),
            'svp_device_type_id' => $this->input('svp_device_type_id') ?: null,
            'svp_user_id'        => $this->input('svp_user_id') ?: null,
            'location_name'      => $this->input('location_name', ''),
            'is_active'          => 1,
        ]);

        Session::flash('success', 'เพิ่มอุปกรณ์เรียบร้อยแล้ว');
        $this->redirect('/devices');
    }

    public function edit(string $id): void
    {
        $device = (new Device())->findByDeviceId((int) $id);

        if (!$device) {
            Session::flash('error', 'ไม่พบอุปกรณ์ที่ต้องการแก้ไข');
            $this->redirect('/devices');
        }

        $this->view('devices/form', [
            'device'      => $device,
            'deviceTypes' => (new DeviceType())->all(),
            'users'       => (new User())->all(),
        ]);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $errors = $this->validate();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect("/devices/{$id}/edit");
        }

        $saved = (new Device())->updateCurrent($id, [
            'svp_device_name'    => $this->input('svp_device_name'),
            'brand_name'         => $this->input('brand_name', ''),
            'model_name'         => $this->input('model_name', ''),
            'serial_number'      => $this->input('serial_number'),
            'svp_device_type_id' => $this->input('svp_device_type_id') ?: null,
            'svp_user_id'        => $this->input('svp_user_id') ?: null,
            'location_name'      => $this->input('location_name', ''),
            'is_active'          => $this->input('is_active') ? 1 : 0,
        ], $this->input('edit_token', ''));
        if (!$saved) {
            Session::flash('error', 'รายการเปลี่ยนแปลงหรือถูกลบแล้ว กรุณาเปิดข้อมูลล่าสุดก่อนแก้ไขอีกครั้ง');
            $this->redirect('/devices');
            return;
        }

        Session::flash('success', 'บันทึกการแก้ไขเรียบร้อยแล้ว');
        $this->redirect('/devices');
    }

    public function destroy(string $id): void
    {
        try {
            $deleted = (new Device())->delete((int) $id);
            Session::flash($deleted ? 'success' : 'error', $deleted ? 'ลบอุปกรณ์เรียบร้อยแล้ว' : 'ไม่พบอุปกรณ์ที่ต้องการลบ');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1451) throw $e;
            Session::flash('error', 'อุปกรณ์นี้มีข้อมูลอ้างอิง กรุณาปิดใช้งานเพื่อรักษาประวัติ');
        }
        $this->redirect('/devices');
    }

    private function validate(): array
    {
        $errors = [];

        if (!$this->input('svp_device_name')) {
            $errors[] = 'กรุณากรอกชื่ออุปกรณ์';
        }
        if (!$this->input('serial_number')) {
            $errors[] = 'กรุณากรอกหมายเลข Serial Number';
        }

        return $errors;
    }
}
