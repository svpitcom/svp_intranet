<?php
/** Read-only PM IT summary, scoped to current device assignments. */
final class ProfileMaintenance extends Model
{
    public function forUser(int $userId, string $today): array
    {
        $summary = [];
        $records = $this->query(
            "SELECT r.eq_device_id, r.record_no, r.inspection_date, r.template_revision_snapshot,
                    t.frequency_days,
                    (SELECT COUNT(*) FROM pm_record_items i WHERE i.pm_record_it_id = r.pm_record_it_id
                     AND i.result = 'abnormal') AS issues
             FROM device d
             JOIN pm_record_it r ON r.eq_device_id = d.svp_device_id
             LEFT JOIN pm_it_templates t ON t.pm_it_template_id = r.pm_it_templates_id
             WHERE d.svp_user_id = ? AND d.is_active = 1 AND r.status = 'approved'
             ORDER BY r.inspection_date DESC, r.pm_record_it_id DESC",
            [$userId]
        );
        foreach ($records as $record) {
            $summary[$record['eq_device_id']]['history'][] = $record;
        }

        $plans = $this->query(
            "SELECT s.eq_device_id, s.scheduled_date, s.due_date, s.status
             FROM device d
             JOIN pm_schedule_it s ON s.eq_device_id = d.svp_device_id
             JOIN pm_schedule_batches b ON b.pm_schedule_batch_id = s.pm_schedule_batch_id
             WHERE d.svp_user_id = ? AND d.is_active = 1 AND b.status = 'scheduled'
               AND s.status IN ('pending','in_progress')
             ORDER BY s.scheduled_date, s.pm_schedule_it_id",
            [$userId]
        );
        foreach ($plans as $plan) {
            $id = $plan['eq_device_id'];
            if ($plan['status'] === 'in_progress' || $plan['scheduled_date'] < $today) {
                $summary[$id]['open'][] = $plan;
            } else {
                $summary[$id]['next'] ??= $plan['scheduled_date'];
            }
        }
        foreach ($summary as $id => $data) {
            $last = $data['history'][0] ?? null;
            $days = (int)($last['frequency_days'] ?? 0);
            if (empty($data['next']) && empty($data['open']) && $days > 0) {
                $summary[$id]['estimate'] = (new DateTimeImmutable($last['inspection_date']))
                    ->modify("+$days days")->format('Y-m-d');
            }
        }
        return $summary;
    }
}
