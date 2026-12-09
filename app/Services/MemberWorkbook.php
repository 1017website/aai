<?php

namespace App\Services;

use DateTimeInterface;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class MemberWorkbook
{
    public function __construct(
        private MemberReport $report,
        private LegacyAai $legacy,
        private LegacyMemberArchive $archive,
        private MemberProfile $profile,
    ) {}

    public function write(string $city, string $destination = 'php://output'): void
    {
        $cities = $this->legacy->cityLabels();
        $archiveFields = $this->archive->fields();
        $headers = ['Nama', 'NIA', 'Kota/Kabupaten', 'Status keanggotaan', 'Sumber data', 'Berlaku sampai',
            'Email', 'Ponsel', 'NIK', 'ID arsip', 'ID keanggotaan portal'];
        foreach (array_keys($this->profile->portalFields(null, $cities)) as $label) {
            $headers[] = 'Portal - '.$label;
        }
        foreach ($archiveFields as $section => $fields) {
            $prefix = match ($section) {
                'Alamat domisili' => 'Domisili',
                'Kantor' => 'Kantor arsip',
                'Iuran' => 'Iuran arsip',
                default => 'Arsip',
            };
            foreach (array_keys($fields) as $label) {
                $headers[] = $prefix.' - '.$label;
            }
        }

        $options = new Options;
        $options->DEFAULT_ROW_STYLE->setFontSize(10);
        $options->setTempFolder(storage_path('framework/cache'));
        $writer = new Writer($options);
        $writer->openToFile($destination);
        try {
            $this->writeSheets($writer, $city, $cities, $headers, $archiveFields);
        } finally {
            $writer->close();
        }
    }

    private function writeSheets(Writer $writer, string $city, array $cities, array $headers, array $archiveFields): void
    {
        $headerStyle = (new Style)->setFontBold()->setFontColor('172534')->setBackgroundColor('EDF1F5');
        $dateStyle = (new Style)->setFormat('dd/mm/yyyy');
        $members = $writer->getCurrentSheet()->setName('Anggota AAI');
        $writer->addRow(Row::fromValues($headers, $headerStyle));
        $dues = $writer->addNewSheetAndMakeItCurrent()->setName('Riwayat Iuran');
        $duesHeaders = ['Nama', 'NIA', 'ID keanggotaan portal', 'Tanggal kirim', 'Status iuran', 'Perpanjangan sampai', 'Catatan'];
        $writer->addRow(Row::fromValues($duesHeaders, $headerStyle));
        $memberRows = 1;
        $duesRows = 1;

        foreach ($this->report->profiles($city, $cities) as $row) {
            $portal = $row['portal'];
            $record = $row['archive'];
            $portalFields = $this->profile->portalFields($portal, $cities);
            $archiveSections = $record ? $this->archive->sections($record, $this->legacy, $cities) : [];
            $identity = $archiveSections['Identitas dan kontak'] ?? [];
            $expiry = $portal ? $portal->expires_on : $this->legacy->expiry($record);
            $values = [
                $row['name'], $row['nia'], $row['city'], $row['status'], $row['source'],
                $this->dateSerial($expiry), $portalFields['Email'] ?? $identity['Email'] ?? null,
                $identity['Ponsel'] ?? null, $identity['NIK'] ?? null, $row['legacy_id'], $row['membership_id'],
            ];
            foreach ($portalFields as $label => $value) {
                $values[] = str_starts_with($label, 'Tanggal ') ? $this->dateSerial($value) : $value;
            }
            foreach ($archiveFields as $section => $fields) {
                foreach (array_keys($fields) as $label) {
                    $value = $archiveSections[$section][$label] ?? null;
                    $values[] = str_starts_with($label, 'Tanggal ') || $label === 'Masa berlaku' ? $this->dateSerial($value) : $value;
                }
            }
            $writer->setCurrentSheet($members);
            $writer->addRow($this->dataRow($values, $dateStyle));
            $memberRows++;

            $writer->setCurrentSheet($dues);
            foreach ($portal?->payments ?? [] as $payment) {
                $writer->addRow($this->dataRow([
                    $row['name'], $row['nia'], $row['membership_id'], $this->dateSerial($payment->created_at),
                    config('aai.payments.'.$payment->status, $payment->status), $this->dateSerial($payment->expires_on), $payment->note,
                ], $dateStyle));
                $duesRows++;
            }
        }

        $this->format($members, $headers, $memberRows);
        $this->format($dues, $duesHeaders, $duesRows);
        $writer->setCurrentSheet($members);
    }

    private function dataRow(array $values, Style $dateStyle): Row
    {
        // Member-entered strings must remain literal even when they start with an equals sign.
        return new Row(array_map(fn ($value) => match (true) {
            is_float($value) => Cell::fromValue($value, $dateStyle),
            $value === null || $value === '' => Cell::fromValue(null),
            default => new StringCell(mb_substr((string) $value, 0, 32767), null),
        }, $values));
    }

    private function dateSerial(DateTimeInterface|string|null $value): float|string|null
    {
        if ($value instanceof DateTimeInterface) {
            return ExcelDate::formattedPHPToExcel((int) $value->format('Y'), (int) $value->format('m'), (int) $value->format('d'));
        }
        if ($value !== null && preg_match('~^(\d{2})/(\d{2})/(\d{4})$~D', $value, $date)) {
            [, $day, $month, $year] = $date;
        } elseif ($value !== null && preg_match('~^(\d{4})-(\d{2})-(\d{2})$~D', $value, $date)) {
            [, $year, $month, $day] = $date;
        } else {
            return $value;
        }

        return (int) $year >= 1900 && checkdate((int) $month, (int) $day, (int) $year)
            ? ExcelDate::formattedPHPToExcel((int) $year, (int) $month, (int) $day)
            : $value;
    }

    private function format(Sheet $sheet, array $headers, int $lastRow): void
    {
        $sheet->setSheetView((new SheetView)->setFreezeRow(2)->setFreezeColumn('C'));
        $sheet->setAutoFilter(new AutoFilter(0, 1, count($headers) - 1, $lastRow));

        foreach ($headers as $index => $label) {
            $width = match ($label) {
                'Nama' => 38,
                'NIA' => 24,
                'Kota/Kabupaten' => 30,
                'Email', 'Portal - Email', 'Arsip - Email' => 36,
                'Arsip - Tentang anggota', 'Portal - Catatan peninjauan', 'Catatan' => 52,
                default => max(21, mb_strlen($label) + 7),
            };
            $sheet->setColumnWidth($width, $index + 1);
        }
    }
}
