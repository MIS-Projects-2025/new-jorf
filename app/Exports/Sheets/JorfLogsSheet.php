<?php

namespace App\Exports\Sheets;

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

class JorfLogsSheet implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithColumnWidths, WithTitle
{
    protected JorfLogService $service;

    /** @var array<string,string>|null EMPID => EMPNAME cache */
    protected ?array $names = null;

    public function __construct(protected array $filters = [])
    {
        $this->service = app(JorfLogService::class);
    }

    protected function names(): array
    {
        return $this->names ??= $this->service->empNamesForQuery(
            $this->service->buildQuery($this->filters)
        );
    }

    public function query()
    {
        return $this->service
            ->buildQuery($this->filters)
            ->with('jorf')
            ->orderByDesc('action_at');
    }

    public function title(): string
    {
        return 'JORF Logs';
    }

    public function headings(): array
    {
        return [
            'ID',
            'Module',
            'JORF ID',
            'Requestor',
            'Department',
            'Request Type',
            'JORF Status',
            'Action',
            'Action By',
            'Action At',
            'Changes (Old → New)',
            'Remarks',
            'Related',
            'Metadata',
            'Created At',
        ];
    }

    public function map($log): array
    {
        $changes = collect($this->service->diff($log->old_values, $log->new_values))
            ->map(fn ($change) => sprintf(
                '%s: %s → %s',
                $change['field'],
                $change['old'] ?? '—',
                $change['new'] ?? '—',
            ))
            ->implode("\n");

        $metadata = collect($log->metadata ?? [])
            ->map(fn ($value, $key) => "{$key}: " . ($this->service->stringify($value) ?? '—'))
            ->implode("\n");

        return [
            $log->id,
            class_basename($log->loggable_type),
            $log->loggable_id,
            $log->jorf?->empname ?? '',
            $log->jorf?->department ?? '',
            $log->jorf?->request_type ?? '',
            $log->jorf?->status ?? '',
            strtoupper((string) $log->action_type),
            $log->action_by ? ($this->names()[$log->action_by] ?? $log->action_by) : '',
            optional($log->action_at)->format('Y-m-d H:i:s'),
            $changes,
            $log->remarks,
            $log->related_type ? class_basename($log->related_type) . ' #' . $log->related_id : '',
            $metadata,
            optional($log->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    public function columnWidths(): array
    {
        return [
            'K' => 50, // Changes
            'L' => 35, // Remarks
            'N' => 35, // Metadata
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F97316'], // JORF orange
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('K:L')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('N:N')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        $sheet->freezePane('A2');

        return [];
    }
}
