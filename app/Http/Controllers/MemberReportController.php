<?php

namespace App\Http\Controllers;

use App\Services\MemberReport;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MemberReportController extends Controller
{
    public function index(Request $request, MemberReport $report)
    {
        $city = $this->selectedCity($request);
        $counts = [];
        foreach ($report->rows() as $member) {
            $name = $member['city'];
            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }

        $cities = array_keys($counts);
        natcasesort($cities);
        $unknown = $counts[MemberReport::UNKNOWN_CITY] ?? 0;
        $total = array_sum($counts);
        $knownCities = count($counts) - (int) ($unknown > 0);
        $shown = $city === '' ? $counts : array_intersect_key($counts, [$city => true]);
        arsort($shown);

        return view('portal.staff-member-report', compact('city', 'cities', 'shown', 'total', 'knownCities', 'unknown'));
    }

    public function export(Request $request, MemberReport $report)
    {
        $city = $this->selectedCity($request);

        return response()->streamDownload(function () use ($report, $city) {
            $workbook = new Spreadsheet;
            try {
                $sheet = $workbook->getActiveSheet()->setTitle('Anggota AAI');
                $sheet->fromArray(['Nama', 'NIA', 'Kota/Kabupaten', 'Status keanggotaan', 'Sumber data']);
                $sheet->getStyle('A1:E1')->getFont()->setBold(true);
                $sheet->freezePane('A2');
                foreach (['A' => 38, 'B' => 24, 'C' => 30, 'D' => 25, 'E' => 22] as $column => $width) {
                    $sheet->getColumnDimension($column)->setWidth($width);
                }

                $row = 2;
                foreach ($report->rows() as $member) {
                    if ($city === '' || $city === $member['city']) {
                        foreach (array_values($member) as $index => $value) {
                            $sheet->setCellValueExplicit([$index + 1, $row], $value ?? '', DataType::TYPE_STRING);
                        }
                        $row++;
                    }
                }

                $sheet->setAutoFilter('A1:E'.($row - 1));
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, 'anggota-aai-'.now('Asia/Jakarta')->toDateString().'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function selectedCity(Request $request): string
    {
        return $request->validate(['kota' => ['nullable', 'string', 'max:255']])['kota'] ?? '';
    }
}
