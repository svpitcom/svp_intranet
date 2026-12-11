<?php
class PmRecordIT extends PmITModel
{
    protected string $table = 'pm_record_it';
    protected string $primaryKey = 'pm_record_it_id';
    protected array $fields = ['record_no', 'pm_schedule_it_id', 'eq_device_id', 'pm_it_templates_id', 'device_code_snapshot', 'device_name_snapshot', 'device_type_snapshot', 'department_snapshot', 'template_revision_snapshot', 'inspector_id', 'inspection_date', 'start_time', 'end_time', 'total_minutes', 'manager_id', 'user_acknowledged_by', 'status', 'approved_by', 'approved_at'];
    public function listing(): array
    {
        return $this->rows('SELECT * FROM pm_record_it ORDER BY inspection_date DESC,pm_record_it_id DESC');
    }
    public function forSchedule(int $id): ?array
    {
        return $this->query('SELECT * FROM pm_record_it WHERE pm_schedule_it_id=? ORDER BY pm_record_it_id LIMIT 1', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function afterDate(int $template, string $date): bool
    {
        return (bool)$this->query('SELECT 1 FROM pm_record_it WHERE pm_it_templates_id=? AND inspection_date>?' . $this->lockSql($this->db->inTransaction()), [$template, $date])->fetchColumn();
    }
}
