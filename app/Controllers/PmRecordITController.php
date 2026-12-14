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
        $device = $lookup->device((int)$record['eq_device_id']);
        $bundle['serial'] = trim($device['serial_number'] ?? '') ?: $record['device_code_snapshot'];
        $bundle['inspector'] = $name($record['inspector_id']);
        $bundle['replies'] = (new PmUserReply())->history($id);
        $bundle['manager'] = $name($record['approved_by']);
        return $bundle;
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
            $this->downloadWorkbook('IT-F-005-PM-'.$id, PmITFormExport::build($this->report($id)));
        });
    }
}
