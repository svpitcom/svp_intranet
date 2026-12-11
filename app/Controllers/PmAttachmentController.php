<?php
class PmAttachmentController extends PmITController
{
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    public function store(int $id): void
    {
        $this->change(function () use ($id) {
            $wf = $this->wf();
            $bundle = $wf->record($id);
            if (!$bundle['editable']) throw new DomainException('งานนี้แนบไฟล์ไม่ได้', 403);
            $file = $_FILES['attachment'] ?? null;
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new DomainException('อัปโหลดไม่สำเร็จ กรุณาเลือกไฟล์และตรวจสอบขนาด');
            $size = filesize($file['tmp_name']);
            if (!$size || $size > 10485760) throw new DomainException('ไฟล์ต้องมีขนาดไม่เกิน 10 MB');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset(self::MIME[$mime])) throw new DomainException('รองรับเฉพาะ JPEG, PNG และ PDF');
            $dir = BASE_PATH . '/storage/pm_it';
            if (!is_dir($dir) && !mkdir($dir, 0770, true)) throw new RuntimeException('สร้างที่เก็บไฟล์ไม่สำเร็จ');
            $name = bin2hex(random_bytes(24)) . '.' . self::MIME[$mime];
            $path = $dir . '/' . $name;
            if (!move_uploaded_file($file['tmp_name'], $path)) throw new RuntimeException('จัดเก็บไฟล์ไม่สำเร็จ');
            try {
                return $wf->attach($id, [
                    'file_name' => mb_substr(basename(str_replace('\\', '/', $file['name'])), 0, 255),
                    'file_path' => $name,
                    'file_size' => $size,
                    'mime_type' => $mime
                ]);
            } catch (Throwable $e) {
                unlink($path);
                throw $e;
            }
        }, '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
    public function download(int $id): void
    {
        $this->read(function () use ($id) {
            $a = $this->wf()->attachments->requireRow($id);
            if (!preg_match('/^[a-f0-9]{48}\.(jpg|png|pdf)$/D', $a['file_path'])) throw new DomainException('รูปแบบที่เก็บไฟล์ไม่รองรับ', 404);
            $path = BASE_PATH . '/storage/pm_it/' . $a['file_path'];
            if (!is_file($path)) throw new DomainException('ไม่พบไฟล์หลักฐาน', 404);
            header('Content-Type: application/octet-stream');
            header('X-Content-Type-Options: nosniff');
            header("Content-Disposition: attachment; filename=\"pm-evidence-" . $id . "\"; filename*=UTF-8''" . rawurlencode($a['file_name']));
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: private, no-store');
            readfile($path);
        });
    }
}
