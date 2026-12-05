<?php

class PmITTemplateItem extends Model
{
    protected string $table = 'pm_it_templates_items';

    private const FROM_JOINS = "
        FROM pm_it_templates_items item
        LEFT JOIN pm_it_templates tpl
            ON tpl.pm_it_template_id = item.pm_it_template_id
        LEFT JOIN pm_it_template_groups grp
            ON grp.pm_it_template_group_id = tpl.pm_it_template_group_id
    ";

    private const SELECT_COLUMNS = "
        item.pm_it_template_item_id,
        item.pm_it_template_id,
        item.sequence_no,
        item.section_name,
        item.item_code,
        item.pm_it_name,
        item.inspection_method,
        item.standard,
        item.item_type,
        item.options_json,
        item.is_required,
        item.is_active,
        item.created_at,
        item.updated_at,
        tpl.revision AS template_revision,
        grp.template_code AS template_code,
        grp.template_name AS template_name
    ";

    private const SORTABLE_COLUMNS = [
        'pm_it_template_item_id' => 'item.pm_it_template_item_id',
        'template_name'          => 'grp.template_name',
        'sequence_no'            => 'item.sequence_no',
        'section_name'           => 'item.section_name',
        'item_code'              => 'item.item_code',
        'pm_it_name'             => 'item.pm_it_name',
        'item_type'              => 'item.item_type',
        'is_required'            => 'item.is_required',
        'is_active'              => 'item.is_active',
    ];

    public function find(
        int $id,
        string $pk = 'pm_it_template_item_id'
    ): ?array {
        return parent::find($id, $pk);
    }

    public function allPmITTemplateItems(
        string $sort = 'sequence_no',
        string $dir = 'asc',
        ?int $templateId = null
    ): array {
        $sortColumn = self::SORTABLE_COLUMNS[$sort] ?? 'item.sequence_no';
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $sql = "
            SELECT " . self::SELECT_COLUMNS . "
            " . self::FROM_JOINS . "
        ";

        $params = [];
        if ($templateId !== null) {
            $sql .= " WHERE item.pm_it_template_id = ? ";
            $params[] = $templateId;
        }

        $sql .= " ORDER BY grp.template_name ASC, tpl.revision DESC, {$sortColumn} {$direction} ";

        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * ตรวจสอบลำดับข้อ (sequence_no) ซ้ำภายใน Template เดียวกัน
     */
    public function existsSequence(
        int $templateId,
        int $sequenceNo,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM pm_it_templates_items
            WHERE pm_it_template_id = ?
              AND sequence_no = ?
        ";

        $params = [$templateId, $sequenceNo];

        if ($excludeId !== null) {
            $sql .= " AND pm_it_template_item_id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->query($sql, $params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * หาเลขลำดับถัดไปอัตโนมัติสำหรับ Template ที่เลือก
     */
    public function nextSequenceNo(int $templateId): int
    {
        $sql = "
            SELECT COALESCE(MAX(sequence_no), 0) + 1
            FROM pm_it_templates_items
            WHERE pm_it_template_id = ?
        ";

        return (int) $this->query($sql, [$templateId])->fetchColumn();
    }

    /**
     * ตรวจสอบว่า Item นี้ถูกนำไปใช้ในบันทึกการตรวจ (pm_record_items) แล้วหรือไม่
     */
    public function isInUse(int $id): bool
    {
        $sql = "
            SELECT COUNT(*)
            FROM pm_record_items
            WHERE pm_it_templates_items_id = ?
        ";

        return (int) $this->query($sql, [$id])->fetchColumn() > 0;
    }

    public function update(
        int $id,
        array $data,
        string $pk = 'pm_it_template_item_id'
    ): bool {
        return parent::update($id, $data, $pk);
    }

    public function delete(
        int $id,
        string $pk = 'pm_it_template_item_id'
    ): bool {
        return parent::delete($id, $pk);
    }
}
