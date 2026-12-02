<?php

namespace App\Services;

use App\Models\Worker;
use App\Support\Spreadsheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Impor data pekerja dari Excel/CSV, sama seperti prototipe:
 * kolom Nama, NIK, Alamat, Jabatan, Gaji Harian, Nama Mandor, Status.
 * NIK yang sudah ada diperbarui, anggota ditautkan ke mandor lewat nama.
 */
class WorkerImport
{
    public const MAX_ROWS = 5000;

    private const ALIASES = [
        'name' => ['Nama', 'Nama Pekerja', 'Nama Karyawan', 'Nama Lengkap', 'Name'],
        'nik' => ['NIK', 'Nomor Induk Kependudukan', 'ID Pekerja', 'ID'],
        'address' => ['Alamat', 'Alamat Lengkap', 'Address'],
        'position' => ['Jabatan', 'Posisi', 'Pekerjaan', 'Role'],
        'daily_wage' => ['Gaji Harian', 'Upah Harian', 'Gaji Per Hari', 'Wage', 'Gaji'],
        'foreman_name' => ['Nama Mandor', 'Mandor', 'Kelompok Mandor', 'Foreman'],
        'status' => ['Status'],
    ];

    /**
     * @return array{rows: array<int, array>, skipped: int, total: int}
     */
    public function parse(string $path, ?string $extension = null): array
    {
        Spreadsheet::ensureInstalled();

        // File upload sementara tidak punya ekstensi asli, jadi beri tahu jenis pembacanya.
        $reader = match (Str::lower((string) $extension)) {
            'xlsx' => ['Xlsx'],
            'xls' => ['Xls'],
            'csv', 'txt' => ['Csv'],
            default => null,
        };

        $table = $this->readFirstSheet($path, $reader);

        // Baris judul boleh tidak di baris 1 (mis. ada judul laporan di atasnya).
        $headerIndex = $this->findHeaderRow($table);
        if ($headerIndex === null) {
            throw new RuntimeException('Kolom Nama tidak ditemukan di lembar pertama. Gunakan Template Excel.');
        }

        $header = array_map(fn ($h) => self::headerKey($h), $table[$headerIndex]);
        // Kunci asli dipertahankan supaya nomor baris di pesan error sesuai Excel.
        $table = array_slice($table, $headerIndex + 1, null, true);
        $table = array_filter($table, fn ($row) => implode('', array_map('strval', $row)) !== '');

        if (! $table) {
            throw new RuntimeException('Lembar pertama kosong.');
        }
        if (count($table) > self::MAX_ROWS) {
            throw new RuntimeException('Maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per impor.');
        }

        $rows = [];
        $seen = [];
        $skipped = 0;
        $group = '';

        foreach ($table as $index => $cells) {
            $record = [];
            foreach ($header as $i => $key) {
                $record[$key] = $cells[$i] ?? null;
            }

            $name = $this->value($record, 'name');
            $nik = $this->nik($record);
            $position = $this->value($record, 'position');

            // Tanpa NIK dan tanpa jabatan = bukan data pekerja: judul kelompok
            // ("Pak Rasidi"), catatan kasbon, atau rekap total di bawah tabel.
            // Judul kelompok dipakai sebagai nama mandor untuk baris berikutnya.
            if ($nik === '' && ($position === '' || is_numeric($position))) {
                if ($name !== '') {
                    $group = self::groupName($name);
                }
                $skipped++;

                continue;
            }

            $key = $nik !== '' ? $nik : 'nama:'.Str::lower($name);
            if ($name === '' || isset($seen[$key])) {
                $skipped++;

                continue;
            }
            $seen[$key] = true;

            $rows[] = [
                'name' => $name,
                'nik' => $nik,
                'address' => $this->value($record, 'address'),
                'position' => mb_substr(Worker::normalizePosition($position), 0, 50),
                'daily_wage' => $this->wage($this->value($record, 'daily_wage'), $index + 1),
                'foreman_name' => $this->value($record, 'foreman_name') ?: $group,
                'status' => str_contains(Str::lower($this->value($record, 'status')), 'non')
                    ? Worker::STATUS_INACTIVE
                    : Worker::STATUS_ACTIVE,
            ];
        }

        if (! $rows) {
            throw new RuntimeException('Tidak ada baris pekerja yang valid (isi Nama, dan NIK atau Jabatan).');
        }

        return ['rows' => $rows, 'skipped' => $skipped, 'total' => count($table)];
    }

