<?php

namespace App\Services\Compliance;

use App\Models\ComplianceNote;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Generator berkas Excel (.xlsx / OpenXML) native PHP untuk laporan pengawasan DLH
 * tanpa menambah paket Composer baru di luar persetujuan PM.
 */
class ComplianceNoteExport
{
    /**
     * @param  Collection<int, ComplianceNote>  $notes
     * @return string Path absolut berkas .xlsx sementara
     */
    public function generateXlsx(Collection $notes): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'dlh_export_');
        if ($tempBase === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $xlsxPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $zip = new ZipArchive;
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal menginisialisasi arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheetXml($notes));
        $zip->close();

        return $xlsxPath;
    }

    public function buildFilename(): string
    {
        return 'laporan-pengawasan-dlh-'.now('Asia/Jakarta')->format('Ymd-His').'.xlsx';
    }

    /**
     * @param  Collection<int, ComplianceNote>  $notes
     */
    private function worksheetXml(Collection $notes): string
    {
        $headers = [
            'ID Catatan',
            'Perusahaan',
            'Jenis',
            'Deskripsi',
            'Tenggat',
            'Status Tindak Lanjut',
            'Dicatat Oleh',
        ];

        $rowsXml = [];
        $rowsXml[] = $this->buildRowXml(1, $headers, 1);

        $rowIndex = 2;
        foreach ($notes as $note) {
            $rowsXml[] = $this->buildRowXml($rowIndex, [
                (string) $note->id_compliance_note,
                (string) ($note->company->nama ?? '–'),
                $note->jenis->label(),
                (string) ($note->deskripsi ?? ''),
                $note->tenggat?->format('Y-m-d') ?? '',
                $note->status_tindak_lanjut->label(),
                (string) ($note->creator->nama ?? '–'),
            ]);
            $rowIndex++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols>'
            .'<col min="1" max="1" width="12" customWidth="1"/>'
            .'<col min="2" max="2" width="28" customWidth="1"/>'
            .'<col min="3" max="3" width="16" customWidth="1"/>'
            .'<col min="4" max="4" width="52" customWidth="1"/>'
            .'<col min="5" max="5" width="14" customWidth="1"/>'
            .'<col min="6" max="6" width="20" customWidth="1"/>'
            .'<col min="7" max="7" width="24" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $rowsXml).'</sheetData>'
            .'</worksheet>';
    }

    /**
     * @param  list<string>  $values
     */
    private function buildRowXml(int $rowNumber, array $values, ?int $styleIndex = null): string
    {
        $cells = [];
        foreach ($values as $colIndex => $value) {
            $colLetter = $this->columnLetter($colIndex);
            $ref = $colLetter.$rowNumber;
            $styleAttr = $styleIndex !== null ? ' s="'.$styleIndex.'"' : '';
            $escaped = $this->escapeXmlText($value);

            $cells[] = '<c r="'.$ref.'" t="inlineStr"'.$styleAttr.'><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
        }

        return '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;

        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem).$letter;
            $n = intdiv($n - 1, 26);
        }

        return $letter;
    }

    private function escapeXmlText(string $value): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $value);
        // Buang karakter kontrol yang tidak sah pada XML 1.0 kecuali tab dan baris baru.
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $normalized) ?? $normalized;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Pengawasan DLH" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            .'<borders count="1"><border/></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
