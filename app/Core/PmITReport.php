<?php
final class PmITReport
{
    public const SECTIONS = [
        'groups' => ['กลุ่มแบบฟอร์ม', 'pm_it_template_group_id', ['template_code' => 'รหัสกลุ่ม', 'template_name' => 'ชื่อกลุ่ม', 'svp_device_type_name' => 'Device Type', 'status' => 'สถานะ']],
        'templates' => ['Template / Revision', 'pm_it_template_id', ['template_code' => 'รหัสกลุ่ม', 'revision' => 'Revision', 'frequency_days' => 'ความถี่ (วัน)', 'effective_date' => 'เริ่มใช้', 'expiry_date' => 'หมดอายุ', 'status' => 'สถานะ']],
        'batches' => ['สร้างแผน PM', 'pm_schedule_batch_id', ['batch_no' => 'เลขที่แผน', 'target_scope' => 'เป้าหมาย', 'revision' => 'Revision ตามแผน', 'scheduled_date' => 'วันนัดตรวจ', 'due_date' => 'ครบกำหนด', 'progress' => 'ปิดงาน / ทั้งหมด', 'status' => 'สถานะ']],
        'schedules' => ['งานตรวจ PM', 'pm_schedule_it_id', ['batch_no' => 'เลขที่แผน', 'svp_device_name' => 'อุปกรณ์', 'assigned_to' => 'ผู้ตรวจ (ID)', 'scheduled_date' => 'วันนัดตรวจ', 'due_date' => 'ครบกำหนด', 'status' => 'สถานะ']],
        'records' => ['ประวัติผลตรวจ', 'pm_record_it_id', ['record_no' => 'เลขที่ผลตรวจ', 'device_name_snapshot' => 'อุปกรณ์', 'template_revision_snapshot' => 'Revision ที่ตรวจ', 'inspection_date' => 'วันที่ตรวจ', 'inspector_id' => 'ผู้ตรวจ (ID)', 'status' => 'สถานะ']],
        'operations' => ['งานแก้ไข', 'pm_operations_id', ['record_no' => 'เลขที่ผลตรวจ', 'pm_it_name' => 'หัวข้อ', 'status' => 'สถานะ', 'result' => 'ผลแก้ไข', 'performed_at' => 'ดำเนินการเมื่อ']],
        'audit' => ['Audit Log', 'pm_audit_log_id', ['entity_type' => 'ประเภทข้อมูล', 'entity_id' => 'รหัสข้อมูล', 'action' => 'การกระทำ', 'performed_by' => 'ผู้ดำเนินการ (ID)', 'created_at' => 'วันเวลา']]
    ];
    public static function validateFilter(array $filter): void
    {
        foreach (['q','status','from','to'] as $key) {
            if (isset($filter[$key]) && !is_string($filter[$key])) throw new DomainException('ตัวกรองไม่ถูกต้อง');
        }
        if (isset($filter['batch_id']) && $filter['batch_id'] !== '' && filter_var($filter['batch_id'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) {
            throw new DomainException('รหัสชุดแผนไม่ถูกต้อง');
        }
        foreach (['from','to'] as $key) {
            if (isset($filter[$key]) && $filter[$key] !== '' && !Validation::date($filter[$key])) throw new DomainException('วันที่ตัวกรองไม่ถูกต้อง');
        }
        if (!empty($filter['from']) && !empty($filter['to']) && $filter['from'] > $filter['to']) throw new DomainException('ช่วงวันที่ตัวกรองไม่ถูกต้อง');
    }

    public static function filter(array $rows, array $filter): array
    {
        self::validateFilter($filter);
        $q = trim($filter['q'] ?? '');
        return array_values(array_filter($rows, static function ($r) use ($q, $filter) {
            if ($q !== '' && mb_stripos(implode(' ', array_map(static fn($v) => is_scalar($v) ? (string)$v : '', $r)), $q) === false) return false;
            if (!empty($filter['status']) && ($r['status'] ?? '') !== $filter['status']) return false;
            if (!empty($filter['batch_id']) && (int)($r['pm_schedule_batch_id'] ?? 0) !== (int)$filter['batch_id']) return false;
            $date = substr($r['scheduled_date'] ?? $r['inspection_date'] ?? $r['effective_date'] ?? $r['created_at'] ?? '', 0, 10);
            return (empty($filter['from']) || $date >= $filter['from']) && (empty($filter['to']) || $date <= $filter['to']);
        }));
    }
    public static function sheet(array $rows): array
    {
        if (!$rows) return [['ไม่มีข้อมูล']];
        $keys = array_keys($rows[0]);
        $out = [$keys];
        foreach ($rows as $r) $out[] = array_map(static fn($k) => $r[$k] ?? '', $keys);
        return $out;
    }
    public static function answerRows(array $rows): array
    {
        foreach ($rows as &$r) {
            $p = PmRecordItem::payload($r);
            unset($r['detail']);
            $r += [
                'item_type' => $p['type'],
                'options' => $p['options'],
                'is_required' => $p['required'] ? '1' : '0',
                'answered' => $p['answered'] ? '1' : '0',
                'measured_value' => $p['value']
            ];
            if (!$p['answered']) $r['result'] = '';
        }
        unset($r);
        return $rows;
    }
}
