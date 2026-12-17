<?php

namespace App\Exports\Sheets;

use App\Models\JorfTable;
use App\Services\JorfLogService;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class JorfRecordsSheet implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithColumnWidths, WithTitle
{
    protected JorfLogService $service;

    /** @var array<string,string>|null EMPID => EMPNAME cache (incharge/approver) */
    protected ?array $names = null;

    public function __construct(protected array $filters = [])
    {
        $this->service = app(JorfLogService::class);
    }

    /**
     * Isang row bawat distinct na JORF record na lumabas sa filtered logs.
     */
    public function query()
    {
        $jorfIds = $this->service
            ->buildQuery($this->filters)
            ->whereNotNull('loggable_id')
            ->distinct()
            ->pluck('loggable_id')
            ->all();

        return JorfTable::query()
            ->whereIn('jorf_id', $jorfIds)
            ->orderBy('jorf_id');
    }

    protected function names(): array
    {
        if ($this->names !== null) {
            return $this->names;
        }

        $rows = (clone $this->query())->get(['incharge_id', 'approver_id']);
        $ids = $rows->pluck('incharge_id')
            ->merge($rows->pluck('approver_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $this->names = $this->service->empNames($ids);
    }

    public function title(): string
    {
        return 'JORF Records';
    }

    public function headings(): array
    {
        return [
            'JORF ID',
            'Requestor',
            'Employ ID',
            'Department',
            'Prodline',
            'Station',
            'Request Type',
            'Classification',
            'Status',
            'Details',
            'Remarks',
            'Cost Amount',
            'Execution Date',
            'Lead Time',
            'Rating',
            'Incharge',
            'Approver',
            'Created At',
            'Created By',
            'Handled At',
            'Handled By',
        ];
    }

    public function map($jorf): array
    {
        $names = $this->names();

        $leadTime = trim(($jorf->lead_time_value ?? '') . ' ' . ($jorf->lead_time_unit ?? ''));

        return [
            $jorf->jorf_id,
            $jorf->empname,
            $jorf->employid,
            $jorf->department,
            $jorf->prodline,
            $jorf->station,
            $jorf->request_type,
            $jorf->classification,
            $jorf->status,
            $jorf->details,
            $jorf->remarks,
            $jorf->cost_amount,
            optional($jorf->execution_date)->format('Y-m-d'),
            $leadTime !== '' ? $leadTime : '',
            $jorf->rating,
            $jorf->incharge_id ? ($names[$jorf->incharge_id] ?? $jorf->incharge_id) : '',
            $jorf->approver_id ? ($names[$jorf->approver_id] ?? $jorf->approver_id) : '',
            optional($jorf->created_at)->format('Y-m-d H:i:s'),
            $jorf->created_by,
            optional($jorf->handled_at)->format('Y-m-d H:i:s'),
            $jorf->handled_by,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'J' => 45, // Details
            'K' => 40, // Remarks
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:U1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F97316'], // JORF orange
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('J:K')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        $sheet->freezePane('A2');

        return [];
    }
}
