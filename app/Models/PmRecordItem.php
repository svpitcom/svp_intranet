<?php
class PmRecordItem extends PmITModel
{
    protected string $table = 'pm_record_items';
    protected string $primaryKey = 'pm_record_items_id';
    protected array $fields = ['pm_record_it_id', 'pm_it_templates_items_id', 'topic_snapshot', 'section_snapshot', 'method_snapshot', 'standard_snapshot', 'presence_status', 'result', 'detail', 'remark'];
    public function forRecord(int $id): array
    {
        return $this->rows('SELECT * FROM pm_record_items WHERE pm_record_it_id=? ORDER BY pm_record_items_id', [$id]);
    }
    public static function payload(array $row): array
    {
        $d = json_decode($row['detail'] ?? '', true);
        if (is_array($d) && ($d['pm_snapshot_version'] ?? null) === 1) return $d;
        return ['pm_snapshot_version' => 1, 'type' => 'pass_fail', 'required' => true, 'options' => [], 'answered' => true, 'value' => $row['detail'] ?? ''];
    }
}
