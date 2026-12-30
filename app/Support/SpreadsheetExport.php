<?php

namespace App\Support;

use ZipArchive;

/** Minimal streaming XLSX writer; inline strings prevent spreadsheet formula execution. */
class SpreadsheetExport
{
    public static function create(iterable $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rnr-report-');
        $sheet = tempnam(sys_get_temp_dir(), 'rnr-sheet-');
        try {
            $out = fopen($sheet, 'wb');
            fwrite($out, '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');
            $number = 0;
            $write = function (array $cells) use ($out, &$number) {
                $number++;
                fwrite($out, '<row r="'.$number.'">');
                foreach ($cells as $value) {
                    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value);
                    fwrite($out, '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>');
                }
                fwrite($out, '</row>');
            };
            foreach ($rows as $row) {
                $row = (array) $row;
                if ($number === 0) {
                    $write(array_keys($row));
                }
                $write(array_values($row));
            }
            fwrite($out, '</sheetData></worksheet>');
            fclose($out);
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Export unavailable.');
            }
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Analytics" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $zip->addFile($sheet, 'xl/worksheets/sheet1.xml');
            $zip->close();

            return $path;
        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        } finally {
            if (isset($out) && is_resource($out)) {
                fclose($out);
            }
            @unlink($sheet);
        }
    }
}
