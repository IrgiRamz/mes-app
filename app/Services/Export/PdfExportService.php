<?php

namespace App\Services\Export;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfExportService
{
    /** @param array<string, mixed> $data */
    public function download(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
    {
        return Pdf::loadView($view, $data)->setPaper('a4', $orientation)->download($filename);
    }
}
