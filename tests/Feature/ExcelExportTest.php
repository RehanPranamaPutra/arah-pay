<?php

use App\Models\Attendance;
use App\Models\User;
use App\Models\Worker;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $foreman = Worker::factory()->foreman()->create(['name' => 'Budi']);
    $worker = Worker::factory()->create(['name' => 'Andi', 'foreman_id' => $foreman->id]);
    Attendance::factory()->for($foreman)->create(['date' => '2024-07-01']);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01', 'session2_out' => '16:00']);
});

/** Simpan unduhan ke file sementara lalu baca lembar pertamanya. */
function downloadedSheet($response): array
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $response->streamedContent());
    $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, false, false, false);
    unlink($path);

    return $rows;
}

it('exports payroll to Excel with the same numbers and a total row', function () {
    $response = $this->get(route('payroll.excel', ['month' => '2024-07']))->assertOk()->assertDownload('Laporan_Gaji_2024-07.xlsx');
    $rows = downloadedSheet($response);

    expect($rows[0][0])->toBe('PENGGAJIAN PERIODE JULI 2024')
        ->and($rows[2][1])->toBe('Nama')
        ->and(end($rows)[0])->toBe('TOTAL')
        ->and((int) end($rows)[16])->toBe(170000 + 148750);
});

it('exports the foreman report to Excel with group and grand totals', function () {
    $response = $this->get(route('reports.excel', ['month' => '2024-07']))->assertOk();
    $rows = downloadedSheet($response);
    $labels = array_column($rows, 0);

    expect($labels)->toContain('TOTAL KELOMPOK Budi')
        ->and(end($rows)[0])->toBe('TOTAL')
        ->and((int) end($rows)[8])->toBe(318750);
});
