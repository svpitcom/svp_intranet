
<?php

class PmITTemplateGroupController extends Controller
{
    private const SORTABLE = [
        'pm_it_template_group_id',
        'template_code',
        'template_name',
        'status',
        'device_type_name'
    ];

    /**
     * แสดงรายการ Template Groups
     */
    public function index(): void
    {
        $sort = $this->input('sort', 'template_name');

        if (!in_array($sort, self::SORTABLE, true)) {
            $sort = 'template_name';
        }

        $dir = strtolower($this->input('dir', 'asc'));
        $dir = $dir === 'desc' ? 'desc' : 'asc';

        $model = new PmITTemplateGroup();

        $groups = $model->allPmITTPGroup($sort, $dir);

        $groups = Search::rows(
            $groups,
            Search::term(),
            [
                'pm_it_template_group_id',
                'template_code',
                'template_name',
                'device_type_name'
            ]
        );

        $this->view('pm_it_template_group/index', [
            'pm_it_template_group' => $groups
        ]);
    }

    /**
     * แสดงฟอร์มเพิ่ม Template Group
     */
    public function create(): void
    {
        $this->view('pm_it_template_group/form', [
            'pm_it_template_groupTypes' => (new DeviceType())->all()
        ]);
    }

    /**
     * บันทึก Template Group ใหม่
     */
    public function store(): void
    {
        $errors = $this->validatePmITTemplateGroup();

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flash('old', [
                'svp_device_type_id' => $this->input('svp_device_type_id'),
                'template_code' => $this->input('template_code'),
                'template_name' => $this->input('template_name'),
                'description' => $this->input('description'),
                'status' => $this->input('status')
            ]);

            $this->redirect('/pm_it_template_group/create');
            return;
        }

        $model = new PmITTemplateGroup();

        // ตรวจสอบว่า Device Type นี้มี Template Group แล้วหรือยัง
        if ($model->existsDeviceType($this->input('svp_device_type_id'))) {
            Session::flash('errors', [
                'Device Type นี้มี Template Group อยู่แล้ว'
            ]);

            Session::flash('old', [
                'svp_device_type_id' => $this->input('svp_device_type_id'),
                'template_code' => $this->input('template_code'),
                'template_name' => $this->input('template_name'),
                'description' => $this->input('description'),
                'status' => $this->input('status')
            ]);

            $this->redirect('/pm_it_template_group/create');
            return;
        }

        $model->insert([
            'svp_device_type_id' => $this->input('svp_device_type_id'),
            'template_code' => trim($this->input('template_code')),
            'template_name' => trim($this->input('template_name')),
            'description' => trim($this->input('description')),
            'status' => $this->input('status') ?: 'active'
        ]);

        Session::flash('success', 'เพิ่ม Template Group เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_group');
    }

    /**
     * แสดงฟอร์มแก้ไข Template Group
     */
    public function edit(int $id): void
    {
        $model = new PmITTemplateGroup();

        $group = $model->find($id);

        if (!$group) {
            Session::flash('errors', 'ไม่พบข้อมูล Template Group');
            $this->redirect('/pm_it_template_group');
            return;
        }

        $this->view('pm_it_template_group/form', [
            'pm_it_template_group' => $group,
            'pm_it_template_groupTypes' => (new DeviceType())->all()
        ]);
    }

    /**
     * อัปเดต Template Group
     */
    public function update(int $id): void
    {
        $model = new PmITTemplateGroup();

        $group = $model->find($id);

        if (!$group) {
            Session::flash('errors', 'ไม่พบข้อมูล Template Group');
            $this->redirect('/pm_it_template_group');
            return;
        }

        $errors = $this->validatePmITTemplateGroup();

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flash('old', [
                'svp_device_type_id' => $this->input('svp_device_type_id'),
                'template_code' => $this->input('template_code'),
                'template_name' => $this->input('template_name'),
                'description' => $this->input('description'),
                'status' => $this->input('status')
            ]);

            $this->redirect("/pm_it_template_group/{$id}/edit");
            return;
        }

        // ตรวจสอบ Device Type ซ้ำ โดยไม่นับแถวที่กำลังแก้ไข
        if ($model->existsDeviceType(
            $this->input('svp_device_type_id'),
            $id
        )) {
            Session::flash('errors', [
                'Device Type นี้มี Template Group อยู่แล้ว'
            ]);

            Session::flash('old', [
                'svp_device_type_id' => $this->input('svp_device_type_id'),
                'template_code' => $this->input('template_code'),
                'template_name' => $this->input('template_name'),
                'description' => $this->input('description'),
                'status' => $this->input('status')
            ]);

            $this->redirect("/pm_it_template_group/{$id}/edit");
            return;
        }

        $model->update($id, [
            'svp_device_type_id' => $this->input('svp_device_type_id'),
            'template_code' => trim($this->input('template_code')),
            'template_name' => trim($this->input('template_name')),
            'description' => trim($this->input('description')),
            'status' => $this->input('status') ?: 'active'
        ]);

        Session::flash('success', 'แก้ไข Template Group เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_group');
    }

    /**
     * ลบ Template Group
     */
    public function destroy(int $id): void
    {
        $model = new PmITTemplateGroup();

        $group = $model->find($id);

        if (!$group) {
            Session::flash('errors', 'ไม่พบข้อมูล Template Group');
            $this->redirect('/pm_it_template_group');
            return;
        }

        // ไม่ควรลบกลุ่มที่มี Template Revision อ้างอิงอยู่
        if ($model->hasTemplates($id)) {
            Session::flash(
                'errors',
                'ไม่สามารถลบ Template Group ได้ เนื่องจากมี Template อ้างอิงอยู่'
            );

            $this->redirect('/pm_it_template_group');
            return;
        }

        $model->delete($id);

        Session::flash('success', 'ลบ Template Group เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_group');
    }

    /**
     * Validate Template Group
     */
    private function validatePmITTemplateGroup(): array
    {
        $errors = [];

        $deviceTypeId = $this->input('svp_device_type_id');
        $templateCode = trim($this->input('template_code') ?? '');
        $templateName = trim($this->input('template_name') ?? '');
        $description = trim($this->input('description') ?? '');
        $status = $this->input('status');

        if (!$deviceTypeId || !ctype_digit((string) $deviceTypeId)) {
            $errors[] = 'กรุณาเลือกประเภทอุปกรณ์';
        }

        if ($templateCode === '') {
            $errors[] = 'กรุณากรอกรหัสกลุ่ม Template';
        } elseif (mb_strlen($templateCode) > 50) {
            $errors[] = 'รหัสกลุ่ม Template ต้องไม่เกิน 50 ตัวอักษร';
        }

        if ($templateName === '') {
            $errors[] = 'กรุณากรอกชื่อกลุ่ม Template';
        } elseif (mb_strlen($templateName) > 150) {
            $errors[] = 'ชื่อกลุ่ม Template ต้องไม่เกิน 150 ตัวอักษร';
        }

        if (mb_strlen($description) > 65535) {
            $errors[] = 'รายละเอียดมีความยาวเกินกำหนด';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors[] = 'สถานะไม่ถูกต้อง';
        }

        return $errors;
    }
}
