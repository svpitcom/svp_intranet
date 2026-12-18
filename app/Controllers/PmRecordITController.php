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
        $this->read(fn() => $this->page('record', $this->report($id)));
    }
    private function report(int $id): array
    {
        $bundle = $this->wf()->record($id);
        $record = $bundle['record'];
        $lookup = $this->wf()->devices;
        $name = static function ($id) use ($lookup) {
            if (!$id) return '';
            try {
                $u = $lookup->user((int)$id);
                return trim($u['first_name'].' '.$u['last_name']);
            } catch (DomainException $e) {
                return 'ID '.$id;
            }
        };
        $snapshot = $this->wf()->audit->reportSnapshot($id);
        $fallback = [];
        if (!isset($snapshot['serial'])) {
            $fallback[] = 'Serial';
            try {
                $device = $lookup->device((int)$record['eq_device_id']);
                $snapshot['serial'] = trim((string)($device['serial_number'] ?? '')) ?: '—';
            } catch (DomainException $e) {
                $snapshot['serial'] = '—';
            }
        }
        if (!isset($snapshot['inspector'])) $fallback[] = 'ชื่อผู้ตรวจ';
        if ($record['approved_by'] && !isset($snapshot['manager'])) $fallback[] = 'ชื่อผู้อนุมัติ';
        $bundle['source_note'] = $fallback ? 'เอกสารเดิมอ้างอิงทะเบียนปัจจุบันสำหรับ '.implode(' และ ', $fallback) : '';
        $bundle['serial'] = $snapshot['serial'];
        $bundle['inspector'] = $snapshot['inspector'] ?? $name($record['inspector_id']);
        $bundle['replies'] = (new PmUserReply())->history($id);
        $bundle['manager'] = $snapshot['manager'] ?? $name($record['approved_by']);
        return $bundle;
    }
    public function submit(int $id): void
    {
        $this->change(fn() => $this->wf()->saveAnswers($id, $_POST, true), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function approve(int $id): void
    {
        $this->change(fn() => $this->wf()->review($id, true, $this->submissionId()), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function reject(int $id): void
    {
        $this->change(fn() => $this->wf()->review($id, false, $this->submissionId(), $this->input('reason', '')), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    private function submissionId(): int
    {
        return (int)filter_var($_POST['submission_id'] ?? null, FILTER_VALIDATE_INT);
    }
    public function exportRecord(int $id): void
    {
        $this->read(function () use ($id) {
            $this->downloadWorkbook('IT-F-005-PM-'.$id, PmITFormExport::build($this->report($id)));
        });
    }
}
