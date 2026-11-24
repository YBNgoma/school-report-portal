<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * A ready-made rows-and-header sheet used for all people exports
 * (students, guardians, teachers) in CSV and .xlsx form.
 */
class SheetExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(
        private readonly array $headers,
        private readonly array $rows,
    ) {
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headers;
    }
}
