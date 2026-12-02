<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Worker;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Impor presensi dari workbook gaji klien: satu lembar "LAPORAN KERJA" per pekerja.
 *
 *   A1 LAPORAN KERJA · A2 ( NAMA ) · A3 PERIODE: JULI 2026
 *   Baris 7–37: B tanggal · E/F Sesi I masuk/keluar · H/I Sesi II ·
 *   K–Z empat blok lembur (mulai, selesai, jam, "6 jam = 1 hari") · AC keterangan/lokasi.
 *
 * Jam ditulis seperti "07.30", 11.3 (= 11:30), 19, "00.35". Blok lembur yang
 * bersambung (19.00–01.00 lalu 01.00–02.00) digabung jadi satu rentang lembur.
 * Lembar lain (LAPORAN GAJI, LIST KASBON, ...) dilewati.
 */
class AttendanceImport
{
    private const FIRST_ROW = 7;

    private const LAST_ROW = 40;

    /** Kolom per blok lembur I–IV: [mulai, selesai, jam, jam yang dihitung harian]. */
    private const OT_BLOCKS = [['K', 'L', 'M', 'N'], ['O', 'P', 'Q', 'R'], ['S', 'T', 'U', 'V'], ['W', 'X', 'Y', 'Z']];

    /**
     * @return array{rows: array<int, array>, sheets: int, workers: int, unknown: array<int, string>,
     *               existing: int, no_hours: int, warnings: array<int, string>}
     */
    public function parse(string $path): array
    {
        Spreadsheet::ensureInstalled();

        $copy = Spreadsheet::copyWithoutColumnStyles($path);
        try {
            $reader = IOFactory::createReaderForFile($copy ?? $path);
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);
            $book = $reader->load($copy ?? $path);
        } finally {
            if ($copy) {
                @unlink($copy);
            }
        }

        $workers = Worker::all()->keyBy(fn (Worker $w) => self::nameKey($w->name));

        $rows = [];
        $unknown = [];
        $warnings = [];
        $sheets = 0;
        $noHours = 0;
        $matched = [];

        foreach ($book->getAllSheets() as $sheet) {
            if (Str::upper(trim((string) $this->value($sheet, 'A1'))) !== 'LAPORAN KERJA') {
                continue;
            }

            $name = trim((string) $this->value($sheet, 'A2'), " \t()");
            $days = $this->readDays($sheet, $warnings);
            // Lembar cadangan (hanya nama, belum ada jam) dilewati tanpa peringatan.
            if ($name === '' || ! array_filter(array_column($days, 'has_hours'))) {
                continue;
            }
            $sheets++;

            $worker = $workers->get(self::nameKey($name));
            if (! $worker) {
                $unknown[$name] = $name;

                continue;
            }

            foreach ($days as $day) {
                if (! $day['has_hours']) {
                    $noHours++;

                    continue;
                }
                $key = $worker->id.'|'.$day['date'];
                if (isset($rows[$key])) {
                    $warnings[] = "{$name} {$day['label']}: tanggal ganda di lembar \"{$sheet->getTitle()}\", dipakai yang pertama.";

                    continue;
                }
                $matched[$worker->id] = true;
                unset($day['has_hours']);
                $rows[$key] = ['worker_id' => $worker->id, 'worker_name' => $worker->name, 'sheet' => $sheet->getTitle()] + $day;
            }
        }

        if (! $sheets) {
            throw new RuntimeException('Tidak ada lembar LAPORAN KERJA berisi presensi. Gunakan file gaji dengan lembar per pekerja.');
        }
        if (! $rows) {
            throw new RuntimeException('Nama pekerja di file belum terdaftar. Impor Data Pekerja dulu.');
        }

        $existing = 0;
        foreach (collect($rows)->groupBy('worker_id') as $workerId => $items) {
            $existing += Attendance::where('worker_id', $workerId)
                ->whereIn('date', $items->pluck('date'))
                ->count();
        }

