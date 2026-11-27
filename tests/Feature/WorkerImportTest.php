<?php

use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\UploadedFile;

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

it('downloads the import template', function () {
    $this->get(route('workers.template'))->assertOk()->assertDownload('Template_Data_Pekerja_ArahPay.xlsx');
});
