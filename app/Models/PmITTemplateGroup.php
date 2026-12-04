<?php
class PmITTemplateGroup extends Model
{
    protected string $table = 'pm_it_template_groups';

    private const FROM_JOINS = "
        FROM pm_it_template_groups pmittg
        LEFT JOIN device_type dt
            ON dt.svp_device_type_id = pmittg.svp_device_type_id
    ";

    private const SELECT_COLUMNS = "
        pmittg.pm_it_template_group_id,
        pmittg.svp_device_type_id,
        pmittg.template_code,
        pmittg.template_name,
        pmittg.description,
        pmittg.status,
        dt.svp_device_type_name AS device_type_name
    ";

    private const SORTABLE_COLUMNS = [
        'pm_it_template_group_id' => 'pmittg.pm_it_template_group_id',
        'template_code'          => 'pmittg.template_code',
        'template_name'          => 'pmittg.template_name',
        'status'                 => 'pmittg.status',
        'device_type_name'       => 'dt.svp_device_type_name'
    ];

    public function find(
        int $id,
        string $pk = 'pm_it_template_group_id'
    ): ?array {
        return parent::find($id, $pk);
    }

    public function allPmITTPGroup(
        string $sort = 'template_name',
        string $dir = 'asc'
    ): array {
        $sortColumn = self::SORTABLE_COLUMNS[$sort] ?? 'pmittg.template_name';
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $sql = "
            SELECT " . self::SELECT_COLUMNS . "
            " . self::FROM_JOINS . "
            ORDER BY {$sortColumn} {$direction}
        ";

        return $this->query($sql)->fetchAll();
    }

    public function existsDeviceType(
        int $deviceTypeId,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM pm_it_template_groups
            WHERE svp_device_type_id = ?
        ";

        $params = [$deviceTypeId];

        if ($excludeId !== null) {
            $sql .= " AND pm_it_template_group_id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->query($sql, $params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function hasTemplates(int $id): bool
    {
        $sql = "
            SELECT COUNT(*)
            FROM pm_it_templates
            WHERE pm_it_template_group_id = ?
        ";

        $stmt = $this->query($sql, [$id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function update(
        int $id,
        array $data,
        string $pk = 'pm_it_template_group_id'
    ): bool {
        return parent::update($id, $data, $pk);
    }

    public function delete(
        int $id,
        string $pk = 'pm_it_template_group_id'
    ): bool {
        return parent::delete($id, $pk);
    }
}
