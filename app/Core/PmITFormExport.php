<?php
final class PmITFormExport
{
    public static function sections(array $answers): array
    {
        $groups = ['checks' => [], 'safety' => []];
        foreach ($answers as $answer) {
            $safety = preg_match('/ความปลอดภัย|\bsafety\b/iu', $answer['section_snapshot'] ?? '');
            $groups[$safety ? 'safety' : 'checks'][] = $answer;
        }
        return $groups;
    }

    public static function build(array $bundle): string
    {
        $r = $bundle['record'];
        $groups = self::sections($bundle['answers']);
        $groups['work'] = $bundle['operations'];
        $minutes = $r['total_minutes'] === null ? '—' : $r['total_minutes'] . ' นาที';
        $ack = PmUserReply::acknowledgements($r, $bundle['replies'] ?? []);
        $values = [
            'C5' => $r['device_name_snapshot'],
            'C6' => $bundle['serial'],
            'C7' => $r['department_snapshot'],
            'C8' => date('d/m/Y', strtotime($r['inspection_date'])),
            'K6' => $bundle['manager'],
            'L6' => $bundle['inspector'],
            'A9' => 'เวลาที่ตรวจสอบ จาก ' . substr($r['start_time'] ?? '', 0, 5) . ' ถึง ' . substr($r['end_time'] ?? '', 0, 5) . ' น.',
            'F9' => 'รวม ' . $minutes . "\nชื่อที่บันทึกในแบบฟอร์ม " . ($ack['manual'] ?: '—')
                . "\nผู้ตอบรับในระบบรอบนี้ " . $ack['label'],
        ];
        $merges = ['C5:J5', 'C6:J6', 'C7:J7', 'C8:J8', 'K6:K8', 'L6:L8', 'A9:E9', 'F9:J9'];
        $ackLines = array_sum(array_map(static fn($s) => max(1, ceil(mb_strlen($s) / 38)), explode("\n", $values['F9'])));
        $heights = [5 => 45, 6 => 32, 7 => 26, 8 => 24, 9 => 6 + 18 * $ackLines];
        $offset = 0;
        $extra = [];
        foreach (['checks' => [12, 50], 'work' => [53, 57], 'safety' => [60, 77]] as $kind => [$start, $end]) {
            $count = max($end - $start + 1, count($groups[$kind]));
            $extra[$end] = $count - ($end - $start + 1);
            for ($n = 0; $n < $count; $n++) {
                $row = $start + $offset + $n;
                $item = $groups[$kind][$n] ?? null;
                $cells = ['B' => '', 'F' => '', 'G' => '', 'I' => '', 'J' => '', 'K' => ''];
                $merges[] = "K$row:L$row";
                if ($kind === 'checks') {
                    $merges[] = "B$row:C$row";
                    $merges[] = "D$row:E$row";
                    $cells += ['A' => '', 'D' => '', 'H' => ''];
                } elseif ($kind === 'work') {
                    $merges[] = "B$row:E$row";
                    $cells['H'] = '';
                } else {
                    $merges[] = "B$row:F$row";
                    $merges[] = "G$row:H$row";
                    unset($cells['F']);
                }
                if ($item) {
                    if ($kind === 'work') {
                        $cells['B'] = $item['pm_it_name'];
                        $cells['F'] = $item['detail'] ?? '';
                        $cells[$item['status'] === 'completed' ? 'G' : 'H'] = '✓';
                        $cells['K'] = PmOperation::issue($item);
                        $result = $item['result'];
                    } else {
                        $p = PmRecordItem::payload($item);
                        $result = $p['answered'] ? $item['result'] : '';
                        $topic = trim(($item['section_snapshot'] ?? '') . "\n" . $item['topic_snapshot']);
                        if ($kind === 'checks') {
                            $cells['A'] = $p['sequence'] ?? $n + 1;
                            $cells['B'] = $topic;
                            $cells['D'] = $item['method_snapshot'];
                            $cells['F'] = $item['standard_snapshot'];
                            if ($result !== '') $cells[$item['presence_status'] === 'present' ? 'G' : 'H'] = '✓';
                        } else {
                            $cells['B'] = $topic . "\n" . $item['method_snapshot'] . ' · ' . $item['standard_snapshot'];
                            if ($result !== '') $cells['G'] = $item['presence_status'] === 'present' ? 'มี' : 'ไม่มี';
                        }
                        $value = $p['value'] ?? '';
                        if ($p['type'] === 'checkbox') $value = ['yes' => 'ทำแล้ว', 'no' => 'ยังไม่ทำ'][$value] ?? $value;
                        $cells['K'] = trim(($result === 'na' ? "N/A\n" : '') . $value . "\n" . ($item['remark'] ?? ''));
                    }
                    if ($result === 'normal' || $result === 'abnormal') $cells[$result === 'normal' ? 'I' : 'J'] = '✓';
                }
                foreach ($cells as $col => $value) {
                    $values[$col . $row] = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$value);
                    if ($value === '') continue;
                    $width = ['B' => $kind === 'checks' ? 16 : 36, 'D' => 19, 'F' => 32, 'K' => 22][$col] ?? 8;
                    $lines = array_sum(array_map(fn($s) => max(1, ceil(mb_strlen($s) / $width)), explode("\n", (string)$value)));
                    $heights[$row] = max($heights[$row] ?? 24, 6 + 16 * $lines);
                }
            }
            $offset += $extra[$end];
        }
        $summary = 78 + $offset;
        $last = $summary + 1;
        $values["B$summary"] = $r['record_no'] . "\n" . PmITView::label($r['status']);
        $values["F$summary"] = 'Revision ' . $r['template_revision_snapshot'] . ' · หลักฐาน ' . count($bundle['attachments']) . " ไฟล์\n" . implode(', ', array_column($bundle['attachments'], 'file_name'));
        if (!empty($bundle['source_note'])) $values["F$summary"] .= "\n" . $bundle['source_note'];
        $values["F$last"] = PmInspection::REVISION;
        $values["L$last"] = '';
        array_push($merges, "F$summary:L$summary", "A$last:E$last", "F$last:L$last");
        $heights[$summary] = max(40, 18 * (ceil(mb_strlen($values["F$summary"]) / 60) + substr_count($values["F$summary"], "\n")) + 20);
        $heights[$last] = 24;
        return FormTemplateWorkbook::fill(BASE_PATH . '/app/Templates/it-pm-inspection.xlsx', $values, [], $heights, [
            'merges' => $merges,
            'cells' => ["F$last" => "L$last"],
            'prepare' => static fn($xp, $zip) => self::prepare($xp, $zip, $extra, $last)
        ]);
    }

    // Keep the original headers and footer. Repeat styled rows when a section overflows.
    private static function prepare(DOMXPath $xp, PharData $zip, array $extra, int $last): void
    {
        $shift = static fn($r) => $r + ($r > 50 ? $extra[50] : 0) + ($r > 57 ? $extra[57] : 0) + ($r > 77 ? $extra[77] : 0);
        foreach ($xp->query('//x:mergeCell') as $merge) {
            $ref = $merge->getAttribute('ref');
            preg_match('/\d+/', $ref, $match);
            $row = (int)$match[0];
            if (($row >= 12 && $row <= 50) || ($row >= 53 && $row <= 57) || ($row >= 60 && $row <= 77)) {
                $merge->parentNode->removeChild($merge);
                continue;
            }
            $merge->setAttribute('ref', preg_replace_callback('/\d+/', fn($m) => $shift((int)$m[0]), $ref));
        }
        $rows = [];
        foreach ($xp->query('//x:sheetData/x:row') as $row) $rows[(int)$row->getAttribute('r')] = $row;
        foreach ($rows as $i => $row) {
            if ($i > 79) {
                $row->parentNode->removeChild($row);
                continue;
            }
            $sample = match (true) {
                $i >= 12 && $i <= 50 => 13,
                $i >= 53 && $i <= 57 => 53,
                $i >= 60 && $i <= 77 => 60,
                default => $i,
            };
            for ($n = 0; $n <= ($extra[$i] ?? 0); $n++) {
                $copy = $rows[$sample]->cloneNode(true);
                $number = $shift($i) + $n;
                $copy->setAttribute('r', (string)$number);
                foreach ($xp->query('x:c', $copy) as $cell) {
                    $cell->setAttribute('r', preg_replace('/\d+$/', (string)$number, $cell->getAttribute('r')));
                    if ($cell->getAttribute('r') === 'A' . $number && $sample === 13) $cell->setAttribute('s', $rows[12]->firstElementChild->getAttribute('s'));
                }
                $row->parentNode->insertBefore($copy, $row);
            }
            $row->parentNode->removeChild($row);
        }
        $xp->query('//x:dimension')->item(0)->setAttribute('ref', 'A1:L' . $last);
        $book = new DOMDocument();
        $book->loadXML($zip['xl/workbook.xml']->getContent(), LIBXML_NONET);
        $ns = $book->documentElement->namespaceURI;
        $sheets = $book->getElementsByTagNameNS($ns, 'sheets')->item(0);
        $names = $book->createElementNS($ns, 'definedNames');
        $book->documentElement->insertBefore($names, $sheets->nextSibling);
        $area = $names->appendChild($book->createElementNS($ns, 'definedName'));
        $area->setAttribute('name', '_xlnm.Print_Area');
        $area->setAttribute('localSheetId', '0');
        $area->textContent = "'IT-F-005'!" . '$A$1:$L$' . $last;
        $zip['xl/workbook.xml'] = $book->saveXML();
    }
}
