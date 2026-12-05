<?php

class PmITTemplate extends Model
{
    protected string $table = 'pm_it_templates';

    private const FROM_JOINS = "
        FROM pm_it_templates pmitt
        LEFT JOIN pm_it_template_groups pmittg
            ON pmittg.pm_it_template_group_id = pmitt.pm_it_template_group_id
    ";

    private const SELECT_COLUMNS = "
        pmitt.pm_it_template_id,
        pmitt.pm_it_template_group_id,
        pmitt.revision,
        pmitt.frequency_days,
        pmitt.effective_date,
        pmitt.expiry_date,
        pmitt.change_note,
        pmitt.status,
        pmitt.created_by,
        pmitt.published_at,
        pmitt.created_at,
        pmitt.updated_at,
        pmittg.template_code AS template_code,
        pmittg.template_name AS template_name
    ";

    private const SORTABLE_COLUMNS = [
        'pm_it_template_id' => 'pmitt.pm_it_template_id',
        'template_code'     => 'pmittg.template_code',
        'template_name'     => 'pmittg.template_name',
        'revision'          => 'pmitt.revision',
        'frequency_days'    => 'pmitt.frequency_days',
        'effective_date'    => 'pmitt.effective_date',
        'expiry_date'       => 'pmitt.expiry_date',
        'change_note'       => 'pmitt.change_note',
        'status'            => 'pmitt.status',
        'created_by'        => 'pmitt.created_by',
        'published_at'      => 'pmitt.published_at',
        'created_at'        => 'pmitt.created_at',
        'updated_at'        => 'pmitt.updated_at',
    ];

    public function find(
        int $id,
        string $pk = 'pm_it_template_id'
    ): ?array {
        return parent::find($id, $pk);
    }

    public function findWithGroup(int $id): ?array
    {
        $sql = "
            SELECT " . self::SELECT_COLUMNS . "
            " . self::FROM_JOINS . "
            WHERE pmitt.pm_it_template_id = ?
            LIMIT 1
        ";

        $result = $this->query($sql, [$id])->fetch();
        return $result ?: null;
    }

    public function allPmITTemplate(
        string $sort = 'template_name',
        string $dir = 'asc'
    ): array {
        $sortColumn = self::SORTABLE_COLUMNS[$sort] ?? 'pmittg.template_name';
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $sql = "
            SELECT " . self::SELECT_COLUMNS . "
            " . self::FROM_JOINS . "
            ORDER BY {$sortColumn} {$direction}, pmitt.revision DESC
        ";

        return $this->query($sql)->fetchAll();
    }

    /**
     * ตรวจสอบว่า Revision ซ้ำใน Template Group เดียวกันหรือไม่
     */
    public function existsRevision(
        int $groupId,
        string $revision,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM pm_it_templates
            WHERE pm_it_template_group_id = ?
              AND revision = ?
        ";

        $params = [$groupId, $revision];

        if ($excludeId !== null) {
            $sql .= " AND pm_it_template_id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->query($sql, $params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * ตรวจสอบว่า Template นี้มีรายการ Checklist (Items) ผูกอยู่หรือไม่ (ใช้เช็กก่อนลบ)
     * หมายเหตุ: หากตารางลูกใช้ชื่อคอลัมน์ pm_it_template_id (ไม่มี s) ให้ปรับชื่อคอลัมน์ใน WHERE ตามตารางจริง
     */
    public function hasItems(int $id): bool
    {
        $sql = "
            SELECT COUNT(*)
            FROM pm_it_templates_items
            WHERE pm_it_templates_id = ?
        ";

        $stmt = $this->query($sql, [$id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function update(
        int $id,
        array $data,
        string $pk = 'pm_it_template_id'
    ): bool {
        return parent::update($id, $data, $pk);
    }

    public function delete(
        int $id,
        string $pk = 'pm_it_template_id'
    ): bool {
        return parent::delete($id, $pk);
    }
}
