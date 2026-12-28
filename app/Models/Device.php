<?php

class Device extends Model
{
    protected string $table = 'device';

    /** ส่วน FROM/JOIN ที่ใช้ร่วมกัน (แผนกดึงผ่าน users) */
    private const FROM_JOINS = "FROM device dv
        LEFT JOIN device_type dt ON dt.svp_device_type_id = dv.svp_device_type_id
        LEFT JOIN users u ON u.svp_user_id = dv.svp_user_id
        LEFT JOIN department d ON d.svp_department_id = u.svp_department_id";

    private const SELECT_COLUMNS = "dv.svp_device_id, dv.svp_device_name, dv.brand_name, dv.model_name,
        dv.serial_number, dv.is_active,
        dt.svp_device_type_name AS device_type_name,
        u.first_name, u.last_name,
        u.svp_department_id,
        d.svp_department_name";

    public const SORT_SQL = [
        'svp_device_id' => 'dv.svp_device_id',
        'svp_device_name' => 'dv.svp_device_name',
        'brand_name' => 'dv.brand_name',
        'is_active' => 'dv.is_active',
        'device_type_name' => 'dt.svp_device_type_name',
        'svp_department_name' => 'd.svp_department_name',
    ];

    // The deployed registry has no asset_group. Use the same classification for lists and legacy PM.
    public const GROUP_SQL = "CASE
        WHEN LOWER(TRIM(dt.svp_device_type_name)) IN
            ('desktop','desktops','laptop','notebook','smartphone','monitor','speaker','projector',
             'printer','router','switch','wi-fi access point','firewall','ups','hub usb') THEN 'it'
        WHEN LOWER(TRIM(dt.svp_device_type_name)) IN ('machine','machines','เครื่องจักร') THEN 'machine'
        ELSE 'unclassified' END";

    public static function groupFilter(mixed $value): string
    {
        return in_array($value, ['it', 'machine', 'unclassified'], true) ? $value : '';
    }

    public static function editToken(array $row): string
    {
        $keys = [
            'svp_device_id',
            'svp_device_name',
            'brand_name',
            'model_name',
            'serial_number',
            'svp_device_type_id',
            'svp_user_id',
            'location_name',
            'is_active'
        ];
        return hash('sha256', json_encode(array_map(static fn($k) => $row[$k] ?? null, $keys), JSON_THROW_ON_ERROR));
    }

    public function updateCurrent(int $id, array $data, string $token): bool
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $row = $this->query('SELECT * FROM device WHERE svp_device_id=?' . $lock, [$id])->fetch();
            if (!$row || !hash_equals(self::editToken($row), $token)) {
                $this->db->rollBack();
                return false;
            }
            $saved = $this->update($id, $data);
            $this->db->commit();
            return $saved;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function activeForUser(int $userId): array
    {
        return $this->query(
            'SELECT dv.svp_device_id, dv.svp_device_name, dv.brand_name, dv.model_name,
                    dv.serial_number, dv.location_name, dt.svp_device_type_name
             FROM device dv
             LEFT JOIN device_type dt ON dt.svp_device_type_id = dv.svp_device_type_id
             WHERE dv.svp_user_id = ? AND dv.is_active = 1
             ORDER BY dv.svp_device_name, dv.svp_device_id',
            [$userId]
        )->fetchAll();
    }

    public function findByDeviceId(int $id): ?array
    {
        return $this->find($id, 'svp_device_id');
    }

    public function allWithDevice(): array
    {
        $sql = "SELECT " . self::SELECT_COLUMNS . ", dv.svp_device_type_id, dv.svp_user_id, " . self::GROUP_SQL . " AS asset_group
                " . self::FROM_JOINS . "
                ORDER BY dv.svp_device_name";
        return $this->query($sql)->fetchAll();
    }

    public function insert(array $data): int
    {
        self::checkDeviceFields($data);
        return parent::insert($data);
    }

    private static function checkDeviceFields(array $data): void
    {
        if (array_key_exists('asset_group', $data)) {
            throw new RuntimeException('กลุ่มอุปกรณ์กำหนดจากประเภทอุปกรณ์ กรุณาลงทะเบียนเครื่องจักรในเมนูเครื่องจักร');
        }
    }

    public function update(int $id, array $data, string $pk = 'svp_device_id'): bool
    {
        self::checkDeviceFields($data);
        return parent::update($id, $data, $pk);
    }

    public function delete(int $id, string $pk = 'svp_device_id'): bool
    {
        return parent::delete($id, $pk);
    }

    /** นับจำนวนอุปกรณ์ทั้งหมด (ใช้คำนวณจำนวนหน้า) */
    public function countAll(string $search = '', string $group = ''): int
    {
        [$where, $params] = $this->searchClause($search, $group);
        return (int) $this->query("SELECT COUNT(*) " . self::FROM_JOINS . " {$where}", $params)->fetchColumn();
    }

    private function searchClause(string $search, string $group): array
    {
        $tokens = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $groups = $params = [];
        if ($group !== '') {
            $groups[] = self::GROUP_SQL . ' = :asset_group';
            $params['asset_group'] = $group;
        }

        $columns = [
            'dv.svp_device_name',
            'dv.brand_name',
            'dv.model_name',
            'dv.serial_number',
            'dt.svp_device_type_name',
            'd.svp_department_name',
            'u.first_name',
            'u.last_name',
        ];

        foreach ($tokens as $tokenIndex => $token) {
            $conditions = [];
            foreach ($columns as $columnIndex => $column) {
                $name = 'search_' . $tokenIndex . '_' . $columnIndex;
                $conditions[] = "{$column} LIKE :{$name} ESCAPE '!'";
                $params[$name] = '%' . strtr($token, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            }
            $groups[] = '(' . implode(' OR ', $conditions) . ')';
        }

        return [$groups ? 'WHERE ' . implode(' AND ', $groups) : '', $params];
    }

    /**
     * ดึงรายการอุปกรณ์แบบแบ่งหน้า พร้อม sort
     * $page เริ่มที่ 1, $perPage = จำนวนแถวต่อหน้า
     */
    public function paginate(int $page = 1, int $perPage = 10, string $sort = 'svp_device_id', string $dir = 'asc', string $search = '', string $group = ''): array
    {
        $dir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $sortColumn = self::SORT_SQL[$sort] ?? self::SORT_SQL['svp_device_id'];

        [$where, $params] = $this->searchClause($search, $group);
        $sql = "SELECT " . self::SELECT_COLUMNS . ", " . self::GROUP_SQL . " AS asset_group
                " . self::FROM_JOINS . "
                {$where}
                ORDER BY {$sortColumn} {$dir}, dv.svp_device_id ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
