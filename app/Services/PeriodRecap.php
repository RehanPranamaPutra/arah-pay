<?php

namespace App\Services;

use App\Models\Attendance;
use App\Support\Format;
use App\Support\Month;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap satu periode (dokumen klien bagian 3): baris = pekerja, kolom = tanggal,
 * total di ujung kanan dan di paling bawah. Isi sel = jam kerja dibayar (+ jam lembur).
 */
class PeriodRecap
{
    /** Singkatan status selain Hadir di sel. */
    public const STATUS_CODES = ['izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];

    public function __construct(private readonly PayrollService $payroll) {}

    public function build(CarbonImmutable $month): array
    {
        $dates = collect(Month::days($month))->map(fn ($d) => CarbonImmutable::instance($d))->values();
        $items = $this->payroll->forMonth($month);

        $attendances = Attendance::whereIn('worker_id', $items->pluck('worker.id'))
            ->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->get()
            ->groupBy('worker_id');

        $rows = $items->map(function (array $item) use ($dates, $attendances) {
            $byDate = $attendances->get($item['worker']->id, collect())->keyBy(fn ($a) => $a->date->toDateString());

            $cells = $dates->mapWithKeys(function ($date) use ($byDate, $item) {
                $a = $byDate->get($date->toDateString());
                $r = $a ? $item['results'][$a->id] : null;

                return [$date->toDateString() => [
                    'text' => $this->cellText($a, $r),
                    'work_hours' => $r['paid_hours'] ?? 0,
                    'ot_hours' => $r['ot_hours'] ?? 0,
                    'present' => $r['present'] ?? false,
                    'is_late' => (bool) $a?->is_late,
                ]];
            });

            return $item + ['cells' => $cells];
        });

        $columnTotals = $dates->mapWithKeys(function ($date) use ($rows) {
            $cells = $rows->pluck('cells')->pluck($date->toDateString());

            return [$date->toDateString() => [
                'present' => $cells->where('present', true)->count(),
                'work_hours' => $cells->sum('work_hours'),
                'ot_hours' => $cells->sum('ot_hours'),
            ]];
        });

        return [
            'month' => $month,
            'dates' => $dates,
            'groups' => $this->payroll->group($rows, fn ($row) => $row['worker']),
            'columnTotals' => $columnTotals,
            'totals' => [
                'days_present' => $rows->sum('days_present'),
                'paid_days' => $rows->sum('paid_days'),
                'work_hours' => $rows->sum('work_hours'),
                'ot_hours' => $rows->sum('ot_hours'),
                'gross' => $rows->sum('gross'),
            ],
        ];
    }

    public static function hoursText(float $work, float $ot): string
    {
        if ($work == 0 && $ot == 0) {
            return '';
        }

        return Format::number($work, 2).($ot > 0 ? '+'.Format::number($ot, 2) : '');
    }

    public function excel(array $recap): StreamedResponse
    {
        Spreadsheet::ensureInstalled();

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Rekap');
        $dates = $recap['dates'];
        $col = fn (int $i) => Coordinate::stringFromColumnIndex($i);
        $firstDate = 3;
        $lastDate = $firstDate + $dates->count() - 1;
        $lastCol = $col($lastDate + 4);

        $sheet->setCellValue('A1', 'REKAP PRESENSI PERIODE '.Str::upper(Month::label($recap['month'])))->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A2', 'Isi sel = jam kerja dibayar + jam lembur. I = Izin, S = Sakit, A = Alpa.')->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $header = ['No', 'Nama'];
        foreach ($dates as $d) {
            $header[] = $d->day;
        }
        array_push($header, 'Hadir', 'Total Hari', 'Jam Lembur', 'Total Upah');
        $sheet->fromArray($header, null, 'A4');

        $line = 5;
        $no = 0;
        foreach ($recap['groups'] as $group) {
            $sheet->setCellValue("A{$line}", 'Kelompok Mandor: '.$group['label'])->mergeCells("A{$line}:{$lastCol}{$line}");
            $sheet->getStyle("A{$line}")->getFont()->setBold(true);
            $sheet->getStyle("A{$line}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDF7F1');
            $line++;

            foreach ($group['rows'] as $row) {
                $values = [++$no, $row['worker']->name];
                foreach ($dates as $d) {
                    $values[] = $row['cells'][$d->toDateString()]['text'];
                }
                array_push($values, $row['days_present'], $row['paid_days'], $row['ot_hours'], $row['gross']);
                $sheet->fromArray($values, null, "A{$line}", true);

                foreach ($dates as $i => $d) {
                    if ($row['cells'][$d->toDateString()]['is_late']) {
                        $sheet->getStyle($col($firstDate + $i).$line)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4B183');
                    }
                }
                $line++;
            }
        }

        $totals = ['', 'TOTAL'];
        foreach ($dates as $d) {
            $t = $recap['columnTotals'][$d->toDateString()];
            $totals[] = self::hoursText($t['work_hours'], $t['ot_hours']);
        }
        $t = $recap['totals'];
        array_push($totals, $t['days_present'], $t['paid_days'], $t['ot_hours'], $t['gross']);
        $sheet->fromArray($totals, null, "A{$line}", true);
        $sheet->getStyle("A{$line}:{$lastCol}{$line}")->getFont()->setBold(true);

        $sheet->getStyle("A4:{$lastCol}4")->getFont()->setBold(true);
        $sheet->getStyle("A4:{$lastCol}{$line}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("C4:{$lastCol}{$line}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($col($lastDate + 4)."5:{$lastCol}{$line}")->getNumberFormat()->setFormatCode('"Rp"#,##0');
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(24);
        for ($i = $firstDate; $i <= $lastDate; $i++) {
            $sheet->getColumnDimension($col($i))->setWidth(6);
        }
        foreach ([1, 2, 3, 4] as $offset) {
            $sheet->getColumnDimension($col($lastDate + $offset))->setWidth($offset === 4 ? 14 : 10);
        }

        return Spreadsheet::download($book, 'Rekap_Presensi_'.Month::key($recap['month']).'.xlsx');
    }

    private function cellText(?Attendance $a, ?array $r): string
    {
        if (! $a) {
            return '';
        }
        if (! $r['present']) {
            return self::STATUS_CODES[$a->status] ?? '';
        }

        return self::hoursText($r['paid_hours'], $r['ot_hours']);
    }
}
