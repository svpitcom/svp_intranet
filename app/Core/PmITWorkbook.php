<?php

/** Small OOXML writer. Every user value is an inline string, never an Excel formula. */
final class PmITWorkbook
{
    public static function build(array $sheets): string
    {
        $temp = tempnam(sys_get_temp_dir(), 'pm-it-');
        if ($temp === false) throw new RuntimeException('สร้างไฟล์ Excel ไม่สำเร็จ');
        $path = $temp . '.zip';
        try {
            $zip = new PharData($path, 0, null, Phar::ZIP);
            $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
            $types = $xml . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            $workbook = $xml . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
            $rels = $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="styles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $n = 0;
            foreach ($sheets as $name => $rows) {
                ++$n;
                $lastCol = self::col(max(1, count($rows[0] ?? [])));
                $last = max(1, count($rows));
                $workbook .= '<sheet name="' . self::escape(mb_substr(str_replace(['/', '\\', '?', '*', ':', '[', ']'], '-', (string)$name), 0, 31)) . '" sheetId="' . $n . '" r:id="r' . $n . '"/>';
                $rels .= '<Relationship Id="r' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
                $types .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $sheet = $xml . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:' . $lastCol . $last . '"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="' . max(1, count($rows[0] ?? [])) . '" width="24" customWidth="1"/></cols><sheetData>';
                foreach ($rows as $r => $row) {
                    $sheet .= '<row r="' . ($r + 1) . '">';
                    foreach (array_values($row) as $c => $value) {
                        if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                        $sheet .= '<c r="' . self::col($c + 1) . ($r + 1) . '" t="inlineStr" s="' . ($r === 0 ? '1' : '0') . '"><is><t xml:space="preserve">' . self::escape(mb_substr((string)$value, 0, 32767)) . '</t></is></c>';
                    }
                    $sheet .= '</row>';
                }
                $sheet .= '</sheetData><autoFilter ref="A1:' . $lastCol . $last . '"/></worksheet>';
                $zip['xl/worksheets/sheet' . $n . '.xml'] = $sheet;
            }
            $zip['[Content_Types].xml'] = $types . '</Types>';
            $zip['_rels/.rels'] = $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="r1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
            $zip['xl/workbook.xml'] = $workbook . '</sheets></workbook>';
            $zip['xl/_rels/workbook.xml.rels'] = $rels . '</Relationships>';
            $zip['xl/styles.xml'] = $xml . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF145765"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
            unset($zip);
            $bytes = file_get_contents($path);
            if ($bytes === false) throw new RuntimeException('อ่านไฟล์ Excel ไม่สำเร็จ');
            return $bytes;
        } finally {
            unset($zip);
            if (is_file($path)) unlink($path);
            unlink($temp);
        }
    }
    private static function escape(string $text): string
    {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
    private static function col(int $n): string
    {
        $s = '';
        while ($n > 0) {
            --$n;
            $s = chr(65 + $n % 26) . $s;
            $n = intdiv($n, 26);
        }
        return $s;
    }
}
