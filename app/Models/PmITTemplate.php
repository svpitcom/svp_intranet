<?php
class PmITTemplate extends PmITModel
{
    protected string $table = 'pm_it_templates';
    protected string $primaryKey = 'pm_it_template_id';
    protected array $fields = ['pm_it_template_group_id', 'revision', 'frequency_days', 'effective_date', 'expiry_date', 'change_note', 'status', 'created_by', 'published_at'];
    public function listing(): array
    {
        return $this->rows('SELECT t.*,g.template_code,g.template_name FROM pm_it_templates t JOIN pm_it_template_groups g ON g.pm_it_template_group_id=t.pm_it_template_group_id ORDER BY t.pm_it_template_id DESC');
    }
    // The supplied database enforces a globally unique revision.
    public function revisionExists(string $revision, int $except): bool
    {
        return (bool)$this->query('SELECT 1 FROM pm_it_templates WHERE revision=? AND pm_it_template_id<>?', [$revision, $except])->fetchColumn();
    }
    public function overlap(int $group, string $start, string $end): bool
    {
        return (bool)$this->query("SELECT 1 FROM pm_it_templates WHERE pm_it_template_group_id=? AND status='published' AND effective_date<=? AND expiry_date>=?" . $this->lockSql($this->db->inTransaction()), [$group, $end, $start])->fetchColumn();
    }
    public function effective(int $type, string $date): array
    {
        return $this->rows("SELECT t.* FROM pm_it_templates t JOIN pm_it_template_groups g ON g.pm_it_template_group_id=t.pm_it_template_group_id WHERE g.svp_device_type_id=? AND g.status='active' AND t.status='published' AND t.effective_date<=? AND t.expiry_date>=?" . $this->lockSql($this->db->inTransaction()), [$type, $date, $date]);
    }
}
