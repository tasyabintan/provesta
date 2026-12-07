<?php
namespace App\Support;

use ZipArchive;
use RuntimeException;

/** Small XLSX writer for filtered read-only reports. Uses PHP ext-zip; no Composer package. */
final class ProvestaXlsx
{
    public static function download(string $filename, string $sheetName, array $headers, iterable $records): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif. Aktifkan extension=zip pada C:\\xampp\\php\\php.ini.');
        }
        $path = tempnam(sys_get_temp_dir(), 'pv_excel_');
        if ($path === false) throw new RuntimeException('Tidak dapat membuat file sementara.');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new RuntimeException('Tidak dapat membuat arsip XLSX.');
        }
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('worksheet');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->startElement('sheetViews'); $xml->startElement('sheetView'); $xml->writeAttribute('workbookViewId','0');
        $xml->startElement('pane'); $xml->writeAttribute('ySplit','1'); $xml->writeAttribute('topLeftCell','A2'); $xml->writeAttribute('state','frozen'); $xml->endElement();
        $xml->endElement(); $xml->endElement();
        $xml->startElement('sheetData');
        self::row($xml, 1, $headers, true);
        $i=2;
        foreach ($records as $row) {
            if ($i > 100001) { $zip->close(); @unlink($path); throw new RuntimeException('Batas ekspor 100.000 baris. Persempit filter tanggal/unit.'); }
            self::row($xml, $i, array_values($row), false);
            $i++;
        }
        $xml->endElement();
        $xml->startElement('autoFilter'); $xml->writeAttribute('ref','A1:'.self::col(count($headers)).max(1,$i-1)); $xml->endElement();
        $xml->endElement(); $xml->endDocument();
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.htmlspecialchars(mb_substr($sheetName,0,31),ENT_XML1,'UTF-8').'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml','<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF162032"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml->outputMemory());
        if (!$zip->close()) { @unlink($path); throw new RuntimeException('Gagal menyimpan XLSX.'); }
        return response()->download($path,$filename,['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    private static function row(\XMLWriter $x, int $index, array $values, bool $header): void
    {
        $x->startElement('row'); $x->writeAttribute('r',(string)$index);
        foreach ($values as $j=>$value) {
            $x->startElement('c'); $x->writeAttribute('r',self::col($j+1).$index);
            if ($header) $x->writeAttribute('s','1');
            if (!$header && (is_int($value) || is_float($value))) {
                $x->writeAttribute('s','2'); $x->startElement('v'); $x->text((string)$value); $x->endElement();
            } else {
                // Inline strings avoid formulas being evaluated from untrusted names/notes.
                $x->writeAttribute('t','inlineStr'); $x->startElement('is'); $x->startElement('t');
                $x->writeAttribute('xml:space','preserve');
                $safe = preg_replace('/[^\P{C}\t\n\r]/u','',(string)($value ?? '')) ?? '';
                $x->text($safe); $x->endElement(); $x->endElement();
            }
            $x->endElement();
        }
        $x->endElement();
    }
    private static function col(int $n): string
    {
        $s=''; while ($n > 0) { $n--; $s=chr(65+$n%26).$s; $n=intdiv($n,26); } return $s;
    }
}
