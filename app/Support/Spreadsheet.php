<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet as Book;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/** Bantuan kecil untuk ekspor/impor Excel (phpoffice/phpspreadsheet). */
class Spreadsheet
{
    public static function ensureInstalled(): void
    {
        if (! class_exists(IOFactory::class)) {
            throw new RuntimeException('Paket Excel (phpoffice/phpspreadsheet) belum terpasang. Jalankan: composer require phpoffice/phpspreadsheet');
        }
    }

    /**
     * Salinan .xlsx tanpa pengaturan lebar/gaya kolom (<cols>). Workbook klien menandai
     * kolom 32–16384 di tiap lembar; PhpSpreadsheet membuat 16 ribu objek kolom per
     * lembar sehingga 100+ lembar butuh lebih dari satu menit. Isi sel tidak berubah.
     * Mengembalikan path salinan (hapus setelah dipakai) atau null jika bukan .xlsx.
     */
    public static function copyWithoutColumnStyles(string $path): ?string
    {
        $source = new ZipArchive;
        if ($source->open($path) !== true) {
            return null;
        }

        $copy = tempnam(sys_get_temp_dir(), 'xlsx');
        $target = new ZipArchive;
        $target->open($copy, ZipArchive::OVERWRITE);

        for ($i = 0; $i < $source->numFiles; $i++) {
            $name = $source->getNameIndex($i);
            $content = $source->getFromIndex($i);
            if (str_starts_with($name, 'xl/worksheets/') && str_ends_with($name, '.xml')) {
                $content = preg_replace('#<cols>.*?</cols>#s', '', $content);
            }
            $target->addFromString($name, $content);
        }

        $source->close();
        $target->close();

        return $copy;
    }

    public static function download(Book $book, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($book) {
            IOFactory::createWriter($book, 'Xlsx')->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Tabel sederhana ke .xlsx: judul, header tebal, garis, kolom uang diformat Rp.
     * Baris yang kolom pertamanya diawali "TOTAL" dibuat tebal.
     *
     * @param  array<int, array<int, mixed>>  $rows  baris pertama = header
     * @param  array<int, int>  $moneyColumns  indeks kolom (mulai 0) yang berisi rupiah
     */
    public static function xlsx(string $filename, string $title, array $rows, array $moneyColumns = []): StreamedResponse
    {
        self::ensureInstalled();

        $book = new Book;
        $sheet = $book->getActiveSheet()->setTitle('Laporan');
        $lastCol = Coordinate::stringFromColumnIndex(max(1, count($rows[0] ?? [])));
        $lastRow = count($rows) + 2;

        $sheet->setCellValue('A1', $title)->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->fromArray($rows, null, 'A3', true);

        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDF7F1');
        $sheet->getStyle("A3:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach ($moneyColumns as $index) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getStyle("{$col}4:{$col}{$lastRow}")->getNumberFormat()->setFormatCode('"Rp"#,##0');
        }

        foreach (array_slice($rows, 1) as $i => $row) {
            if (str_starts_with((string) ($row[0] ?? ''), 'TOTAL')) {
                $line = $i + 4;
                $sheet->getStyle("A{$line}:{$lastCol}{$line}")->getFont()->setBold(true);
            }
        }

        for ($i = 1; $i <= count($rows[0] ?? []); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        return self::download($book, $filename);
    }

    /**
     * CSV dengan BOM supaya Excel membaca UTF-8, sama seperti ekspor CSV prototipe.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    public static function csv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
