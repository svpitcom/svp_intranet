<?php
class PmOperationController extends PmITController
{
    public function index(): void
    {
        $this->listPage('operations');
    }
    public function export(): void
    {
        $this->exportList('operations');
    }
    public function store(int $id): void
    {
        $this->change(fn() => $this->wf()->saveOperation($id, $_POST), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function update(int $id): void
    {
        $this->read(function () use ($id) {
            $record = (int)$this->wf()->operations->requireRow($id)['pm_record_it_id'];
            $this->change(fn() => $this->wf()->saveOperation($record, $_POST, $id), '/pm-it/records/' . $record, '/pm-it/records/' . $record);
        });
    }
}
