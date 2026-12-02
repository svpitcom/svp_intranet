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

    public function index(): void
    {
        $sort = $this->input('sort', 'template_name');
        if (!in_array($sort, self::SORTABLE, true)) {
            $sort = 'template_name';
        }
        $dir  = $this->input('dir', 'asc');
        $pm_it_template_group = (new PmITTemplateGroup())->allPmITTPGroup($sort, $dir);
        $pm_it_template_group = Search::rows($pm_it_template_group, Search::term(), ['pm_it_template_group_id', 'pm_it_template_group_id']);

        $this->view('pm_it_template_group/index', ['pm_it_template_group' => $pm_it_template_group]);
    }

    public function create(): void
    {
        $this->view('pm_it_template_group/form', ['deviceTypes' => (new DeviceType())->all()]);
    }

    public function store(): void
    {
        $errors = $this->validatePmITTemplateGroup();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect('/pm_it_template_group/create');
            return;
        }

        (new PmITTemplateGroup())->insert([
            'svp_device_type_id' => $this->input('svp_device_type_id') ?: null,
            'template_code' => $this->input('template_code'),
            'template_name' => $this->input('template_name'),
            'description' => $this->input('description'),
            'is_active'          => 1,
        ]);

        Session::flash('success', 'เพิ่ม Template Group');
        $this->redirect('/pm_it_template_group');
    }

    public function edit(int $id): void
    {
        $pm_it_template_group = (new PmITTemplateGroup())->find($id);

        if (!$pm_it_template_group) {
            Session::flash('errors', 'ไม่พบข้อมูลประเภทอุปกรณ์นี้');
            $this->redirect('/pm_it_template_group');
            return;
        }

        $this->view('pm_it_template_group/form', ['pm_it_template_group' => $pm_it_template_group]);
    }

    public function update(int $id): void
    {
        $pm_it_template_group = (new PmITTemplateGroup())->find($id);

        if (!$pm_it_template_group) {
            Session::flash('errors', 'ไม่พบข้อมูลประเภทอุปกรณ์นี้');
            $this->redirect('/pm_it_template_group');
            return;
        }

        $errors = $this->validatePmITTemplateGroup();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect("/pm_it_template_group/{$id}/edit");
            return;
        }

        (new PmITTemplateGroup())->update($id, [
            'svp_device_type_name' => $this->input('svp_device_type_name'),
        ]);

        Session::flash('success', 'แก้ไขประเภทอุปกรณ์เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_group');
    }

    public function destroy(int $id): void
    {
        $pm_it_template_group = (new PmITTemplateGroup())->find($id);

        if (!$pm_it_template_group) {
            Session::flash('errors', 'ไม่พบข้อมูลประเภทอุปกรณ์นี้');
            $this->redirect('/pm_it_template_group');
            return;
        }

        (new PmITTemplateGroup())->delete($id);

        Session::flash('success', 'ลบประเภทอุปกรณ์เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_group');
    }


    private function validatePmITTemplateGroup(): array
    {
        $errors = [];
        if (!$this->input('svp_device_type_name')) $errors[] = 'กรุณากรอกชื่อประเภทอุปกรณ์';
        return $errors;
    }
}
