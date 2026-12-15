<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class SpreadsheetExporter
{
    /**
     * Stream rows into a temporary .xlsx file and return it as a download.
     *
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public function download(string $filename, array $headings, iterable $rows): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'pos-export-');

        if ($path === false) {
            throw new RuntimeException('Unable to create a temporary export file.');
        }

        $writer = new Writer;
        $writer->openToFile($path);

        $headerStyle = new Style(fontBold: true, backgroundColor: 'E2E8F0');
        $writer->addRow(Row::fromValuesWithStyle($headings, $headerStyle, detectFormulas: false));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row, detectFormulas: false));
        }

        $writer->close();

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}
