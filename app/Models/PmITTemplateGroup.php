<?php
class PmITTemplateGroup extends Model
{
    protected string $table = 'pm_it_template_groups';

    private const FROM_JOINS = "FROM pm_it_template_groups pmittg
        LEFT JOIN device_type dt ON dt.svp_device_type_id = pmittg.svp_device_type_id";

    private const SELECT_COLUMNS = "pmittg.pm_it_template_group_id, pmittg.template_code, pmittg.template_name, pmittg.status,
        dt.svp_device_type_name AS device_type_name";

    // whitelist คอลัมน์ที่ยอมให้ sort ได้เท่านั้น (กัน SQL Injection)
    private const SORTABLE_COLUMNS = ['pm_it_template_group_id', 'template_code', 'template_name', 'status', 'device_type_name'];

    public function find(int $id, string $pk = 'pm_it_template_group_id'): ?array
    {
        return parent::find($id, $pk);
    }

    public function allPmITTPGroup(): array
    {
        $sql = "SELECT " . self::SELECT_COLUMNS . "
                " . self::FROM_JOINS . "
                ORDER BY pmittg.template_name";
        return $this->query($sql)->fetchAll();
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
