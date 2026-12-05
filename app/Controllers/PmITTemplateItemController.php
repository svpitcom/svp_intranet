<?php

class PmITTemplateItemController extends Controller
{
    private const SORTABLE = [
        'pm_it_template_item_id',
        'template_name',
        'sequence_no',
        'section_name',
        'item_code',
        'pm_it_name',
        'item_type',
        'is_required',
        'is_active'
    ];

    private const ITEM_TYPES = [
        'pass_fail',
        'checkbox',
        'text',
        'number',
        'select'
    ];

    /**
     * แสดงรายการ Checklist Items (รองรับการกรองตาม template_id)
     */
    public function index(): void
    {
        $sort = $this->input('sort', 'sequence_no');
        if (!in_array($sort, self::SORTABLE, true)) {
            $sort = 'sequence_no';
        }

        $dir = strtolower($this->input('dir', 'asc'));
        $dir = $dir === 'desc' ? 'desc' : 'asc';

        $templateIdParam = $this->input('template_id');
        $templateId = ($templateIdParam !== null && ctype_digit((string) $templateIdParam))
            ? (int) $templateIdParam
            : null;

        $model = new PmITTemplateItem();
        $items = $model->allPmITTemplateItems($sort, $dir, $templateId);

        $items = Search::rows(
            $items,
            Search::term(),
            [
                'template_code',
                'template_name',
                'template_revision',
                'section_name',
                'item_code',
                'pm_it_name',
                'item_type'
            ]
        );

        $this->view('pm_it_template_item/index', [
            'items'              => $items,
            'templates'          => (new PmITTemplate())->allPmITTemplate('template_name', 'asc'),
            'selectedTemplateId' => $templateId
        ]);
    }

    /**
     * แสดงฟอร์มเพิ่ม Checklist Item
     */
    public function create(): void
    {
        $templateIdParam = $this->input('template_id');
        $defaultTemplateId = ($templateIdParam !== null && ctype_digit((string) $templateIdParam))
            ? (int) $templateIdParam
            : null;

        $nextSeq = $defaultTemplateId
            ? (new PmITTemplateItem())->nextSequenceNo($defaultTemplateId)
            : 1;

        $this->view('pm_it_template_item/form', [
            'templates'         => (new PmITTemplate())->allPmITTemplate('template_name', 'asc'),
            'defaultTemplateId' => $defaultTemplateId,
            'defaultSequenceNo' => $nextSeq
        ]);
    }

    /**
     * บันทึก Checklist Item ใหม่
     */
    public function store(): void
    {
        $errors = $this->validateItem();

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flash('old', $this->getOldInput());
            $this->redirect('/pm_it_template_item/create');
            return;
        }

        $model = new PmITTemplateItem();
        $templateId = (int) $this->input('pm_it_template_id');
        $sequenceNo = (int) $this->input('sequence_no');

        if ($model->existsSequence($templateId, $sequenceNo)) {
            Session::flash('errors', [
                "ลำดับข้อที่ {$sequenceNo} มีอยู่ใน Template นี้แล้ว"
            ]);
            Session::flash('old', $this->getOldInput());
            $this->redirect('/pm_it_template_item/create');
            return;
        }

        $itemType = $this->input('item_type');
        $optionsJson = $this->formatOptionsToJson($itemType, $this->input('options_text') ?? '');

        $model->insert([
            'pm_it_template_id' => $templateId,
            'sequence_no'       => $sequenceNo,
            'section_name'      => trim($this->input('section_name') ?? ''),
            'item_code'         => trim($this->input('item_code') ?? ''),
            'pm_it_name'        => trim($this->input('pm_it_name') ?? ''),
            'inspection_method' => trim($this->input('inspection_method') ?? ''),
            'standard'          => trim($this->input('standard') ?? ''),
            'item_type'         => $itemType,
            'options_json'      => $optionsJson,
            'is_required'       => $this->input('is_required') ? 1 : 0,
            'is_active'         => $this->input('is_active') ? 1 : 0,
        ]);