    /**
     * @return array{added: int, updated: int, linked: int, unlinked: int}
     */
    public function apply(array $rows): array
    {
        return DB::transaction(function () use ($rows) {
            $stats = ['added' => 0, 'updated' => 0, 'linked' => 0, 'unlinked' => 0];
            $saved = [];

            foreach ($rows as $row) {
                // Tanpa NIK, pekerja lama dicocokkan lewat nama (tidak peka huruf besar/kecil).
                $worker = $row['nik'] !== ''
                    ? Worker::firstWhere('nik', $row['nik'])
                    : Worker::whereRaw('LOWER(name) = ?', [Str::lower($row['name'])])->first();

                if ($worker) {
                    $worker->name = $row['name'];
                    if ($row['address'] !== '') {
                        $worker->address = $row['address'];
                    }
                    if ($row['position'] !== '') {
                        $worker->position = $row['position'];
                    }
                    if ($row['daily_wage'] !== null) {
                        $worker->daily_wage = $row['daily_wage'];
                    }
                    $worker->status = $row['status'];
                    $worker->save();
                    $stats['updated']++;
                } else {
                    $worker = Worker::create([
                        'name' => $row['name'],
                        'nik' => $row['nik'] ?: null,
                        'address' => $row['address'] ?: null,
                        'position' => $row['position'] ?: 'Lainnya',
                        'daily_wage' => $row['daily_wage'],
                        'status' => $row['status'],
                    ]);
                    $stats['added']++;
                }

                $saved[] = [$worker, $row['foreman_name']];
            }

            // Tautkan anggota ke mandor lewat nama (setelah semua mandor tersimpan).
            $foremen = Worker::foremen()->get()->keyBy(fn ($w) => Str::lower($w->name));

            foreach ($saved as [$worker, $foremanName]) {
                if ($worker->isForeman()) {
                    $worker->update(['foreman_id' => null]);

                    continue;
                }
                if ($foremanName === '') {
                    continue;
                }

                $foreman = $foremen->get(Str::lower($foremanName));
                if ($foreman) {
                    $worker->update(['foreman_id' => $foreman->id]);
                    $stats['linked']++;
                } else {
                    $stats['unlinked']++;
                }
            }

            return $stats;
        });
    }

    public function template(): StreamedResponse
    {
        Spreadsheet::ensureInstalled();

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;

        $data = $book->getActiveSheet()->setTitle('Data Pekerja');
        $data->fromArray(['Nama', 'NIK', 'Alamat', 'Jabatan', 'Gaji Harian', 'Nama Mandor', 'Status']);
        $data->fromArray(['Contoh Nama', null, 'Alamat pekerja', 'Helper', 100000, 'Contoh Mandor', 'Aktif'], null, 'A2');
        $data->setCellValueExplicit('B2', '0000000000000000', DataType::TYPE_STRING);
        $data->getStyle('B:B')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $data->getStyle('A1:G1')->getFont()->setBold(true);
        foreach (['A' => 25, 'B' => 22, 'C' => 35, 'D' => 18, 'E' => 18, 'F' => 25, 'G' => 14] as $col => $width) {
            $data->getColumnDimension($col)->setWidth($width);
        }

        $guide = $book->createSheet()->setTitle('Petunjuk');
        $guide->fromArray([
            ['Petunjuk'],
            ['Isi satu pekerja per baris. Kolom Nama wajib diisi.'],
            ['NIK boleh dikosongkan; Jabatan wajib diisi jika NIK kosong. Pekerja tanpa NIK dicocokkan lewat nama.'],
            ['Format NIK sebagai teks agar angka nol di depan tidak hilang.'],
            ['Gaji Harian isi angka tanpa Rp. Boleh dikosongkan untuk ikut upah kelompok mandor.'],
            ['Nama Mandor harus cocok dengan nama pekerja berjabatan Mandor.'],
            ['Status: Aktif atau Nonaktif.'],
        ]);
        $guide->getColumnDimension('A')->setWidth(80);

        $book->setActiveSheetIndex(0);

        return Spreadsheet::download($book, 'Template_Data_Pekerja_ArahPay.xlsx');
    }

