<?php

namespace App\Exports\Sheets;

use App\Models\JorfTable;
use App\Services\JorfLogService;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JorfSummarySheet implements FromArray, WithTitle, ShouldAutoSize, WithStyles
{
    protected JorfLogService $service;

    /** @var int[] rows na section header (orange) */
    protected array $sectionRows = [];

    /** @var int[] rows na table header (bold) */
    protected array $headRows = [];

    public function __construct(protected array $filters = [])
    {
        $this->service = app(JorfLogService::class);
    }

    public function title(): string
    {
        return 'Summary';
    }

    public function array(): array
    {
        $fresh = fn () => $this->service->buildQuery($this->filters);

        $rows = [];
        $add = function (array $row) use (&$rows): int {
            $rows[] = $row;
            return count($rows);
        };

        // ---------- Title ----------
        $this->sectionRows[] = $add(['JORF LOGS EXPORT — SUMMARY']);
        $add(['Generated at', now()->format('Y-m-d H:i:s')]);
        $add([]);

        // ---------- Overview KPIs ----------
        $byAction = $fresh()
            ->select('action_type', DB::raw('COUNT(*) as total'))
            ->groupBy('action_type')
            ->pluck('total', 'action_type');

        $countLike = fn (string $needle) => $byAction
            ->filter(fn ($total, $action) => str_starts_with(strtolower($action), $needle))
            ->sum();

        $this->sectionRows[] = $add(['Overview']);
        $this->headRows[] = $add(['Metric', 'Count']);
        $add(['Total logs', $byAction->sum()]);
        $add(['Created', $countLike('create')]);
        $add(['Updated', $countLike('update')]);
        $add(['Deleted', $countLike('delete')]);
        $add([]);

        // ---------- Per action type ----------
        $this->sectionRows[] = $add(['Logs per action type']);
        $this->headRows[] = $add(['Action', 'Logs']);
        foreach ($byAction->sortDesc() as $action => $total) {
            $add([strtoupper((string) $action), (int) $total]);
        }
        $add([]);

        // ---------- Per user (EMPNAME) ----------
        $perUser = $fresh()
            ->select('action_by', DB::raw('COUNT(*) as total'))
            ->whereNotNull('action_by')
            ->groupBy('action_by')
            ->orderByDesc('total')
            ->pluck('total', 'action_by');

        $names = $this->service->empNames(array_keys($perUser->all()));

        $this->sectionRows[] = $add(['Logs per user']);
        $this->headRows[] = $add(['User', 'Logs']);
        foreach ($perUser as $empId => $total) {
            $add([$names[$empId] ?? (string) $empId, (int) $total]);
        }
        $add([]);

        // ---------- Per department (via jorf_table) ----------
        $perJorf = $fresh()
            ->select('loggable_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('loggable_id')
            ->groupBy('loggable_id')
            ->pluck('total', 'loggable_id');

        $departments = JorfTable::query()
            ->whereIn('jorf_id', array_keys($perJorf->all()))
            ->pluck('department', 'jorf_id');

        $perDept = [];
        foreach ($perJorf as $jorfId => $total) {
            $dept = $departments[$jorfId] ?? '(no JORF match)';
            $perDept[$dept] = ($perDept[$dept] ?? 0) + (int) $total;
        }
        arsort($perDept);

        $this->sectionRows[] = $add(['Logs per department']);
        $this->headRows[] = $add(['Department', 'Logs']);
        foreach ($perDept as $dept => $total) {
            $add([$dept, $total]);
        }

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        // Main title
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        // Section headers — orange, white text
        foreach ($this->sectionRows as $row) {
            if ($row === 1) {
                continue; // yung main title, iba ang style
            }
            $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F97316'], // JORF orange
                ],
            ]);
        }

        // Table headers — bold na may light gray fill
        foreach ($this->headRows as $row) {
            $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F1F5F9'],
                ],
            ]);
        }

        return [];
    }
}
