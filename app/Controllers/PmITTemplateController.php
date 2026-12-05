<?php

class PmITTemplateController extends Controller
{
    private const SORTABLE = [
        'pm_it_template_id',
        'template_code',
        'template_name',
        'revision',
        'frequency_days',
        'effective_date',
        'expiry_date',
        'status',
        'published_at'
    ];

    /**
     * แสดงรายการ PM Templates
     */
    public function index(): void
    {
        $sort = $this->input('sort', 'template_name');

        if (!in_array($sort, self::SORTABLE, true)) {
            $sort = 'template_name';
        }

        $dir = strtolower($this->input('dir', 'asc'));
        $dir = $dir === 'desc' ? 'desc' : 'asc';

        $model = new PmITTemplate();

        $templates = $model->allPmITTemplate($sort, $dir);

        $templates = Search::rows(
            $templates,
            Search::term(),
            [
                'pm_it_template_id',
                'template_code',
                'template_name',
                'revision',
                'change_note',
                'status'
            ]
        );

        $this->view('pm_it_template/index', [
            'pm_it_templates' => $templates
        ]);
    }

    /**
     * แสดงฟอร์มเพิ่ม PM Template
     */
    public function create(): void
    {
        $this->view('pm_it_template/form', [
            'templateGroups' => (new PmITTemplateGroup())->allPmITTPGroup('template_name', 'asc')
        ]);
    }

    /**
     * บันทึก PM Template ใหม่
     */
    public function store(): void
    {
        $errors = $this->validatePmITTemplate();

        if (!empty($errors)) {
            // เปลี่ยนจากส่ง array เป็น string
            Session::flash('errors', implode('<br>', $errors));
            Session::flash('old', json_encode($this->getOldInput()));
            $this->redirect('/pm_it_template/create');
            return;
        }

        $model = new PmITTemplate();
        $groupId = (int) $this->input('pm_it_template_group_id');
        $revision = trim($this->input('revision'));

        // ตรวจสอบว่า Revision ซ้ำใน Template Group เดียวกันหรือไม่
        if ($model->existsRevision($groupId, $revision)) {
            Session::flash('errors', [
                "Revision '{$revision}' มีอยู่ในกลุ่ม Template นี้แล้ว"
            ]);
            Session::flash('old', $this->getOldInput());
            $this->redirect('/pm_it_template/create');
            return;
        }

        $status = $this->input('status') ?: 'draft';
        $effectiveDate = $this->input('effective_date');
        $expiryDate = $this->input('expiry_date');

        $model->insert([
            'pm_it_template_group_id' => $groupId,
            'revision'                => $revision,
            'frequency_days'          => (int) $this->input('frequency_days'),
            'effective_date'          => $effectiveDate !== '' ? $effectiveDate : null,
            'expiry_date'             => $expiryDate !== '' ? $expiryDate : null,
            'change_note'             => trim($this->input('change_note') ?? ''),
            'status'                  => $status,
            'created_by'              => Session::get('user_id') ?? 0, // ปรับตาม Key Session ผู้ใช้งานในระบบของคุณ
            'published_at'            => $status === 'published' ? date('Y-m-d H:i:s') : null
        ]);

        Session::flash('success', 'เพิ่ม PM Template เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template');
    }

    /**
     * แสดงฟอร์มแก้ไข PM Template
     */
    public function edit(int $id): void
    {
        $model = new PmITTemplate();
        $template = $model->find($id);

        if (!$template) {
            Session::flash('errors', 'ไม่พบข้อมูล PM Template');
            $this->redirect('/pm_it_template');
            return;
        }

        $this->view('pm_it_template/form', [
            'pm_it_template' => $template,
            'templateGroups' => (new PmITTemplateGroup())->allPmITTPGroup('template_name', 'asc')
        ]);
    }

    /**
     * อัปเดต PM Template
     */
    public function update(int $id): void
    {
        $model = new PmITTemplate();
        $template = $model->find($id);

        if (!$template) {
            Session::flash('errors', 'ไม่พบข้อมูล PM Template');
            $this->redirect('/pm_it_template');
            return;
        }

        $errors = $this->validatePmITTemplate();

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flash('old', $this->getOldInput());
            $this->redirect("/pm_it_template/{$id}/edit");
            return;
        }

        $groupId = (int) $this->input('pm_it_template_group_id');
        $revision = trim($this->input('revision'));

        // ตรวจสอบ Revision ซ้ำ โดยไม่นับแถวที่กำลังแก้ไข
        if ($model->existsRevision($groupId, $revision, $id)) {
            Session::flash('errors', [
                "Revision '{$revision}' มีอยู่ในกลุ่ม Template นี้แล้ว"
            ]);
            Session::flash('old', $this->getOldInput());
            $this->redirect("/pm_it_template/{$id}/edit");
            return;
        }

        $status = $this->input('status') ?: 'draft';
        $effectiveDate = $this->input('effective_date');
        $expiryDate = $this->input('expiry_date');

