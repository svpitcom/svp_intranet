<?php
class PmScheduleIT extends PmITModel
{
    protected string $table = 'pm_schedule_it';
    protected string $primaryKey = 'pm_schedule_it_id';
    protected array $fields = ['pm_schedule_batch_id', 'eq_device_id', 'assigned_to', 'scheduled_date', 'due_date', 'status', 'started_at', 'completed_at'];
    public function listing(): array
    {
        return $this->rows('SELECT s.*,d.svp_device_name,d.svp_device_type_id,b.batch_no,(SELECT MIN(r.pm_record_it_id) FROM pm_record_it r WHERE r.pm_schedule_it_id=s.pm_schedule_it_id) AS record_id FROM pm_schedule_it s JOIN device d ON d.svp_device_id=s.eq_device_id JOIN pm_schedule_batches b ON b.pm_schedule_batch_id=s.pm_schedule_batch_id ORDER BY s.due_date,s.pm_schedule_it_id');
    }
    public function forBatch(int $id, bool $lock = false): array
    {
        return $this->rows('SELECT * FROM pm_schedule_it WHERE pm_schedule_batch_id=? ORDER BY pm_schedule_it_id' . $this->lockSql($lock), [$id]);
    }
    public function duplicate(int $device, string $date, int $except = 0): bool
    {
        return (bool)$this->query("SELECT 1 FROM pm_schedule_it WHERE eq_device_id=? AND scheduled_date=? AND status<>'cancelled' AND pm_schedule_it_id<>?" . $this->lockSql($this->db->inTransaction()), [$device, $date, $except])->fetchColumn();
    }
    public function hasOpenTemplate(int $template): bool
    {
        return (bool)$this->query("SELECT s.pm_schedule_it_id FROM pm_schedule_it s JOIN pm_schedule_batches b ON b.pm_schedule_batch_id=s.pm_schedule_batch_id WHERE b.pm_it_template_id=? AND s.status IN ('pending','in_progress')" . $this->lockSql($this->db->inTransaction()), [$template])->fetchColumn();
    }
}
