ALTER TABLE portal_notifications
    ADD COLUMN IF NOT EXISTS pm_record_id BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS pm_response_to BIGINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS pm_reply VARCHAR(1000) NULL,
    ADD COLUMN IF NOT EXISTS pm_reply_name VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS pm_reply_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS pm_withdrawn TINYINT NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS notification_pm (pm_record_id,id);

-- Link only legacy summaries whose recipient matches the submission audit.
UPDATE portal_notifications n
JOIN pm_record_it r ON BINARY r.record_no=BINARY SUBSTRING_INDEX(n.message,' ',-1)
JOIN pm_audit_logs a ON a.entity_type='record' AND a.entity_id=r.pm_record_it_id AND a.action='submit'
SET n.pm_record_id=r.pm_record_it_id
WHERE n.work_id=0 AND n.pm_record_id IS NULL AND n.message LIKE 'ผล PM %'
  AND JSON_VALUE(a.new_values,'$.notified_user_id')=n.user_id;
