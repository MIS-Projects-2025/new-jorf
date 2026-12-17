<?php

namespace App\Exports;

use App\Exports\Sheets\JorfLogsSheet;
use App\Exports\Sheets\JorfRecordsSheet;
use App\Exports\Sheets\JorfSummarySheet;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class JorfLogsExport implements WithMultipleSheets
{
    use Exportable;

    public function __construct(protected array $filters = [])
    {
    }

    /**
     * 3 sheets, lahat sumusunod sa parehong filters:
     *   1. JORF Logs    — lahat ng matching log rows
     *   2. Summary      — KPIs + breakdown per action / user / department
     *   3. JORF Records — isang row bawat JORF record na kasama sa logs
     */
    public function sheets(): array
    {
        return [
            new JorfLogsSheet($this->filters),
            new JorfSummarySheet($this->filters),
            new JorfRecordsSheet($this->filters),
        ];
    }
}
