<?php
final class PmUserReply extends Model
{
    public function notice(int $id, int $user, bool $lock = false): array
    {
        $row = $this->query('SELECT n.*,r.status,r.record_no,r.inspector_id
            FROM portal_notifications n JOIN pm_record_it r ON r.pm_record_it_id=n.pm_record_id
            WHERE n.id=? AND n.user_id=? AND n.pm_response_to IS NULL AND n.work_id=0'
            . ($lock && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : ''), [$id,$user])->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('ไม่พบผลตรวจสำหรับบัญชีนี้');
        return $row;
    }

    public function history(int $record): array
    {
        return $this->query('SELECT n.pm_reply,n.pm_reply_name,n.pm_reply_at,n.pm_withdrawn,n.user_id,
            u.first_name,u.last_name FROM portal_notifications n LEFT JOIN users u ON u.svp_user_id=n.user_id
            WHERE n.pm_record_id=? AND n.pm_response_to IS NULL ORDER BY n.id DESC', [$record])->fetchAll(PDO::FETCH_ASSOC);
    }

    /** History is newest first. Only a current, answered notice confirms a user response. */
    public static function acknowledgements(array $record, array $history): array
    {
        $manual = trim((string)($record['user_acknowledged_by'] ?? ''));
        $confirmed = '';
        $label = 'ยังไม่ได้ส่งให้ผู้ใช้';
        foreach ($history as $notice) {
            if ($notice['pm_withdrawn']) continue;
            if (!in_array($record['status'], ['submitted','approved'], true)) break;
            $label = 'รอตอบกลับ';
            if ($notice['pm_reply_at']) {
                $confirmed = trim((string)$notice['pm_reply_name']) ?: 'ID '.$notice['user_id'];
                $label = $confirmed.' · '.$notice['pm_reply_at'];
            }
            break;
        }
        return compact('manual', 'confirmed', 'label');
    }

    public function send(int $id, array $user, string $text): void
    {
        $text = trim($text);
        if (mb_strlen($text)>1000) throw new DomainException('กรุณาระบุข้อความไม่เกิน 1,000 ตัวอักษร');
        $actor = (int)$user['svp_user_id'];
        $this->db->beginTransaction();
        try {
            $row = $this->notice($id,$actor,true);
            $name = mb_substr(trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')),0,150) ?: 'ID '.$actor;
            if ($row['pm_reply_at'] || $row['pm_withdrawn'] || !in_array($row['status'],['submitted','approved'],true)) {
                throw new DomainException('รายการนี้ตอบกลับแล้วหรือถูกส่งกลับแก้ไข');
            }
            $record = (int)$row['pm_record_id'];
            $now = Portal::now();
            $this->query('UPDATE portal_notifications SET pm_reply=?,pm_reply_name=?,pm_reply_at=?,read_at=COALESCE(read_at,?) WHERE id=?',
                [$text,$name,$now,$now,$id]);
            // Keep the form entry independent. The notification owns the user's actual response.
            $message = $name.' รับทราบผล PM '.$row['record_no'].($text !== '' ? ' และส่งข้อความตอบกลับ' : '');
            $this->query('INSERT INTO portal_notifications(user_id,work_id,message,created_at,pm_record_id,pm_response_to)
                VALUES (?,0,?,?,?,?)', [$row['inspector_id'],mb_substr($message,0,255),$now,$record,$id]);
            (new PmAuditLog($this->db))->log('record',$record,'user_reply',null,['notification_id'=>$id,'name'=>$name,'reply'=>$text],$actor);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
