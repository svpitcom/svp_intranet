<?php

/** Read-only adapter to existing device and personnel tables. */
class PmITDeviceLookup
{
    public function __construct(private PDO $db) {}
    private function q(string $sql, array $p = []): PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s;
    }
    private function lock(bool $lock): string
    {
        return $lock && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }
    public function device(int $id, bool $lock = false): array
    {
        $d = $this->q('SELECT * FROM device WHERE svp_device_id=?' . $this->lock($lock), [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$d) throw new DomainException('ไม่พบอุปกรณ์');
        return $d;
    }
    public function recipient(int $deviceId, bool $lock = false): ?array
    {
        return $this->q('SELECT u.svp_user_id,u.first_name,u.last_name
            FROM device d JOIN users u ON u.svp_user_id=d.svp_user_id
            WHERE d.svp_device_id=? AND d.is_active=1 AND u.is_active=1' . $this->lock($lock),
            [$deviceId])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function type(int $id, bool $lock = false): array
    {
        $d = $this->q('SELECT * FROM device_type WHERE svp_device_type_id=?' . $this->lock($lock), [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$d) throw new DomainException('ไม่พบประเภทอุปกรณ์');
        return $d;
    }
    public function targets(int $type, ?int $id = null): array
    {
        return $this->q('SELECT * FROM device WHERE is_active=1 AND svp_device_type_id=?' . ($id ? ' AND svp_device_id=?' : '') . ' ORDER BY svp_device_id' . $this->lock(true), $id ? [$type, $id] : [$type])->fetchAll(PDO::FETCH_ASSOC);
    }
    public function user(int $id): array
    {
        $u = $this->q('SELECT * FROM users WHERE svp_user_id=?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$u) throw new DomainException('ไม่พบผู้ใช้');
        return $u;
    }
    public function department(array $device): string
    {
        if (empty($device['svp_user_id'])) return '';
        return (string)($this->q('SELECT d.svp_department_name FROM users u LEFT JOIN department d ON d.svp_department_id=u.svp_department_id WHERE u.svp_user_id=?', [$device['svp_user_id']])->fetchColumn() ?: '');
    }
    public function options(array $needed = ['types','devices','users']): array
    {
        $sql = [
            'types' => 'SELECT svp_device_type_id,svp_device_type_name FROM device_type ORDER BY svp_device_type_name',
            'devices' => 'SELECT svp_device_id,svp_device_type_id,svp_device_name FROM device WHERE is_active=1 ORDER BY svp_device_name',
            'users' => "SELECT svp_user_id,first_name,last_name FROM users WHERE is_active=1 AND (user_role='admin' OR svp_department_id=2) ORDER BY first_name"
        ];
        $options = [];
        foreach ($needed as $key) $options[$key] = $this->q($sql[$key])->fetchAll(PDO::FETCH_ASSOC);
        return $options;
    }
}