        return [
            'rows' => array_values($rows),
            'sheets' => $sheets,
            'workers' => count($matched),
            'unknown' => array_values($unknown),
            'existing' => $existing,
            'no_hours' => $noHours,
            'warnings' => $warnings,
        ];
    }

    /**
     * Simpan presensi; catatan yang sudah ada pada pekerja + tanggal yang sama ditimpa.
     *
     * @return array{added: int, updated: int}
     */
    public function apply(array $rows): array
    {
        return DB::transaction(function () use ($rows) {
            $stats = ['added' => 0, 'updated' => 0];

            foreach ($rows as $row) {
                $data = [
                    'status' => Attendance::STATUS_PRESENT,
                    'session1_in' => $row['session1_in'],
                    'session1_out' => $row['session1_out'],
                    'session2_in' => $row['session2_in'],
                    'session2_out' => $row['session2_out'],
                    'ot_start' => $row['ot_start'],
                    'ot_end' => $row['ot_end'],
                    'work_location' => $row['work_location'],
                    'note' => $row['note'],
                ];
                $data['is_late'] = Attendance::detectLate($data);

                $attendance = Attendance::where('worker_id', $row['worker_id'])->whereDate('date', $row['date'])->first();
                if ($attendance) {
                    $attendance->update($data);
                    $stats['updated']++;
                } else {
                    Attendance::create($data + ['worker_id' => $row['worker_id'], 'date' => $row['date']]);
                    $stats['added']++;
                }
            }

            return $stats;
        });
    }

    /** @return array<int, array> */
    private function readDays(Worksheet $sheet, array &$warnings): array
    {
        $days = [];

        for ($r = self::FIRST_ROW; $r <= self::LAST_ROW; $r++) {
            $date = self::date($this->value($sheet, "B{$r}"));
            if (! $date) {
                break;
            }

            $where = $sheet->getTitle().' baris '.$r;
            $time = function (string $col) use ($sheet, $r, $where, &$warnings) {
                $raw = $this->value($sheet, "{$col}{$r}");
                $parsed = self::time($raw);
                if ($parsed === false) {
                    $warnings[] = "{$where}: jam \"{$raw}\" tidak dikenali, dikosongkan.";

                    return null;
                }

                return $parsed;
            };

            $s1 = [$time('E'), $time('F')];
            $s2 = [$time('H'), $time('I')];
            $s1 = $s1[0] && $s1[1] ? $s1 : [null, null];
            $s2 = $s2[0] && $s2[1] ? $s2 : [null, null];

            [$otStart, $otEnd, $otNote] = $this->overtime(array_map(
                fn (array $cols) => [$time($cols[0]), $time($cols[1])],
                self::OT_BLOCKS,
            ));

            $location = trim((string) $this->value($sheet, "AC{$r}"));
            $location = $location === '-' ? '' : $location;

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->format('d/m/Y'),
                'session1_in' => $s1[0],
                'session1_out' => $s1[1],
                'session2_in' => $s2[0],
                'session2_out' => $s2[1],
                'ot_start' => $otStart,
                'ot_end' => $otEnd,
                'work_location' => $location !== '' ? Str::limit($location, 250, '') : null,
                'note' => $otNote,
                'has_hours' => $s1[0] || $s2[0] || $otStart,
            ];
        }

        return $days;
    }

    /**
     * Gabungkan blok lembur jadi satu rentang. Blok yang bersambung digabung apa adanya;
     * jika ada jeda, selesai lembur digeser supaya total jamnya tetap sama dan diberi catatan.
     *
     * @param  array<int, array{0: ?string, 1: ?string}>  $blocks
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function overtime(array $blocks): array
    {
        $blocks = array_values(array_filter($blocks, fn ($b) => $b[0] && $b[1]));
        if (! $blocks) {
            return [null, null, null];
        }

        $start = $blocks[0][0];
        $end = end($blocks)[1];
        $total = array_sum(array_map(fn ($b) => PayrollCalculator::minutesBetween($b[0], $b[1]), $blocks));

        if ($total === PayrollCalculator::minutesBetween($start, $end)) {
            return [$start, $end, null];
        }

        $minutes = (self::toMinutes($start) + $total) % 1440;
        $note = 'Lembur Excel: '.implode(', ', array_map(fn ($b) => "{$b[0]}–{$b[1]}", $blocks));

        return [$start, sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60), Str::limit($note, 250, '')];
    }

    private function value(Worksheet $sheet, string $coordinate): mixed
    {
        if (! $sheet->cellExists($coordinate)) {
            return null;
        }
        $cell = $sheet->getCell($coordinate);

        // getDataType(), bukan isFormula(): isFormula() ~300x lebih lambat.
        return $cell->getDataType() === DataType::TYPE_FORMULA ? $cell->getOldCalculatedValue() : $cell->getValue();
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (is_int($value) || is_float($value)) {
            return $value > 30000 && $value < 80000
                ? CarbonImmutable::instance(ExcelDate::excelToDateTimeObject($value))->startOfDay()
                : null;
        }

        $text = trim((string) $value);
        if ($text === '' || ! preg_match('/\d/', $text)) {
            return null;
        }

        return rescue(fn () => CarbonImmutable::parse($text)->startOfDay(), null, false);
    }

    /**
     * Jam gaya Excel klien → "HH:MM". Kosong/"-" → null, tidak dikenali → false.
     * 7 → 07:00 · 11.3 → 11:30 · "07.30" → 07:30 · "03.25" → 03:25 · 24 → 00:00.
     */
    public static function time(mixed $value): string|false|null
    {
        if ($value === null) {
            return null;
        }

        $text = is_float($value) ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : trim((string) $value);
        if ($text === '' || $text === '-') {
            return null;
        }

        if (! preg_match('/^(\d{1,2})(?:[.:,](\d{1,2}))?(?:[.:]\d{1,2})?$/', $text, $m)) {
            return false;
        }

        $hour = (int) $m[1];
        $minute = (int) str_pad($m[2] ?? '0', 2, '0');
        if ($hour > 24 || $minute > 59 || ($hour === 24 && $minute > 0)) {
            return false;
        }

        return sprintf('%02d:%02d', $hour % 24, $minute);
    }

    private static function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    private static function nameKey(string $name): string
    {
        return Str::lower(preg_replace('/\s+/', ' ', trim($name)));
    }
}
