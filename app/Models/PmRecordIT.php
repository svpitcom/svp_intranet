<?php
class PmRecordIT extends PmITModel
{
    protected string $table = 'pm_record_it';
    protected string $primaryKey = 'pm_record_it_id';
    protected array $fields = ['record_no', 'pm_schedule_it_id', 'eq_device_id', 'pm_it_templates_id', 'device_code_snapshot', 'device_name_snapshot', 'device_type_snapshot', 'department_snapshot', 'template_revision_snapshot', 'inspector_id', 'inspection_date', 'start_time', 'end_time', 'total_minutes', 'manager_id', 'user_acknowledged_by', 'status', 'approved_by', 'approved_at'];
    public function listing(): array
    {
        return $this->rows('SELECT * FROM pm_record_it ORDER BY inspection_date DESC,pm_record_it_id DESC');
    }
    /** Share date and status predicates with the full Excel export. */
    private function criteria(array $filter): array
    {
        PmITReport::validateFilter($filter);
        $conditions = [];
        $params = [];
        foreach (['status'=>'status = ?', 'from'=>'inspection_date >= ?', 'to'=>'inspection_date <= ?'] as $key=>$sql) {
            if (!empty($filter[$key])) {
                $conditions[] = $sql;
                $params[] = $filter[$key];
            }
        }
        if (!empty($filter['batch_id'])) {
            $conditions[] = 'pm_schedule_it_id IN (SELECT pm_schedule_it_id FROM pm_schedule_it WHERE pm_schedule_batch_id = ?)';
            $params[] = (int)$filter['batch_id'];
        }
        return [$conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    public function reportRows(array $filter, ?int $requestedPage = null): array
    {
        [$where, $params] = $this->criteria($filter);
        $sql = 'SELECT * FROM pm_record_it' . $where . ' ORDER BY inspection_date DESC, pm_record_it_id DESC';
        $q = trim($filter['q'] ?? '');
        if ($requestedPage === null) {
            $rows = $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
            return $q === '' ? $rows : PmITReport::filter($rows, ['q'=>$q]);
        }

        $statuses = $this->query('SELECT DISTINCT status FROM pm_record_it ORDER BY status')->fetchAll(PDO::FETCH_COLUMN);
        $page = max(1, $requestedPage);
        $size = 50;
        if ($q === '') {
            $total = (int)$this->query('SELECT COUNT(*) FROM pm_record_it' . $where, $params)->fetchColumn();
            $page = min($page, max(1, (int)ceil($total / $size)));
            $offset = ($page - 1) * $size;
            $rows = $this->query($sql . " LIMIT $size OFFSET $offset", $params)->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Match Thai and cross-column searches exactly like exports. Bound memory for large histories.
            $total = 0;
            $rows = $last = [];
            for ($offset = 0; ; $offset += 250) {
                $chunk = $this->query($sql . " LIMIT 250 OFFSET $offset", $params)->fetchAll(PDO::FETCH_ASSOC);
                foreach (PmITReport::filter($chunk, ['q'=>$q]) as $row) {
                    if ($total % $size === 0) $last = [];
                    $last[] = $row;
                    if (intdiv($total, $size) + 1 === $page) $rows[] = $row;
                    ++$total;
                }
                if (count($chunk) < 250) break;
            }
            if (!$rows) {
                $rows = $last;
                $page = max(1, (int)ceil($total / $size));
            }
        }
        return compact('rows', 'total', 'page', 'statuses');
    }

    public function forSchedule(int $id): ?array
    {
        return $this->query('SELECT * FROM pm_record_it WHERE pm_schedule_it_id=? ORDER BY pm_record_it_id LIMIT 1', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function afterDate(int $template, string $date): bool
    {
        return (bool)$this->query('SELECT 1 FROM pm_record_it WHERE pm_it_templates_id=? AND inspection_date>?' . $this->lockSql($this->db->inTransaction()), [$template, $date])->fetchColumn();
    }
}
