<?php
class PmScheduleBatchController extends PmITController
{
    public function index(): void
    {
        $this->listPage('batches');
    }
    public function export(): void
    {
        $this->exportList('batches');
    }
    public function create(): void
    {
        $this->read(fn() => $this->page('batch_form'));
    }
    public function store(): void
    {
        $this->change(fn() => $this->wf()->createBatch($_POST), '/pm-it/batches/create', fn($id) => '/pm-it/schedules?batch_id=' . $id);
    }
    public function cancel(int $id): void
    {
        $this->change(fn() => $this->wf()->cancelBatch($id), '/pm-it/batches', '/pm-it/batches');
    }
}