    /**
     * Baca hanya lembar pertama, tanpa format dan tanpa menghitung ulang rumus
     * (pakai nilai tersimpan). Workbook klien bisa berisi ratusan lembar
     * berumus; memuat semuanya melewati batas waktu PHP di server.
     *
     * @param  array<int, string>|null  $reader
     * @return array<int, array<int, mixed>>
     */
    private function readFirstSheet(string $path, ?array $reader): array
    {
        $type = $reader[0] ?? IOFactory::identify($path);
        $fileReader = IOFactory::createReader($type);
        $fileReader->setReadDataOnly(true);
        $fileReader->setReadEmptyCells(false);

        if (method_exists($fileReader, 'listWorksheetNames') && $type !== 'Csv') {
            $fileReader->setLoadSheetsOnly([$fileReader->listWorksheetNames($path)[0]]);
        }

        $sheet = $fileReader->load($path)->getSheet(0);
        $table = [];

        foreach ($sheet->getRowIterator() as $row) {
            $cells = [];
            $iterator = $row->getCellIterator();
            $iterator->setIterateOnlyExistingCells(true);
            foreach ($iterator as $cell) {
                $index = Coordinate::columnIndexFromString($cell->getColumn()) - 1;
                $cells[$index] = $cell->getDataType() === DataType::TYPE_FORMULA ? $cell->getOldCalculatedValue() : $cell->getValue();
            }
            $line = [];
            for ($i = 0, $max = $cells ? max(array_keys($cells)) : -1; $i <= $max; $i++) {
                $line[$i] = $cells[$i] ?? null;
            }
            $table[] = $line;
        }

        return $table;
    }

    /** Baris judul = baris pertama (dari 20 teratas) yang punya kolom Nama. */
    private function findHeaderRow(array $table): ?int
    {
        $names = array_map(self::headerKey(...), self::ALIASES['name']);

        foreach (array_slice($table, 0, 20, true) as $index => $row) {
            $keys = array_map(fn ($v) => self::headerKey($v), $row);
            if (array_intersect($keys, $names)) {
                return $index;
            }
        }

        return null;
    }

    /** "Pak Rasidi :" → "Rasidi". */
    private static function groupName(string $heading): string
    {
        return trim(preg_replace('/^(pak|bapak|bpk\.?|bu|ibu)\s+/i', '', trim($heading, " \t:")), " \t:");
    }

    public static function headerKey(mixed $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii((string) $value)));
    }

    private function value(array $record, string $field): string
    {
        foreach (self::ALIASES[$field] as $alias) {
            $value = trim((string) ($record[self::headerKey($alias)] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /** NIK dari sel angka bisa terbaca sebagai float; ubah kembali ke teks utuh. */
    private function nik(array $record): string
    {
        foreach (self::ALIASES['nik'] as $alias) {
            $value = $record[self::headerKey($alias)] ?? null;
            if (is_float($value) || is_int($value)) {
                return number_format($value, 0, '', '');
            }
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    private function wage(string $text, int $line): ?int
    {
        if ($text === '') {
            return null;
        }

        $clean = preg_replace('/rp|\s/i', '', $text);
        $clean = preg_replace('/\.(?=\d{3}(\D|$))/', '', $clean);
        $clean = str_replace(',', '.', $clean);

        if (! is_numeric($clean) || (float) $clean < 0) {
            throw new RuntimeException("Gaji tidak valid pada baris {$line}.");
        }

        return (int) round((float) $clean);
    }
}
