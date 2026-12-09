<?php

namespace App\Http\Controllers;

use App\Services\MemberReport;
use App\Services\MemberWorkbook;
use Illuminate\Http\Request;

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

    public function export(Request $request, MemberWorkbook $export)
    {
        $city = $this->selectedCity($request);

        return response()->streamDownload(fn () => $export->write($city), 'anggota-aai-'.now('Asia/Jakarta')->toDateString().'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function selectedCity(Request $request): string
    {
        return $request->validate(['kota' => ['nullable', 'string', 'max:255']])['kota'] ?? '';
    }
}
