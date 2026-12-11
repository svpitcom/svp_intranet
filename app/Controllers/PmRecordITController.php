<?php
class PmRecordITController extends PmITController
{
    public function index(): void
    {
        $this->listPage('records');
    }
    public function export(): void
    {
        $this->exportList('records');
    }
    public function show(int $id): void
    {
        $this->read(fn() => $this->page('record', $this->wf()->record($id)));
    }
    public function submit(int $id): void
    {
        $this->change(fn() => $this->wf()->saveAnswers($id, $_POST, true), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function approve(int $id): void
    {
        $this->change(fn() => $this->wf()->review($id, true), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function reject(int $id): void
    {
        $this->change(fn() => $this->wf()->review($id, false, $this->input('reason', '')), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function exportRecord(int $id): void
    {
        $this->read(function () use ($id) {
            $b = $this->wf()->record($id);
            $ops = $b['operations'];
            foreach ($ops as &$op) $op['pm_it_detail'] = PmOperation::issue($op);
            unset($op);
            $attachments = $b['attachments'];
            foreach ($attachments as &$a) unset($a['file_path']);
            unset($a);
            $this->xlsx('pm-it-record-' . $id, [
                'ผลตรวจ' => PmITReport::sheet([$b['record']]),
                'Checklist' => PmITReport::sheet(PmITReport::answerRows($b['answers'])),
                'งานแก้ไข' => PmITReport::sheet($ops),
                'หลักฐาน' => PmITReport::sheet($attachments)
            ]);
        });
    }
}
