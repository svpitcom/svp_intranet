<?php
final class UserPhotos
{
    public const FOLDER = BASE_PATH . '/uploads/user_photos';

    public static function primary(array $user): int
    {
        for ($slot = 1; $slot <= 3; $slot++) {
            if (!empty($user["photo_$slot"])) return $slot;
        }
        return 0;
    }

    public static function url(array $user, int $slot): string
    {
        return APP_URL . '/users/' . (int)$user['svp_user_id'] . '/photos/' . $slot
            . '?v=' . substr(hash('sha256', $user["photo_$slot"]), 0, 12);
    }

    public static function canView(array $viewer, array $user, int $slot): bool
    {
        return $slot >= 1 && $slot <= 3 && !empty($user["photo_$slot"])
            && ($slot === self::primary($user) || $viewer['user_role'] === 'admin'
                || (int)$viewer['svp_user_id'] === (int)$user['svp_user_id']);
    }

    // Change the account and its photo references together. Retire old files only after commit.
    public static function save(?int $id, array $data, bool $delete = false): void
    {
        $db = Database::connect();
        $new = $retired = [];
        try {
            if (!$delete) {
                foreach (array_keys($_FILES) as $field) {
                    if (!in_array($field, ['photo_1','photo_2','photo_3'], true)) {
                        throw new DomainException('อัปโหลดรูปผู้ใช้ได้สูงสุด 3 รูป');
                    }
                }
                for ($slot = 1; $slot <= 3; $slot++) {
                    $key = "photo_$slot";
                    $file = FileUploader::uploadImage($key, self::FOLDER);
                    if ($file) $new[$key] = $file['stored_path'];
                    elseif (!empty($_POST["remove_$key"])) $new[$key] = null;
                }
            }
            $db->beginTransaction();
            $users = new User();
            if ($id === null) {
                $users->insert($data + $new);
            } else {
                $stmt = $db->prepare('SELECT photo_1,photo_2,photo_3 FROM users WHERE svp_user_id=? FOR UPDATE');
                $stmt->execute([$id]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$existing) throw new DomainException('ไม่พบผู้ใช้');
                $retired = $delete ? $existing : array_intersect_key($existing, $new);
                if ($delete) $users->delete($id);
                elseif ($data || $new) $users->update($id, $data + $new);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            foreach ($new as $name) FileUploader::discardImage(self::FOLDER, $name);
            throw $e;
        }
        foreach ($retired as $name) FileUploader::discardImage(self::FOLDER, $name);
    }
}
