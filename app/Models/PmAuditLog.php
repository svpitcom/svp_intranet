<?php
class PmAuditLog extends PmITModel
{
    protected string $table = 'pm_audit_logs';
    protected string $primaryKey = 'pm_audit_log_id';
    protected array $fields = ['entity_type', 'entity_id', 'action', 'old_values', 'new_values', 'performed_by'];
    public function listing(): array
    {
        return $this->all();
    }
    public function log(string $entity, int $id, string $action, ?array $before, array $after, int $actor): void
    {
        $json = static fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->insert(['entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'old_values' => $before === null ? null : $json($before), 'new_values' => $json($after), 'performed_by' => $actor]);
    }
    public function latestSubmission(int $record): int
    {
        return (int)$this->query("SELECT pm_audit_log_id FROM pm_audit_logs
            WHERE entity_type='record' AND entity_id=? AND action='submit'
            ORDER BY pm_audit_log_id DESC LIMIT 1", [$record])->fetchColumn();
    }
    public function reportSnapshot(int $record): array
    {
        $entries = $this->query("SELECT action, new_values FROM pm_audit_logs
            WHERE entity_type='record' AND entity_id=? AND action IN ('start','approve')
            ORDER BY pm_audit_log_id", [$record]);
        $snapshot = [];
        foreach ($entries as $entry) {
            $data = json_decode($entry['new_values'] ?? '', true);
            $keys = $entry['action'] === 'start' ? ['serial','inspector'] : ['manager'];
            foreach ($keys as $key) {
                if (isset($data['report'][$key]) && is_string($data['report'][$key])) {
                    $snapshot[$key] = $data['report'][$key];
                }
            }
        }
        return $snapshot;
    }
    public function rejection(int $record): array
    {
        $row = $this->query("SELECT r.new_values, EXISTS (
                SELECT 1 FROM pm_audit_logs s WHERE s.entity_type='record' AND s.entity_id=r.entity_id
                AND s.action='save' AND s.pm_audit_log_id>r.pm_audit_log_id
            ) AS saved_again
            FROM pm_audit_logs r WHERE r.entity_type='record' AND r.entity_id=? AND r.action='reject'
            ORDER BY r.pm_audit_log_id DESC LIMIT 1", [$record])->fetch(PDO::FETCH_ASSOC);
        return [
            'reason' => json_decode($row['new_values'] ?? '', true)['reason'] ?? '',
            'saved_again' => !empty($row['saved_again']),
        ];
    }
    public function update(int $id, array $data, string $pk = ''): bool
    {
        throw new DomainException('Audit Log อ่านอย่างเดียว');
    }
}
