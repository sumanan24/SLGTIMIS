<?php
/**
 * Staff device month report as .xlsx.
 * One sheet when weekdays and weekends are together, two sheets when they are separate.
 */
class StaffMonthReportXlsx
{
    /**
     * @param array<int, array{title: string, rows: array<int, array<string, string>>}> $sheets
     */
    public static function stream(array $sheets, string $periodLabel, string $staffLabel, string $filename): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $root = dirname(__DIR__);
        $autoload = $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
        $canPhps = PHP_VERSION_ID >= 80000 && is_readable($autoload) && class_exists('ZipArchive', false);
        if ($canPhps) {
            require_once $autoload;
            $canPhps = class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class);
        }

        if (!$canPhps) {
            self::streamCsv($sheets, $filename);
            return;
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);
        foreach ($sheets as $index => $sheetData) {
            $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet(
                $spreadsheet,
                self::safeSheetName((string) ($sheetData['title'] ?? 'Report'))
            );
            $spreadsheet->addSheet($sheet, $index);
            self::writeSheet($sheet, $sheetData['rows'] ?? [], $periodLabel, $staffLabel, (string) ($sheetData['title'] ?? ''));
        }
        $spreadsheet->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * @param array<int, array<string, string>> $rows
     */
    private static function writeSheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $rows,
        string $periodLabel,
        string $staffLabel,
        string $sheetTitle
    ): void {
        $sheet->setCellValue('A1', 'Sri Lanka German Training Institute');
        $sheet->setCellValue('A2', 'Staff Attendance Summary');
        $sheet->setCellValue('A3', $periodLabel);
        $sheet->setCellValue('A4', 'Staff: ' . $staffLabel);
        $sheet->setCellValue('A5', $sheetTitle);
        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->mergeCells('A3:H3');
        $sheet->mergeCells('A4:H4');
        $sheet->mergeCells('A5:H5');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        $headers = ['A' => 'Staff ID', 'B' => 'Staff name', 'C' => 'Date', 'D' => 'Day', 'E' => 'Day type', 'F' => 'In', 'G' => 'Out', 'H' => 'Other times'];
        foreach ($headers as $letter => $header) {
            $sheet->setCellValue($letter . '7', $header);
        }
        $sheet->getStyle('A7:H7')->getFont()->setBold(true);

        $rowNum = 8;
        foreach ($rows as $row) {
            $sheet->setCellValueExplicit('A' . $rowNum, (string) ($row['staff_id'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $rowNum, (string) ($row['staff_name'] ?? ''));
            $sheet->setCellValue('C' . $rowNum, (string) ($row['date'] ?? ''));
            $sheet->setCellValue('D' . $rowNum, (string) ($row['day'] ?? ''));
            $sheet->setCellValue('E' . $rowNum, (string) ($row['day_type'] ?? ''));
            $sheet->setCellValue('F' . $rowNum, (string) ($row['in'] ?? ''));
            $sheet->setCellValue('G' . $rowNum, (string) ($row['out'] ?? ''));
            $sheet->setCellValue('H' . $rowNum, (string) ($row['other'] ?? ''));
            $rowNum++;
        }

        foreach (range('A', 'H') as $letter) {
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }
    }

    /**
     * @param array<int, array{title: string, rows: array<int, array<string, string>>}> $sheets
     */
    private static function streamCsv(array $sheets, string $filename): void
    {
        $filename = preg_replace('/\.xlsx$/i', '.csv', $filename) ?: 'staff-attendance.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Staff ID', 'Staff name', 'Date', 'Day', 'Day type', 'In', 'Out', 'Other times', 'Sheet']);
        foreach ($sheets as $sheet) {
            foreach ($sheet['rows'] ?? [] as $row) {
                fputcsv($out, [
                    $row['staff_id'] ?? '',
                    $row['staff_name'] ?? '',
                    $row['date'] ?? '',
                    $row['day'] ?? '',
                    $row['day_type'] ?? '',
                    $row['in'] ?? '',
                    $row['out'] ?? '',
                    $row['other'] ?? '',
                    $sheet['title'] ?? '',
                ]);
            }
        }
        fclose($out);
    }

    private static function safeSheetName(string $name): string
    {
        $name = preg_replace('/[\\\\\\/\\?\\*\\:\\[\\]]/', ' ', $name) ?? 'Report';
        $name = trim($name);
        if ($name === '') {
            $name = 'Report';
        }

        return function_exists('mb_substr') ? mb_substr($name, 0, 31) : substr($name, 0, 31);
    }
}
