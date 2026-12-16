<?php

namespace Tests\Feature;

use App\Models\ElemenKompetensi;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UnitKompetensiTemplateTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function superadmin(): User
    {
        return User::where('role', 'Super Admin')->firstOrFail();
    }

    private function skkni(): Skkni
    {
        return Skkni::whereHas('unitKompetensis')->firstOrFail();
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function templateFile(array $rows, string $name = 'template.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'uk-template').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_upload_template_creates_elemen_and_kriteria(): void
    {
        $admin = $this->superadmin();
        $skkni = $this->skkni();

        $file = $this->templateFile([
            ['Kode Unit', 'TEMPLATE-001'],
            ['Judul Unit', 'Unit Dari Template'],
            ['Nomor', 'Elemen Kompetensi', 'Nomor', 'Kriteria Unjuk Kerja'],
            [1, 'Elemen Pertama', 1, 'KUK pertama'],
            ['', '', 2, 'KUK kedua'],
            [2, 'Elemen Kedua', 1, 'KUK ketiga'],
        ]);

        $response = $this->actingAs($admin)->post(route('skknis.units.store', $skkni), [
            'template' => $file,
        ]);

        $unit = UnitKompetensi::where('kode_unit', 'TEMPLATE-001')->firstOrFail();

        $response->assertRedirect(route('skknis.units.show', $unit));

        $this->assertSame('Unit Dari Template', $unit->nama_uk);
        $this->assertSame($skkni->id_skkni, $unit->id_skkni);
        $this->assertSame(2, $unit->elemenKompetensis()->count());

        $elemen = $unit->elemenKompetensis()->with('kriteriaKerjas')->get();

        $this->assertSame('Elemen Pertama', $elemen[0]->nama_elemen);
        $this->assertSame(1, $elemen[0]->urutan);
        $this->assertSame(['KUK pertama', 'KUK kedua'], $elemen[0]->kriteriaKerjas->pluck('deskripsi')->all());

        $this->assertSame('Elemen Kedua', $elemen[1]->nama_elemen);
        $this->assertSame(['KUK ketiga'], $elemen[1]->kriteriaKerjas->pluck('deskripsi')->all());
    }

    public function test_template_without_table_is_rejected(): void
    {
        $admin = $this->superadmin();
        $skkni = $this->skkni();

        $file = $this->templateFile([
            ['Kode Unit', 'TEMPLATE-KOSONG'],
            ['Judul Unit', 'Tanpa Tabel'],
            [],
            ['Catatan', 'File ini tidak memiliki tabel elemen.'],
        ]);

        $response = $this->actingAs($admin)->post(route('skknis.units.store', $skkni), [
            'template' => $file,
        ]);

        $response->assertSessionHasErrors('template');

        $this->assertStringContainsString(
            'Upload ulang template karena tabel kosong',
            session('errors')->first('template')
        );

        $this->assertDatabaseMissing('unit_kompetensi', ['kode_unit' => 'TEMPLATE-KOSONG']);
    }

    public function test_manual_unit_without_template_has_no_elemen(): void
    {
        $admin = $this->superadmin();
        $skkni = $this->skkni();

        $response = $this->actingAs($admin)->post(route('skknis.units.store', $skkni), [
            'kode_unit' => 'MANUAL-001',
            'judul_unit' => 'Unit Manual',
        ]);

        $unit = UnitKompetensi::where('kode_unit', 'MANUAL-001')->firstOrFail();

        $response->assertRedirect();
        $this->assertSame(0, $unit->elemenKompetensis()->count());
    }

    public function test_unit_identity_can_come_from_template_only(): void
    {
        $admin = $this->superadmin();
        $skkni = $this->skkni();

        $file = $this->templateFile([
            ['Kode Unit:', 'TEMPLATE-IDENTITAS'],
            ['Judul Unit:', 'Identitas Dari Template'],
            ['Nomor', 'Elemen Kompetensi', 'Nomor', 'Kriteria Unjuk Kerja'],
            [1, 'Elemen Tunggal', 1, 'KUK tunggal'],
        ]);

        $this->actingAs($admin)->post(route('skknis.units.store', $skkni), [
            'template' => $file,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('unit_kompetensi', [
            'kode_unit' => 'TEMPLATE-IDENTITAS',
            'nama_uk' => 'Identitas Dari Template',
        ]);
    }

    public function test_csv_template_is_supported(): void
    {
        $admin = $this->superadmin();
        $skkni = $this->skkni();

        $csv = implode("\n", [
            'Kode Unit,CSV-001',
            'Judul Unit,Unit Dari CSV',
            'Nomor,Elemen Kompetensi,Nomor,Kriteria Unjuk Kerja',
            '1,Elemen CSV,1,KUK dari file CSV',
        ]);

        $file = UploadedFile::fake()->createWithContent('template.csv', $csv);

        $this->actingAs($admin)->post(route('skknis.units.store', $skkni), [
            'template' => $file,
        ])->assertSessionHasNoErrors();

        $unit = UnitKompetensi::where('kode_unit', 'CSV-001')->firstOrFail();

        $this->assertSame('Unit Dari CSV', $unit->nama_uk);
        $this->assertSame(1, $unit->elemenKompetensis()->count());
        $this->assertDatabaseHas('kriteria_kerja', ['deskripsi' => 'KUK dari file CSV']);
    }

    public function test_unit_detail_page_shows_elemen_and_kriteria(): void
    {
        $admin = $this->superadmin();
        $unit = UnitKompetensi::where('kode_unit', 'J.620100.001.01')->firstOrFail();

        $elemen = ElemenKompetensi::create([
            'id_uk' => $unit->id_uk,
            'nama_elemen' => 'Elemen Uji Tampilan',
            'urutan' => 1,
        ]);

        $elemen->kriteriaKerjas()->create([
            'deskripsi' => 'Kriteria uji tampilan halaman unit.',
            'urutan' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('skknis.units.show', $unit))
            ->assertOk()
            ->assertSee($unit->kode_unit)
            ->assertSee($unit->nama_uk)
            ->assertSee('Elemen Uji Tampilan')
            ->assertSee('Kriteria uji tampilan halaman unit.');
    }

    public function test_template_can_be_downloaded(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('skknis.units.template'))
            ->assertOk()
            ->assertHeader(
                'content-type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );
    }

    public function test_superadmin_can_edit_elemen_and_kriteria(): void
    {
        $admin = $this->superadmin();
        $unit = UnitKompetensi::where('kode_unit', 'J.620100.001.01')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('skknis.units.elemen.edit', $unit))
            ->assertOk()
            ->assertSee('Tabel Elemen Kompetensi')
            ->assertSee('Mengidentifikasi struktur data yang dibutuhkan');

        $response = $this->actingAs($admin)->put(route('skknis.units.elemen.update', $unit), [
            'elemen' => [
                [
                    'nama_elemen' => 'Elemen Baru Pertama',
                    'urutan' => 1,
                    'kriteria' => [
                        ['deskripsi' => 'KUK Baru Pertama', 'urutan' => 1],
                        ['deskripsi' => 'KUK Baru Kedua', 'urutan' => 2],
                    ],
                ],
                [
                    'nama_elemen' => 'Elemen Baru Kedua',
                    'urutan' => 2,
                    'kriteria' => [
                        ['deskripsi' => 'KUK Baru Ketiga', 'urutan' => 1],
                    ],
                ],
            ],
        ]);

        $response->assertRedirect(route('skknis.units.show', $unit));
        $response->assertSessionHasNoErrors();

        $elemen = $unit->elemenKompetensis()->with('kriteriaKerjas')->get();

        $this->assertSame(['Elemen Baru Pertama', 'Elemen Baru Kedua'], $elemen->pluck('nama_elemen')->all());
        $this->assertSame(['KUK Baru Pertama', 'KUK Baru Kedua'], $elemen[0]->kriteriaKerjas->pluck('deskripsi')->all());
        $this->assertSame(['KUK Baru Ketiga'], $elemen[1]->kriteriaKerjas->pluck('deskripsi')->all());

        $this->assertDatabaseMissing('elemen_kompetensi', [
            'id_uk' => $unit->id_uk,
            'nama_elemen' => 'Mengidentifikasi struktur data yang dibutuhkan',
        ]);
    }

    public function test_non_superadmin_cannot_edit_elemen(): void
    {
        $instruktur = User::where('role', 'Instruktur')->firstOrFail();
        $unit = UnitKompetensi::where('kode_unit', 'J.620100.001.01')->firstOrFail();

        $this->actingAs($instruktur)
            ->get(route('skknis.units.elemen.edit', $unit))
            ->assertForbidden();

        $this->actingAs($instruktur)
            ->put(route('skknis.units.elemen.update', $unit), [
                'elemen' => [['nama_elemen' => 'Tidak Boleh', 'urutan' => 1]],
            ])
            ->assertForbidden();
    }
}