        // จัดการเวลา published_at: บันทึกเวลาปัจจุบันถ้าเพิ่งเปลี่ยนเป็น published
        $publishedAt = $template['published_at'];
        if ($status === 'published' && empty($publishedAt)) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $model->update($id, [
            'pm_it_template_group_id' => $groupId,
            'revision'                => $revision,
            'frequency_days'          => (int) $this->input('frequency_days'),
            'effective_date'          => $effectiveDate !== '' ? $effectiveDate : null,
            'expiry_date'             => $expiryDate !== '' ? $expiryDate : null,
            'change_note'             => trim($this->input('change_note') ?? ''),
            'status'                  => $status,
            'published_at'            => $publishedAt
        ]);

        Session::flash('success', 'แก้ไข PM Template เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template');
    }

    /**
     * ลบ PM Template
     */
    public function destroy(int $id): void
    {
        $model = new PmITTemplate();
        $template = $model->find($id);

        if (!$template) {
            Session::flash('errors', 'ไม่พบข้อมูล PM Template');
            $this->redirect('/pm_it_template');
            return;
        }

        // ป้องกันการลบหากมีรายการ Checklist (Items) ผูกอยู่
        if ($model->hasItems($id)) {
            Session::flash(
                'errors',
                'ไม่สามารถลบ PM Template ได้ เนื่องจากมีรายการตรวจเช็ก (Items) อ้างอิงอยู่'
            );
            $this->redirect('/pm_it_template');
            return;
        }

        $model->delete($id);

        Session::flash('success', 'ลบ PM Template เรียบร้อยแล้ว');
        $this->redirect('/pm_it_template');
    }

    /**
     * เก็บค่า Input เดิมสำหรับส่งกลับไปแสดงในฟอร์มเมื่อเกิด Error
     */
    private function getOldInput(): array
    {
        return [
            'pm_it_template_group_id' => $this->input('pm_it_template_group_id'),
            'revision'                => $this->input('revision'),
            'frequency_days'          => $this->input('frequency_days'),
            'effective_date'          => $this->input('effective_date'),
            'expiry_date'             => $this->input('expiry_date'),
            'change_note'             => $this->input('change_note'),
            'status'                  => $this->input('status')
        ];
    }

    /**
     * Validate ข้อมูล PM Template
     */
    private function validatePmITTemplate(): array
    {
        $errors = [];

        $groupId       = $this->input('pm_it_template_group_id');
        $revision      = trim($this->input('revision') ?? '');
        $frequencyDays = $this->input('frequency_days');
        $effectiveDate = trim($this->input('effective_date') ?? '');
        $expiryDate    = trim($this->input('expiry_date') ?? '');
        $changeNote    = trim($this->input('change_note') ?? '');
        $status        = $this->input('status');

        if (!$groupId || !ctype_digit((string) $groupId)) {
            $errors[] = 'กรุณาเลือกกลุ่ม Template (Template Group)';
        }

        if ($revision === '') {
            $errors[] = 'กรุณากรอกเลข Revision (เช่น 1.0, Rev.01)';
        } elseif (mb_strlen($revision) > 50) {
            $errors[] = 'Revision ต้องไม่เกิน 50 ตัวอักษร';
        }

        if ($frequencyDays === null || $frequencyDays === '' || !ctype_digit((string) $frequencyDays) || (int) $frequencyDays <= 0) {
            $errors[] = 'กรุณากรอกรอบระยะเวลา (วัน) เป็นตัวเลขที่มากกว่า 0';
        }

        // หมายเหตุ: ในตารางจริงของคุณ คอลัมน์ effective_date, expiry_date, change_note, published_at ตั้งค่า Null เป็น No
        // หากในฐานข้อมูลยังไม่ได้แก้ให้ Allow Null ให้บังคับกรอกวันที่ทั้งสองช่องนี้
        if ($effectiveDate === '') {
            $errors[] = 'กรุณาระบุวันที่มีผลบังคับใช้ (Effective Date)';
        } elseif (!$this->isValidDate($effectiveDate)) {
            $errors[] = 'รูปแบบวันที่มีผลบังคับใช้ไม่ถูกต้อง';
        }

        if ($expiryDate === '') {
            $errors[] = 'กรุณาระบุวันที่หมดอายุ (Expiry Date)';
        } elseif (!$this->isValidDate($expiryDate)) {
            $errors[] = 'รูปแบบวันที่หมดอายุไม่ถูกต้อง';
        }

        if ($effectiveDate !== '' && $expiryDate !== '' && $this->isValidDate($effectiveDate) && $this->isValidDate($expiryDate)) {
            if ($expiryDate < $effectiveDate) {
                $errors[] = 'วันที่หมดอายุต้องมากกว่าหรือเท่ากับวันที่มีผลบังคับใช้';
            }
        }

        if (mb_strlen($changeNote) > 65535) {
            $errors[] = 'หมายเหตุการแก้ไขมีความยาวเกินกำหนด';
        }

        if (!in_array($status, ['draft', 'published', 'retired'], true)) {
            $errors[] = 'สถานะไม่ถูกต้อง';
        }

        return $errors;
    }

    /**
     * ตรวจสอบรูปแบบวันที่ YYYY-MM-DD
     */
    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
