<?php
final class PmITView
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string)$value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    public static function csrf(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::e(Session::csrfToken()) . '">';
    }
    public static function label(mixed $status): string
    {
        return [
            'active' => 'ใช้งาน',
            'inactive' => 'ปิดใช้งาน',
            'draft' => 'ฉบับร่าง',
            'published' => 'เผยแพร่แล้ว',
            'retired' => 'เลิกใช้',
            'scheduled' => 'จัดแผนแล้ว',
            'cancelled' => 'ยกเลิก',
            'pending' => 'รอตรวจ',
            'in_progress' => 'กำลังตรวจ',
            'completed' => 'เสร็จแล้ว',
            'incomplete' => 'ยังไม่เสร็จ',
            'submitted' => 'รออนุมัติ',
            'approved' => 'อนุมัติ / ปิดงาน',
            'rejected' => 'ส่งกลับแก้ไข',
            'normal' => 'ผ่าน',
            'abnormal' => 'ไม่ผ่าน',
            'na' => 'N/A',
            'device' => 'รายอุปกรณ์',
            'device_type' => 'ตามประเภท'
        ][$status ?? ''] ?? (string)$status;
    }
    public static function field(string $key, string $label, mixed $value = '', string $type = 'text', array $choices = [], bool $required = true, int $max = 255): void
    {
        $e = [self::class, 'e'];
        $id = 'pm_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $key);
        echo '<div class="mb-3"><label class="form-label" for="' . $id . '">' . $e($label) . ($required ? ' <span class="text-danger">*</span>' : '') . '</label>';
        $attrs = ' id="' . $id . '" name="' . $e($key) . '" class="form-control"' . ($required ? ' required' : '');
        if ($type === 'textarea') echo '<textarea' . $attrs . ' rows="3" maxlength="' . $max . '">' . $e($value) . '</textarea>';
        elseif ($type === 'select') {
            echo '<select' . $attrs . '><option value="">— เลือก —</option>';
            foreach ($choices as $k => $v) echo '<option value="' . $e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . $e($v) . '</option>';
            echo '</select>';
        } else echo '<input' . $attrs . ' type="' . $e($type) . '" value="' . $e($value) . '"' . ($type === 'number' ? ' min="1" step="1"' : ' maxlength="' . $max . '"') . '>';
        echo '</div>';
    }
}
