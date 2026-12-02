<?php

use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

function importCsv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('pekerja.csv', $content);
}

it('previews, then imports workers and links them to their foreman by name', function () {
    Worker::factory()->create(['nik' => '003', 'name' => 'Nama Lama']);

    $csv = "Nama,NIK,Alamat,Jabatan,Gaji Harian,Nama Mandor,Status\n"
        ."Pak Mandor,001,Batam,Mandor,\"Rp200.000\",,Aktif\n"
        ."M. Ali,002,Bintan,Welder,170000,Pak Mandor,Aktif\n"
        ."Nama Baru,003,,,,,Nonaktif\n"
        .",004,,,,,\n";

    $this->post(route('workers.import'), ['file' => importCsv($csv)])
        ->assertRedirect(route('workers.import.show'));

    $this->get(route('workers.import.show'))->assertOk()->assertSee('M. Ali')->assertSee('Rp200.000');

    $this->post(route('workers.import.confirm'))->assertRedirect(route('workers.index'));

    $ali = Worker::firstWhere('nik', '002');
    expect($ali->foreman->name)->toBe('Pak Mandor')
        ->and($ali->daily_wage)->toBe(170000)
        ->and(Worker::firstWhere('nik', '001')->daily_wage)->toBe(200000)
        ->and(Worker::firstWhere('nik', '003'))->name->toBe('Nama Baru')->status->toBe(Worker::STATUS_INACTIVE)
        ->and(Worker::count())->toBe(3);
});

function importXlsx(array $sheets): UploadedFile
{
    $book = new Spreadsheet;
    $book->removeSheetByIndex(0);
    foreach ($sheets as $title => $rows) {
        $book->createSheet()->setTitle($title)->fromArray($rows, null, 'A1', true);
    }
    $path = tempnam(sys_get_temp_dir(), 'imp');
    IOFactory::createWriter($book, 'Xlsx')->save($path);

    return new UploadedFile($path, 'pekerja.xlsx', null, null, true);
}

it('reads only the first sheet and finds a header below a title', function () {
    $file = importXlsx([
        'Data' => [
            ['PT ARAH ENERGI INDONESIA'],
            ['PERIODE: JULI 2026'],
            [],
            ['No', 'Nama Karyawan', 'NIK', 'Jabatan', 'Gaji Harian'],
            [1, 'Rasidi', '3201000000000001', 'Mandor', 400000],
            [2, 'Aep', '3201000000000002', 'Tukang Kayu', '=Lain!A1'],
        ],
        'Lain' => [[190000]],
    ]);

    $this->post(route('workers.import'), ['file' => $file])->assertRedirect(route('workers.import.show'));
    $this->post(route('workers.import.confirm'));

    expect(Worker::firstWhere('nik', '3201000000000001')->name)->toBe('Rasidi')
        ->and(Worker::firstWhere('nik', '3201000000000002')->daily_wage)->toBe(190000);
});

it('imports a payroll sheet without NIK, using group headings as foreman', function () {
    Worker::factory()->create(['name' => 'Aep Dimyati', 'nik' => null, 'position' => 'Helper']);

    $file = importXlsx(['LAPORAN GAJI (ALL)' => [
        ['PT ARAH ENERGI INDONESIA'],
        ['No.', 'Nama Karyawan', 'Jabatan', 'Periode', 'Gaji', 'Lembur', 'GAJI'],
        [null, 'Pak Rasidi '],
        [1, 'Rasidi', 'Mandor', '1-17 Juli 2026', 4800000, 0, 400000],
        [2, 'Aep Dimyati', 'Tukang Kayu', '1-17 Juli 2026', 3000000, 0, 190000],
        [null, 'Pak Udin', null, null, null, null, 'Gaji'],
        [1, 'Willy', 'Foreman', '1-16 Juli 2026', 0, 0, 0],
        [null, 'Kasbon 15 Juli 2026'],
        [null, 'Rasidi', 39917291],
    ]]);

    $this->post(route('workers.import'), ['file' => $file])->assertRedirect(route('workers.import.show'));
    $this->post(route('workers.import.confirm'))
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'Baru: 2 · Diperbarui: 1'));

    $aep = Worker::firstWhere('name', 'Aep Dimyati');
    expect(Worker::count())->toBe(3)
        ->and($aep->nik)->toBeNull()
        ->and($aep->position)->toBe('Tukang Kayu')
        ->and($aep->daily_wage)->toBe(190000)
        ->and($aep->foreman->name)->toBe('Rasidi')
        ->and(Worker::firstWhere('name', 'Willy')->foreman_id)->toBeNull();
});

it('explains when the sheet has no name column', function () {
    $file = importXlsx(['Gaji' => [['No.', 'Karyawan', 'Jabatan'], [1, 'Rasidi', 'Mandor']]]);

    $this->post(route('workers.import'), ['file' => $file])
        ->assertSessionHasErrors(['file' => 'Impor gagal: Kolom Nama tidak ditemukan di lembar pertama. Gunakan Template Excel.']);
});

it('downloads the import template', function () {
    $this->get(route('workers.template'))->assertOk()->assertDownload('Template_Data_Pekerja_ArahPay.xlsx');
});
