<?php
class PmITTemplateGroup extends Model
{
    protected string $table = 'pm_it_template_groups';

    // whitelist คอลัมน์ที่ยอมให้ sort ได้เท่านั้น (กัน SQL Injection)
    private const SORTABLE_COLUMNS = ['pm_it_template_group_id', 'template_name'];

    public function find(int $id, string $pk = 'pm_it_template_group_id'): ?array
    {
        return parent::find($id, $pk);
    }

    public function allSorted(string $sort = 'pm_it_template_group_id', string $dir = 'asc'): array
    {
        if (!in_array($sort, self::SORTABLE_COLUMNS, true)) {
            $sort = 'pm_it_template_group_id';
        }
        $dir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        return $this->query("SELECT * FROM {$this->table} ORDER BY {$sort} {$dir}")->fetchAll();
    }

    public function update(int $id, array $data, string $pk = 'pm_it_template_group_id'): bool
    {
        return parent::update($id, $data, $pk);
    }

    public function delete(int $id, string $pk = 'pm_it_template_group_id'): bool
    {
        return parent::delete($id, $pk);
    }
}
