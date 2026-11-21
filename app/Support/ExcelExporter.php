<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tạo file Excel (.xlsx) dạng báo cáo theo nhận diện HUIT:
 * tên trường, tiêu đề, dòng thông tin (ngày xuất, bộ lọc), bảng dữ liệu và phần tổng hợp.
 */
class ExcelExporter
{
    private const BRAND = '034EA2';   // Xanh chủ đạo HUIT
    private const ACCENT = 'ED1C24';  // Đỏ chủ đạo HUIT

    /**
     * @param  string  $filename  Tên file tải về (không cần đuôi .xlsx)
     * @param  string  $title  Tiêu đề báo cáo
     * @param  array<int, string>  $headers  Tiêu đề các cột
     * @param  iterable<array<int, mixed>>  $rows  Dữ liệu từng dòng
     * @param  array<int, string>  $infoLines  Các dòng mô tả dưới tiêu đề (bộ lọc, người xuất...)
     * @param  array<string, mixed>  $summary  Phần tổng hợp cuối bảng: nhãn => giá trị
     * @param  array<int, string>  $numberColumns  Chỉ số cột (bắt đầu từ 0) định dạng số 1 chữ số thập phân
     */
    public static function download(
        string $filename,
        string $title,
        array $headers,
        iterable $rows,
        array $infoLines = [],
        array $summary = [],
        array $numberColumns = []
    ): StreamedResponse {
        $book = new Spreadsheet();
        $book->getProperties()
            ->setCreator('Cổng Đào tạo - ĐH Công Thương TP.HCM')
            ->setTitle($title);

        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', '', $title), 0, 31));
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        // Tên trường + tiêu đề báo cáo
        $sheet->setCellValue('A1', 'TRƯỜNG ĐẠI HỌC CÔNG THƯƠNG TP. HỒ CHÍ MINH');
        $sheet->setCellValue('A2', mb_strtoupper($title));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB(self::BRAND);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB(self::ACCENT);
        $sheet->getStyle("A1:A2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(24);

        // Dòng thông tin
        $row = 3;
        $infoLines[] = 'Ngày xuất: ' . now()->format('d/m/Y H:i');
        foreach ($infoLines as $line) {
            $sheet->setCellValue("A{$row}", $line);
            $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('637189');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }
        $row++;

        // Hàng tiêu đề cột
        $headerRow = $row;
        $sheet->fromArray($headers, null, "A{$headerRow}");
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BRAND]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        // Dữ liệu
        $row = $headerRow + 1;
        $firstDataRow = $row;
        foreach ($rows as $data) {
            $sheet->fromArray(array_values($data), null, "A{$row}", true);
            if (($row - $firstDataRow) % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F6FA');
            }
            $row++;
        }
        $lastDataRow = max($row - 1, $headerRow);

        // Viền bảng + định dạng số
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastDataRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('B8C4D6');
        foreach ($numberColumns as $col) {
            $letter = Coordinate::stringFromColumnIndex($col + 1);
            $sheet->getStyle("{$letter}{$firstDataRow}:{$letter}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode('0.0');
        }
        $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Phần tổng hợp
        if ($summary) {
            $row = $lastDataRow + 2;
            foreach ($summary as $label => $value) {
                $sheet->setCellValue("A{$row}", $label);
                $sheet->mergeCells("A{$row}:C{$row}");
                $sheet->setCellValue("D{$row}", $value);
                if (is_numeric($value) && str_contains((string) $value, '.')) {
                    $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('0.00');
                }
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);
                $sheet->getStyle("D{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::BRAND);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $row++;
            }
        }

        // Độ rộng cột, cố định hàng tiêu đề, khổ in ngang
        foreach (range(1, count($headers)) as $i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->freezePane('A' . ($headerRow + 1));
        $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$lastDataRow}");
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);

        $downloadName = $filename . '_' . now()->format('Ymd_His') . '.xlsx';

        return new StreamedResponse(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
