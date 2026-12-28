<?php
class PmScheduleITController extends PmITController
{
    public function index(): void
    {
        $this->listPage('schedules');
    }
    public function export(): void
    {
        $this->exportList('schedules');
    }
    public function start(int $id): void
    {
        $this->change(fn() => $this->wf()->start($id, $this->input('confirmed_date', ''), $this->input('historical_date', '')), '/pm-it/schedules', fn($record) => '/pm-it/records/' . $record);
    }
    public function assign(int $id): void
    {
        $this->change(fn() => $this->wf()->assignSchedule($id, $this->input('assigned_to')), '/pm-it/schedules', '/pm-it/schedules');
    }
}
