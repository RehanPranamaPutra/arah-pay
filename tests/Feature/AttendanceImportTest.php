<?php

use App\Models\Attendance;
use App\Models\User;
use App\Models\Worker;
use App\Services\AttendanceImport;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

/**
 * Workbook seperti file gaji klien: lembar rekap + satu lembar LAPORAN KERJA per pekerja.
 *
 * @param  array<string, array<int, array<string, mixed>>>  $workers  nama => [kolom => nilai] per tanggal
 */
function clientWorkbook(array $workers): UploadedFile
{
    $book = new Spreadsheet;
    $book->getActiveSheet()->setTitle('LAPORAN GAJI (ALL)')->setCellValue('A1', 'PT ARAH ENERGI INDONESIA');

    foreach ($workers as $name => $days) {
        $sheet = $book->createSheet()->setTitle(substr(strtoupper($name), 0, 31));
        $sheet->fromArray([['LAPORAN KERJA'], ["( {$name} )"], ['PERIODE: JULI 2026']]);
        $sheet->fromArray(['No.', 'Tanggal', 'No.TS', 'Jenis Alat', 'I', null, null, 'II', null, null, 'LEMBUR'], null, 'A5');

        foreach (range(1, 3) as $i) {
            $row = 6 + $i;
            $sheet->setCellValue("A{$row}", $i);
            $sheet->setCellValue("B{$row}", ExcelDate::PHPToExcel(new DateTime("2026-07-0{$i}")));
            foreach ($days[$i] ?? [] as $col => $value) {
                $sheet->setCellValue("{$col}{$row}", $value);
            }
        }
        $sheet->setCellValue('B40', 'Hari Kerja');
    }

    $path = tempnam(sys_get_temp_dir(), 'att');
    IOFactory::createWriter($book, 'Xlsx')->save($path);

    return new UploadedFile($path, 'gaji.xlsx', null, null, true);
}

it('reads client-style times', function (mixed $raw, string|false|null $expected) {
    expect(AttendanceImport::time($raw))->toBe($expected);
})->with([
    ['07.30', '07:30'], [11.3, '11:30'], [19, '19:00'], ['00.35', '00:35'],
    ['03.25', '03:25'], [23.3, '23:30'], [24, '00:00'], ['7:05', '07:05'],
    [null, null], ['-', null], ['tdk jadi?', false], [25, false],
]);

it('imports Laporan Kerja sheets, merging overtime blocks across midnight', function () {
    $aep = Worker::factory()->create(['name' => 'Aep Dimyati', 'daily_wage' => 190000]);
    Worker::factory()->create(['name' => 'Cadangan']);
    Attendance::factory()->create(['worker_id' => $aep->id, 'date' => '2026-07-02', 'session1_in' => '08:00', 'session1_out' => '09:00']);

    $file = clientWorkbook([
        'AEP DIMYATI' => [
            // 19.00–01.00 lalu 01.00–02.00 (bersambung) → satu rentang 19:00–02:00.
            1 => ['E' => '07.30', 'F' => 11.3, 'H' => 13.3, 'I' => 17.3, 'K' => 19, 'L' => '01.00', 'N' => 6, 'O' => '01.00', 'P' => '02.00', 'AC' => 'Cikarang'],
            // Dua blok berjeda: total 3 jam tetap terjaga.
            2 => ['E' => '07.30', 'F' => 11.3, 'H' => 13.3, 'I' => 17.3, 'K' => 18, 'L' => 19, 'O' => 20, 'P' => 22, 'AC' => 'PIK 2'],
            // Tanpa jam (MC) → dilewati.
            3 => ['AC' => 'MC'],
        ],
        'ORANG LAIN' => [1 => ['E' => 8, 'F' => 12]],
        'CADANGAN' => [],
    ]);

    $this->post(route('attendances.import'), ['file' => $file])->assertRedirect(route('attendances.import.show'));
    $this->get(route('attendances.import.show'))->assertOk()
        ->assertSee('Aep Dimyati')->assertSee('ORANG LAIN')->assertSee('19:00–02:00');

    $this->post(route('attendances.import.confirm'))
        ->assertRedirect(route('attendances.index', ['month' => '2026-07']))
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'Baru: 1 · Ditimpa: 1'));

    $days = Attendance::where('worker_id', $aep->id)->orderBy('date')->get();
    expect($days)->toHaveCount(2)
        ->and($days[0]->time('session1_in'))->toBe('07:30')
        ->and($days[0]->time('session2_out'))->toBe('17:30')
        ->and($days[0]->time('ot_start'))->toBe('19:00')
        ->and($days[0]->time('ot_end'))->toBe('02:00')
        ->and($days[0]->work_location)->toBe('Cikarang')
        ->and($days[0]->status)->toBe(Attendance::STATUS_PRESENT)
        ->and($days[1]->time('session1_in'))->toBe('07:30')
        ->and($days[1]->time('ot_start'))->toBe('18:00')
        ->and($days[1]->time('ot_end'))->toBe('21:00')
        ->and($days[1]->note)->toBe('Lembur Excel: 18:00–19:00, 20:00–22:00')
        ->and(Attendance::count())->toBe(2);
});

it('rejects a workbook without Laporan Kerja sheets', function () {
    $book = new Spreadsheet;
    $book->getActiveSheet()->setCellValue('A1', 'Nama');
    $path = tempnam(sys_get_temp_dir(), 'att');
    IOFactory::createWriter($book, 'Xlsx')->save($path);

    $this->post(route('attendances.import'), ['file' => new UploadedFile($path, 'x.xlsx', null, null, true)])
        ->assertSessionHasErrors(['file' => 'Impor gagal: Tidak ada lembar LAPORAN KERJA berisi presensi. Gunakan file gaji dengan lembar per pekerja.']);
});
