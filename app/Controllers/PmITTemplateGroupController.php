<?php

class PmITTemplateGroupController extends Controller
{
    public function index(): void
    {
        $sort = $this->input('sort', 'pm_it_template_group_id');
        $dir  = $this->input('dir', 'asc');

        $pm_it_template_group = (new pmittemplategroup())->allSorted($sort, $dir);
        $pm_it_template_group = Search::rows($pm_it_template_group, Search::term(), ['pm_it_template_group_id', 'pm_it_template_group_id']);

        $this->view('pm_it_template_group/index', ['pm_it_template_group' => $pm_it_template_group]);
    }

    public function create(): void
    {
        $this->view('pm_it_template_group/form');
    }

    public function store(): void
    {
        $errors = $this->validateDeviceType();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect('/pm_it_template_group/create');
            return;
        }

        (new DeviceType())->insert([
            'svp_device_type_name' => $this->input('svp_device_type_name'),
        ]);

        Session::flash('success', 'เพิ่มประเภทอุปกรณ์เรียบร้อยแล้ว');
        $this->redirect('/device_types');
    }

    public function edit(int $id): void
    {
        $devicetypes = (new DeviceType())->find($id);

        if (!$devicetypes) {
            Session::flash('errors', 'ไม่พบข้อมูลประเภทอุปกรณ์นี้');
            $this->redirect('/device_types');
            return;
        }

        $this->view('device_types/form', ['devicetypes' => $devicetypes]);
    }

    public function update(int $id): void
    {
        $devicetypes = (new DeviceType())->find($id);

        if (!$devicetypes) {
            Session::flash('errors', 'ไม่พบข้อมูลประเภทอุปกรณ์นี้');
            $this->redirect('/device_types');
            return;
        }

        $errors = $this->validateDeviceType();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect("/device_types/{$id}/edit");
            return;
        }

        (new DeviceType())->update($id, [
            'svp_device_type_name' => $this->input('svp_device_type_name'),
        ]);

        Session::flash('success', 'แก้ไขประเภทอุปกรณ์เรียบร้อยแล้ว');
        $this->redirect('/device_types');
    }

    public function destroy(int $id): void
    {
        $devicetypes = (new DeviceType())->find($id);

        if (!$devicetypes) {
            Session::flash('errors', 'ไม่พบข้อมูลประเภทอุปกรณ์นี้');
            $this->redirect('/device_types');
            return;
        }

        (new DeviceType())->delete($id);

        Session::flash('success', 'ลบประเภทอุปกรณ์เรียบร้อยแล้ว');
        $this->redirect('/device_types');
    }

    private function validateDeviceType(): array
    {
        $errors = [];
        if (!$this->input('svp_device_type_name')) $errors[] = 'กรุณากรอกชื่อประเภทอุปกรณ์';
        return $errors;
    }
}
