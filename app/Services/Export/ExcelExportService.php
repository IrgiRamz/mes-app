<?php

namespace App\Services\Export;

use Closure;
use Illuminate\Support\Collection;
use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    /**
     * Download a collection as XLSX or CSV, based on the filename extension.
     *
     * @param  Closure(mixed): array<string, mixed>  $map
     */
    public function download(Collection $rows, string $filename, Closure $map): StreamedResponse
    {
        return (new FastExcel($rows))->download(
            $filename,
            fn (mixed $row): array => array_map($this->escapeFormula(...), $map($row)),
        );
    }

    /**
     * Stop user supplied text from being executed as a spreadsheet formula.
     */
    private function escapeFormula(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