        Session::flash('success', 'เพิ่มรายการตรวจเช็ก (Checklist Item) เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_item?template_id=' . $templateId);
    }

    /**
     * แสดงฟอร์มแก้ไข Checklist Item
     */
    public function edit(int $id): void
    {
        $model = new PmITTemplateItem();
        $item = $model->find($id);

        if (!$item) {
            Session::flash('errors', 'ไม่พบข้อมูลรายการตรวจเช็ก');
            $this->redirect('/pm_it_template_item');
            return;
        }

        // แปลง JSON กลับเป็นข้อความทีละบรรทัดเพื่อแสดงใน Textarea
        $optionsArray = json_decode($item['options_json'] ?? '[]', true);
        $item['options_text'] = is_array($optionsArray) ? implode("\n", $optionsArray) : '';

        $this->view('pm_it_template_item/form', [
            'item'      => $item,
            'templates' => (new PmITTemplate())->allPmITTemplate('template_name', 'asc')
        ]);
    }

    /**
     * อัปเดต Checklist Item
     */
    public function update(int $id): void
    {
        $model = new PmITTemplateItem();
        $item = $model->find($id);

        if (!$item) {
            Session::flash('errors', 'ไม่พบข้อมูลรายการตรวจเช็ก');
            $this->redirect('/pm_it_template_item');
            return;
        }

        $errors = $this->validateItem();

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flash('old', $this->getOldInput());
            $this->redirect("/pm_it_template_item/{$id}/edit");
            return;
        }

        $templateId = (int) $this->input('pm_it_template_id');
        $sequenceNo = (int) $this->input('sequence_no');

        if ($model->existsSequence($templateId, $sequenceNo, $id)) {
            Session::flash('errors', [
                "ลำดับข้อที่ {$sequenceNo} มีอยู่ใน Template นี้แล้ว"
            ]);
            Session::flash('old', $this->getOldInput());
            $this->redirect("/pm_it_template_item/{$id}/edit");
            return;
        }

        $itemType = $this->input('item_type');
        $optionsJson = $this->formatOptionsToJson($itemType, $this->input('options_text') ?? '');

        $model->update($id, [
            'pm_it_template_id' => $templateId,
            'sequence_no'       => $sequenceNo,
            'section_name'      => trim($this->input('section_name') ?? ''),
            'item_code'         => trim($this->input('item_code') ?? ''),
            'pm_it_name'        => trim($this->input('pm_it_name') ?? ''),
            'inspection_method' => trim($this->input('inspection_method') ?? ''),
            'standard'          => trim($this->input('standard') ?? ''),
            'item_type'         => $itemType,
            'options_json'      => $optionsJson,
            'is_required'       => $this->input('is_required') ? 1 : 0,
            'is_active'         => $this->input('is_active') ? 1 : 0,
        ]);

        Session::flash('success', 'แก้ไขรายการตรวจเช็กเรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_item?template_id=' . $templateId);
    }

    /**
     * ลบ Checklist Item
     */
    public function destroy(int $id): void
    {
        $model = new PmITTemplateItem();
        $item = $model->find($id);

        if (!$item) {
            Session::flash('errors', 'ไม่พบข้อมูลรายการตรวจเช็ก');
            $this->redirect('/pm_it_template_item');
            return;
        }

        if ($model->isInUse($id)) {
            Session::flash('errors', 'ไม่สามารถลบรายการนี้ได้ เนื่องจากถูกนำไปใช้ในประวัติการตรวจ PM แล้ว (แนะนำให้เปลี่ยนสถานะเป็น ปิดใช้งาน แทน)');
            $this->redirect('/pm_it_template_item?template_id=' . $item['pm_it_template_id']);
            return;
        }

        $templateId = $item['pm_it_template_id'];
        $model->delete($id);

        Session::flash('success', 'ลบรายการตรวจเช็กเรียบร้อยแล้ว');
        $this->redirect('/pm_it_template_item?template_id=' . $templateId);
    }

    private function getOldInput(): array
    {
        return [
            'pm_it_template_id' => $this->input('pm_it_template_id'),
            'sequence_no'       => $this->input('sequence_no'),
            'section_name'      => $this->input('section_name'),
            'item_code'         => $this->input('item_code'),
            'pm_it_name'        => $this->input('pm_it_name'),
            'inspection_method' => $this->input('inspection_method'),
            'standard'          => $this->input('standard'),
            'item_type'         => $this->input('item_type'),
            'options_text'      => $this->input('options_text'),
            'is_required'       => $this->input('is_required') ? '1' : '0',
            'is_active'         => $this->input('is_active') ? '1' : '0',
        ];
    }

    private function validateItem(): array
    {
        $errors = [];

        $templateId = $this->input('pm_it_template_id');
        $sequenceNo = $this->input('sequence_no');
        $sectionName = trim($this->input('section_name') ?? '');
        $itemCode = trim($this->input('item_code') ?? '');
        $pmItName = trim($this->input('pm_it_name') ?? '');
        $itemType = $this->input('item_type');
        $optionsText = trim($this->input('options_text') ?? '');

        if (!$templateId || !ctype_digit((string) $templateId)) {
            $errors[] = 'กรุณาเลือก PM Template';
        }

        if ($sequenceNo === null || $sequenceNo === '' || !ctype_digit((string) $sequenceNo) || (int) $sequenceNo <= 0) {
            $errors[] = 'กรุณาระบุลำดับข้อ (Sequence No) เป็นตัวเลขมากกว่า 0';
        }

        if (mb_strlen($sectionName) > 150) {
            $errors[] = 'หมวดหมู่ (Section Name) ต้องไม่เกิน 150 ตัวอักษร';
        }

        if (mb_strlen($itemCode) > 50) {
            $errors[] = 'รหัสหัวข้อ (Item Code) ต้องไม่เกิน 50 ตัวอักษร';
        }

        if ($pmItName === '') {
            $errors[] = 'กรุณากรอกหัวข้อการตรวจเช็ก';
        } elseif (mb_strlen($pmItName) > 255) {
            $errors[] = 'หัวข้อการตรวจเช็กต้องไม่เกิน 255 ตัวอักษร';
        }

        if (!in_array($itemType, self::ITEM_TYPES, true)) {
            $errors[] = 'รูปแบบการบันทึกผล (Item Type) ไม่ถูกต้อง';
        }

        if ($itemType === 'select' && $optionsText === '') {
            $errors[] = 'กรุณาระบุตัวเลือกอย่างน้อย 1 รายการสำหรับรูปแบบ Select';
        }

        return $errors;
    }

    private function formatOptionsToJson(string $itemType, string $optionsText): string
    {
        if ($itemType !== 'select' || trim($optionsText) === '') {
            return '[]';
        }

        $lines = preg_split('/\r\n|\r|\n/', $optionsText);
        $options = array_values(array_filter(array_map('trim', $lines), fn($v) => $v !== ''));

        return json_encode($options, JSON_UNESCAPED_UNICODE);
    }
}
