<?php
class PmAuditLogController extends PmITController
{
    private function guard(): void
    {
        if (!$this->wf()->canManage()) throw new DomainException('เฉพาะผู้ดูแลระบบหรือผู้จัดการ IT', 403);
    }
    public function index(): void
    {
        $this->read(function () {
            $this->guard();
            $this->listPage('audit');
        });
    }
    public function export(): void
    {
        $this->exportList('audit');
    }
    public function exportAll(): void
    {
        $this->read(function () {
            $this->guard();
            $sheets = [];
            foreach (PmITReport::SECTIONS as $section => $definition) {
                $rows = $this->wf()->$section->listing();
                foreach ($rows as &$r) {
                    if (isset($r['pm_it_detail'])) $r['pm_it_detail'] = PmOperation::issue($r);
                    if (($r['status'] ?? '') === 'draft' && isset($r['published_at'])) $r['published_at'] = '';
                }
                unset($r);
                $sheets[$definition[0]] = PmITReport::sheet($rows);
            }
            $sheets['หัวข้อ Template'] = PmITReport::sheet($this->wf()->items->all());
            $sheets['Checklist Snapshot'] = PmITReport::sheet(PmITReport::answerRows($this->wf()->answers->all()));
            $a = $this->wf()->attachments->all();
            foreach ($a as &$r) unset($r['file_path']);
            unset($r);
            $sheets['หลักฐาน'] = PmITReport::sheet($a);
            $this->xlsx('pm-it-full', $sheets);
        });
    }
}
