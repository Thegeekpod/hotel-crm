<?php

namespace App\Support;

use Illuminate\Http\Response;
use ZipArchive;

class ExcelExportHelper
{
    /**
     * Build and download a real OpenXML (.xlsx) Excel workbook using PHP ZipArchive.
     *
     * @param  string  $filename  Download filename (normalized to .xlsx)
     * @param  string  $title     Report title banner
     * @param  string  $subtitle  Period / filter description
     * @param  array<int, array{heading: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $sections
     */
    public static function downloadXls(string $filename, string $title, string $subtitle, array $sections): Response
    {
        $filename = preg_replace('/\.xls$/i', '.xlsx', $filename);
        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        // Build all rows into a single clean worksheet with styled section headers
        $sheetRows = [];
        $sheetRows[] = ['cells' => [$title], 'style' => 1];
        $sheetRows[] = ['cells' => [$subtitle . ' | Generated: ' . now()->format('d M Y, h:i A')], 'style' => 2];

        $maxCols = 1;
        foreach ($sections as $section) {
            $headers = $section['headers'] ?? [];
            $maxCols = max($maxCols, count($headers));

            $sheetRows[] = ['cells' => [''], 'style' => 0];
            if (!empty($section['heading'])) {
                $sheetRows[] = ['cells' => [$section['heading']], 'style' => 3];
            }
            if (!empty($headers)) {
                $sheetRows[] = ['cells' => array_values($headers), 'style' => 4];
            }

            $rows = $section['rows'] ?? [];
            if (empty($rows)) {
                $sheetRows[] = ['cells' => ['No records found.'], 'style' => 0];
            } else {
                foreach ($rows as $r) {
                    $vals = array_values($r);
                    $maxCols = max($maxCols, count($vals));
                    $sheetRows[] = ['cells' => $vals, 'style' => 5];
                }
            }
        }

        // Compute column widths
        $colWidths = array_fill(0, $maxCols, 14);
        foreach ($sheetRows as $sr) {
            if ($sr['style'] === 1 || $sr['style'] === 2 || $sr['style'] === 3) {
                continue;
            }
            foreach ($sr['cells'] as $cIdx => $val) {
                $len = mb_strlen((string) ($val ?? ''), 'UTF-8');
                $colWidths[$cIdx] = min(48, max($colWidths[$cIdx] ?? 14, $len + 4));
            }
        }

        $xmlEsc = static function ($val): string {
            $str = (string) ($val ?? '');
            // Strip control characters invalid in XML 1.0
            $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $str);
            return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        };

        $colLetter = static function (int $index): string {
            $letter = '';
            $n = $index + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            return $letter;
        };

        $colsXml = '<cols>';
        foreach ($colWidths as $cIdx => $w) {
            $colNum = $cIdx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $rowsXml = '';
        foreach ($sheetRows as $rIdx => $sr) {
            $rowNum = $rIdx + 1;
            $styleId = (int) $sr['style'];
            $rowsXml .= '<row r="' . $rowNum . '">';
            foreach ($sr['cells'] as $cIdx => $val) {
                $ref = $colLetter($cIdx) . $rowNum;
                if ($styleId === 5 && (is_int($val) || is_float($val))) {
                    $numVal = is_float($val) ? rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') : (string) $val;
                    if ($numVal === '' || $numVal === '-0') {
                        $numVal = '0';
                    }
                    $rowsXml .= '<c r="' . $ref . '" s="6" t="n"><v>' . $numVal . '</v></c>';
                } else {
                    $rowsXml .= '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t>' . $xmlEsc($val) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE0E7FF"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE);
        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
