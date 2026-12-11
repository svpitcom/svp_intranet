<?php
class PmAttachment extends PmITModel
{
    protected string $table = 'pm_attachments';
    protected string $primaryKey = 'pm_attachment_id';
    protected array $fields = ['pm_record_it_id', 'file_name', 'file_path', 'mime_type', 'file_size', 'uploaded_by'];
    public function forRecord(int $id): array
    {
        return $this->rows('SELECT * FROM pm_attachments WHERE pm_record_it_id=? ORDER BY pm_attachment_id', [$id]);
    }
}
