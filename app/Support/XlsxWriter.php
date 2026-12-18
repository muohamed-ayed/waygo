<?php

namespace App\Support;

use ZipArchive;

/**
 * Small .xlsx writer (no packages): one right-to-left sheet, Arabic headers, real date cells,
 * automatic column widths, frozen header row, a totals row with live SUM formulas.
 */
class XlsxWriter
{
    /** Whether the spreadsheet writer can run. */
    public static function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * @param  array<int,string>  $headers
     * @param  array<int,array<int,mixed>>  $rows  a DateTimeInterface becomes a date cell; numbers stay numbers
     * @param  array<int,int>  $sumColumns  zero-based columns that get a SUM in the totals row
     */
    public static function build(string $path, string $sheetName, array $headers, array $rows, array $sumColumns = [], string $totalLabel = 'الإجمالي'): void
    {
        $cols = count($headers);
        $widths = array_map(fn ($h) => mb_strlen((string) $h) + 4, $headers);
        $xml = '';
        $r = 1;
        $cell = fn (int $c, int $row) => self::col($c).$row;

        $xml .= '<row r="1" ht="24" customHeight="1">';
        foreach ($headers as $c => $h) {
            $xml .= '<c r="'.$cell($c, 1).'" s="1" t="inlineStr"><is><t>'.self::esc((string) $h).'</t></is></c>';
        }
        $xml .= '</row>';

        foreach ($rows as $row) {
            $r++;
            $xml .= '<row r="'.$r.'">';
            foreach (array_values($row) as $c => $v) {
                $ref = $cell($c, $r);
                if ($v instanceof \DateTimeInterface) {
                    $serial = ((int) $v->format('U') + (int) $v->format('Z')) / 86400 + 25569;
                    $xml .= '<c r="'.$ref.'" s="2"><v>'.round($serial, 6).'</v></c>';
                    $widths[$c] = max($widths[$c], 19);
                } elseif (is_int($v) || is_float($v)) {
                    $xml .= '<c r="'.$ref.'" s="'.(is_float($v) ? 3 : 4).'"><v>'.$v.'</v></c>';
                    $widths[$c] = max($widths[$c], mb_strlen((string) $v) + 4);
                } else {
                    $t = (string) ($v ?? '');
                    $xml .= '<c r="'.$ref.'" s="5" t="inlineStr"><is><t xml:space="preserve">'.self::esc($t).'</t></is></c>';
                    $widths[$c] = max($widths[$c], min(48, mb_strlen($t) + 3));
                }
            }
            $xml .= '</row>';
        }

        if ($sumColumns && $rows) {
            $t = $r + 2;
            $xml .= '<row r="'.$t.'" ht="22" customHeight="1">';
            $xml .= '<c r="A'.$t.'" s="6" t="inlineStr"><is><t>'.self::esc($totalLabel).'</t></is></c>';
            foreach ($sumColumns as $c) {
                $xml .= '<c r="'.$cell($c, $t).'" s="7"><f>SUM('.self::col($c).'2:'.self::col($c).($r).')</f></c>';
            }
            $xml .= '</row>';
        }

        $colsXml = '';
        foreach ($widths as $i => $w) {
            $colsXml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.min(52, max(9, $w)).'" customWidth="1"/>';
        }
        $last = self::col($cols - 1);
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0" rightToLeft="1" showGridLines="1"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/><cols>'.$colsXml.'</cols><sheetData>'.$xml.'</sheetData>'
            .'<autoFilter ref="A1:'.$last.max(1, $r).'"/></worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="yyyy\-mm\-dd\ hh:mm"/><numFmt numFmtId="165" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="3"><font><sz val="11"/><name val="Cairo"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Cairo"/></font><font><b/><sz val="11"/><name val="Cairo"/></font></fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1F6F5C"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF3E7C4"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            .'<xf numFmtId="1" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="right" vertical="center" readingOrder="2"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
            .'<xf numFmtId="165" fontId="2" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            .'</cellXfs></styleSheet>';

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets><sheet name="'.self::esc(mb_substr($sheetName, 0, 31)).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
    }

    /** The column letter of a column number. */
    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    /** Escapes a value for the spreadsheet. */
    private static function esc(string $v): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
