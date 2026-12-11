<?php
class PmITTemplateGroup extends PmITModel
{
    protected string $table = 'pm_it_template_groups';
    protected string $primaryKey = 'pm_it_template_group_id';
    protected array $fields = ['svp_device_type_id', 'template_code', 'template_name', 'description', 'status'];
    public function listing(): array
    {
        return $this->rows('SELECT g.*,d.svp_device_type_name FROM pm_it_template_groups g JOIN device_type d ON d.svp_device_type_id=g.svp_device_type_id ORDER BY template_code');
    }
    public function conflict(int $type, string $code, int $except): bool
    {
        return (bool)$this->query('SELECT 1 FROM pm_it_template_groups WHERE (svp_device_type_id=? OR template_code=?) AND pm_it_template_group_id<>?', [$type, $code, $except])->fetchColumn();
    }
    public function forType(int $type, bool $lock = false): ?array
    {
        return $this->query('SELECT * FROM pm_it_template_groups WHERE svp_device_type_id=?' . $this->lockSql($lock), [$type])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
