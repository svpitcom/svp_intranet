<?php

/** Shared persistence for PM IT; Workflow owns validation and transactions. */
abstract class PmITModel extends Model
{
    protected string $primaryKey;
    protected array $fields = [];
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connect();
    }
    protected function lockSql(bool $lock): string
    {
        return $lock && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }
    public function find(int $id, string $pk = ''): ?array
    {
        if ($pk !== '' && $pk !== $this->primaryKey) throw new InvalidArgumentException('Invalid PM key');
        return parent::find($id, $this->primaryKey);
    }
    public function requireRow(int $id, bool $lock = false): array
    {
        $row = $this->query("SELECT * FROM {$this->table} WHERE {$this->primaryKey}=?" . $this->lockSql($lock), [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('ไม่พบข้อมูล PM', 404);
        return $row;
    }
    private function validateFields(array $data): void
    {
        if (!$data || array_diff(array_keys($data), $this->fields)) throw new InvalidArgumentException('Unknown fields for ' . $this->table);
    }
    public function insert(array $data): int
    {
        $this->validateFields($data);
        return parent::insert($data);
    }
    public function update(int $id, array $data, string $pk = ''): bool
    {
        if ($pk !== '' && $pk !== $this->primaryKey) throw new InvalidArgumentException('Invalid PM key');
        $this->validateFields($data);
        return parent::update($id, $data, $this->primaryKey);
    }
    public function delete(int $id, string $pk = ''): bool
    {
        throw new DomainException('ไม่อนุญาตให้ลบประวัติ PM ใช้การยกเลิกหรือปิดใช้งานแทน');
    }
    public function all(string $orderBy = ''): array
    {
        if ($orderBy !== '' && $orderBy !== $this->primaryKey) throw new InvalidArgumentException('Invalid PM sort');
        return $this->rows("SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} DESC");
    }
    protected function rows(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }
}
