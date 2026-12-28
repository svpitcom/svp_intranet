<?php

/**
 * Coordinates the ten PM IT models against the supplied schema.
 * Every multi-table mutation, including audit entries, is atomic.
 */
final class PmITWorkflow
{
    public PmITTemplateGroup $groups;
    public PmITTemplate $templates;
    public PmITTemplateItem $items;
    public PmScheduleBatch $batches;
    public PmScheduleIT $schedules;
    public PmRecordIT $records;
    public PmRecordItem $answers;
    public PmOperation $operations;
    public PmAttachment $attachments;
    public PmAuditLog $audit;
    public PmITDeviceLookup $devices;
    private int $actor;

    public function __construct(private PDO $db, private array $user)
    {
        if (!ItDeviceAccess::allows($user)) throw new DomainException('เฉพาะผู้ดูแลระบบและแผนก IT', 403);
        $this->actor = (int)$user['svp_user_id'];
        foreach (
            [
                'groups' => 'PmITTemplateGroup',
                'templates' => 'PmITTemplate',
                'items' => 'PmITTemplateItem',
                'batches' => 'PmScheduleBatch',
                'schedules' => 'PmScheduleIT',
                'records' => 'PmRecordIT',
                'answers' => 'PmRecordItem',
                'operations' => 'PmOperation',
                'attachments' => 'PmAttachment',
                'audit' => 'PmAuditLog'
            ] as $key => $class
        ) {
            $this->$key = new $class($db);
        }
        $this->devices = new PmITDeviceLookup($db);
    }

