<?php
class PmScheduleBatch extends PmITModel
{
    protected string $table = 'pm_schedule_batches';
    protected string $primaryKey = 'pm_schedule_batch_id';
    protected array $fields = ['batch_no', 'target_scope', 'eq_device_type_id', 'eq_device_id', 'pm_it_template_id', 'scheduled_date', 'due_date', 'created_by', 'status'];
    public function listing(): array
    {
        $rows = $this->rows("SELECT b.*,t.revision,COALESCE(s.total,0) AS schedule_total,
            COALESCE(s.completed,0) AS schedule_completed,COALESCE(s.open_count,0) AS open_count
            FROM pm_schedule_batches b JOIN pm_it_templates t ON t.pm_it_template_id=b.pm_it_template_id
            LEFT JOIN (SELECT pm_schedule_batch_id,COUNT(*) AS total,
                SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status IN ('pending','in_progress') THEN 1 ELSE 0 END) AS open_count
                FROM pm_schedule_it GROUP BY pm_schedule_batch_id) s ON s.pm_schedule_batch_id=b.pm_schedule_batch_id
            ORDER BY b.pm_schedule_batch_id DESC");
        foreach ($rows as &$row) $row['progress'] = $row['schedule_completed'] . ' / ' . $row['schedule_total'];
        unset($row);
        return $rows;
    }
}
