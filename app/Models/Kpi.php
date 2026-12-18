<?php
class Kpi extends Model
{
    protected string $table = 'kpi_definitions';
    public const SOURCES = [
        'manual' => 'กรอกผลเอง',
        'pm_completed' => 'จำนวนบันทึก PM เดิมที่สำเร็จ',
        'pm_success_rate' => 'สัดส่วนบันทึก PM เดิมที่สำเร็จ (%)',
        'pm_it_approved' => 'จำนวนผลตรวจ PM IT ที่อนุมัติแล้ว',
        'tickets_resolved' => 'จำนวนงานซ่อมที่แก้ไขครั้งแรก',
        'repair_hours' => 'ชั่วโมงเฉลี่ยจนแก้ไขครั้งแรก',
    ];

    public function people(array $user): array
    {
        $admin = ($user['user_role'] ?? '') === 'admin';
        return $this->query('SELECT svp_user_id,first_name,last_name,svp_department_id FROM users WHERE is_active=1' . ($admin ? '' : ' AND svp_department_id=:dept') . ' ORDER BY first_name', $admin ? [] : ['dept' => (int)($user['svp_department_id'] ?? 0)])->fetchAll();
    }
    public function departments(array $user): array
    {
        $admin = ($user['user_role'] ?? '') === 'admin';
        return $this->query('SELECT svp_department_id,svp_department_name FROM department' . ($admin ? '' : ' WHERE svp_department_id=:dept') . ' ORDER BY svp_department_name', $admin ? [] : ['dept' => (int)($user['svp_department_id'] ?? 0)])->fetchAll();
    }
    public function createDefinition(array $user, array $data): int
    {
        $dept = Portal::id($data['department_id'] ?? '') ?? 0;
        if (!KpiPolicy::manages($user, $dept)) throw new RuntimeException('ไม่มีสิทธิ์ตั้ง KPI ของแผนกนี้');
        $period = KpiPolicy::period($data['period'] ?? '');
        $person = Portal::id($data['user_id'] ?? '');
        if ($person !== null) throw new RuntimeException('KPI ใหม่ต้องเป็นระดับแผนก ไม่ระบุพนักงานรายบุคคล');
        if (!$this->query('SELECT svp_department_id FROM department WHERE svp_department_id=?', [$dept])->fetch()) throw new RuntimeException('ไม่พบแผนก');
        $source = $data['source'] ?? '';
        $direction = $data['direction'] ?? '';
        if (!isset(self::SOURCES[$source]) || !in_array($direction, ['higher', 'lower'], true)) throw new RuntimeException('ประเภท KPI หรือวิธีคิดคะแนนไม่ถูกต้อง');
        $target = KpiPolicy::number($data['target'] ?? '', true);
        $weight = KpiPolicy::number($data['weight'] ?? '', true);
        if ($weight > 100) throw new RuntimeException('น้ำหนักต้องไม่เกิน 100');
        if ($source !== 'manual') {
            $direction = $source === 'repair_hours' ? 'lower' : 'higher';
            if ($source === 'pm_success_rate' && $target > 100) throw new RuntimeException('เป้าหมายร้อยละต้องไม่เกิน 100');
        }
        return $this->insert([
            'period' => $period,
            'title' => Portal::text($data, 'title', 200),
            'department_id' => $dept,
            'user_id' => $person,
            'source' => $source,
            'direction' => $direction,
            'target' => $target,
            'weight' => $weight,
            'unit' => $source === 'manual' ? Portal::text($data, 'unit', 40) : ($source === 'repair_hours' ? 'ชั่วโมง' : ($source === 'pm_success_rate' ? '%' : 'รายการ')),
            'created_by' => (int)$user['svp_user_id'],
            'created_at' => Portal::now()
        ]);
    }
    public function detail(int $id, array $user): array
    {
        $row = $this->find($id);
        if (!$row || !KpiPolicy::reads($user, $row)) throw new RuntimeException('ไม่พบ KPI หรือไม่มีสิทธิ์เข้าถึง');
        return $row;
    }
    public function saveResult(int $id, array $user, array $data): void
    {
        $row = $this->detail($id, $user);
        if (!KpiPolicy::writes($user, $row)) throw new RuntimeException('ไม่มีสิทธิ์บันทึก KPI นี้ หรือเป็น KPI อัตโนมัติ');
        if ($row['period'] > substr(Portal::today(), 0, 7)) throw new RuntimeException('ยังบันทึกผลของเดือนอนาคตไม่ได้');
        $actual = KpiPolicy::number($data['actual'] ?? '');
        $note = Portal::text($data, 'note', 4000, false);
        $version = filter_var($data['version'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($version === false || $version === null) throw new RuntimeException('กรุณาโหลดหน้าใหม่');
        $this->db->beginTransaction();
        try {
            // Lock the immutable definition to serialize first insert and subsequent writes.
            $this->query('SELECT id FROM kpi_definitions WHERE id=? FOR UPDATE', [$id]);
            $previous = $this->query('SELECT version FROM kpi_results WHERE kpi_id=?', [$id])->fetch();
            if ((int)($previous['version'] ?? 0) !== $version) throw new RuntimeException('ข้อมูลถูกแก้ไขแล้ว กรุณาโหลดหน้าใหม่ก่อนบันทึก');
            $next = $version + 1;
            $actor = (int)$user['svp_user_id'];
            $now = Portal::now();
            if ($previous) $this->query('UPDATE kpi_results SET actual=?,note=?,version=?,updated_by=?,updated_at=? WHERE kpi_id=?', [$actual, $note, $next, $actor, $now, $id]);
            else $this->query('INSERT INTO kpi_results(kpi_id,actual,note,version,updated_by,updated_at) VALUES(?,?,?,?,?,?)', [$id, $actual, $note, $next, $actor, $now]);
            $this->query('INSERT INTO kpi_history(kpi_id,actual,note,version,actor_id,created_at) VALUES(?,?,?,?,?,?)', [$id, $actual, $note, $next, $actor, $now]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    public function history(int $id, array $user): array
    {
        $this->detail($id, $user);
        return $this->query('SELECT h.*,u.first_name,u.last_name FROM kpi_history h LEFT JOIN users u ON u.svp_user_id=h.actor_id WHERE h.kpi_id=? ORDER BY h.version DESC LIMIT 100', [$id])->fetchAll();
    }
    public function listing(array $user, string $period, $requestedDepartment = null): array
    {
        KpiPolicy::period($period);
        if (!KpiPolicy::allows($user)) throw new RuntimeException('ไม่มีสิทธิ์เข้า KPI');
        $departmentId = KpiPolicy::department($user, $requestedDepartment);
        $departments = $this->departments($user);
        $where = 'k.period=? AND k.user_id IS NULL';
        $params = [$period];
        if ($departmentId !== null) {
            $where .= ' AND k.department_id=?';
            $params[] = $departmentId;
        }
        $rows = $this->query('SELECT k.*,d.svp_department_name,r.actual,r.note,r.version,r.updated_at FROM kpi_definitions k LEFT JOIN department d ON d.svp_department_id=k.department_id LEFT JOIN kpi_results r ON r.kpi_id=k.id WHERE ' . $where . ' ORDER BY k.department_id,k.id', $params)->fetchAll();
        $auto = $this->automatic($period, $rows);
        $summaries = [];
        foreach ($departments as $department) {
            $id = (int)$department['svp_department_id'];
            if ($departmentId !== null && $id !== $departmentId) continue;
            $summaries[$id . ':0'] = ['department_id' => $id, 'label' => $department['svp_department_name'], 'total' => 0, 'filled' => 0, 'weighted' => 0, 'weight' => 0];
        }
        foreach ($rows as &$row) {
            if ($row['source'] !== 'manual') {
                $row['actual'] = $auto[$row['department_id']][$row['source']] ?? null;
            }
            $row['score'] = KpiPolicy::score($row['actual'] === null ? null : (float)$row['actual'], (float)$row['target'], $row['direction']);
            $scope = $row['department_id'] . ':' . ($row['user_id'] ?? 0);
            if (!isset($summaries[$scope])) $summaries[$scope] = ['department_id' => (int)$row['department_id'], 'label' => $row['svp_department_name'], 'total' => 0, 'filled' => 0, 'weighted' => 0, 'weight' => 0];
            $s = &$summaries[$scope];
            $s['total']++;
            if ($row['score'] !== null) {
                $s['filled']++;
                $s['weighted'] += $row['score'] * (float)$row['weight'];
                $s['weight'] += (float)$row['weight'];
            }
            unset($s);
        }
        unset($row);
        return compact('rows', 'summaries', 'departments', 'departmentId');
    }
    /** Aggregate only the sources requested by visible department definitions. */
    private function automatic(string $period, array $rows): array
    {
        $start = $period . '-01';
        if ($start > Portal::today()) return [];
        $end = (new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        $needed = $results = [];
        foreach ($rows as $row) {
            $group = match ($row['source']) {
                'pm_completed', 'pm_success_rate' => 'legacy',
                'pm_it_approved' => 'it',
                'tickets_resolved', 'repair_hours' => 'repairs',
                default => null,
            };
            if ($group === null) continue;
            $department = (int)$row['department_id'];
            $needed[$group][$department] = $department;
            // With no observations counts are zero, rates and averages remain pending.
            $results[$department][$row['source']] = in_array($row['source'], ['pm_success_rate', 'repair_hours'], true) ? null : 0.0;
        }
        foreach ($needed as $group => $ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            // Each record is attributed to the current department of its performer.
            $sql = match ($group) {
                'legacy' => "SELECT u.svp_department_id, COUNT(*) AS total,
                                    SUM(CASE WHEN r.result_status='completed' THEN 1 ELSE 0 END) AS completed
                             FROM pm_record r JOIN users u ON u.svp_user_id=r.performed_by
                             WHERE r.performed_date>=? AND r.performed_date<?",
                'it' => "SELECT u.svp_department_id, COUNT(*) AS total
                         FROM pm_record_it r JOIN users u ON u.svp_user_id=r.inspector_id
                         WHERE r.inspection_date>=? AND r.inspection_date<? AND r.status='approved'",
                // Select the first resolution before applying the month or department filter.
                'repairs' => "SELECT u.svp_department_id, COUNT(*) AS total,
                                     AVG(TIMESTAMPDIFF(SECOND,w.created_at,e.created_at)/3600.0) AS hours
                              FROM work_items w
                              JOIN (SELECT work_id,MIN(id) AS event_id FROM work_events
                                    WHERE action='resolve' GROUP BY work_id) first_event ON first_event.work_id=w.id
                              JOIN work_events e ON e.id=first_event.event_id
                              JOIN users u ON u.svp_user_id=e.actor_id
                              WHERE e.created_at>=? AND e.created_at<? AND e.created_at>=w.created_at AND w.kind='ticket'",
            };
            $sql .= " AND u.svp_department_id IN ($placeholders) GROUP BY u.svp_department_id";
            foreach ($this->query($sql, array_merge([$start, $end], $ids)) as $row) {
                $department = (int)$row['svp_department_id'];
                $results[$department] = array_replace($results[$department], match ($group) {
                    'legacy' => ['pm_completed' => (float)$row['completed'], 'pm_success_rate' => $row['completed'] / $row['total'] * 100],
                    'it' => ['pm_it_approved' => (float)$row['total']],
                    'repairs' => ['tickets_resolved' => (float)$row['total'], 'repair_hours' => $row['hours'] === null ? null : (float)$row['hours']],
                });
            }
        }
        return $results;
    }
}
