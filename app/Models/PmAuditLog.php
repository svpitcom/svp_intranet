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
    public function rejection(int $record): string
    {
        $v = $this->query("SELECT new_values FROM pm_audit_logs WHERE entity_type='record' AND entity_id=? AND action='reject' ORDER BY pm_audit_log_id DESC LIMIT 1", [$record])->fetchColumn();
        return $v ? (json_decode($v, true)['reason'] ?? '') : '';
    }
    public function update(int $id, array $data, string $pk = ''): bool
    {
        throw new DomainException('Audit Log อ่านอย่างเดียว');
    }
}
