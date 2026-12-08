<?php
class PmITTemplateItem extends PmITModel
{
    protected string $table='pm_it_templates_items';
    protected string $primaryKey='pm_it_template_item_id';
    protected array $fields=['pm_it_template_id','sequence_no','section_name','item_code','pm_it_name','inspection_method','standard','item_type','options_json','is_required','is_active'];
    public function forTemplate(int $id): array { return $this->rows('SELECT * FROM pm_it_templates_items WHERE pm_it_template_id=? ORDER BY sequence_no,pm_it_template_item_id'.$this->lockSql($this->db->inTransaction()),[$id]); }
    public function sequenceExists(int $template,int $sequence,int $except): bool { return (bool)$this->query('SELECT 1 FROM pm_it_templates_items WHERE pm_it_template_id=? AND sequence_no=? AND pm_it_template_item_id<>?'.$this->lockSql($this->db->inTransaction()),[$template,$sequence,$except])->fetchColumn(); }
}
