<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

final class AttendanceWorkbook
{
    public const HEADERS = ['الاسم', 'الإيميل', 'المسمى الوظيفي', 'رقم التليفون'];

    private const PARTS = [
        '[Content_Types].xml' => <<<'XML'
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML,
        '_rels/.rels' => <<<'XML'
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML,
        'xl/workbook.xml' => <<<'XML'
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="الحضور المؤكد" sheetId="1" r:id="rId1"/></sheets>
</workbook>
XML,
        'xl/_rels/workbook.xml.rels' => <<<'XML'
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML,
        'xl/styles.xml' => <<<'XML'
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="2"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Arial"/></font></fonts>
<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF204BD8"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEFF5FF"/></patternFill></fill></fills>
<borders count="1"><border/></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="4">
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="49" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
<xf numFmtId="49" fontId="0" fillId="3" borderId="0" xfId="0" applyFill="1" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML,
    ];

    private static function row(int $number, array $cells): string
    {
        $style = $number === 1 ? 1 : 2 + ($number % 2);
        $xml = '<row r="'.$number.'" ht="'.($number === 1 ? 30 : 36).'" customHeight="1">';
        foreach ($cells as $i => $value) {
            if ($value === '') {
                continue;
            }
            // Inline strings preserve phone prefixes and never evaluate member text as formulas.
            $text = htmlspecialchars($value, ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
            $text = preg_replace('/_x([0-9a-f]{4})_/i', '_x005F_x$1_', $text);
            $ref = chr(65 + $i).$number;
            $xml .= '<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$text.'</t></is></c>';
        }

        return $xml.'</row>';
    }

    public static function make(iterable $contacts): string
    {
        $xml = <<<'XML'
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<sheetViews><sheetView workbookViewId="0" rightToLeft="1"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>
<cols><col min="1" max="1" width="32" customWidth="1"/><col min="2" max="2" width="44" customWidth="1"/><col min="3" max="3" width="48" customWidth="1"/><col min="4" max="4" width="24" customWidth="1"/></cols>
<sheetData>
XML;
        $n = 1;
        $xml .= self::row($n, self::HEADERS);
        foreach ($contacts as $contact) {
            $xml .= self::row(++$n, $contact);
        }
        $xml .= '</sheetData><autoFilter ref="A1:D'.$n.'"/></worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'mtc-attendance-');
        if ($path === false) {
            throw new RuntimeException('Cannot allocate workbook.');
        }
        try {
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot open workbook.');
            }
            foreach (self::PARTS + ['xl/worksheets/sheet1.xml' => $xml] as $part => $content) {
                if (! $zip->addFromString($part, $content)) {
                    throw new RuntimeException('Cannot write workbook.');
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('Cannot save workbook.');
            }

            return file_get_contents($path) ?: throw new RuntimeException('Cannot read workbook.');
        } finally {
            unlink($path);
        }
    }
}
