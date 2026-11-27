<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Worker;
use App\Support\Month;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan Kerja per pekerja per bulan, meniru Excel klien.
 * Halaman, cetak, dan ekspor Excel memakai baris yang sama dari build().
 */
class WorkReport
{
    public function __construct(private readonly PayrollService $payroll) {}

    public function build(Worker $worker, CarbonImmutable $month): array
    {
        $item = $this->payroll->forWorker($worker, $month);

        $rows = $item['rows']->map(function (array $row, int $i) {
            /** @var Attendance|null $a */
            $a = $row['attendance'];
            $r = $row['result'];
            $present = $r['present'] ?? false;

            $note = collect([
                $a && ! $present ? $a->statusLabel() : null,
                $a?->work_location,
                $a?->note,
            ])->filter()->implode(' · ');

            $present = $present && $a;

            return [
                'no' => $i + 1,
                'date' => $row['date'],
                // Format tanggal seperti Excel klien: 1-Oct-26.
                'date_label' => $row['date']->format('j-M-y'),
                's1_in' => $a?->time('session1_in', '.') ?? '',
                's1_out' => $a?->time('session1_out', '.') ?? '',
                's1_hours' => $present && $a->session1_in ? $r['session1_hours'] : null,
                's2_in' => $a?->time('session2_in', '.') ?? '',
                's2_out' => $a?->time('session2_out', '.') ?? '',
                's2_hours' => $present && $a->session2_in ? $r['session2_hours'] : null,
                'ot_hours' => $present && $r['ot_hours'] > 0 ? $r['ot_hours'] : null,
                // Total Jam = jam kerja dibayar + jam lembur (8 + 3 = 11). Tanggal kosong = 0.
                'total_hours' => $present ? round($r['paid_hours'] + $r['ot_hours'], 2) : 0,
                'total_days' => $present ? $r['days'] : 0,
                'note' => $note !== '' ? $note : '-',
                'is_late' => (bool) $a?->is_late,
            ];
        });

        $sum = fn (string $key) => round((float) $rows->sum($key), 3);

        return [
            'worker' => $worker,
            'month' => $month,
            'title' => 'LAPORAN KERJA',
            'name' => '( '.Str::upper($worker->name).' )',
            'period' => 'PERIODE: '.Str::upper(Month::label($month)),
            'rows' => $rows,
            'totals' => [
                's1_hours' => $sum('s1_hours'),
                's2_hours' => $sum('s2_hours'),
                'ot_hours' => $sum('ot_hours'),
                'total_hours' => $sum('total_hours'),
                'total_days' => $sum('total_days'),
            ],
            'summary' => $item,
        ];
    }

    public function excel(array $report): StreamedResponse
    {
        Spreadsheet::ensureInstalled();

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Laporan Kerja');

        // Judul tiga baris seperti contoh klien: LAPORAN KERJA / ( NAMA ) / PERIODE.
        foreach ([1 => $report['title'], 2 => $report['name'], 3 => $report['period']] as $r => $text) {
            $sheet->setCellValue("A{$r}", $text)->mergeCells("A{$r}:L{$r}");
        }
        $sheet->getStyle('A1:A3')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFont()->setSize(13);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header dua baris: No., Tanggal, I (Mulai, Selesai, Jam), II (...), LEMBUR, Total Jam, Total Hari, Keterangan.
        foreach (['A' => 'No.', 'B' => 'Tanggal', 'I' => 'LEMBUR', 'J' => 'Total Jam', 'K' => 'Total Hari', 'L' => 'Keterangan'] as $col => $label) {
            $sheet->setCellValue("{$col}5", $label)->mergeCells("{$col}5:{$col}6");
        }
        $sheet->setCellValue('C5', 'I')->mergeCells('C5:E5');
        $sheet->setCellValue('F5', 'II')->mergeCells('F5:H5');
        $sheet->fromArray(['Mulai', 'Selesai', 'Jam', 'Mulai', 'Selesai', 'Jam'], null, 'C6');

        $line = 7;
        foreach ($report['rows'] as $row) {
            $sheet->fromArray([
                $row['no'], $row['date_label'],
                $row['s1_in'], $row['s1_out'], $row['s1_hours'],
                $row['s2_in'], $row['s2_out'], $row['s2_hours'],
                $row['ot_hours'], $row['total_hours'], $row['total_days'], $row['note'],
            ], null, "A{$line}", true);

            // Jam masuk terlambat ditandai oranye.
            if ($row['is_late']) {
                $sheet->getStyle("C{$line}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4B183');
            }
            $line++;
        }
        $sheet->getStyle('I7:I'.($line - 1))->getNumberFormat()->setFormatCode('0.0');

        $t = $report['totals'];
        $sheet->setCellValue("A{$line}", 'TOTAL')->mergeCells("A{$line}:D{$line}");
        $sheet->getStyle("A{$line}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue("E{$line}", $t['s1_hours']);
        $sheet->mergeCells("F{$line}:G{$line}");
        $sheet->setCellValue("H{$line}", $t['s2_hours']);
        $sheet->setCellValue("I{$line}", $t['ot_hours']);
        $sheet->setCellValue("J{$line}", $t['total_hours']);
        $sheet->setCellValue("K{$line}", $t['total_days']);
        $sheet->getStyle("E{$line}:K{$line}")->getNumberFormat()->setFormatCode('0.0##');
        $sheet->getStyle("A{$line}:L{$line}")->getFont()->setBold(true);

        $sheet->getStyle('A5:L6')->getFont()->setBold(true);
        $sheet->getStyle('A5:L6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getStyle('A7:K'.($line - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A5:L{$line}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A1:L{$line}")->getFont()->setName('Arial');
        $sheet->getStyle("A5:L{$line}")->getFont()->setSize(9);

        foreach (['A' => 5, 'B' => 11, 'I' => 9, 'J' => 7, 'K' => 7, 'L' => 22] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        foreach (range('C', 'H') as $col) {
            $sheet->getColumnDimension($col)->setWidth(7);
        }
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);

        $filename = 'Laporan_Kerja_'.Str::slug($report['worker']->name, '_').'_'.Month::key($report['month']).'.xlsx';

        return Spreadsheet::download($book, $filename);
    }
}
