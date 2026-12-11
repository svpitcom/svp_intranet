<?php
class PmOperation extends PmITModel
{
    protected string $table = 'pm_operations';
    protected string $primaryKey = 'pm_operations_id';
    protected array $fields = ['pm_record_it_id', 'pm_it_name', 'pm_it_detail', 'status', 'result', 'detail', 'performed_by', 'performed_at'];
    public function listing(): array
    {
        return $this->rows('SELECT o.*,r.record_no FROM pm_operations o JOIN pm_record_it r ON r.pm_record_it_id=o.pm_record_it_id ORDER BY pm_operations_id DESC');
    }
    public function forRecord(int $id): array
    {
        return $this->rows('SELECT * FROM pm_operations WHERE pm_record_it_id=? ORDER BY pm_operations_id', [$id]);
    }
    public static function sourceItem(array $op): ?int
    {
        $d = json_decode($op['pm_it_detail'] ?? '', true);
        return is_array($d) && ($d['pm_operation_version'] ?? null) === 1 ? (int)$d['source_item'] : null;
    }
    public static function issue(array $op): string
    {
        $d = json_decode($op['pm_it_detail'] ?? '', true);
        return is_array($d) && ($d['pm_operation_version'] ?? null) === 1 ? (string)$d['issue'] : (string)($op['pm_it_detail'] ?? '');
    }
}