    public function canManage(): bool
    {
        return in_array($this->user['user_role'] ?? '', ['admin', 'manager'], true);
    }
    private function manage(): void
    {
        if (!$this->canManage()) throw new DomainException('ต้องเป็นผู้ดูแลระบบหรือผู้จัดการ IT', 403);
    }
    private function tx(callable $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    private function log(string $entity, int $id, string $action, ?array $before, ?array $after): void
    {
        $this->audit->log($entity, $id, $action, $before, $after, $this->actor);
    }
    private static function str(array $data, string $key, int $max = 255, bool $required = true): string
    {
        $v = $data[$key] ?? '';
        if (!is_scalar($v)) throw new DomainException('รูปแบบข้อมูลไม่ถูกต้อง: ' . $key);
        $v = trim((string)$v);
        if (($required && $v === '') || mb_strlen($v) > $max) throw new DomainException('กรุณากรอก ' . $key . ' ไม่เกิน ' . $max . ' ตัวอักษร');
        if ($max >= 20000 && strlen($v) > 65535) throw new DomainException('ข้อความยาวเกินขนาดที่เก็บได้: ' . $key);
        return $v;
    }
    private static function integer(array $data, string $key, int $min = 1, int $max = 2147483647): int
    {
        $v = $data[$key] ?? null;
        if (filter_var($v, FILTER_VALIDATE_INT) === false || (int)$v < $min || (int)$v > $max) throw new DomainException('ค่า ' . $key . ' ไม่ถูกต้อง');
        return (int)$v;
    }
    private static function date(array $data, string $key): string
    {
        $v = self::str($data, $key, 10);
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v || $v < '1000-01-01') throw new DomainException('วันที่ไม่ถูกต้อง: ' . $key);
        return $v;
    }
    private static function choice(array $data, string $key, array $values): string
    {
        $v = self::str($data, $key, 50);
        if (!in_array($v, $values, true)) throw new DomainException('ค่า ' . $key . ' ไม่ถูกต้อง');
        return $v;
    }
    private static function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    private function assigned(mixed $id): ?int
    {
        if ($id === null || $id === '') return null;
        $id = self::integer(['id' => $id], 'id');
        $u = $this->devices->user($id);
        if (!ItDeviceAccess::allows($u)) throw new DomainException('ผู้ตรวจต้องเป็นผู้ใช้ IT หรือ Admin ที่ใช้งานอยู่');
        return $id;
    }
    private function draftTemplate(int $id): array
    {
        $t = $this->lockTemplate($id);
        if ($t['status'] !== 'draft') throw new DomainException('แก้ไขได้เฉพาะ Draft กรุณาสร้าง Revision ใหม่');
        return $t;
    }
    private function lockTemplate(int $id): array
    {
        $t = $this->templates->requireRow($id);
        $this->groups->requireRow((int)$t['pm_it_template_group_id'], true);
        $t = $this->templates->requireRow($id, true);
        return $t;
    }
    public function saveGroup(array $data, int $id = 0): int
    {
        $this->manage();
        return $this->tx(function () use ($data, $id) {
            $type = self::integer($data, 'svp_device_type_id');
            $this->devices->type($type, true);
            $old = $id ? $this->groups->requireRow($id, true) : null;
            if ($old && (int)$old['svp_device_type_id'] !== $type) throw new DomainException('เปลี่ยน Device Type ของกลุ่มเดิมไม่ได้');
            $v = [
                'svp_device_type_id' => $type,
                'template_code' => self::str($data, 'template_code', 50),
                'template_name' => self::str($data, 'template_name', 256),
                'description' => self::str($data, 'description', 60000, false),
                'status' => self::choice($data, 'status', ['active', 'inactive'])
            ];
            if ($this->groups->conflict($type, $v['template_code'], $id)) throw new DomainException('Device Type หรือรหัสกลุ่มนี้มีแล้ว');
            if ($id) $this->groups->update($id, $v);
            else $id = $this->groups->insert($v);
            $this->log('template_group', $id, $old ? 'update' : 'create', $old, $v);
            return $id;
        });
    }
    public function deleteGroup(int $id): void
    {
        $this->manage();
        $this->tx(function () use ($id) {
            $old = $this->groups->requireRow($id);
            $this->devices->type((int)$old['svp_device_type_id'], true);
            $old = $this->groups->requireRow($id, true);
            $stmt = $this->db->prepare('SELECT * FROM pm_it_templates WHERE pm_it_template_group_id=? FOR UPDATE');
            $stmt->execute([$id]);
            $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($templates as $template) {
                $tid = (int)$template['pm_it_template_id'];
                foreach (
                    [
                        'SELECT pm_schedule_batch_id FROM pm_schedule_batches WHERE pm_it_template_id=? LIMIT 1 FOR UPDATE',
                        'SELECT pm_record_it_id FROM pm_record_it WHERE pm_it_templates_id=? LIMIT 1 FOR UPDATE'
                    ] as $sql
                ) {
                    $ref = $this->db->prepare($sql);
                    $ref->execute([$tid]);
                    if ($ref->fetchColumn()) throw new DomainException('ลบกลุ่มนี้ไม่ได้ เนื่องจากมีแผน PM หรือผลตรวจอ้างอิงอยู่ กรุณาปิดใช้งานผ่านปุ่มแก้ไขเพื่อเก็บประวัติ');
                }
                foreach ($this->items->forTemplate($tid) as $item) {
                    $iid = (int)$item['pm_it_template_item_id'];
                    if ($this->items->hasResults($iid)) throw new DomainException('ลบกลุ่มนี้ไม่ได้ เนื่องจากหัวข้อตรวจมีประวัติอ้างอิงอยู่');
                    $this->items->delete($iid);
                    $this->log('template_item', $iid, 'delete', $item, []);
                }
                $delete = $this->db->prepare('DELETE FROM pm_it_templates WHERE pm_it_template_id=?');
                $delete->execute([$tid]);
                $this->log('template', $tid, 'delete', $template, []);
            }
            $delete = $this->db->prepare('DELETE FROM pm_it_template_groups WHERE pm_it_template_group_id=?');
            $delete->execute([$id]);
            $this->log('template_group', $id, 'delete', $old, []);
        });
    }
    public function saveTemplate(array $data, int $id = 0, int $source = 0): int
    {
        $this->manage();
        return $this->tx(function () use ($data, $id, $source) {
            $group = self::integer($data, 'pm_it_template_group_id');
            $g = $this->groups->requireRow($group, true);
            if ($g['status'] !== 'active') throw new DomainException('กลุ่มแบบฟอร์มปิดใช้งานอยู่');
            $old = $id ? $this->draftTemplate($id) : null;
            $src = $source ? $this->templates->requireRow($source, true) : null;
            if (($old && (int)$old['pm_it_template_group_id'] !== $group) || ($src && (int)$src['pm_it_template_group_id'] !== $group)) throw new DomainException('Revision ต้องอยู่ในกลุ่มเดิม');
            $v = [
                'pm_it_template_group_id' => $group,
                'revision' => self::str($data, 'revision', 20),
                'frequency_days' => self::integer($data, 'frequency_days', 1, 3650),
                'effective_date' => self::date($data, 'effective_date'),
                'expiry_date' => self::date($data, 'expiry_date'),
                'change_note' => self::str($data, 'change_note', 60000, false)
            ];
            if ($v['expiry_date'] < $v['effective_date']) throw new DomainException('วันหมดอายุต้องไม่ก่อนวันเริ่มใช้');
            if ($this->templates->revisionExists($v['revision'], $id)) throw new DomainException('Revision นี้มีแล้ว กรุณาใช้ชื่อไม่ซ้ำ เช่น PC-R02');
            if ($id) $this->templates->update($id, $v);
            else {
                // Supplied schema makes published_at NOT NULL, even for draft.
                $v += ['status' => 'draft', 'created_by' => $this->actor, 'published_at' => '1000-01-01 00:00:00'];
                $id = $this->templates->insert($v);
                if ($src) foreach ($this->items->forTemplate($source) as $item) {
                    unset($item['pm_it_template_item_id'], $item['created_at'], $item['updated_at']);
                    $item['pm_it_template_id'] = $id;
                    $this->items->insert($item);
                }
            }
            $this->log('template', $id, $src ? 'clone' : ($old ? 'update' : 'create'), $old, $v + ['source_id' => $source]);
            return $id;
        });
    }
    public function saveItem(array $data, int $id = 0): int
    {
        $this->manage();
        return $this->tx(function () use ($data, $id) {
            $template = self::integer($data, 'pm_it_template_id');
            $this->lockTemplate($template);
            $old = $id ? $this->items->requireRow($id, true) : null;
            if ($old && (int)$old['pm_it_template_id'] !== $template) throw new DomainException('ย้ายหัวข้อตรวจไป Revision อื่นไม่ได้');
            $type = self::choice($data, 'item_type', ['checkbox', 'text', 'number', 'select', 'pass_fail']);
            $options = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r?\n/', self::str($data, 'options', 20000, false))), static fn($v) => $v !== '')));
            if ($type === 'select' && !$options) throw new DomainException('กรุณากรอกตัวเลือกอย่างน้อย 1 ตัวเลือก');
            if (count($options) > 100) throw new DomainException('ตัวเลือกต้องไม่เกิน 100 รายการ');
            if (strlen(self::json($options)) > 20000 || array_filter($options, static fn($v) => mb_strlen($v) > 255)) throw new DomainException('ตัวเลือกแต่ละข้อไม่เกิน 255 ตัวอักษร และรวมไม่เกิน 20 KB');
            $v = [
                'pm_it_template_id' => $template,
                'sequence_no' => self::integer($data, 'sequence_no', 1, 10000),
                'section_name' => self::str($data, 'section_name', 50, false),
                'item_code' => self::str($data, 'item_code', 50),
                'pm_it_name' => self::str($data, 'pm_it_name', 255),
                'inspection_method' => self::str($data, 'inspection_method', 60000),
                'standard' => self::str($data, 'standard', 60000),
                'item_type' => $type,
                'options_json' => self::json($type === 'select' ? $options : []),
                'is_required' => self::integer($data, 'is_required', 0, 1),
                'is_active' => self::integer($data, 'is_active', 0, 1)
            ];
            if ($this->items->sequenceExists($template, $v['sequence_no'], $id)) throw new DomainException('ลำดับหัวข้อตรวจซ้ำใน Revision นี้');
            if ($id) $this->items->update($id, $v);
            else $id = $this->items->insert($v);
            $this->log('template_item', $id, $old ? 'update' : 'create', $old, $v);
            return $id;
        });
    }
    public function disableItem(int $id): void
    {
        $this->manage();
        $this->tx(function () use ($id) {
            $old = $this->items->requireRow($id);
            $this->lockTemplate((int)$old['pm_it_template_id']);
            $this->items->update($id, ['is_active' => 0]);
            $this->log('template_item', $id, 'disable', $old, ['is_active' => 0]);
        });
    }
    public function deleteItem(int $id): int
    {
        $this->manage();
        return $this->tx(function () use ($id) {
            $old = $this->items->requireRow($id);
            $template = (int)$old['pm_it_template_id'];
            $this->lockTemplate($template);
            $old = $this->items->requireRow($id, true);
            // Preserve the foreign key of saved inspections; snapshots remain unchanged.
            if ($this->items->hasResults($id)) {
                $this->items->update($id, ['is_active' => 0]);
                $this->log('template_item', $id, 'disable', $old, ['is_active' => 0]);
            } else {
                $this->items->delete($id);
                $this->log('template_item', $id, 'delete', $old, []);
            }
            return $template;
        });
    }
    public function templateErrors(int $id): array
    {
        $t = $this->templates->requireRow($id, $this->db->inTransaction());
        $items = array_filter($this->items->forTemplate($id), static fn($i) => $i['is_active']);
        $errors = [];
        if (!$items) $errors[] = 'ต้องมี Checklist ที่ใช้งานอย่างน้อย 1 ข้อ';
        if (mb_strlen($t['revision']) > 20) $errors[] = 'Revision ต้องไม่เกิน 20 ตัวอักษรเพื่อเก็บ Snapshot';
        if ((int)$t['frequency_days'] < 1 || $t['effective_date'] > $t['expiry_date']) $errors[] = 'ตรวจสอบความถี่และช่วงวันที่ใช้งาน';
        $seen = [];
        foreach ($items as $i) {
            if (isset($seen[$i['sequence_no']])) $errors[] = 'ลำดับซ้ำ: ' . $i['sequence_no'];
            $seen[$i['sequence_no']] = true;
            if (!$i['pm_it_name'] || !$i['standard'] || !$i['inspection_method'] || mb_strlen($i['section_name']) > 50) $errors[] = 'หัวข้อ/วิธีตรวจ/เกณฑ์/หมวด ไม่สมบูรณ์: ' . $i['item_code'];
            $o = json_decode($i['options_json'], true);
            if (strlen($i['options_json']) > 20000) $errors[] = 'ตัวเลือกยาวเกินขนาด Snapshot: ' . $i['item_code'];
            if ($i['item_type'] === 'select' && (!is_array($o) || !array_is_list($o) || !$o || array_filter($o, static fn($v) => !is_string($v) || trim($v) === ''))) $errors[] = 'ตัวเลือกไม่ถูกต้อง: ' . $i['item_code'];
        }
        return $errors;
    }
    public function publish(int $id): void
    {
        $this->manage();
        $this->tx(function () use ($id) {
            $old = $this->draftTemplate($id);
            $g = $this->groups->requireRow((int)$old['pm_it_template_group_id'], true);
            if ($g['status'] !== 'active') throw new DomainException('กลุ่มนี้ปิดใช้งาน');
            $errors = $this->templateErrors($id);
            if ($errors) throw new DomainException(implode(' / ', $errors));
            if ($this->templates->overlap((int)$g['pm_it_template_group_id'], $old['effective_date'], $old['expiry_date'])) throw new DomainException('ช่วงวันที่ทับซ้อน Revision ที่ Published อยู่ กรุณาสิ้นสุด Revision เดิมก่อน');
            $v = ['status' => 'published', 'published_at' => date('Y-m-d H:i:s')];
            $this->templates->update($id, $v);
            $this->log('template', $id, 'publish', $old, $v);
        });
    }
    public function retire(int $id): void
    {
        $this->manage();
        $this->tx(function () use ($id) {
            $t = $this->templates->requireRow($id);
            $this->groups->requireRow((int)$t['pm_it_template_group_id'], true);
            $old = $this->templates->requireRow($id, true);
            // Only retire templates with no pending work; ending validity keeps historical selection truthful.
            if ($this->schedules->hasOpenTemplate($id)) throw new DomainException('Revision นี้ยังมีงานค้าง กรุณาปิดหรือยกเลิกแผนก่อน');
            $this->templates->update($id, ['status' => 'retired']);
            $this->log('template', $id, 'retire', $old, ['status' => 'retired']);
        });
    }
    public function endValidity(int $id, string $date): void
    {
        $this->manage();
        $this->tx(function () use ($id, $date) {
            $t = $this->templates->requireRow($id);
            $this->groups->requireRow((int)$t['pm_it_template_group_id'], true);
            $old = $this->templates->requireRow($id, true);
            $end = self::date(['end' => $date], 'end');
            if ($old['status'] !== 'published' || $end < $old['effective_date'] || $end > $old['expiry_date']) throw new DomainException('ระบุวันสิ้นสุดภายในช่วง Published เดิม');
            if ($this->records->afterDate($id, $end)) throw new DomainException('มีผลตรวจหลังวันที่นี้ ไม่สามารถเปลี่ยนช่วงย้อนหลังได้');
            $this->templates->update($id, ['expiry_date' => $end]);
            $this->log('template', $id, 'end_validity', $old, ['expiry_date' => $end]);
        });
    }
    private function effective(int $type, string $date): array
    {
        $this->groups->forType($type, true);
        $found = $this->templates->effective($type, $date);
        if (count($found) !== 1) throw new DomainException('ต้องมี Published Revision ที่ใช้ได้ในวันที่ ' . $date . ' เพียง 1 รายการ');
        $t = $this->templates->requireRow((int)$found[0]['pm_it_template_id'], true);
        $errors = $this->templateErrors((int)$t['pm_it_template_id']);
        if ($errors) throw new DomainException(implode(' / ', $errors));
        return $t;
    }
    public function createBatch(array $data): int
    {
        $this->manage();
        return $this->tx(function () use ($data) {
            $scope = self::choice($data, 'target_scope', ['device_type', 'device']);
            $device = $scope === 'device' ? $this->devices->device(self::integer($data, 'eq_device_id')) : null;
            $type = $device ? (int)$device['svp_device_type_id'] : self::integer($data, 'eq_device_type_id');
            $this->devices->type($type, true);
            $date = self::date($data, 'scheduled_date');
            $due = self::date($data, 'due_date');
            if ($due < $date) throw new DomainException('วันครบกำหนดต้องไม่ก่อนวันนัดตรวจ');
            $template = $this->effective($type, $date);
            $targets = $this->devices->targets($type, $device ? (int)$device['svp_device_id'] : null);
            if (!$targets) throw new DomainException('ไม่พบอุปกรณ์ที่ใช้งานในเป้าหมายนี้');
            $assigned = $this->assigned($data['assigned_to'] ?? null);
            foreach ($targets as $d) if ($this->schedules->duplicate((int)$d['svp_device_id'], $date)) throw new DomainException('มีแผนวันที่นี้แล้วสำหรับอุปกรณ์ #' . $d['svp_device_id']);
            $v = [
                'batch_no' => self::str($data, 'batch_no', 50),
                'target_scope' => $scope,
                'eq_device_type_id' => $scope === 'device_type' ? $type : null,
                'eq_device_id' => $device ? (int)$device['svp_device_id'] : null,
                'pm_it_template_id' => (int)$template['pm_it_template_id'],
                'scheduled_date' => $date,
                'due_date' => $due,
                'created_by' => $this->actor,
                'status' => 'scheduled'
            ];
            $id = $this->batches->insert($v);
            $ids = [];
            foreach ($targets as $d) $ids[] = $this->schedules->insert([
                'pm_schedule_batch_id' => $id,
                'eq_device_id' => (int)$d['svp_device_id'],
                'assigned_to' => $assigned,
                'scheduled_date' => $date,
                'due_date' => $due,
                'status' => 'pending'
            ]);
            $this->log('batch', $id, 'schedule', null, $v + ['schedule_ids' => $ids]);
            return $id;
        });
    }
    public function cancelBatch(int $id): void
    {
        $this->manage();
        $this->tx(function () use ($id) {
            $old = $this->batches->requireRow($id, true);
            $rows = $this->schedules->forBatch($id, true);
            foreach ($rows as $s) if (!in_array($s['status'], ['pending', 'cancelled'], true) || $this->records->forSchedule((int)$s['pm_schedule_it_id'])) throw new DomainException('ยกเลิกทั้งชุดไม่ได้ เนื่องจากเริ่มตรวจแล้ว');
            foreach ($rows as $s) $this->schedules->update((int)$s['pm_schedule_it_id'], ['status' => 'cancelled']);
            $this->batches->update($id, ['status' => 'cancelled']);
            $this->log('batch', $id, 'cancel', $old, ['status' => 'cancelled']);
        });
    }
    public function assignSchedule(int $id, mixed $user): void
    {
        $this->manage();
        $this->tx(function () use ($id, $user) {
            $old = $this->schedules->requireRow($id, true);
            if ($old['status'] !== 'pending') throw new DomainException('เปลี่ยนผู้ตรวจได้เฉพาะงานที่ยังไม่เริ่ม');
            $v = ['assigned_to' => $this->assigned($user)];
            $this->schedules->update($id, $v);
            $this->log('schedule', $id, 'assign', $old, $v);
        });
    }
    public function canInspect(array $record): bool
    {
        return $this->canManage() || (int)$record['inspector_id'] === $this->actor;
    }
    private function editable(int $id): array
    {
        $r = $this->records->requireRow($id, true);
        if (!$this->canInspect($r)) throw new DomainException('แก้ไขได้เฉพาะผู้ตรวจเจ้าของงาน', 403);
        if (!in_array($r['status'], ['draft', 'rejected'], true)) throw new DomainException('งานนี้ส่งตรวจหรืออนุมัติแล้ว ไม่สามารถแก้ไขได้');
        return $r;
    }
    private function actorName(): string
    {
        $name = trim(($this->user['first_name'] ?? '') . ' ' . ($this->user['last_name'] ?? ''));
        return $name !== '' ? $name : 'ID ' . $this->actor;
    }
    public function start(int $id, string $confirmedDate = '', string $historicalDate = ''): int
    {
        return $this->tx(function () use ($id, $confirmedDate, $historicalDate) {
            $s = $this->schedules->requireRow($id, true);
            if (!$this->canManage() && !empty($s['assigned_to']) && (int)$s['assigned_to'] !== $this->actor) throw new DomainException('งานนี้มอบหมายให้ผู้ตรวจคนอื่น', 403);
            $existing = $this->records->forSchedule($id);
            if ($existing) return (int)$existing['pm_record_it_id'];
            if ($s['status'] !== 'pending') throw new DomainException('เปิดได้เฉพาะงานรอตรวจ');
            $now = new DateTimeImmutable();
            $today = $now->format('Y-m-d');
            $date = $today;
            if ($historicalDate !== '') {
                $date = self::date(['inspection_date' => $historicalDate], 'inspection_date');
                if ($date >= $today) throw new DomainException('การลงผลย้อนหลังต้องเลือกวันที่ก่อนวันนี้');
            }
            $early = $s['scheduled_date'] > $today;
            if ($early && $confirmedDate !== $s['scheduled_date']) {
                throw new DomainException('กรุณาตรวจสอบวันนัดล่าสุดและยืนยันเริ่มตรวจก่อนกำหนดอีกครั้ง', 409);
            }
            $d = $this->devices->device((int)$s['eq_device_id']);
            if (!$d['is_active']) throw new DomainException('อุปกรณ์ปิดใช้งานอยู่');
            $type = $this->devices->type((int)$d['svp_device_type_id']);
            // Resolve published revision on inspection day, not the batch creation day.
            $t = $this->effective((int)$d['svp_device_type_id'], $date);
            $v = [
                'record_no' => 'PM-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4))),
                'pm_schedule_it_id' => $id,
                'eq_device_id' => (int)$d['svp_device_id'],
                'pm_it_templates_id' => (int)$t['pm_it_template_id'],
                'device_code_snapshot' => (string)$d['svp_device_id'],
                'device_name_snapshot' => $d['svp_device_name'],
                'device_type_snapshot' => $type['svp_device_type_name'],
                'department_snapshot' => $this->devices->department($d),
                'template_revision_snapshot' => $t['revision'],
                'inspector_id' => $this->actor,
                'inspection_date' => $date,
                'start_time' => $historicalDate === '' ? $now->format('H:i:s') : null,
                'status' => 'draft'
            ];
            if (mb_strlen($v['device_type_snapshot']) > 150 || mb_strlen($v['department_snapshot']) > 150) throw new DomainException('ชื่อประเภทหรือแผนกยาวเกิน 150 ตัวอักษรสำหรับ Snapshot');
            $rid = $this->records->insert($v);
            foreach ($this->items->forTemplate((int)$t['pm_it_template_id']) as $i) {
                if (!$i['is_active']) continue;
                $payload = [
                    'pm_snapshot_version' => 1,
                    'type' => $i['item_type'],
                    'options' => json_decode($i['options_json'], true),
                    'required' => (bool)$i['is_required'],
                    'sequence' => (int)$i['sequence_no'],
                    'item_code' => $i['item_code'],
                    'answered' => false,
                    'value' => ''
                ];
                $this->answers->insert([
                    'pm_record_it_id' => $rid,
                    'pm_it_templates_items_id' => (int)$i['pm_it_template_item_id'],
                    'topic_snapshot' => $i['pm_it_name'],
                    'section_snapshot' => $i['section_name'],
                    'method_snapshot' => $i['inspection_method'],
                    'standard_snapshot' => $i['standard'],
                    'presence_status' => 'present',
                    'result' => 'na',
                    'detail' => self::json($payload),
                    'remark' => null
                ]);
            }
            $this->schedules->update($id, ['status' => 'in_progress', 'assigned_to' => $this->actor, 'started_at' => $now->format('Y-m-d H:i:s')]);
            $this->log('record', $rid, 'start', null, $v + [
                'scheduled_date' => $s['scheduled_date'],
                'early_start' => $early,
                'historical_entry' => $historicalDate !== '',
                'report' => ['serial' => trim((string)($d['serial_number'] ?? '')) ?: '—', 'inspector' => $this->actorName()]
            ]);
            return $rid;
        });
    }
    public function record(int $id, bool $lockRecipient = false): array
    {
        // Read the round first so a concurrent resubmission cannot give an old form a newer token.
        $round = $this->audit->latestSubmission($id);
        $r = $this->records->requireRow($id);
        $bundle = $this->recordBundle($id, $r, $round, $lockRecipient);
        $bundle['editable'] = $this->canInspect($r) && in_array($r['status'], ['draft', 'rejected'], true);
        if ($bundle['editable'] || $r['status'] === 'submitted') {
            $revision = $this->templates->requireRow((int)$r['pm_it_templates_id']);
            $bundle['revisionPeriod'] = [$revision['effective_date'], $revision['expiry_date']];
        }
        $bundle['rejection'] = '';
        if ($r['status'] === 'rejected') {
            $rejection = $this->audit->rejection($id);
            $bundle['rejection'] = $rejection['reason'];
            // Legacy rejections kept the previous name. Allow an explicit new draft entry, even the same name.
            if (!$rejection['saved_again']) $bundle['record']['user_acknowledged_by'] = null;
        }
        return $bundle;
    }
    private function recordBundle(int $id, array $r, int $round, bool $lockRecipient): array
    {
        $bundle = [
            'submission_id' => $round,
            'record' => $r,
            'answers' => $this->answers->forRecord($id),
            'operations' => $this->operations->forRecord($id),
            'attachments' => $this->attachments->forRecord($id)
        ];
        $bundle['recipient'] = $this->devices->recipient((int)$r['eq_device_id'], $lockRecipient);
        $bundle['etag'] = hash('sha256', self::json($bundle));
        return $bundle;
    }
    private function editableBundle(int $id, array $data, bool $lockRecipient = false): array
    {
        $r = $this->editable($id);
        $bundle = $this->recordBundle($id, $r, $this->audit->latestSubmission($id), $lockRecipient);
        if (!is_string($data['etag'] ?? null) || !hash_equals($bundle['etag'], $data['etag'])) {
            throw new DomainException('ข้อมูลถูกเปลี่ยนแล้ว กรุณาตรวจข้อมูลล่าสุดก่อนบันทึกอีกครั้ง', 409);
        }
        return $bundle;
    }
    private function validateRevisionDate(array $record, string $date): void
    {
        $revision = $this->templates->requireRow((int)$record['pm_it_templates_id'], true);
        if ($date < $revision['effective_date'] || $date > $revision['expiry_date']) {
            throw new DomainException(sprintf(
                'วันที่ตรวจอยู่นอกช่วงของ Revision %s (%s ถึง %s) กรุณาใช้วันที่ตรงกับแบบตรวจ หรือลงผลย้อนหลังผ่านงานตรวจใหม่ ระบบยังเก็บคำตอบเดิมไว้',
                $revision['revision'],
                $revision['effective_date'],
                $revision['expiry_date']
            ));
        }
    }
    private static function inspectionTimes(array $data, array $old, bool $submit): array
    {
        $input = $data + $old;
        $date = self::date($input, 'inspection_date');
        $start = self::str($input, 'start_time', 8);
        $end = self::str($input, 'end_time', 8, false);
        $now = new DateTimeImmutable();
        $today = $now->format('Y-m-d');
        if ($date > $today) throw new DomainException('วันที่ตรวจสอบต้องไม่เกินวันนี้');
        if ($submit && $end === '') {
            if ($date !== $today) throw new DomainException('กรุณาระบุเวลาสิ้นสุดสำหรับผลตรวจย้อนหลัง');
            $end = $now->format('H:i:s');
        }
        foreach ([$start, $end] as $time) {
            if ($time !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $time)) {
                throw new DomainException('กรุณาระบุเวลาตรวจให้ถูกต้อง');
            }
        }
        $from = new DateTimeImmutable("$date $start");
        $to = $end === '' ? null : new DateTimeImmutable("$date $end");
        if ($from > $now || ($to && $to > $now)) throw new DomainException('เวลาตรวจต้องไม่อยู่ในอนาคต');
        if ($to && $to < $from) throw new DomainException('เวลาสิ้นสุดต้องไม่ก่อนเวลาเริ่มตรวจในวันเดียวกัน');
        return [
            'inspection_date' => $date,
            'start_time' => $from->format('H:i:s'),
            'end_time' => $to?->format('H:i:s'),
            'total_minutes' => $to ? intdiv($to->getTimestamp() - $from->getTimestamp(), 60) : null,
        ];
    }
    public function saveAnswers(int $id, array $data, bool $submit = false): void
    {
        $this->tx(function () use ($id, $data, $submit) {
            $notify = $submit && ($data['notify_owner'] ?? '') === '1';
            $bundle = $this->editableBundle($id, $data, $notify);
            $old = $bundle['record'];
            if ($notify && !$bundle['recipient']) throw new DomainException('ไม่พบผู้ใช้งานเครื่องที่เปิดใช้งาน กรุณาตรวจทะเบียนอุปกรณ์');
            $times = self::inspectionTimes($data, $old, $submit);
            $this->validateRevisionDate($old, $times['inspection_date']);
            $incoming = $data['answers'] ?? [];
            if (!is_array($incoming)) throw new DomainException('รูปแบบคำตอบไม่ถูกต้อง');
            $known = array_map('strval', array_column($bundle['answers'], 'pm_record_items_id'));
            if (array_diff(array_map('strval', array_keys($incoming)), $known)) throw new DomainException('มีหัวข้อตรวจที่ไม่ใช่ของงานนี้');
            if (array_diff($known, array_map('strval', array_keys($incoming)))) throw new DomainException('ข้อมูล Checklist ส่งมาไม่ครบ กรุณาโหลดหน้าใหม่หรือตรวจขีดจำกัดฟอร์มของเซิร์ฟเวอร์');
            $counts = ['normal' => 0, 'abnormal' => 0, 'na' => 0, '' => 0];
            $operations = array_column($bundle['operations'], null, 'pm_operations_id');
            $linked = [];
            foreach ($operations as $op) {
                $source = PmOperation::sourceItem($op);
                if ($source !== null) $linked[$source] = $op;
            }
            foreach ($bundle['answers'] as $item) {
                $iid = (int)$item['pm_record_items_id'];
                $p = PmRecordItem::payload($item);
                $a = $incoming[$iid] ?? [];
                if (!is_array($a)) throw new DomainException('รูปแบบคำตอบไม่ถูกต้อง');
                $expected = $p['type'] === 'pass_fail' ? ['presence_status', 'result', 'remark'] : ['presence_status', 'result', 'remark', 'value'];
                if (array_diff($expected, array_keys($a))) throw new DomainException('ข้อมูลคำตอบส่งมาไม่ครบ กรุณาโหลดหน้าใหม่หรือตรวจขีดจำกัดฟอร์มของเซิร์ฟเวอร์');
                $result = self::str($a, 'result', 20, false);
                $presence = self::choice($a + ['presence_status' => 'present'], 'presence_status', ['present', 'absent']);
                $remark = self::str($a, 'remark', 10000, false);
                $value = self::str($a, 'value', 10000, false);
                if ($result !== '' && !in_array($result, ['normal', 'abnormal', 'na'], true)) throw new DomainException('ผลตรวจไม่ถูกต้อง');
                if ($result !== '' && $presence === 'absent' && $result !== 'na') throw new DomainException('ไม่พบอุปกรณ์/รายการ ให้เลือก N/A และระบุเหตุผล');
                if ($result !== '' && in_array($result, ['abnormal', 'na'], true) && $remark === '') throw new DomainException('กรุณาระบุเหตุผลเมื่อไม่ผ่านหรือ N/A: ' . $item['topic_snapshot']);
                if ($result !== '' && $presence === 'present' && $result !== 'na') {
                    if ($p['type'] === 'number' && ($value === '' || !is_numeric($value) || !is_finite((float)$value))) throw new DomainException('กรุณากรอกค่าตัวเลข: ' . $item['topic_snapshot']);
                    if ($p['type'] === 'select' && !in_array($value, $p['options'], true)) throw new DomainException('กรุณาเลือกค่าจากตัวเลือก: ' . $item['topic_snapshot']);
                    if ($p['type'] === 'checkbox' && !in_array($value, ['yes', 'no'], true)) throw new DomainException('กรุณาระบุทำแล้ว/ยังไม่ทำ: ' . $item['topic_snapshot']);
                    if ($p['type'] === 'text' && $value === '') throw new DomainException('กรุณากรอกค่าที่ตรวจพบ: ' . $item['topic_snapshot']);
                }
                if ($submit && !empty($p['required']) && $result === '') throw new DomainException('ยังไม่ได้ตรวจหัวข้อบังคับ: ' . $item['topic_snapshot']);
                $changedFailure = $item['result'] !== 'abnormal' || ($item['remark'] ?? '') !== $remark || $p['value'] !== $value || $item['presence_status'] !== $presence;
                $p['answered'] = $result !== '';
                $counts[$result]++;
                $p['value'] = $value;
                $answer = ['presence_status' => $presence, 'result' => $result ?: 'na', 'detail' => self::json($p), 'remark' => $remark === '' ? null : $remark];
                if (array_replace($item, $answer) !== $item) $this->answers->update($iid, $answer);
                if ($result === 'abnormal') {
                    $existing = $linked[$iid] ?? null;
                    $operation = [
                        'pm_record_it_id' => $id,
                        'pm_it_name' => $item['topic_snapshot'],
                        'pm_it_detail' => self::json(['pm_operation_version' => 1, 'source_item' => $iid, 'issue' => $remark]),
                        'status' => 'incomplete'
                    ];
                    if (!$existing) {
                        $opid = $this->operations->insert($operation);
                        $operations[$opid] = $operation;
                        $this->log('operation', $opid, 'create', null, $operation);
                    } elseif ($changedFailure) {
                        $opid = (int)$existing['pm_operations_id'];
                        $operation += ['detail' => null, 'result' => null, 'performed_by' => null, 'performed_at' => null];
                        $this->operations->update($opid, $operation);
                        $operations[$opid] = $operation;
                        $this->log('operation', $opid, 'reopen', $existing, $operation);
                    }
                }
            }
            if ($submit) {
                foreach ($operations as $op) if ($op['status'] !== 'completed' || $op['result'] !== 'normal') throw new DomainException('ยังมีงานแก้ไขไม่เสร็จหรือผลแก้ไขไม่ผ่าน กรุณาบันทึกฉบับร่างแล้วจัดการงานแก้ไขก่อน');
                if ($operations && !$bundle['attachments']) throw new DomainException('กรุณาแนบหลักฐานการแก้ไขก่อนส่งตรวจ');
                $times['status'] = 'submitted';
            }
            $this->records->update($id, $times + ['user_acknowledged_by' => self::str($data, 'user_acknowledged_by', 150, false) ?: null]);
            $after = ['record' => $this->records->requireRow($id), 'answers' => $this->answers->forRecord($id)];
            if ($notify) {
                $after['notified_user_id'] = (int)$bundle['recipient']['svp_user_id'];
                $message = sprintf(
                    'ผล PM %s วันที่ %s · ผ่าน %d · ไม่ผ่าน %d · N/A %d · ยังไม่ตรวจ %d · รออนุมัติปิดงาน · %s',
                    mb_substr($old['device_name_snapshot'], 0, 90),
                    date('d/m/Y', strtotime($times['inspection_date'])),
                    $counts['normal'],
                    $counts['abnormal'],
                    $counts['na'],
                    $counts[''],
                    $old['record_no']
                );
                // A standalone summary has no work item or IT-only link.
                $this->db->prepare('INSERT INTO portal_notifications(user_id,work_id,message,created_at,pm_record_id) VALUES (?,0,?,?,?)')
                    ->execute([$after['notified_user_id'], mb_substr($message, 0, 255), Portal::now(), $id]);
            }
            $this->log('record', $id, $submit ? 'submit' : 'save', ['record' => $old, 'answers' => $bundle['answers']], $after);
        });
    }
    public function review(int $id, bool $approve, int $submissionId, string $reason = ''): void
    {
        $this->manage();
        $this->tx(function () use ($id, $approve, $submissionId, $reason) {
            $old = $this->records->requireRow($id, true);
            if ($old['status'] !== 'submitted') throw new DomainException('ตรวจทานได้เฉพาะงานที่ส่งตรวจแล้ว');
            if ($approve) $this->validateRevisionDate($old, $old['inspection_date']);
            if ($submissionId <= 0 || $submissionId !== $this->audit->latestSubmission($id)) {
                throw new DomainException('รอบส่งตรวจไม่ตรงกับข้อมูลล่าสุด กรุณาเปิดผลตรวจใหม่ก่อนตรวจทาน', 409);
            }
            $reason = self::str(['reason' => $reason], 'reason', 3000, !$approve);
            $v = [
                'status' => $approve ? 'approved' : 'rejected',
                'approved_by' => $approve ? $this->actor : null,
                'approved_at' => $approve ? date('Y-m-d H:i:s') : null,
                'manager_id' => $this->actor
            ];
            if (!$approve) $v['user_acknowledged_by'] = null;
            $this->records->update($id, $v);
            if (!$approve) {
                $this->db->prepare('UPDATE portal_notifications SET pm_withdrawn=1 WHERE pm_record_id=? AND pm_response_to IS NULL')->execute([$id]);
            }
            $this->schedules->update((int)$old['pm_schedule_it_id'], ['status' => $approve ? 'completed' : 'in_progress', 'completed_at' => $approve ? date('Y-m-d H:i:s') : null]);
            $this->log('record', $id, $approve ? 'approve' : 'reject', $old, $v + [
                'reason' => $reason,
                'submission_id' => $submissionId,
                'report' => $approve ? ['manager' => $this->actorName()] : []
            ]);
        });
    }
    public function saveOperation(int $record, array $data, int $id = 0): int
    {
        return $this->tx(function () use ($record, $data, $id) {
            $bundle = $this->editableBundle($record, $data);
            $old = $id ? (array_column($bundle['operations'], null, 'pm_operations_id')[$id] ?? null) : null;
            if ($id && !$old) throw new DomainException('งานแก้ไขไม่ตรงกับผลตรวจ');
            $v = [
                'pm_record_it_id' => $record,
                'pm_it_name' => self::str($data, 'pm_it_name', 255),
                'status' => self::choice($data, 'status', ['incomplete', 'completed']),
                'detail' => self::str($data, 'detail', 60000, false)
            ];
            $result = self::str($data, 'result', 20, false);
            if ($result !== '' && !in_array($result, ['normal', 'abnormal'], true)) throw new DomainException('ผลการแก้ไขไม่ถูกต้อง');
            if ($v['status'] === 'completed' && ($result === '' || $v['detail'] === '')) throw new DomainException('กรุณาระบุผลและรายละเอียดการแก้ไข');
            $v += ['result' => $result ?: null, 'performed_by' => $this->actor, 'performed_at' => date('Y-m-d H:i:s')];
            if (!$old) $v['pm_it_detail'] = self::str($data, 'pm_it_detail', 60000, false);
            if ($id) $this->operations->update($id, $v);
            else $id = $this->operations->insert($v);
            $this->log('operation', $id, $old ? 'update' : 'create', $old, $v);
            return $id;
        });
    }
    public function attach(int $record, array $metadata): int
    {
        return $this->tx(function () use ($record, $metadata) {
            $this->editable($record);
            $v = [
                'pm_record_it_id' => $record,
                'file_name' => self::str($metadata, 'file_name', 255),
                'file_path' => self::str($metadata, 'file_path', 500),
                'mime_type' => self::str($metadata, 'mime_type', 100),
                'file_size' => self::integer($metadata, 'file_size', 1, 10485760),
                'uploaded_by' => $this->actor
            ];
            $id = $this->attachments->insert($v);
            $this->log('attachment', $id, 'upload', null, $v);
            return $id;
        });
    }
}
