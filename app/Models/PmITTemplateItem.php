<?php
class PmITTemplateItem extends PmITModel
{
    protected string $table = 'pm_it_templates_items';
    protected string $primaryKey = 'pm_it_template_item_id';
    protected array $fields = ['pm_it_template_id', 'sequence_no', 'section_name', 'item_code', 'pm_it_name', 'inspection_method', 'standard', 'item_type', 'options_json', 'is_required', 'is_active'];
    public function hasResults(int $id): bool
    {
        return (bool)$this->query('SELECT pm_record_items_id FROM pm_record_items WHERE pm_it_templates_items_id=? LIMIT 1' . $this->lockSql($this->db->inTransaction()), [$id])->fetchColumn();
    }
    public function delete(int $id, string $pk = ''): bool
    {
        if ($pk !== '' && $pk !== $this->primaryKey) throw new InvalidArgumentException('Invalid PM key');
        if ($this->hasResults($id)) throw new DomainException('หัวข้อนี้มีประวัติผลตรวจแล้ว');
        return $this->query('DELETE FROM pm_it_templates_items WHERE pm_it_template_item_id=?', [$id])->rowCount() > 0;
    }
    public function forTemplate(int $id): array
    {
        return $this->rows('SELECT * FROM pm_it_templates_items WHERE pm_it_template_id=? ORDER BY sequence_no,pm_it_template_item_id' . $this->lockSql($this->db->inTransaction()), [$id]);
    }
    public function sequenceExists(int $template, int $sequence, int $except): bool
    {
        return (bool)$this->query('SELECT 1 FROM pm_it_templates_items WHERE pm_it_template_id=? AND sequence_no=? AND pm_it_template_item_id<>?' . $this->lockSql($this->db->inTransaction()), [$template, $sequence, $except])->fetchColumn();
    }
}
